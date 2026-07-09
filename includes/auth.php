<?php
// لازم يتضاف في أول أي صفحة محتاجة تعرف حالة تسجيل الدخول
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

// هل المستخدم مسجل دخول؟
function is_logged_in() {
    return isset($_SESSION['user']);
}

// بيانات المستخدم الحالي (أو null)
function current_user() {
    return $_SESSION['user'] ?? null;
}

// يسجل دخول المستخدم في الـ Session
function login_user($user) {
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

// يمنع الوصول للصفحة لو مش مسجل دخول
function require_login() {
    if (!is_logged_in()) {
        header('Location: /ejar-php/login.php');
        exit;
    }
}

// يمنع الوصول للصفحة لو الدور مش من ضمن المسموح لهم
function require_role($roles) {
    require_login();
    $user = current_user();
    if (!in_array($user['role'], (array) $roles)) {
        http_response_code(403);
        die('❌ معندكش صلاحية توصل للصفحة دي.');
    }
}
