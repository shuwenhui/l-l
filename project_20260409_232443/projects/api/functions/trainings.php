<?php
/**
 * 培训管理API
 */

function api_trainings($action) {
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
            
            if (!empty($_GET['status'])) {
                $where .= ' AND t.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            if (!empty($_GET['type'])) {
                $where .= ' AND t.type = ?';
                $queryParams[] = $_GET['type'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND t.training_name LIKE ?';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("trainings t", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT t.*,
                    (SELECT COUNT(*) FROM training_records tr WHERE tr.training_id = t.id AND tr.audit_status = 1) as signed_count,
                    (SELECT COUNT(*) FROM training_records tr WHERE tr.training_id = t.id AND tr.audit_status = 0) as pending_count
                    FROM trainings t 
                    WHERE {$where} 
                    ORDER BY t.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            // 状态映射
            $statusMap = [1 => '公示中', 2 => '已结束', 3 => '已撤回'];
            foreach ($list as &$item) {
                $item['status_text'] = $statusMap[$item['status']] ?? '未知';
                $item['is_full'] = $item['signed_count'] >= $item['max_people'];
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'show':
            $id = (int)Request::get('id', 0);
            $data = $db->selectOne("SELECT * FROM trainings WHERE id = ?", [$id]);
            
            if (!$data) {
                Response::notFound('培训不存在');
            }
            
            // 获取已报名人数
            $data['signed_count'] = $db->count('training_records', 'training_id = ? AND audit_status = 1', [$id]);
            
            // 获取报名教师列表
            $sql = "SELECT tr.*, t.name, t.phone, d.dept_name 
                    FROM training_records tr 
                    LEFT JOIN teachers t ON tr.teacher_id = t.id 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    WHERE tr.training_id = ? 
                    ORDER BY tr.apply_time DESC";
            $data['records'] = $db->select($sql, [$id]);
            
            Response::success($data);
            break;
            
        case 'add':
        case 'create':
            // 教师工作部管理员
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $trainingName = Request::post('training_name', '');
                $content = Request::post('content', '');
                $location = Request::post('location', '');
                $startTime = Request::post('start_time', '');
                $endTime = Request::post('end_time', '');
                $signDeadline = Request::post('sign_deadline', '');
                $maxPeople = (int)Request::post('max_people', 50);
                $type = Request::post('type', '');
                
                if (empty($trainingName) || empty($startTime) || empty($endTime) || empty($signDeadline)) {
                    Response::error('请填写必填信息');
                }
                
                $id = $db->insert('trainings', [
                    'training_name' => $trainingName,
                    'content' => $content,
                    'location' => $location,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'sign_deadline' => $signDeadline,
                    'max_people' => $maxPeople,
                    'type' => $type,
                    'status' => 1
                ]);
                
                $log->operation($user['id'], $user['name'], 'add', 'trainings', "添加培训: {$trainingName}");
                
                Response::success(['id' => $id], '培训发布成功');
            }
            break;
            
        case 'update':
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                if (!$id) {
                    Response::error('参数错误');
                }
                
                $data = [];
                $postData = Request::allPost();
                
                $allowedFields = ['training_name', 'content', 'location', 'start_time', 'end_time', 'sign_deadline', 'max_people', 'type'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (isset($postData['status'])) {
                    $data['status'] = (int)$postData['status'];
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('trainings', $data, 'id = ?', [$id]);
                $log->operation($user['id'], $user['name'], 'update', 'trainings', "更新培训ID: {$id}");
                
                Response::success([], '更新成功');
            }
            break;
            
        case 'delete':
            // 撤回培训
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                
                $db->update('trainings', ['status' => 3], 'id = ?', [$id]);
                $log->operation($user['id'], $user['name'], '撤回', 'trainings', "撤回培训ID: {$id}");
                
                Response::success([], '培训已撤回');
            }
            break;
            
        case 'apply':
            // 培训报名（教师个人）
            if (Request::isPost()) {
                $trainingId = (int)Request::post('training_id', 0);
                
                if (!$trainingId) {
                    Response::error('参数错误');
                }
                
                // 检查培训状态
                $training = $db->selectOne("SELECT * FROM trainings WHERE id = ?", [$trainingId]);
                if (!$training) {
                    Response::notFound('培训不存在');
                }
                
                if ($training['status'] != 1) {
                    Response::error('培训不在报名期间');
                }
                
                if (strtotime($training['sign_deadline']) < time()) {
                    Response::error('报名已截止');
                }
                
                // 检查是否已报名
                if ($db->count('training_records', 'training_id = ? AND teacher_id = ?', [$trainingId, $user['id']]) > 0) {
                    Response::error('您已报名该培训');
                }
                
                // 检查报名人数
                $signedCount = $db->count('training_records', 'training_id = ? AND audit_status = 1', [$trainingId]);
                if ($signedCount >= $training['max_people']) {
                    Response::error('报名人数已满');
                }
                
                // 检查同期报名限制（每人同期最多2个）
                $currentCount = $db->count("training_records tr", 
                    "tr.teacher_id = ? AND tr.audit_status IN (0,1) AND tr.training_id IN (SELECT id FROM trainings WHERE status = 1 AND end_time >= NOW())", 
                    [$user['id']]);
                if ($currentCount >= 2) {
                    Response::error('同期报名培训不能超过2个');
                }
                
                $remark = Request::post('remark', '');
                
                $id = $db->insert('training_records', [
                    'training_id' => $trainingId,
                    'teacher_id' => $user['id'],
                    'remark' => $remark,
                    'audit_status' => 0
                ]);
                
                $log->operation($user['id'], $user['name'], '报名', 'trainings', "报名培训ID: {$trainingId}");
                
                Response::success(['id' => $id], '报名成功');
            }
            break;
            
        case 'my_applications':
            // 我的报名记录
            $params = Request::pageParams();
            
            $sql = "SELECT tr.*, t.training_name, t.start_time, t.end_time, t.location, t.type
                    FROM training_records tr 
                    LEFT JOIN trainings t ON tr.training_id = t.id 
                    WHERE tr.teacher_id = ? 
                    ORDER BY tr.apply_time DESC";
            
            $total = $db->count('training_records', 'teacher_id = ?', [$user['id']]);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql .= " LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, [$user['id']]);
            
            $auditMap = [0 => '待审核', 1 => '已通过', 2 => '已驳回'];
            foreach ($list as &$item) {
                $item['audit_text'] = $auditMap[$item['audit_status']] ?? '未知';
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'public':
            // 获取公示中的培训（公开页面）
            $sql = "SELECT t.id, t.training_name, t.content, t.location, t.start_time, t.end_time, 
                           t.sign_deadline, t.max_people, t.type,
                           (SELECT COUNT(*) FROM training_records tr WHERE tr.training_id = t.id AND tr.audit_status = 1) as signed_count
                    FROM trainings t 
                    WHERE t.status = 1 AND t.sign_deadline >= NOW() 
                    ORDER BY t.start_time ASC";
            $list = $db->select($sql);
            
            foreach ($list as &$item) {
                $item['is_full'] = $item['signed_count'] >= $item['max_people'];
            }
            
            Response::success($list);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 培训报名记录API
 */
function api_training_records($action) {
    $auth = new Auth();
    $db = Database::getInstance();
    $log = new Log();
    
    $user = $auth->getCurrentUser();
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    switch ($action) {
        case 'index':
            // 查看报名记录（教师工作部）
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            $params = Request::pageParams();
            $where = '1=1';
            $queryParams = [];
            
            if (!empty($_GET['training_id'])) {
                $where .= ' AND tr.training_id = ?';
                $queryParams[] = (int)$_GET['training_id'];
            }
            
            if (!empty($_GET['audit_status'])) {
                $where .= ' AND tr.audit_status = ?';
                $queryParams[] = (int)$_GET['audit_status'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND t.name LIKE ?';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("training_records tr", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT tr.*, t.name as teacher_name, t.phone, d.dept_name, 
                           tr2.training_name, tr2.start_time
                    FROM training_records tr 
                    LEFT JOIN teachers t ON tr.teacher_id = t.id 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    LEFT JOIN trainings tr2 ON tr.training_id = tr2.id 
                    WHERE {$where} 
                    ORDER BY tr.apply_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'audit':
            // 审核报名
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $status = (int)Request::post('status', 0); // 1-通过, 2-驳回
                $auditRemark = Request::post('audit_remark', '');
                
                if (!$id || !in_array($status, [1, 2])) {
                    Response::error('参数错误');
                }
                
                $db->update('training_records', [
                    'audit_status' => $status,
                    'audit_remark' => $auditRemark,
                    'audit_time' => date('Y-m-d H:i:s')
                ], 'id = ?', [$id]);
                
                $log->operation($user['id'], $user['name'], 'audit', 'training_records', "审核报名ID: {$id}, 状态: {$status}");
                
                Response::success([], '审核成功');
            }
            break;
            
        case 'batch_audit':
            // 批量审核
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $ids = Request::post('ids', []);
                $status = (int)Request::post('status', 1);
                
                if (empty($ids)) {
                    Response::error('请选择要审核的记录');
                }
                
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $db->update('training_records', [
                    'audit_status' => $status,
                    'audit_time' => date('Y-m-d H:i:s')
                ], "id IN ({$placeholders})", $ids);
                
                Response::success([], '批量审核成功');
            }
            break;
            
        case 'update_attend':
            // 更新参训状态
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $attendStatus = (int)Request::post('attend_status', 0);
                $score = Request::post('score');
                
                $data = ['attend_status' => $attendStatus];
                if ($score !== null) {
                    $data['score'] = (int)$score;
                }
                
                $db->update('training_records', $data, 'id = ?', [$id]);
                
                Response::success([], '更新成功');
            }
            break;
            
        default:
            Response::notFound();
    }
}
