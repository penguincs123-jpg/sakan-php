<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['owner', 'admin']);

// لازم يكون POST مش GET عشان يمنع الـ CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (current_user()['role'] === 'admin') {
        header('Location: /ejar-php/admin/housings.php');
    } else {
        header('Location: /ejar-php/owner/dashboard.php');
    }
    exit;
}

$user = current_user();
$id = (int) ($_POST['id'] ?? 0);

// نجيب الإعلان الأول عشان نحذف الصور
if ($user['role'] === 'admin') {
    $stmt = $pdo->prepare('SELECT images FROM housing WHERE id = ?');
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare('SELECT images FROM housing WHERE id = ? AND owner_id = ?');
    $stmt->execute([$id, $user['id']]);
}
$housing = $stmt->fetch();

if ($housing) {
    // حذف الصور الفعلية من السيرفر
    if (!empty($housing['images'])) {
        foreach (explode(',', $housing['images']) as $img) {
            $filePath = __DIR__ . '/../' . ltrim($img, '/');
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }
    // حذف الإعلان من قاعدة البيانات
    if ($user['role'] === 'admin') {
        $stmt = $pdo->prepare('DELETE FROM housing WHERE id = ?');
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare('DELETE FROM housing WHERE id = ? AND owner_id = ?');
        $stmt->execute([$id, $user['id']]);
    }
}

if ($user['role'] === 'admin') {
    header('Location: /ejar-php/admin/housings.php?deleted=1');
} else {
    header('Location: /ejar-php/owner/dashboard.php');
}
exit;
