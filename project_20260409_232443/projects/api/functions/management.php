<?php
/**
 * 岗位管理API
 */

function api_jobs($action) {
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
            
            if (!empty($_GET['major_id'])) {
                $where .= ' AND j.major_id = ?';
                $queryParams[] = (int)$_GET['major_id'];
            }
            
            if (!empty($_GET['keyword'])) {
                $where .= ' AND (j.job_name LIKE ? OR j.job_code LIKE ?)';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
                $queryParams[] = '%' . $_GET['keyword'] . '%';
            }
            
            $total = $db->count("jobs j", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT j.*, m.major_name, d.dept_name,
                    (SELECT COUNT(*) FROM job_abilities ja WHERE ja.job_id = j.id) as ability_count
                    FROM jobs j 
                    LEFT JOIN majors m ON j.major_id = m.id 
                    LEFT JOIN departments d ON m.dept_id = d.id 
                    WHERE {$where} 
                    ORDER BY j.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'show':
            $id = (int)Request::get('id', 0);
            $data = $db->selectOne("SELECT j.*, m.major_name FROM jobs j LEFT JOIN majors m ON j.major_id = m.id WHERE j.id = ?", [$id]);
            
            if (!$data) {
                Response::notFound('岗位不存在');
            }
            
            // 获取岗位能力
            $data['abilities'] = $db->select("SELECT * FROM job_abilities WHERE job_id = ?", [$id]);
            
            Response::success($data);
            break;
            
        case 'add':
        case 'create':
            if (!in_array($user['role_id'], [1, 2, 4])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $jobName = Request::post('job_name', '');
                $jobCode = Request::post('job_code', '');
                $jobType = Request::post('job_type', '');
                $responsibility = Request::post('responsibility', '');
                $salaryRange = Request::post('salary_range', '');
                $majorId = Request::post('major_id', 0);
                
                if (empty($jobName) || empty($jobCode) || !$majorId) {
                    Response::error('请填写必填信息');
                }
                
                if ($db->count('jobs', 'job_code = ?', [$jobCode]) > 0) {
                    Response::error('岗位编码已存在');
                }
                
                $id = $db->insert('jobs', [
                    'job_code' => $jobCode,
                    'job_name' => $jobName,
                    'job_type' => $jobType,
                    'responsibility' => $responsibility,
                    'salary_range' => $salaryRange,
                    'major_id' => $majorId
                ]);
                
                $log->operation($user['id'], $user['name'], 'add', 'jobs', "添加岗位: {$jobName}");
                
                Response::success(['id' => $id], '岗位添加成功');
            }
            break;
            
        case 'update':
            if (!in_array($user['role_id'], [1, 2, 4])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $data = [];
                $postData = Request::allPost();
                
                $allowedFields = ['job_name', 'job_type', 'responsibility', 'salary_range'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('jobs', $data, 'id = ?', [$id]);
                Response::success([], '更新成功');
            }
            break;
            
        case 'delete':
            if (!in_array($user['role_id'], [1, 2, 4])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $db->delete('jobs', 'id = ?', [$id]);
                Response::success([], '删除成功');
            }
            break;
            
        case 'options':
            $majorId = Request::get('major_id', 0);
            $params = [];
            $where = '1=1';
            
            if ($majorId) {
                $where .= ' AND major_id = ?';
                $params[] = $majorId;
            }
            
            $sql = "SELECT id, job_name as name, job_code FROM jobs WHERE {$where} ORDER BY job_code";
            $list = $db->select($sql, $params);
            Response::success($list);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 能力管理API
 */
function api_abilities($action) {
    $auth = new Auth();
    $db = Database::getInstance();
    $log = new Log();
    
    $user = $auth->getCurrentUser();
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    switch ($action) {
        case 'index':
            $jobId = (int)Request::get('job_id', 0);
            if (!$jobId) {
                Response::error('请选择岗位');
            }
            
            $sql = "SELECT ja.*, j.job_name 
                    FROM job_abilities ja 
                    LEFT JOIN jobs j ON ja.job_id = j.id 
                    WHERE ja.job_id = ? 
                    ORDER BY ja.ability_level, ja.ability_name";
            $list = $db->select($sql, [$jobId]);
            
            Response::success($list);
            break;
            
        case 'add':
        case 'create':
            if (!in_array($user['role_id'], [1, 2, 4])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $jobId = Request::post('job_id', 0);
                $abilityName = Request::post('ability_name', '');
                $abilityLevel = Request::post('ability_level', '');
                $abilityDesc = Request::post('ability_desc', '');
                
                if (!$jobId || empty($abilityName)) {
                    Response::error('请填写必填信息');
                }
                
                $id = $db->insert('job_abilities', [
                    'job_id' => $jobId,
                    'ability_name' => $abilityName,
                    'ability_level' => $abilityLevel,
                    'ability_desc' => $abilityDesc
                ]);
                
                Response::success(['id' => $id], '能力添加成功');
            }
            break;
            
        case 'update':
            if (!in_array($user['role_id'], [1, 2, 4])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $data = [];
                $postData = Request::allPost();
                
                $allowedFields = ['ability_name', 'ability_level', 'ability_desc'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('job_abilities', $data, 'id = ?', [$id]);
                Response::success([], '更新成功');
            }
            break;
            
        case 'delete':
            if (!in_array($user['role_id'], [1, 2, 4])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $db->delete('job_abilities', 'id = ?', [$id]);
                Response::success([], '删除成功');
            }
            break;
            
        case 'all':
            // 获取所有能力（用于题库关联）
            $sql = "SELECT ja.id, ja.ability_name, ja.ability_level, j.job_name 
                    FROM job_abilities ja 
                    LEFT JOIN jobs j ON ja.job_id = j.id 
                    ORDER BY j.job_name, ja.ability_level";
            $list = $db->select($sql);
            Response::success($list);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 题库管理API
 */
function api_questions($action) {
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
            
            if (!empty($_GET['course_id'])) {
                $where .= ' AND q.kp_id IN (SELECT id FROM knowledge_points WHERE course_id = ?)';
                $queryParams[] = (int)$_GET['course_id'];
            }
            
            if (!empty($_GET['kp_id'])) {
                $where .= ' AND q.kp_id = ?';
                $queryParams[] = (int)$_GET['kp_id'];
            }
            
            if (!empty($_GET['question_type'])) {
                $where .= ' AND q.question_type = ?';
                $queryParams[] = $_GET['question_type'];
            }
            
            if (!empty($_GET['difficulty'])) {
                $where .= ' AND q.difficulty = ?';
                $queryParams[] = (int)$_GET['difficulty'];
            }
            
            if (!empty($_GET['status'])) {
                $where .= ' AND q.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            $total = $db->count("question_bank q", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT q.*, kp.kp_name, kp.kp_code, c.course_name, ja.ability_name 
                    FROM question_bank q 
                    LEFT JOIN knowledge_points kp ON q.kp_id = kp.id 
                    LEFT JOIN courses c ON kp.course_id = c.id 
                    LEFT JOIN job_abilities ja ON q.ability_id = ja.id 
                    WHERE {$where} 
                    ORDER BY q.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            // 类型映射
            $typeMap = ['单选' => '单选题', '多选' => '多选题', '判断' => '判断题', '简答' => '简答题'];
            $diffMap = [1 => '易', 2 => '中', 3 => '难'];
            
            foreach ($list as &$item) {
                $item['type_text'] = $typeMap[$item['question_type']] ?? $item['question_type'];
                $item['difficulty_text'] = $diffMap[$item['difficulty']] ?? '未知';
                if ($item['options']) {
                    $item['options_array'] = json_decode($item['options'], true);
                }
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'add':
        case 'create':
            if (!in_array($user['role_id'], [1, 2, 4, 5])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $question = Request::post('question', '');
                $questionType = Request::post('question_type', '');
                $options = Request::post('options', '');
                $answer = Request::post('answer', '');
                $score = (int)Request::post('score', 5);
                $difficulty = (int)Request::post('difficulty', 1);
                $kpId = Request::post('kp_id', 0);
                $abilityId = Request::post('ability_id', 0);
                $abilityWeight = Request::post('ability_weight', 0);
                
                if (empty($question) || empty($questionType)) {
                    Response::error('请填写必填信息');
                }
                
                $id = $db->insert('question_bank', [
                    'question' => $question,
                    'question_type' => $questionType,
                    'options' => $options ? json_encode($options, JSON_UNESCAPED_UNICODE) : null,
                    'answer' => $answer,
                    'score' => $score,
                    'difficulty' => $difficulty,
                    'kp_id' => $kpId ?: null,
                    'ability_id' => $abilityId ?: null,
                    'ability_weight' => $abilityWeight ?: null,
                    'status' => 1
                ]);
                
                $log->operation($user['id'], $user['name'], 'add', 'questions', "添加题目ID: {$id}");
                
                Response::success(['id' => $id], '题目添加成功');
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
                
                $allowedFields = ['question', 'question_type', 'options', 'answer', 'score', 'difficulty', 'kp_id', 'ability_id', 'ability_weight'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        if ($field === 'options') {
                            $data[$field] = json_encode($postData[$field], JSON_UNESCAPED_UNICODE);
                        } else {
                            $data[$field] = $postData[$field];
                        }
                    }
                }
                
                if (isset($postData['status']) && in_array($user['role_id'], [1, 2])) {
                    $data['status'] = (int)$postData['status'];
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('question_bank', $data, 'id = ?', [$id]);
                Response::success([], '更新成功');
            }
            break;
            
        case 'delete':
            if (!in_array($user['role_id'], [1, 2, 4, 5])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $db->delete('question_bank', 'id = ?', [$id]);
                Response::success([], '删除成功');
            }
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 试卷管理API
 */
function api_papers($action) {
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
            
            if (!empty($_GET['course_id'])) {
                $where .= ' AND ep.course_id = ?';
                $queryParams[] = (int)$_GET['course_id'];
            }
            
            if (!empty($_GET['status'])) {
                $where .= ' AND ep.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            $total = $db->count("exam_papers ep", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT ep.*, c.course_name, t.name as creator_name 
                    FROM exam_papers ep 
                    LEFT JOIN courses c ON ep.course_id = c.id 
                    LEFT JOIN teachers t ON ep.creator_id = t.id 
                    WHERE {$where} 
                    ORDER BY ep.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            foreach ($list as &$item) {
                $item['question_count'] = $db->count('paper_question_map', 'paper_id = ?', [$item['id']]);
            }
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'show':
            $id = (int)Request::get('id', 0);
            $data = $db->selectOne("SELECT ep.*, c.course_name, t.name as creator_name 
                                   FROM exam_papers ep 
                                   LEFT JOIN courses c ON ep.course_id = c.id 
                                   LEFT JOIN teachers t ON ep.creator_id = t.id 
                                   WHERE ep.id = ?", [$id]);
            
            if (!$data) {
                Response::notFound('试卷不存在');
            }
            
            // 获取试卷题目
            $sql = "SELECT pqm.*, q.question, q.question_type, q.options, q.answer, q.difficulty,
                           kp.kp_name, ja.ability_name
                    FROM paper_question_map pqm 
                    LEFT JOIN question_bank q ON pqm.question_id = q.id 
                    LEFT JOIN knowledge_points kp ON q.kp_id = kp.id 
                    LEFT JOIN job_abilities ja ON q.ability_id = ja.id 
                    WHERE pqm.paper_id = ? 
                    ORDER BY pqm.sort_order, pqm.id";
            $data['questions'] = $db->select($sql, [$id]);
            
            Response::success($data);
            break;
            
        case 'create':
            // 组卷
            if (!in_array($user['role_id'], [1, 2, 4, 5, 6])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $paperName = Request::post('paper_name', '');
                $courseId = (int)Request::post('course_id', 0);
                $totalScore = (int)Request::post('total_score', 100);
                $duration = (int)Request::post('duration', 90);
                $questionIds = Request::post('question_ids', []);
                $questionScores = Request::post('question_scores', []);
                
                if (empty($paperName) || !$courseId || empty($questionIds)) {
                    Response::error('请填写必填信息');
                }
                
                $paperCode = generateCode('EP');
                
                $db->beginTransaction();
                try {
                    $paperId = $db->insert('exam_papers', [
                        'paper_name' => $paperName,
                        'paper_code' => $paperCode,
                        'course_id' => $courseId,
                        'total_score' => $totalScore,
                        'duration' => $duration,
                        'creator_id' => $user['id'],
                        'status' => 1
                    ]);
                    
                    // 添加题目关联
                    foreach ($questionIds as $index => $qId) {
                        $score = isset($questionScores[$index]) ? (int)$questionScores[$index] : 5;
                        $db->insert('paper_question_map', [
                            'paper_id' => $paperId,
                            'question_id' => (int)$qId,
                            'question_score' => $score,
                            'sort_order' => $index
                        ]);
                    }
                    
                    $db->commit();
                    
                    $log->operation($user['id'], $user['name'], 'create', 'papers', "创建试卷: {$paperName}");
                    
                    Response::success(['id' => $paperId, 'paper_code' => $paperCode], '试卷创建成功');
                } catch (Exception $e) {
                    $db->rollBack();
                    Response::error('创建失败');
                }
            }
            break;
            
        case 'preview':
            // 试卷预览
            $id = (int)Request::get('id', 0);
            
            $data = $db->selectOne("SELECT * FROM exam_papers WHERE id = ?", [$id]);
            if (!$data) {
                Response::notFound('试卷不存在');
            }
            
            // 按题型分组
            $sql = "SELECT q.*, pqm.question_score, kp.kp_name 
                    FROM paper_question_map pqm 
                    LEFT JOIN question_bank q ON pqm.question_id = q.id 
                    LEFT JOIN knowledge_points kp ON q.kp_id = kp.id 
                    WHERE pqm.paper_id = ? 
                    ORDER BY FIELD(q.question_type, '单选', '多选', '判断', '简答'), pqm.sort_order";
            $questions = $db->select($sql, [$id]);
            
            $grouped = [];
            foreach ($questions as $q) {
                $type = $q['question_type'];
                if (!isset($grouped[$type])) {
                    $grouped[$type] = [];
                }
                $q['options_array'] = $q['options'] ? json_decode($q['options'], true) : [];
                $grouped[$type][] = $q;
            }
            
            Response::success([
                'paper' => $data,
                'questions' => $grouped
            ]);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 人才缺口API
 */
function api_talent_gaps($action) {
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
            
            if (!empty($_GET['major_id'])) {
                $where .= ' AND tg.major_id = ?';
                $queryParams[] = (int)$_GET['major_id'];
            }
            
            if (!empty($_GET['status'])) {
                $where .= ' AND tg.status = ?';
                $queryParams[] = (int)$_GET['status'];
            }
            
            $total = $db->count("talent_gaps tg", $where, $queryParams);
            $offset = ($params['page'] - 1) * $params['page_size'];
            
            $sql = "SELECT tg.*, m.major_name, d.dept_name 
                    FROM talent_gaps tg 
                    LEFT JOIN majors m ON tg.major_id = m.id 
                    LEFT JOIN departments d ON m.dept_id = d.id 
                    WHERE {$where} 
                    ORDER BY tg.create_time DESC 
                    LIMIT {$offset}, {$params['page_size']}";
            $list = $db->select($sql, $queryParams);
            
            Response::paginate($list, $total, $params['page'], $params['page_size']);
            break;
            
        case 'add':
        case 'create':
            if (!in_array($user['role_id'], [1, 2, 3])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $majorId = (int)Request::post('major_id', 0);
                $jobName = Request::post('job_name', '');
                $jobCount = (int)Request::post('job_count', 1);
                $demandTime = Request::post('demand_time', '');
                $requirements = Request::post('requirements', '');
                
                if (!$majorId || empty($jobName)) {
                    Response::error('请填写必填信息');
                }
                
                $id = $db->insert('talent_gaps', [
                    'major_id' => $majorId,
                    'job_name' => $jobName,
                    'job_count' => $jobCount,
                    'demand_time' => $demandTime ?: null,
                    'requirements' => $requirements,
                    'status' => 1
                ]);
                
                Response::success(['id' => $id], '发布成功');
            }
            break;
            
        case 'update':
            if (!in_array($user['role_id'], [1, 2, 3])) {
                Response::forbidden('没有权限');
            }
            
            if (Request::isPost()) {
                $id = (int)Request::post('id', 0);
                $data = [];
                $postData = Request::allPost();
                
                $allowedFields = ['job_name', 'job_count', 'demand_time', 'requirements'];
                foreach ($allowedFields as $field) {
                    if (isset($postData[$field])) {
                        $data[$field] = $postData[$field];
                    }
                }
                
                if (isset($postData['status']) && in_array($user['role_id'], [1, 2, 3])) {
                    $data['status'] = (int)$postData['status'];
                }
                
                if (empty($data)) {
                    Response::error('没有要更新的数据');
                }
                
                $db->update('talent_gaps', $data, 'id = ?', [$id]);
                Response::success([], '更新成功');
            }
            break;
            
        case 'public':
            // 公示的人才缺口
            $sql = "SELECT tg.*, m.major_name, d.dept_name 
                    FROM talent_gaps tg 
                    LEFT JOIN majors m ON tg.major_id = m.id 
                    LEFT JOIN departments d ON m.dept_id = d.id 
                    WHERE tg.status = 1 
                    ORDER BY tg.demand_time ASC";
            $list = $db->select($sql);
            Response::success($list);
            break;
            
        default:
            Response::notFound();
    }
}

/**
 * 仪表盘API
 */
function api_dashboard($action) {
    $auth = new Auth();
    $db = Database::getInstance();
    
    $user = $auth->getCurrentUser();
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    $stats = [];
    
    // 根据角色返回不同统计数据
    switch ($user['role_id']) {
        case 1: // 学校管理员
        case 2: // 教师工作部管理员
            $stats = [
                'dept_count' => $db->count('departments', 'status = 1'),
                'teacher_count' => $db->count('teachers', 'status = 1'),
                'major_count' => $db->count('majors', 'status = 1'),
                'course_count' => $db->count('courses', 'status = 1'),
                'pending_trainings' => $db->count('training_records', 'audit_status = 0'),
                'pending_certs' => $db->count('certificates', 'audit_status = 0'),
                'pending_double_teacher' => $db->count('double_teacher_cert', 'audit_status = 0'),
                'active_trainings' => $db->count('trainings', 'status = 1'),
                'double_teacher_count' => $db->count('double_teacher_cert', 'audit_status = 1'),
                'transformation_pending' => $db->count('teacher_transformation', 'dept_audit = 0 OR work_dept_audit = 0')
            ];
            break;
            
        case 3: // 系部管理员
            $deptId = $user['department_id'];
            $stats = [
                'teacher_count' => $db->count('teachers', 'status = 1 AND department_id = ?', [$deptId]),
                'major_count' => $db->count('majors', 'status = 1 AND dept_id = ?', [$deptId]),
                'course_count' => $db->count('courses c', 'c.status = 1 AND c.major_id IN (SELECT id FROM majors WHERE dept_id = ?)', [$deptId]),
                'pending_majors' => $db->count('majors', 'status = 0 AND dept_id = ?', [$deptId]),
                'transformation_pending' => $db->count('teacher_transformation tt', 'tt.dept_audit = 0 AND tt.teacher_id IN (SELECT id FROM teachers WHERE department_id = ?)', [$deptId]),
                'talent_gaps' => $db->count('talent_gaps tg', 'tg.status = 1 AND tg.major_id IN (SELECT id FROM majors WHERE dept_id = ?)', [$deptId])
            ];
            break;
            
        case 4: // 专业管理员
            $leaderId = $user['id'];
            $stats = [
                'major_count' => $db->count('majors', 'leader_id = ?', [$leaderId]),
                'course_count' => $db->count('courses c', 'c.major_id IN (SELECT id FROM majors WHERE leader_id = ?)', [$leaderId]),
                'knowledge_point_count' => $db->count('knowledge_points kp', 'kp.course_id IN (SELECT id FROM courses WHERE major_id IN (SELECT id FROM majors WHERE leader_id = ?))', [$leaderId]),
                'job_count' => $db->count('jobs j', 'j.major_id IN (SELECT id FROM majors WHERE leader_id = ?)', [$leaderId]),
                'question_count' => $db->count('question_bank q', 'q.kp_id IN (SELECT id FROM knowledge_points WHERE course_id IN (SELECT id FROM courses WHERE major_id IN (SELECT id FROM majors WHERE leader_id = ?)))', [$leaderId])
            ];
            break;
            
        case 5: // 课程负责人
        case 6: // 普通教师
            $teacherId = $user['id'];
            $stats = [
                'my_certificates' => $db->count('certificates', 'teacher_id = ?', [$teacherId]),
                'my_certificates_passed' => $db->count('certificates', 'teacher_id = ? AND audit_status = 1', [$teacherId]),
                'my_trainings' => $db->count('training_records', 'teacher_id = ? AND audit_status = 1', [$teacherId]),
                'my_papers' => $db->count('exam_papers', 'creator_id = ?', [$teacherId]),
                'is_double_teacher' => $db->count('double_teacher_cert', 'teacher_id = ? AND audit_status = 1', [$teacherId]) > 0,
                'my_transformation' => $db->selectOne("SELECT * FROM teacher_transformation WHERE teacher_id = ? ORDER BY create_time DESC LIMIT 1", [$teacherId])
            ];
            break;
    }
    
    Response::success($stats);
}

/**
 * 统计分析API
 */
function api_statistics($action) {
    $auth = new Auth();
    $db = Database::getInstance();
    
    $user = $auth->getCurrentUser();
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    if (!in_array($user['role_id'], [1, 2])) {
        Response::forbidden('没有权限');
    }
    
    switch ($action) {
        case 'overview':
            // 总览统计
            $data = [
                'teachers_by_dept' => [],
                'majors_by_dept' => [],
                'trainings_by_month' => [],
                'certificates_by_type' => []
            ];
            
            // 各系部教师数量
            $sql = "SELECT d.dept_name, COUNT(t.id) as cnt 
                    FROM departments d 
                    LEFT JOIN teachers t ON d.id = t.department_id AND t.status = 1 
                    GROUP BY d.id, d.dept_name 
                    ORDER BY cnt DESC";
            $data['teachers_by_dept'] = $db->select($sql);
            
            // 各系部专业数量
            $sql = "SELECT d.dept_name, COUNT(m.id) as cnt 
                    FROM departments d 
                    LEFT JOIN majors m ON d.id = m.dept_id AND m.status = 1 
                    GROUP BY d.id, d.dept_name 
                    ORDER BY cnt DESC";
            $data['majors_by_dept'] = $db->select($sql);
            
            // 月度培训数量
            $sql = "SELECT DATE_FORMAT(start_time, '%Y-%m') as month, COUNT(*) as cnt 
                    FROM trainings 
                    WHERE create_time >= DATE_SUB(NOW(), INTERVAL 12 MONTH) 
                    GROUP BY month 
                    ORDER BY month";
            $data['trainings_by_month'] = $db->select($sql);
            
            Response::success($data);
            break;
            
        default:
            Response::notFound();
    }
}
