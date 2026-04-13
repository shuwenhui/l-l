<?php
/**
 * 课程管理API
 */

function api_courses($action) {
    $auth = new Auth();
    $db = Database::getInstance();
    $log = new Log();
    
    $user = $auth->getCurrentUser();
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    switch ($action) {
        case 'index':
            $params = Request::pageParams();
            $where = '1=1';
            $queryParams = [];
            
            // 权限控制
            if ($user['role_id'] == 4) { // 专业管理员
                $where .= ' AND m.leader_id = ?';
                $queryParams[] = $user['id'];
            } elseif ($user['role_id'] == 5) { // 课程负责人
                $where .= ' AND FIND_IN_SET(?, c.leader_ids)';
                $queryParams[] = $user['id'];
            }
            
            if (!empty($_GET['major_id'])) {
                $where .= ' AND c.major_id = ?';
                $queryParams[] = (int)$_GET['major_id'];
            }
            
            if (!empty($_GET['status'])) {
                $where .= ' AND c.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND (c.course_name LIKE ? OR c.course_code LIKE ?)';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("courses c", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT c.*, m.major_name, d.dept_name,
                    (SELECT COUNT(*) FROM knowledge_points kp WHERE kp.course_id = c.id) as kp_count,
                    (SELECT COUNT(*) FROM question_bank q WHERE q.kp_id IN (SELECT id FROM knowledge_points WHERE course_id = c.id)) as question_count
                    FROM courses c 
                    LEFT JOIN majors m ON c.major_id = m.id 
                    LEFT JOIN departments d ON m.dept_id = d.id 
                    WHERE {$where} 
                    ORDER BY c.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            // 获取课程负责人姓名
            foreach ($list as &$item) {
                if ($item['leader_ids']) {
                    $leaderIds = explode(',', $item['leader_ids']);
                    $placeholders = implode(',', array_fill(0, count($leaderIds), '?'));
                    $leaders = $db->select("SELECT name FROM teachers WHERE id IN ({$placeholders})", $leaderIds);
                    $item['leader_names'] = implode(',', array_column($leaders, 'name'));
                } else {
                    $item['leader_names'] = '';
                }
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'show':
            $id = (int)Request::get('id', 0);
            $data = $db->selectOne("SELECT c.*, m.major_name, d.dept_name FROM courses c 
                                   LEFT JOIN majors m ON c.major_id = m.id 
                                   LEFT JOIN departments d ON m.dept_id = d.id 
                                   WHERE c.id = ?", [$id]);
            
            if (!$data) {
                Response::notFound('课程不存在');
            }
            
            // 获取课程负责人
            if ($data['leader_ids']) {
                $leaderIds = explode(',', $data['leader_ids']);
                $leaders = $db->select("SELECT id, name, phone FROM teachers WHERE id IN (" . implode(',', $leaderIds) . ")");
                $data['leaders'] = $leaders;
            }
            
            // 获取知识点
            $data['knowledge_points'] = $db->select("SELECT * FROM knowledge_points WHERE course_id = ? ORDER BY chapter, kp_code", [$id]);
            
            Response::success($data);
            break;
            
        case 'add':
        case 'create':
            if (!in_array($user['role_id'], [1, 2, 4])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $courseName = Request::post('course_name', '');
                $courseCode = Request::post('course_code', '');
                $courseType = Request::post('course_type', '');
                $credit = Request::post('credit', 0);
                $majorId = Request::post('major_id', 0);
                $leaderIds = Request::post('leader_ids', '');
                $outline = Request::post('outline', '');
                
                if (empty($courseName) || empty($courseCode) || !$majorId) {
                    Response::error('请填写必填信息');
                }
                
                if ($db->count('courses', 'course_code = ?', [$courseCode]) > 0) {
                    Response::error('课程编码已存在');
                }
                
                $id = $db->insert('courses', [
                    'course_code' => $courseCode,
                    'course_name' => $courseName,
                    'course_type' => $courseType,
                    'credit' => $credit,
                    'major_id' => $majorId,
                    'leader_ids' => $leaderIds,
                    'outline' => $outline,
                    'status' => 1
                ]);
                
                $log->operation($user['id'], $user['name'], 'add', 'courses', "添加课程: {$courseName}");
                
                Response::success(['id' => $id], '课程添加成功');
            }
            break;
            
        case 'update':
            if (!in_array($user['role_id'], [1, 2, 4, 5])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                if (!$id) {
                    Response::error('参数错误');
                }
                
                $data = [];
                $postData = Request::allPost();
                
                $allowedFields = ['course_name', 'course_type', 'credit', 'leader_ids', 'outline'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (isset($postData['status']) && in_array($user['role_id'], [1, 2, 4])) {
                    $data['status'] = (int)$postData['status'];
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('courses', $data, 'id = ?', [$id]);
                $log->operation($user['id'], $user['name'], 'update', 'courses', "更新课程ID: {$id}");
                
                Response::success([], '更新成功');
            }
            break;
            
        case 'options':
            $majorId = Request::get('major_id', 0);
            $where = 'status = 1';
            $params = [];
            
            if ($majorId) {
                $where .= ' AND major_id = ?';
                $params[] = $majorId;
            }
            
            $sql = "SELECT id, course_name as name, course_code FROM courses WHERE {$where} ORDER BY course_code";
            $list = $db->select($sql, $params);
            Response::success($list);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 知识点管理API
 */
function api_knowledge_points($action) {
    $auth = new Auth();
    $db = Database::getInstance();
    $log = new Log();
    
    $user = $auth->getCurrentUser();
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    switch ($action) {
        case 'index':
            $courseId = (int)Request::get('course_id', 0);
            if (!$courseId) {
                Response::error('请选择课程');
            }
            
            $sql = "SELECT kp.*, c.course_name 
                    FROM knowledge_points kp 
                    LEFT JOIN courses c ON kp.course_id = c.id 
                    WHERE kp.course_id = ? 
                    ORDER BY kp.chapter, kp.kp_code";
            $list = $db->select($sql, [$courseId]);
            
            // 难度映射
            $diffMap = [1 => '初级', 2 => '中级', 3 => '高级'];
            foreach ($list as &$item) {
                $item['difficulty_text'] = $diffMap[$item['difficulty']] ?? '未知';
            }
            
            Response::success($list);
            break;
            
        case 'add':
        case 'create':
            if (!in_array($user['role_id'], [1, 2, 4, 5])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $kpName = Request::post('kp_name', '');
                $kpCode = Request::post('kp_code', '');
                $courseId = Request::post('course_id', 0);
                $kpDesc = Request::post('kp_desc', '');
                $chapter = Request::post('chapter', '');
                $difficulty = Request::post('difficulty', 1);
                
                if (empty($kpName) || empty($kpCode) || !$courseId) {
                    Response::error('请填写必填信息');
                }
                
                if ($db->count('knowledge_points', 'kp_code = ?', [$kpCode]) > 0) {
                    Response::error('知识点编码已存在');
                }
                
                $id = $db->insert('knowledge_points', [
                    'kp_code' => $kpCode,
                    'kp_name' => $kpName,
                    'kp_desc' => $kpDesc,
                    'course_id' => $courseId,
                    'chapter' => $chapter,
                    'difficulty' => $difficulty
                ]);
                
                $log->operation($user['id'], $user['name'], 'add', 'knowledge_points', "添加知识点: {$kpName}");
                
                Response::success(['id' => $id], '知识点添加成功');
            }
            break;
            
        case 'update':
            if (!in_array($user['role_id'], [1, 2, 4, 5])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $data = [];
                $postData = Request::allPost();
                
                $allowedFields = ['kp_name', 'kp_desc', 'chapter', 'difficulty'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('knowledge_points', $data, 'id = ?', [$id]);
                Response::success([], '更新成功');
            }
            break;
            
        case 'delete':
            if (!in_array($user['role_id'], [1, 2, 4, 5])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $db->delete('knowledge_points', 'id = ?', [$id]);
                Response::success([], '删除成功');
            }
            break;
            
        case 'map_ability':
            // 知识点-能力映射
            $kpId = (int)Request::get('kp_id', 0);
            
            $sql = "SELECT kam.*, ja.ability_name, ja.ability_level, j.job_name
                    FROM kp_ability_map kam
                    LEFT JOIN job_abilities ja ON kam.ability_id = ja.id
                    LEFT JOIN jobs j ON ja.job_id = j.id
                    WHERE kam.kp_id = ?";
            $list = $db->select($sql, [$kpId]);
            
            Response::success($list);
            break;
            
        case 'save_ability_map':
            // 保存知识点-能力映射
            if (!in_array($user['role_id'], [1, 2, 4, 5])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $kpId = (int)Request::post('kp_id', 0);
                $mappings = Request::post('mappings', []);
                
                // 先删除旧的映射
                $db->delete('kp_ability_map', 'kp_id = ?', [$kpId]);
                
                // 添加新的映射
                foreach ($mappings as $mapping) {
                    if (!empty($mapping['ability_id']) && !empty($mapping['weight'])) {
                        $db->insert('kp_ability_map', [
                            'kp_id' => $kpId,
                            'ability_id' => (int)$mapping['ability_id'],
                            'weight' => (float)$mapping['weight']
                        ]);
                    }
                }
                
                Response::success([], '映射保存成功');
            }
            break;
            
        default:
            Response::notFound();
    }
}
