<?php
/**
 * 日志管理类
 */

class Log {
    private $logDir;
    
    public function __construct() {
        $this->logDir = dirname(__DIR__) . '/logs';
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0755, true);
        }
    }
    
    /**
     * 记录操作日志
     */
    public function operation($userId, $username, $action, $module, $detail = '', $ip = null) {
        $db = Database::getInstance();
        
        return $db->insert('operation_logs', [
            'user_id' => $userId,
            'username' => $username,
            'action' => $action,
            'module' => $module,
            'detail' => $detail,
            'ip' => $ip ?: ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    }
    
    /**
     * 记录错误日志到文件
     */
    public function error($message, $context = []) {
        $this->write('error', $message, $context);
    }
    
    /**
     * 记录警告日志
     */
    public function warning($message, $context = []) {
        $this->write('warning', $message, $context);
    }
    
    /**
     * 记录信息日志
     */
    public function info($message, $context = []) {
        $this->write('info', $message, $context);
    }
    
    /**
     * 写入日志文件
     */
    private function write($level, $message, $context = []) {
        $filename = $this->logDir . '/app_' . date('Y-m-d') . '.log';
        
        $contextStr = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logMessage = sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $contextStr
        );
        
        @file_put_contents($filename, $logMessage, FILE_APPEND);
    }
    
    /**
     * 获取日志列表
     */
    public function getLogs($filters = [], $page = 1, $pageSize = 20) {
        $db = Database::getInstance();
        
        $where = '1=1';
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $where .= ' AND user_id = ?';
            $params[] = $filters['user_id'];
        }
        
        if (!empty($filters['action'])) {
            $where .= ' AND action = ?';
            $params[] = $filters['action'];
        }
        
        if (!empty($filters['module'])) {
            $where .= ' AND module = ?';
            $params[] = $filters['module'];
        }
        
        if (!empty($filters['start_time'])) {
            $where .= ' AND create_time >= ?';
            $params[] = $filters['start_time'];
        }
        
        if (!empty($filters['end_time'])) {
            $where .= ' AND create_time <= ?';
            $params[] = $filters['end_time'];
        }
        
        // 获取总数
        $total = $db->count('operation_logs', $where, $params);
        
        // 获取列表
        $offset = ($page - 1) * $pageSize;
        $sql = "SELECT * FROM operation_logs WHERE {$where} ORDER BY create_time DESC LIMIT {$offset}, {$pageSize}";
        $list = $db->select($sql, $params);
        
        return [
            'total' => $total,
            'list' => $list,
            'page' => $page,
            'page_size' => $pageSize
        ];
    }
}
