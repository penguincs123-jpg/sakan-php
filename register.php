<?php
require_once __DIR__ . '/includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? 'student';

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = 'من فضلك املأ كل البيانات (كلمة السر 6 أحرف على الأقل)';
    } elseif (!in_array($role, ['student', 'owner'])) {
        $error = 'دور غير صحيح';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'الإيميل ده مسجل قبل كده';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, $hashed, $phone, $role]);

            $userId = $pdo->lastInsertId();
            login_user(['id' => $userId, 'name' => $name, 'email' => $email, 'role' => $role]);
            header('Location: /ejar-php/index.php');
            exit;
        }
    }
}

$pageTitle = 'حساب جديد';
include __DIR__ . '/includes/header.php';
?>

<div class="min-h-[80vh] flex items-center justify-center py-10">
    <form method="POST" class="border p-6 rounded w-80">
        <h2 class="text-xl font-bold mb-4">حساب جديد</h2>

        <?php if ($error): ?>
            <p class="text-red-600 text-sm mb-3"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <input required name="name" class="border w-full p-2 mb-3 rounded" placeholder="الاسم"
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">

        <input required type="email" name="email" class="border w-full p-2 mb-3 rounded" placeholder="البريد الإلكتروني"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <input required type="password" name="password" minlength="6" class="border w-full p-2 mb-3 rounded" placeholder="كلمة السر">

        <input name="phone" class="border w-full p-2 mb-3 rounded" placeholder="رقم الهاتف"
               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">

        <label class="block text-sm text-gray-600 mb-1">أنا:</label>
        <select name="role" class="border w-full p-2 mb-4 rounded">
            <option value="student">طالب بدور على سكن</option>
            <option value="owner">صاحب سكن عايز أضيف إعلان</option>
        </select>

        <button type="submit" class="bg-black text-white w-full py-2 rounded">إنشاء الحساب</button>

        <p class="text-sm text-gray-500 mt-3">
            عندك حساب؟ <a href="/ejar-php/login.php" class="underline">سجل دخول</a>
        </p>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
