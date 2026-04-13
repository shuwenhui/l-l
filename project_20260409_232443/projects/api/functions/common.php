<?php
/**
 * 公共API函数
 */

/**
 * 生成验证码
 */
function api_captcha($action) {
    if ($action === 'index' || $action === 'generate') {
        // 生成4位验证码图片
        $code = Auth::generateCaptcha();
        
        // 创建图片
        $width = 120;
        $height = 40;
        $image = imagecreate($width, $height);
        
        // 背景色
        $bgColor = imagecolorallocate($image, 255, 255, 255);
        
        // 文字颜色
        $textColor = imagecolorallocate($image, 22, 93, 255); // #165DFF
        
        // 干扰线颜色
        $lineColor = imagecolorallocate($image, 200, 200, 200);
        
        // 添加干扰线
        for ($i = 0; $i < 5; $i++) {
            imageline($image, rand(0, $width), rand(0, $height), rand(0, $width), rand(0, $height), $lineColor);
        }
        
        // 添加干扰点
        for ($i = 0; $i < 50; $i++) {
            imagesetpixel($image, rand(0, $width), rand(0, $height), $lineColor);
        }
        
        // 写入文字
        imagestring($image, 5, 25, 12, substr($code, 0, 1), $textColor);
        imagestring($image, 5, 50, 12, substr($code, 1, 1), $textColor);
        imagestring($image, 5, 75, 12, substr($code, 2, 1), $textColor);
        imagestring($image, 5, 100, 12, substr($code, 3, 1), $textColor);
        
        // 输出图片
        header('Content-Type: image/png');
        imagepng($image);
        imagedestroy($image);
        exit;
    }
}

/**
 * 登录
 */
function api_login($action) {
    if ($action !== 'index') {
        Response::notFound();
    }
    
    if (Request::method() === 'POST') {
        $idCard = Request::post('id_card', '');
        $name = Request::post('name', '');
        $captcha = Request::post('captcha', '');
        
        if (empty($idCard) || empty($name) || empty($captcha)) {
            Response::error('请填写完整信息');
        }
        
        // 验证身份证格式
        if (!preg_match('/^\d{17}[\dXx]$/', $idCard)) {
            Response::error('身份证号格式不正确');
        }
        
        $auth = new Auth();
        $result = $auth->login($idCard, $name, $captcha);
        
        if ($result['success']) {
            Response::success($result['user'], '登录成功');
        } else {
            Response::error($result['message']);
        }
    }
    
    Response::error('请求方式不支持', 405);
}

/**
 * 登出
 */
function api_logout($action) {
    if ($action !== 'index') {
        Response::notFound();
    }
    
    $auth = new Auth();
    $result = $auth->logout();
    Response::success([], '已退出登录');
}

/**
 * 获取当前用户信息
 */
function api_current_user($action) {
    if ($action !== 'index') {
        Response::notFound();
    }
    
    $auth = new Auth();
    $user = $auth->getCurrentUser();
    
    if (!$user) {
        Response::unauthorized('请先登录');
    }
    
    // 脱敏身份证号
    $user['id_card_masked'] = maskIdCard($user['id_card']);
    
    unset($user['id_card']);
    unset($user['password_hash']);
    
    Response::success($user);
}
