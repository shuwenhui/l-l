<?php
/**
 * 数据库配置文件
 */

// 防止直接访问
if (!defined('SYSTEM_INIT')) {
    die('Illegal request');
}

// 数据库配置
define('DB_HOST', 'localhost');
define('DB_NAME', 'vocational_college_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// 系统配置
define('SYSTEM_NAME', '职业院校教师与专业管理系统');
define('SYSTEM_VERSION', '1.0.0');

// 安全配置
define('SESSION_TIMEOUT', 7200); // Session超时时间(秒)
define('LOGIN_MAX_FAIL', 3); // 最大登录失败次数
define('LOCK_DURATION', 600); // 账号锁定时长(秒)
define('CAPTCHA_EXPIRE', 300); // 验证码有效期(秒)

// 文件上传配置
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10MB
define('UPLOAD_ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 错误报告(生产环境应关闭)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// 时区设置
ini_set('date.timezone', 'Asia/Shanghai');
