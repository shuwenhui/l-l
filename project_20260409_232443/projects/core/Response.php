<?php
/**
 * API响应处理类
 */

class Response {
    /**
     * 返回成功响应
     */
    public static function success($data = [], $message = '操作成功') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * 返回失败响应
     */
    public static function error($message = '操作失败', $code = 400, $data = []) {
        header('Content-Type: application/json');
        http_response_code($code);
        echo json_encode([
            'success' => false,
            'message' => $message,
            'code' => $code,
            'data' => $data,
            'timestamp' => time()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * 返回分页响应
     */
    public static function paginate($list, $total, $page, $pageSize, $message = '获取成功') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => [
                'list' => $list,
                'pagination' => [
                    'total' => (int)$total,
                    'page' => (int)$page,
                    'page_size' => (int)$pageSize,
                    'total_pages' => ceil($total / $pageSize)
                ]
            ],
            'timestamp' => time()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * 返回未授权响应
     */
    public static function unauthorized($message = '未授权访问') {
        self::error($message, 401);
    }
    
    /**
     * 返回禁止访问响应
     */
    public static function forbidden($message = '没有权限') {
        self::error($message, 403);
    }
    
    /**
     * 返回404响应
     */
    public static function notFound($message = '资源不存在') {
        self::error($message, 404);
    }
    
    /**
     * 返回服务器错误响应
     */
    public static function serverError($message = '服务器错误') {
        self::error($message, 500);
    }
}

/**
 * 请求处理类
 */
class Request {
    /**
     * 获取GET参数
     */
    public static function get($key, $default = null) {
        return $_GET[$key] ?? $default;
    }
    
    /**
     * 获取POST参数
     */
    public static function post($key, $default = null) {
        return $_POST[$key] ?? $default;
    }
    
    /**
     * 获取所有POST参数
     */
    public static function allPost() {
        return $_POST;
    }
    
    /**
     * 获取JSON参数
     */
    public static function json() {
        static $json = null;
        if ($json === null) {
            $input = file_get_contents('php://input');
            $json = json_decode($input, true) ?? [];
        }
        return $json;
    }
    
    /**
     * 获取请求方法
     */
    public static function method() {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }
    
    /**
     * 判断是否为POST请求
     */
    public static function isPost() {
        return self::method() === 'POST';
    }
    
    /**
     * 判断是否为GET请求
     */
    public static function isGet() {
        return self::method() === 'GET';
    }
    
    /**
     * 判断是否为AJAX请求
     */
    public static function isAjax() {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * 获取分页参数
     */
    public static function pageParams() {
        return [
            'page' => max(1, (int)self::get('page', 1)),
            'page_size' => min(100, max(1, (int)self::get('page_size', 20)))
        ];
    }
}

/**
 * 工具函数
 */

// 身份证号脱敏
function maskIdCard($idCard) {
    if (strlen($idCard) < 10) {
        return $idCard;
    }
    return substr($idCard, 0, 4) . '******' . substr($idCard, -4);
}

// 日期格式化
function formatDate($date, $format = 'Y-m-d H:i:s') {
    if (!$date) return '';
    if (is_string($date)) {
        $timestamp = strtotime($date);
    } else {
        $timestamp = $date;
    }
    return date($format, $timestamp);
}

// 日期计算
function addDays($date, $days) {
    return date('Y-m-d H:i:s', strtotime($date) + $days * 86400);
}

// 生成唯一编码
function generateCode($prefix = '') {
    return $prefix . date('YmdHis') . rand(1000, 9999);
}

// 安全过滤
function safeFilter($str) {
    if (is_array($str)) {
        return array_map('safeFilter', $str);
    }
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// 文件上传
function uploadFile($file, $targetDir, $allowedTypes = []) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => '文件上传失败'];
    }
    
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'message' => '文件大小超过限制'];
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!empty($allowedTypes) && !in_array($ext, $allowedTypes)) {
        return ['success' => false, 'message' => '文件类型不支持'];
    }
    
    // 创建目录
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    // 生成文件名
    $filename = date('YmdHis') . '_' . rand(1000, 9999) . '.' . $ext;
    $filepath = $targetDir . '/' . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'path' => $filepath, 'filename' => $filename];
    }
    
    return ['success' => false, 'message' => '文件保存失败'];
}

// JSON响应
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
