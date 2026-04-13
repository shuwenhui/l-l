<?php
/**
 * 证书管理API
 */

function api_certificates($action) {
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
            
            // 普通教师只能看自己的
            if ($user['role_id'] == 6) {
                $where .= ' AND c.teacher_id = ?';
                $queryParams[] = $user['id'];
            } else {
                if (!empty($_GET['teacher_id'])) {
                    $where .= ' AND c.teacher_id = ?';
                    $queryParams[] = (int)$_GET['teacher_id'];
                }
            }
            
            if (!empty($_GET['audit_status'])) {
                $where .= ' AND c.audit_status = ?';
                $queryParams[] = (int)$_GET['audit_status'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND (c.cert_name LIKE ? OR t.name LIKE ?)';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            if (!empty($_GET['start_time'])) {
                $where .= ' AND c.issue_time >= ?';
                $queryParams[] = $_GET['start_time'];
            }
            
            if (!empty($_GET['end_time'])) {
                $where .= ' AND c.issue_time <= ?';
                $queryParams[] = $_GET['end_time'];
            }
            
            $total = $db->count("certificates c", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT c.*, t.name as teacher_name, d.dept_name 
                    FROM certificates c 
                    LEFT JOIN teachers t ON c.teacher_id = t.id 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    WHERE {$where} 
                    ORDER BY c.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            $auditMap = [0 => '待审核', 1 => '已通过', 2 => '已驳回'];
            foreach ($list as &$item) {
                $item['audit_text'] = $auditMap[$item['audit_status']] ?? '未知';
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'add':
        case 'create':
            // 教师上传证书
            if (Request::isPost()) {
                $certName = Request::post('cert_name', '');
                $issuer = Request::post('issuer', '');
                $issueTime = Request::post('issue_time', '');
                
                if (empty($certName)) {
                    Response::error('请填写证书名称');
                }
                
                // 处理文件上传
                $filePath = '';
                if (!empty($_FILES['cert_file']) && $_FILES['cert_file']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = dirname(__DIR__, 2) . '/uploads/certificates/';
                    $result = uploadFile($_FILES['cert_file'], $uploadDir, ['jpg', 'jpeg', 'png', 'pdf']);
                    if (!$result['success']) {
                        Response::error($result['message']);
                    }
                    $filePath = 'uploads/certificates/' . $result['filename'];
                }
                
                $id = $db->insert('certificates', [
                    'teacher_id' => $user['id'],
                    'cert_name' => $certName,
                    'issuer' => $issuer,
                    'issue_time' => $issueTime ?: null,
                    'file_path' => $filePath,
                    'audit_status' => 0
                ]);
                
                $log->operation($user['id'], $user['name'], '上传', 'certificates', "上传证书: {$certName}");
                
                Response::success(['id' => $id], '证书上传成功');
            }
            break;
            
        case 'audit':
            // 审核证书
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $status = (int)Request::post('status', 0);
                $remark = Request::post('remark', '');
                
                if (!$id || !in_array($status, [1, 2])) {
                    Response::error('参数错误');
                }
                
                $db->update('certificates', [
                    'audit_status' => $status,
                    'audit_remark' => $remark
                ], 'id = ?', [$id]);
                
                $log->operation($user['id'], $user['name'], 'audit', 'certificates', "审核证书ID: {$id}");
                
                Response::success([], '审核成功');
            }
            break;
            
        case 'delete':
            // 删除证书（只能删除待审核的）
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                
                $cert = $db->selectOne("SELECT * FROM certificates WHERE id = ?", [$id]);
                if (!$cert) {
                    Response::notFound('证书不存在');
                }
                
                if ($cert['teacher_id'] != $user['id'] && !in_array($user['role_id'], [1, 2])) {
                    Response::forbidden('没有权限');
                }
                
                if ($cert['audit_status'] == 1) {
                    Response::error('已审核通过的证书不能删除');
                }
                
                $db->delete('certificates', 'id = ?', [$id]);
                Response::success([], '删除成功');
            }
            break;
            
        case 'my_certificates':
            // 我的证书列表
            $sql = "SELECT * FROM certificates WHERE teacher_id = ? ORDER BY create_time DESC";
            $list = $db->select($sql, [$user['id']]);
            
            $auditMap = [0 => '待审核', 1 => '已通过', 2 => '已驳回'];
            foreach ($list as &$item) {
                $item['audit_text'] = $auditMap[$item['audit_status']] ?? '未知';
            }
            
            Response::success($list);
            break;
            
        case 'statistics':
            // 证书统计
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            $stats = [
                'total' => $db->count('certificates'),
                'pending' => $db->count('certificates', 'audit_status = 0'),
                'passed' => $db->count('certificates', 'audit_status = 1'),
                'rejected' => $db->count('certificates', 'audit_status = 2'),
                'by_dept' => [],
                'top_types' => []
            ];
            
            // 各系部统计
            $sql = "SELECT d.dept_name, COUNT(*) as cnt 
                    FROM certificates c 
                    LEFT JOIN teachers t ON c.teacher_id = t.id 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    WHERE c.audit_status = 1 
                    GROUP BY d.dept_name 
                    ORDER BY cnt DESC";
            $stats['by_dept'] = $db->select($sql);
            
            // 热门证书类型
            $sql = "SELECT cert_name, COUNT(*) as cnt 
                    FROM certificates 
                    WHERE audit_status = 1 
                    GROUP BY cert_name 
                    ORDER BY cnt DESC 
                    LIMIT 5";
            $stats['top_types'] = $db->select($sql);
            
            Response::success($stats);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 双师认定API
 */
function api_double_teacher($action) {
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
            
            if (!empty($_GET['audit_status'])) {
                $where .= ' AND dc.audit_status = ?';
                $queryParams[] = (int)$_GET['audit_status'];
            }
            
            $total = $db->count("double_teacher_cert dc", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT dc.*, t.name as teacher_name, t.phone, d.dept_name 
                    FROM double_teacher_cert dc 
                    LEFT JOIN teachers t ON dc.teacher_id = t.id 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    WHERE {$where} 
                    ORDER BY dc.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            $auditMap = [0 => '待审核', 1 => '已通过', 2 => '已驳回'];
            foreach ($list as &$item) {
                $item['audit_text'] = $auditMap[$item['audit_status']] ?? '未知';
                
                // 获取证书名称
                if ($item['cert_ids']) {
                    $certIds = explode(',', $item['cert_ids']);
                    $placeholders = implode(',', array_fill(0, count($certIds), '?'));
                    $certs = $db->select("SELECT cert_name FROM certificates WHERE id IN ({$placeholders})", $certIds);
                    $item['cert_names'] = implode(',', array_column($certs, 'cert_name'));
                }
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'apply':
            // 申请双师认定
            if (Request::isPost()) {
                $certIds = Request::post('cert_ids', []);
                $level = Request::post('level', '');
                
                if (empty($certIds)) {
                    Response::error('请选择认定依据证书');
                }
                
                // 检查证书是否都是审核通过的
                $placeholders = implode(',', array_fill(0, count($certIds), '?'));
                $certs = $db->select("SELECT id FROM certificates WHERE id IN ({$placeholders}) AND teacher_id = ? AND audit_status = 1", 
                    array_merge($certIds, [$user['id']]));
                
                if (count($certs) != count($certIds)) {
                    Response::error('部分证书不符合要求');
                }
                
                $id = $db->insert('double_teacher_cert', [
                    'teacher_id' => $user['id'],
                    'cert_ids' => implode(',', $certIds),
                    'level' => $level,
                    'audit_status' => 0
                ]);
                
                $log->operation($user['id'], $user['name'], '申请', 'double_teacher', "申请双师认定");
                
                Response::success(['id' => $id], '申请成功');
            }
            break;
            
        case 'audit':
            // 审核双师认定
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $status = (int)Request::post('status', 0);
                $remark = Request::post('remark', '');
                
                $data = [
                    'audit_status' => $status,
                    'audit_remark' => $remark
                ];
                
                if ($status == 1) {
                    $data['cert_time'] = date('Y-m-d');
                }
                
                $db->update('double_teacher_cert', $data, 'id = ?', [$id]);
                $log->operation($user['id'], $user['name'], 'audit', 'double_teacher', "审核双师认定ID: {$id}");
                
                Response::success([], '审核成功');
            }
            break;
            
        case 'my_status':
            // 我的双师认定状态
            $data = $db->selectOne("SELECT * FROM double_teacher_cert WHERE teacher_id = ? ORDER BY create_time DESC LIMIT 1", [$user['id']]);
            Response::success($data);
            break;
            
        case 'rules':
            // 获取双师认定规则
            $sql = "SELECT * FROM double_teacher_rules WHERE status = 1 ORDER BY id";
            $list = $db->select($sql);
            Response::success($list);
            break;
            
        case 'statistics':
            // 双师认定统计
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            $stats = [
                'total' => $db->count('double_teacher_cert', 'audit_status = 1'),
                'pending' => $db->count('double_teacher_cert', 'audit_status = 0'),
                'by_dept' => []
            ];
            
            $sql = "SELECT d.dept_name, COUNT(*) as cnt 
                    FROM double_teacher_cert dc 
                    LEFT JOIN teachers t ON dc.teacher_id = t.id 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    WHERE dc.audit_status = 1 
                    GROUP BY d.dept_name 
                    ORDER BY cnt DESC";
            $stats['by_dept'] = $db->select($sql);
            
            Response::success($stats);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 转型管理API
 */
function api_transformation($action) {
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
            
            if (!empty($_GET['dept_audit'])) {
                $where .= ' AND tt.dept_audit = ?';
                $queryParams[] = (int)$_GET['dept_audit'];
            }
            
            if (!empty($_GET['work_dept_audit'])) {
                $where .= ' AND tt.work_dept_audit = ?';
                $queryParams[] = (int)$_GET['work_dept_audit'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND t.name LIKE ?';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("teacher_transformation tt", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT tt.*, t.name as teacher_name, t.phone, d.dept_name, m.major_name as target_major_name
                    FROM teacher_transformation tt 
                    LEFT JOIN teachers t ON tt.teacher_id = t.id 
                    LEFT JOIN departments d ON t.department_id = d.id 
                    LEFT JOIN majors m ON tt.target_major_id = m.id 
                    WHERE {$where} 
                    ORDER BY tt.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'apply':
            // 提交转型申请
            if (Request::isPost()) {
                $majorId = Request::post('major_id', 0);
                $reason = Request::post('reason', '');
                $expectTime = Request::post('expect_time', '');
                $needTraining = (int)Request::post('need_training', 0);
                
                if (!$majorId) {
                    Response::error('请选择意向专业');
                }
                
                // 检查是否已有进行中的申请
                if ($db->count('teacher_transformation', 'teacher_id = ? AND status = 1', [$user['id']]) > 0) {
                    Response::error('您已有进行中的转型申请');
                }
                
                $id = $db->insert('teacher_transformation', [
                    'teacher_id' => $user['id'],
                    'target_major_id' => $majorId,
                    'reason' => $reason,
                    'expect_time' => $expectTime ?: null,
                    'need_training' => $needTraining,
                    'status' => 1
                ]);
                
                $log->operation($user['id'], $user['name'], '申请', 'transformation', "申请转型到专业ID: {$majorId}");
                
                Response::success(['id' => $id], '申请提交成功');
            }
            break;
            
        case 'dept_audit':
            // 系部审核
            if ($user['role_id'] != 3 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $status = (int)Request::post('status', 0);
                $remark = Request::post('remark', '');
                
                $db->update('teacher_transformation', [
                    'dept_audit' => $status,
                    'dept_remark' => $remark,
                    'dept_audit_time' => date('Y-m-d H:i:s'),
                    'dept_auditor_id' => $user['id']
                ], 'id = ?', [$id]);
                
                Response::success([], '审核成功');
            }
            break;
            
        case 'work_dept_audit':
            // 教师工作部审核
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $status = (int)Request::post('status', 0);
                $remark = Request::post('remark', '');
                
                $db->update('teacher_transformation', [
                    'work_dept_audit' => $status,
                    'work_dept_remark' => $remark,
                    'work_dept_audit_time' => date('Y-m-d H:i:s'),
                    'work_dept_auditor_id' => $user['id']
                ], 'id = ?', [$id]);
                
                Response::success([], '审核成功');
            }
            break;
            
        case 'my_applications':
            // 我的转型申请
            $sql = "SELECT tt.*, m.major_name, m.major_direction 
                    FROM teacher_transformation tt 
                    LEFT JOIN majors m ON tt.target_major_id = m.id 
                    WHERE tt.teacher_id = ? 
                    ORDER BY tt.create_time DESC";
            $list = $db->select($sql, [$user['id']]);
            
            Response::success($list);
            break;
            
        case 'statistics':
            // 转型统计
            if ($user['role_id'] != 2 && $user['role_id'] != 1) {
                Response::forbidden('没有权限');
            }
            
            $stats = [
                'total' => $db->count('teacher_transformation'),
                'pending' => $db->count('teacher_transformation', 'dept_audit = 0 OR work_dept_audit = 0'),
                'passed' => $db->count('teacher_transformation', 'dept_audit = 1 AND work_dept_audit = 1'),
                'by_major' => [],
                'top_majors' => []
            ];
            
            $sql = "SELECT m.major_name, COUNT(*) as cnt 
                    FROM teacher_transformation tt 
                    LEFT JOIN majors m ON tt.target_major_id = m.id 
                    WHERE tt.dept_audit = 1 AND tt.work_dept_audit = 1 
                    GROUP BY m.major_name 
                    ORDER BY cnt DESC 
                    LIMIT 5";
            $stats['top_majors'] = $db->select($sql);
            
            Response::success($stats);
            break;
            
        default:
            Response::notFound();
    }
}
