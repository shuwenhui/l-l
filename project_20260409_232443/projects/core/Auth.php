<?php
/**
 * 认证与权限管理类
 */

class Auth {
    private $db;
    private $currentUser = null;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->checkSession();
    }
    
    /**
     * 用户登录
     */
    public function login($idCard, $name, $captcha) {
        // 验证验证码
        if (!$this->verifyCaptcha($captcha)) {
            return ['success' => false, 'message' => '验证码错误或已过期'];
        }
        
        // 获取教师信息
        $sql = "SELECT t.*, r.role_name, r.permissions 
                FROM teachers t 
                LEFT JOIN roles r ON t.role_id = r.id 
                WHERE t.id_card = ? AND t.name = ?";
        $user = $this->db->selectOne($sql, [$idCard, $name]);
        
        if (!$user) {
            $this->logLogin($idCard, null, 0, '信息不匹配');
            return ['success' => false, 'message' => '身份证号或姓名不匹配'];
        }
        
        // 检查账号状态
        if ($user['status'] == 0) {
            return ['success' => false, 'message' => '账号已被禁用'];
        }
        
        // 检查是否被锁定
        if ($user['lock_until'] && strtotime($user['lock_until']) > time()) {
            $remainSeconds = strtotime($user['lock_until']) - time();
            return ['success' => false, 'message' => "账号已锁定，请{$remainSeconds}秒后重试"];
        }
        
        // 登录成功
        $this->setSession($user);
        $this->logLogin($idCard, $user['id'], 1);
        
        // 重置失败次数
        $this->db->update('teachers', [
            'login_fail_count' => 0,
            'lock_until' => null
        ], 'id = ?', [$user['id']]);
        
        return [
            'success' => true,
            'message' => '登录成功',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'role_name' => $user['role_name'],
                'role_id' => $user['role_id'],
                'department_id' => $user['department_id']
            ]
        ];
    }
    
    /**
     * 用户登出
     */
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => '已退出登录'];
    }
    
    /**
     * 检查Session
     */
    public function checkSession() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
            // 检查超时
            if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
                $this->logout();
                return false;
            }
            
            // 更新最后活动时间
            $_SESSION['last_activity'] = time();
            return true;
        }
        return false;
    }
    
    /**
     * 获取当前用户
     */
    public function getCurrentUser() {
        if ($this->currentUser) {
            return $this->currentUser;
        }
        
        if (!$this->checkSession()) {
            return null;
        }
        
        $userId = $_SESSION['user_id'] ?? 0;
        if (!$userId) {
            return null;
        }
        
        $sql = "SELECT t.*, r.role_name, r.permissions, d.dept_name 
                FROM teachers t 
                LEFT JOIN roles r ON t.role_id = r.id 
                LEFT JOIN departments d ON t.department_id = d.id 
                WHERE t.id = ?";
        $this->currentUser = $this->db->selectOne($sql, [$userId]);
        
        return $this->currentUser;
    }
    
    /**
     * 检查权限
     */
    public function hasPermission($module, $action) {
        $user = $this->getCurrentUser();
        if (!$user) {
            return false;
        }
        
        // 系统管理员拥有所有权限
        if ($user['role_id'] == 1) {
            return true;
        }
        
        $permissions = json_decode($user['permissions'] ?? '{}', true);
        
        // 检查模块权限
        if (isset($permissions[$module])) {
            $modulePerms = $permissions[$module];
            if (is_array($modulePerms)) {
                return in_array($action, $modulePerms) || in_array('*', $modulePerms);
            }
            return $modulePerms === true;
        }
        
        return false;
    }
    
    /**
     * 检查是否已登录
     */
    public function isLoggedIn() {
        return $this->getCurrentUser() !== null;
    }
    
    /**
     * 设置Session
     */
    private function setSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['role_name'] = $user['role_name'];
        $_SESSION['department_id'] = $user['department_id'];
        $_SESSION['permissions'] = $user['permissions'];
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * 记录登录日志
     */
    private function logLogin($idCard, $userId, $status, $failReason = null) {
        $this->db->insert('login_logs', [
            'user_id' => $userId,
            'id_card' => $idCard,
            'username' => $_SESSION['user_name'] ?? null,
            'status' => $status,
            'fail_reason' => $failReason,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
    
    /**
     * 记录登录失败
     */
    private function recordLoginFail($userId) {
        $user = $this->db->selectOne("SELECT login_fail_count FROM teachers WHERE id = ?", [$userId]);
        $failCount = $user['login_fail_count'] + 1;
        
        $data = ['login_fail_count' => $failCount];
        
        if ($failCount >= LOGIN_MAX_FAIL) {
            $data['lock_until'] = date('Y-m-d H:i:s', time() + LOCK_DURATION);
        }
        
        $this->db->update('teachers', $data, 'id = ?', [$userId]);
    }
    
    /**
     * 验证验证码
     */
    private function verifyCaptcha($captcha) {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        $sessionCaptcha = $_SESSION['captcha'] ?? '';
        $captchaTime = $_SESSION['captcha_time'] ?? 0;
        
        // 检查是否过期
        if (time() - $captchaTime > CAPTCHA_EXPIRE) {
            return false;
        }
        
        // 验证（不区分大小写）
        return strtolower($captcha) === strtolower($sessionCaptcha);
    }
    
    /**
     * 生成验证码
     */
    public static function generateCaptcha() {
        if (session_status() == PHP_SESSION_NONE) {
            session_start();
        }
        
        $code = strtoupper(substr(md5(rand()), 0, 4));
        $_SESSION['captcha'] = $code;
        $_SESSION['captcha_time'] = time();
        
        return $code;
    }
}
