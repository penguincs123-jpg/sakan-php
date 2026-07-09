<?php
require_once __DIR__ . '/includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        $error = 'الإيميل أو كلمة السر غلط';
    } else {
        login_user($user);
        header('Location: /ejar-php/index.php');
        exit;
    }
}

$pageTitle = 'تسجيل دخول';
include __DIR__ . '/includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center">
    <form method="POST" class="border p-6 rounded w-80">
        <h2 class="text-xl font-bold mb-4">تسجيل دخول</h2>

        <?php if ($error): ?>
            <p class="text-red-600 text-sm mb-3"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <input required type="email" name="email" class="border w-full p-2 mb-3 rounded" placeholder="البريد الإلكتروني">
        <input required type="password" name="password" class="border w-full p-2 mb-3 rounded" placeholder="كلمة السر">

        <button type="submit" class="bg-black text-white w-full py-2 rounded">دخول</button>

        <p class="text-sm text-gray-500 mt-3">
            معندكش حساب؟ <a href="/ejar-php/register.php" class="underline">سجل دلوقتي</a>
        </p>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
