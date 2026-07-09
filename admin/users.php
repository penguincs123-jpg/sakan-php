<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$success = '';
$error = '';
$currentUser = current_user();

// تغيير الصلاحية
if (isset($_POST['update_role'])) {
    $userId = (int)$_POST['user_id'];
    $newRole = $_POST['role'] ?? '';

    if ($userId === (int)$currentUser['id']) {
        $error = 'لا يمكنك تغيير صلاحيات حسابك الحالي ❌';
    } elseif (!in_array($newRole, ['student', 'owner', 'admin'])) {
        $error = 'صلاحية غير صالحة ❌';
    } else {
        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$newRole, $userId]);
        $success = 'تم تحديث صلاحية المستخدم بنجاح ✅';
    }
}

// حذف المستخدم
if (isset($_GET['delete'])) {
    $userId = (int)$_GET['delete'];
    if ($userId === (int)$currentUser['id']) {
        $error = 'لا يمكنك حذف حسابك الحالي ❌';
    } else {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        header('Location: /ejar-php/admin/users.php?deleted=1');
        exit;
    }
}

if (isset($_GET['deleted'])) {
    $success = 'تم حذف المستخدم بنجاح ✅';
}

// البحث والفلترة
$search = trim($_GET['q'] ?? '');
$roleFilter = $_GET['role'] ?? '';

$sql = 'SELECT id, name, email, phone, role, created_at FROM users WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}

if ($roleFilter !== '' && in_array($roleFilter, ['student', 'owner', 'admin'])) {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}

$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'إدارة المستخدمين';
include __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 px-6 md:px-10 py-8 max-w-7xl mx-auto">
  <div class="flex flex-wrap justify-between items-center mb-8 gap-4">
    <div>
      <h1 class="text-3xl font-extrabold text-gray-900">👥 إدارة المستخدمين</h1>
      <p class="text-gray-500 text-sm mt-1">إجمالي النتائج: <strong><?= count($users) ?></strong> مستخدم</p>
    </div>
    <a href="/ejar-php/admin/dashboard.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm hover:bg-gray-100">← لوحة التحكم</a>
  </div>

  <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl mb-6"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  
  <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl mb-6"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- فلاتر البحث -->
  <form method="GET" class="bg-white rounded-xl shadow-sm p-4 mb-6 flex flex-wrap gap-3">
    <input name="q" value="<?= htmlspecialchars($search) ?>" placeholder="ابحث بالاسم، البريد الإلكتروني أو الهاتف..."
           class="flex-1 border border-gray-300 p-2.5 rounded-lg min-w-[200px] focus:ring-2 focus:ring-blue-500 outline-none">

    <select name="role" class="border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
      <option value="">كل الأدوار</option>
      <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>طالب</option>
      <option value="owner" <?= $roleFilter === 'owner' ? 'selected' : '' ?>>صاحب سكن</option>
      <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>مسؤول (أدمن)</option>
    </select>

    <button type="submit" class="bg-blue-600 text-white px-4 py-2.5 rounded-lg font-bold">بحث</button>
    <?php if ($search || $roleFilter): ?>
      <a href="/ejar-php/admin/users.php" class="border border-gray-300 text-gray-600 px-4 py-2.5 rounded-lg">مسح</a>
    <?php endif; ?>
  </form>

  <!-- جدول المستخدمين -->
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
          <tr>
            <th class="text-right p-4 text-gray-600 font-semibold">#</th>
            <th class="text-right p-4 text-gray-600 font-semibold">الاسم</th>
            <th class="text-right p-4 text-gray-600 font-semibold">البريد الإلكتروني</th>
            <th class="text-right p-4 text-gray-600 font-semibold">الهاتف</th>
            <th class="text-right p-4 text-gray-600 font-semibold">الدور / الصلاحية</th>
            <th class="text-right p-4 text-gray-600 font-semibold">تاريخ التسجيل</th>
            <th class="text-right p-4 text-gray-600 font-semibold">إجراءات</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <?php if (empty($users)): ?>
            <tr><td colspan="7" class="text-center py-12 text-gray-400">لا يوجد مستخدمون يطابقون الفلاتر</td></tr>
          <?php endif; ?>
          <?php foreach ($users as $i => $u): ?>
            <tr class="hover:bg-gray-50 transition">
              <td class="p-4 text-gray-400"><?= $i + 1 ?></td>
              <td class="p-4 font-bold text-gray-800">
                <?= htmlspecialchars($u['name']) ?>
                <?php if ((int)$u['id'] === (int)$currentUser['id']): ?>
                  <span class="bg-blue-100 text-blue-800 text-xs px-2 py-0.5 rounded-full mr-2">أنت</span>
                <?php endif; ?>
              </td>
              <td class="p-4 text-gray-600"><?= htmlspecialchars($u['email']) ?></td>
              <td class="p-4 text-gray-600"><?= htmlspecialchars($u['phone'] ?? 'غير مسجل') ?></td>
              <td class="p-4">
                <form method="POST" class="flex items-center gap-2">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <select name="role" onchange="this.form.submit()" class="border border-gray-300 rounded p-1 text-xs focus:ring-2 focus:ring-blue-500 outline-none"
                    <?= (int)$u['id'] === (int)$currentUser['id'] ? 'disabled' : '' ?>>
                    <option value="student" <?= $u['role'] === 'student' ? 'selected' : '' ?>>طالب</option>
                    <option value="owner" <?= $u['role'] === 'owner' ? 'selected' : '' ?>>صاحب سكن</option>
                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>مسؤول (أدمن)</option>
                  </select>
                  <input type="hidden" name="update_role" value="1">
                </form>
              </td>
              <td class="p-4 text-gray-500"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
              <td class="p-4">
                <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                  <a href="/ejar-php/admin/users.php?delete=<?= $u['id'] ?>"
                     onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم نهائياً؟ سيتم حذف جميع إعلاناته أيضاً!')"
                     class="text-red-500 hover:underline text-xs">حذف</a>
                <?php else: ?>
                  <span class="text-gray-300 text-xs">غير مسموح</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
