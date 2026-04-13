<?php
/**
 * 系部管理API
 */

function api_departments($action) {
    $auth = new Auth();
    $db = Database::getInstance();
    $log = new Log();
    
    // 检查登录
    $user = $auth->getCurrentUser();
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    switch ($action) {
        case 'index':
            // 获取系部列表
            $params = Request::pageParams();
            $where = '1=1';
            $queryParams = [];
            
            // 根据角色过滤
            if ($user['role_id'] == 3) { // 系部管理员只能看自己系部
                $where .= ' AND d.id = ?';
                $queryParams[] = $user['department_id'];
            }
            
            if (!empty($_GET['status'])) {
                $where .= ' AND d.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND (d.dept_name LIKE ? OR d.dept_code LIKE ?)';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("departments d", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT d.*, t.name as leader_name 
                    FROM departments d 
                    LEFT JOIN teachers t ON d.leader_id = t.id 
                    WHERE {$where} 
                    ORDER BY d.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'show':
            // 获取单个系部详情
            $id = (int)Request::get('id', 0);
            if (!$id) {
                Response::error('参数错误');
            }
            
            $sql = "SELECT d.*, t.name as leader_name, t.phone as leader_phone, t.email as leader_email
                    FROM departments d 
                    LEFT JOIN teachers t ON d.leader_id = t.id 
                    WHERE d.id = ?";
            $data = $db->selectOne($sql, [$id]);
            
            if (!$data) {
                Response::notFound('系部不存在');
            }
            
            Response::success($data);
            break;
            
        case 'add':
        case 'create':
            // 检查权限 - 只有学校管理员可以添加系部
            if ($user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $deptName = Request::post('dept_name', '');
                $deptCode = Request::post('dept_code', '');
                $deptDesc = Request::post('dept_desc', '');
                $leaderId = Request::post('leader_id', 0);
                
                if (empty($deptName) || empty($deptCode)) {
                    Response::error('请填写必填信息');
                }
                
                // 检查编码唯一性
                if ($db->count('departments', 'dept_code = ?', [$deptCode]) > 0) {
                    Response::error('系部编码已存在');
                }
                
                $id = $db->insert('departments', [
                    'dept_code' => $deptCode,
                    'dept_name' => $deptName,
                    'dept_desc' => $deptDesc,
                    'leader_id' => $leaderId ?: null,
                    'status' => 1
                ]);
                
                // 记录日志
                $log->operation($user['id'], $user['name'], 'add', 'departments', "添加系部: {$deptName}");
                
                Response::success(['id' => $id], '系部添加成功');
            }
            break;
            
        case 'edit':
        case 'update':
            // 检查权限
            if ($user['role_id'] != 1 && $user['role_id'] != 3) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost() || Request::isGet()) {
                $id = (int)(Request::post('id') ?? Request::get('id', 0));
                if (!$id) {
                    Response::error('参数错误');
                }
                
                $data = [];
                $postData = Request::allPost();
                
                if (!empty($postData['dept_name'])) $data['dept_name'] = $postData['dept_name'];
                if (!empty($postData['dept_desc'])) $data['dept_desc'] = $postData['dept_desc'];
                if (!empty($postData['leader_id'])) $data['leader_id'] = (int)$postData['leader_id'];
                if (isset($postData['status'])) $data['status'] = (int)$postData['status'];
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('departments', $data, 'id = ?', [$id]);
                
                // 记录日志
                $log->operation($user['id'], $user['name'], 'update', 'departments', "更新系部ID: {$id}");
                
                Response::success([], '更新成功');
            }
            break;
            
        case 'delete':
            Response::error('系部不能删除，只能禁用');
            break;
            
        case 'options':
            // 获取系部下拉选项
            $sql = "SELECT id, dept_name as name, dept_code FROM departments WHERE status = 1 ORDER BY dept_code";
            $list = $db->select($sql);
            Response::success($list);
            break;
            
        default:
            Response::notFound();
    }
}
