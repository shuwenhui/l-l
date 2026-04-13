<?php
/**
 * XAMPP 启动脚本
 * 用于快速启动 Apache 和 MySQL 服务
 */

echo "====================================\n";
echo "职业院校教师与专业管理系统\n";
echo "XAMPP 启动脚本\n";
echo "====================================\n\n";

// 检测操作系统
$os = PHP_OS;
$isWindows = stristr($os, 'WIN') !== false;

if ($isWindows) {
    // Windows 环境
    $xamppPath = 'C:\\xampp';
    
    if (!is_dir($xamppPath)) {
        echo "错误: 未找到 XAMPP 安装目录\n";
        echo "请安装 XAMPP 或修改脚本中的路径\n";
        exit(1);
    }
    
    echo "检测到 Windows 环境\n";
    echo "XAMPP 路径: $xamppPath\n\n";
    
    // 启动 Apache
    echo "正在启动 Apache...\n";
    exec("$xamppPath\\apache\\start.bat", $output, $return);
    
    // 启动 MySQL
    echo "正在启动 MySQL...\n";
    exec("$xamppPath\\mysql\\start.bat", $output, $return);
    
    echo "\n启动完成!\n";
    echo "请访问: http://localhost/vocational-system\n";
    echo "phpMyAdmin: http://localhost/phpmyadmin\n";
    
} else {
    // Linux/Mac 环境
    echo "检测到 Linux/Mac 环境\n\n";
    
    // 检查 Apache
    echo "检查 Apache 状态...\n";
    $apacheStatus = shell_exec("systemctl is-active apache2 2>/dev/null || systemctl is-active httpd 2>/dev/null || echo 'not_found'");
    
    if (trim($apacheStatus) === 'active') {
        echo "Apache 已运行\n";
    } else {
        echo "启动 Apache...\n";
        shell_exec("sudo systemctl start apache2 2>/dev/null || sudo systemctl start httpd 2>/dev/null");
        echo "Apache 已启动\n";
    }
    
    // 检查 MySQL
    echo "\n检查 MySQL 状态...\n";
    $mysqlStatus = shell_exec("systemctl is-active mysql 2>/dev/null || systemctl is-active mariadb 2>/dev/null || echo 'not_found'");
    
    if (trim($mysqlStatus) === 'active') {
        echo "MySQL 已运行\n";
    } else {
        echo "启动 MySQL...\n";
        shell_exec("sudo systemctl start mysql 2>/dev/null || sudo systemctl start mariadb 2>/dev/null");
        echo "MySQL 已启动\n";
    }
    
    echo "\n启动完成!\n";
    echo "请访问: http://localhost/vocational-system\n";
    echo "phpMyAdmin: http://localhost/phpmyadmin\n";
}

echo "\n====================================\n";
echo "默认测试账号:\n";
echo "学校管理员: 110101199001011234 / 123456\n";
echo "教师工作部: 110101199002022345 / 123456\n";
echo "系部管理员: 110101199003033456 / 123456\n";
echo "专业管理员: 110101199004044567 / 123456\n";
echo "课程负责人: 110101199005055678 / 123456\n";
echo "普通教师:   110101199006066789 / 123456\n";
echo "====================================\n";
