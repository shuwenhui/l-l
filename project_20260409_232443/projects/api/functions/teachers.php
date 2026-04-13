<?php
/**
 * 教师管理API
 */

function api_teachers($action) {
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
            // 获取教师列表
            $params = Request::pageParams();
            $where = '1=1';
            $queryParams = [];
            
            // 权限控制
            if ($user['role_id'] == 3) { // 系部管理员
                $where .= ' AND t.department_id = ?';
                $queryParams[] = $user['department_id'];
            }
            
            if (!empty($_GET['department_id'])) {
                $where .= ' AND t.department_id = ?';
                $queryParams[] = (int)$_GET['department_id'];
            }
            
            if (!empty($_GET['role_id'])) {
                $where .= ' AND t.role_id = ?';
                $queryParams[] = (int)$_GET['role_id'];
            }
            
            if (!empty($_GET['status'])) {
                $where .= ' AND t.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND (t.name LIKE ? OR t.id_card LIKE ?)';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("teachers t", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT t.*, d.dept_name, r.role_name,
                    (SELECT COUNT(*) FROM certificates c WHERE c.teacher_id = t.id AND c.audit_status = 1) as cert_count,
                    (SELECT COUNT(*) FROM double_teacher_cert dt WHERE dt.teacher_id = t.id AND dt.audit_status = 1) as double_teacher_count
                    FROM teachers t 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    LEFT JOIN roles r ON t.role_id = r.id 
                    WHERE {$where} 
                    ORDER BY t.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            // 脱敏身份证号
            foreach ($list as &$item) {
                $item['id_card_masked'] = maskIdCard($item['id_card']);
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'show':
            // 获取教师详情
            $id = (int)Request::get('id', 0);
            
            // 只能查看自己的信息或其他用户（需要权限）
            if ($id != $user['id'] && $user['role_id'] > 2) {
                Response::forbidden('没有权限查看该用户信息');
            }
            
            $sql = "SELECT t.*, d.dept_name, r.role_name 
                    FROM teachers t 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    LEFT JOIN roles r ON t.role_id = r.id 
                    WHERE t.id = ?";
            $data = $db->selectOne($sql, [$id]);
            
            if (!$data) {
                Response::notFound('教师不存在');
            }
            
            $data['id_card_masked'] = maskIdCard($data['id_card']);
            unset($data['id_card'], $data['password_hash']);
            
            Response::success($data);
            break;
            
        case 'profile':
            // 获取当前用户个人信息
            $sql = "SELECT t.id, t.id_card, t.name, t.phone, t.email, t.title, t.teaching_age, 
                           t.department_id, d.dept_name, r.role_name,
                           (SELECT COUNT(*) FROM certificates c WHERE c.teacher_id = t.id) as cert_total,
                           (SELECT COUNT(*) FROM certificates c WHERE c.teacher_id = t.id AND c.audit_status = 1) as cert_passed,
                           (SELECT COUNT(*) FROM training_records tr WHERE tr.teacher_id = t.id AND tr.audit_status = 1) as training_total,
                           (SELECT COUNT(*) FROM double_teacher_cert dt WHERE dt.teacher_id = t.id AND dt.audit_status = 1) as is_double_teacher
                    FROM teachers t 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    LEFT JOIN roles r ON t.role_id = r.id 
                    WHERE t.id = ?";
            $data = $db->selectOne($sql, [$user['id']]);
            
            if (!$data) {
                Response::notFound('用户不存在');
            }
            
            $data['id_card_masked'] = maskIdCard($data['id_card']);
            
            Response::success($data);
            break;
            
        case 'update_profile':
            // 更新个人信息
            if (Request::isPost()) {
                $data = [];
                $postData = Request::allPost();
                
                // 可修改字段
                $allowedFields = ['phone', 'email', 'title', 'teaching_age'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('teachers', $data, 'id = ?', [$user['id']]);
                $log->operation($user['id'], $user['name'], 'update', 'profile', '更新个人信息');
                
                Response::success([], '更新成功');
            }
            break;
            
        case 'add':
        case 'create':
            // 只有教师工作部管理员可以添加教师
            if ($user['role_id'] != 2) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $idCard = Request::post('id_card', '');
                $name = Request::post('name', '');
                $phone = Request::post('phone', '');
                $email = Request::post('email', '');
                $title = Request::post('title', '');
                $teachingAge = Request::post('teaching_age', 0);
                $departmentId = Request::post('department_id', 0);
                $roleId = Request::post('role_id', 6); // 默认普通教师
                
                if (empty($idCard) || empty($name) || !$departmentId) {
                    Response::error('请填写必填信息');
                }
                
                // 检查身份证唯一性
                if ($db->count('teachers', 'id_card = ?', [$idCard]) > 0) {
                    Response::error('该身份证号已存在');
                }
                
                $id = $db->insert('teachers', [
                    'id_card' => $idCard,
                    'name' => $name,
                    'phone' => $phone ?: null,
                    'email' => $email ?: null,
                    'title' => $title ?: null,
                    'teaching_age' => $teachingAge ?: 0,
                    'department_id' => $departmentId,
                    'role_id' => $roleId,
                    'password_hash' => md5('123456'), // 默认密码123456
                    'status' => 1
                ]);
                
                $log->operation($user['id'], $user['name'], 'add', 'teachers', "添加教师: {$name}");
                
                Response::success(['id' => $id], '添加成功');
            }
            break;
            
        case 'update':
            // 更新教师信息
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
                
                // 允许更新的字段
                $allowedFields = ['phone', 'email', 'title', 'teaching_age', 'department_id', 'role_id', 'status'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (isset($postData['reset_password']) && $postData['reset_password'] == 1) {
                    $data['password_hash'] = md5('123456');
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('teachers', $data, 'id = ?', [$id]);
                $log->operation($user['id'], $user['name'], 'update', 'teachers', "更新教师ID: {$id}");
                
                Response::success([], '更新成功');
            }
            break;
            
        case 'options':
            // 获取教师下拉选项
            $deptId = Request::get('department_id', 0);
            $where = 'status = 1';
            $params = [];
            
            if ($deptId) {
                $where .= ' AND department_id = ?';
                $params[] = $deptId;
            }
            
            $sql = "SELECT id, name, department_id FROM teachers WHERE {$where} ORDER BY name";
            $list = $db->select($sql, $params);
            Response::success($list);
            break;
            
        case 'export':
            // 导出教师列表
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            $sql = "SELECT t.id_card, t.name, d.dept_name, r.role_name, t.phone, t.email, t.title, t.teaching_age,
                           CASE t.status WHEN 1 THEN '启用' ELSE '禁用' END as status
                    FROM teachers t 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    LEFT JOIN roles r ON t.role_id = r.id 
                    ORDER BY t.create_time DESC";
            $list = $db->select($sql);
            
            // 输出为CSV
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=teachers_' . date('Ymd') . '.csv');
            
            // BOM
            echo "\xEF\xBB\xBF";
            
            // 表头
            echo "身份证号,姓名,系部,角色,手机,邮箱,职称,教龄,状态\n";
            
            foreach ($list as $row) {
                echo "{$row['id_card']},{$row['name']},{$row['dept_name']},{$row['role_name']},{$row['phone']},{$row['email']},{$row['title']},{$row['teaching_age']},{$row['status']}\n";
            }
            exit;
            
        default:
            Response::notFound();
    }
}
