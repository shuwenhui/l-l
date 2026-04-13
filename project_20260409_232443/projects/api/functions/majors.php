<?php
/**
 * 专业管理API
 */

function api_majors($action) {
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
            if ($user['role_id'] == 3) {
                $where .= ' AND m.dept_id = ?';
                $queryParams[] = $user['department_id'];
            } elseif ($user['role_id'] == 4) {
                $where .= ' AND m.leader_id = ?';
                $queryParams[] = $user['id'];
            }
            
            if (!empty($_GET['dept_id'])) {
                $where .= ' AND m.dept_id = ?';
                $queryParams[] = (int)$_GET['dept_id'];
            }
            
            if (!empty($_GET['status'])) {
                $where .= ' AND m.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND (m.major_name LIKE ? OR m.major_code LIKE ?)';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("majors m", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT m.*, d.dept_name, t.name as leader_name,
                    (SELECT COUNT(*) FROM courses c WHERE c.major_id = m.id) as course_count,
                    (SELECT COUNT(*) FROM jobs j WHERE j.major_id = m.id) as job_count
                    FROM majors m 
                    LEFT JOIN departments d ON m.dept_id = d.id 
                    LEFT JOIN teachers t ON m.leader_id = t.id 
                    WHERE {$where} 
                    ORDER BY m.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            // 状态文字
            $statusMap = [0 => '待审核', 1 => '已公示', 2 => '禁用'];
            foreach ($list as &$item) {
                $item['status_text'] = $statusMap[$item['status']] ?? '未知';
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'show':
            $id = (int)Request::get('id', 0);
            $sql = "SELECT m.*, d.dept_name, t.name as leader_name 
                    FROM majors m 
                    LEFT JOIN departments d ON m.dept_id = d.id 
                    LEFT JOIN teachers t ON m.leader_id = t.id 
                    WHERE m.id = ?";
            $data = $db->selectOne($sql, [$id]);
            
            if (!$data) {
                Response::notFound('专业不存在');
            }
            
            // 获取关联课程
            $courses = $db->select("SELECT * FROM courses WHERE major_id = ? AND status = 1", [$id]);
            $data['courses'] = $courses;
            
            // 获取关联岗位
            $jobs = $db->select("SELECT * FROM jobs WHERE major_id = ?", [$id]);
            $data['jobs'] = $jobs;
            
            Response::success($data);
            break;
            
        case 'add':
        case 'create':
            // 系部管理员和专业管理员可以添加
            if (!in_array($user['role_id'], [1, 2, 3])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $majorName = Request::post('major_name', '');
                $majorCode = Request::post('major_code', '');
                $majorDirection = Request::post('major_direction', '');
                $trainingTarget = Request::post('training_target', '');
                $coreCourses = Request::post('core_courses', '');
                $deptId = Request::post('dept_id', 0);
                $leaderId = Request::post('leader_id', 0);
                
                if (empty($majorName) || empty($majorCode) || !$deptId) {
                    Response::error('请填写必填信息');
                }
                
                if ($db->count('majors', 'major_code = ?', [$majorCode]) > 0) {
                    Response::error('专业编码已存在');
                }
                
                $id = $db->insert('majors', [
                    'major_code' => $majorCode,
                    'major_name' => $majorName,
                    'major_direction' => $majorDirection,
                    'training_target' => $trainingTarget,
                    'core_courses' => $coreCourses,
                    'dept_id' => $deptId,
                    'leader_id' => $leaderId ?: null,
                    'status' => 0 // 待审核状态
                ]);
                
                // 记录同步日志
                $db->insert('major_sync_logs', [
                    'sync_type' => 'add',
                    'major_id' => $id,
                    'major_name' => $majorName,
                    'operator_id' => $user['id'],
                    'operator_name' => $user['name']
                ]);
                
                $log->operation($user['id'], $user['name'], 'add', 'majors', "添加专业: {$majorName}");
                
                Response::success(['id' => $id], '专业添加成功');
            }
            break;
            
        case 'update':
            if (!in_array($user['role_id'], [1, 2, 3])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                if (!$id) {
                    Response::error('参数错误');
                }
                
                $data = [];
                $postData = Request::allPost();
                
                $allowedFields = ['major_name', 'major_direction', 'training_target', 'core_courses', 'leader_id'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (isset($postData['status']) && in_array($user['role_id'], [1, 2])) {
                    $data['status'] = (int)$postData['status'];
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('majors', $data, 'id = ?', [$id]);
                
                // 记录同步日志
                $db->insert('major_sync_logs', [
                    'sync_type' => 'update',
                    'major_id' => $id,
                    'operator_id' => $user['id'],
                    'operator_name' => $user['name']
                ]);
                
                $log->operation($user['id'], $user['name'], 'update', 'majors', "更新专业ID: {$id}");
                
                Response::success([], '更新成功');
            }
            break;
            
        case 'audit':
            // 审核专业（教师工作部）
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $status = (int)Request::post('status', 0); // 1-通过(公示), 2-禁用
                
                if (!$id || !in_array($status, [1, 2])) {
                    Response::error('参数错误');
                }
                
                $db->update('majors', ['status' => $status], 'id = ?', [$id]);
                $log->operation($user['id'], $user['name'], 'audit', 'majors', "审核专业ID: {$id}, 状态: {$status}");
                
                Response::success([], '审核成功');
            }
            break;
            
        case 'options':
            // 获取专业下拉选项（只显示已公示的专业，用于转型）
            $deptId = Request::get('dept_id', 0);
            $includeDisabled = Request::get('include_disabled', 0);
            
            $where = $includeDisabled ? 'status IN (0,1)' : 'status = 1';
            $params = [];
            
            if ($deptId) {
                $where .= ' AND dept_id = ?';
                $params[] = $deptId;
            }
            
            $sql = "SELECT id, major_name as name, major_code, dept_id FROM majors WHERE {$where} ORDER BY major_code";
            $list = $db->select($sql, $params);
            Response::success($list);
            break;
            
        case 'public':
            // 获取公示的专业信息
            $deptId = Request::get('dept_id', 0);
            $where = 'status = 1';
            $params = [];
            
            if ($deptId) {
                $where .= ' AND dept_id = ?';
                $params[] = $deptId;
            }
            
            $sql = "SELECT m.id, m.major_name, m.major_direction, m.training_target, m.core_courses,
                           d.dept_name, t.name as leader_name,
                           (SELECT COUNT(*) FROM talent_gaps tg WHERE tg.major_id = m.id AND tg.status = 1) as gap_count
                    FROM majors m 
                    LEFT JOIN departments d ON m.dept_id = d.id 
                    LEFT JOIN teachers t ON m.leader_id = t.id 
                    WHERE {$where} 
                    ORDER BY m.major_code";
            $list = $db->select($sql, $params);
            Response::success($list);
            break;
            
        default:
            Response::notFound();
    }
}
