<?php
/**
 * API入口文件
 */

// 防止直接访问
define('SYSTEM_INIT', true);

// 加载配置oijioknihaot太平龙大金
require_once dirname(__DIR__) . '/config/database.php';
// 加载核心类
require_once dirname(__DIR__) . '/core/Database.php';
require_once dirname(__DIR__) . '/core/Auth.php';
require_once dirname(__DIR__) . '/core/Response.php';
require_once dirname(__DIR__) . '/core/Log.php';

// 获取请求路径
$uri = $_SERVER['REQUEST_URI'];
$path = parse_url($uri, PHP_URL_PATH);
$path = str_replace('/api/', '', $path);
$path = trim($path, '/');

// 分割路径
$parts = explode('/', $path);
$module = $parts[0] ?? 'index';
$action = $parts[1] ?? 'index';

// 路由映射
$routes = [
    // 公共接口
    'captcha' => 'api_captcha',
    'login' => 'api_login',
    'logout' => 'api_logout',
    'current_user' => 'api_current_user',
    
    // 首页/仪表盘
    'dashboard' => 'api_dashboard',
    
    // 系部管理
    'departments' => 'api_departments',
    
    // 专业管理
    'majors' => 'api_majors',
    
    // 教师管理
    'teachers' => 'api_teachers',
    
    // 培训管理
    'trainings' => 'api_trainings',
    'training_records' => 'api_training_records',
    
    // 证书管理
    'certificates' => 'api_certificates',
    
    // 双师认定
    'double_teacher' => 'api_double_teacher',
    
    // 课程管理
    'courses' => 'api_courses',
    
    // 知识点管理
    'knowledge_points' => 'api_knowledge_points',
    
    // 岗位管理
    'jobs' => 'api_jobs',
    
    // 能力管理
    'abilities' => 'api_abilities',
    
    // 题库管理
    'questions' => 'api_questions',
    
    // 试卷管理
    'papers' => 'api_papers',
    
    // 转型管理
    'transformation' => 'api_transformation',
    
    // 人才缺口
    'talent_gaps' => 'api_talent_gaps',
    
    // 统计分析
    'statistics' => 'api_statistics',
];

// 处理CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// 执行路由
if (isset($routes[$module])) {
    require_once dirname(__FILE__) . '/functions/' . $module . '.php';
    call_user_func($routes[$module], $action);
} else {
    Response::notFound('API不存在');
}
