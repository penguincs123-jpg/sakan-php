<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$success = '';



// تغيير حالة الإتاحة
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $pdo->prepare('UPDATE housing SET is_available = NOT is_available WHERE id=?')->execute([$id]);
    header('Location: /ejar-php/admin/housings.php?toggled=1');
    exit;
}

if (isset($_GET['deleted'])) $success = 'تم حذف الإعلان بنجاح ✅';
if (isset($_GET['toggled'])) $success = 'تم تغيير حالة الإعلان ✅';

// بحث وفلترة
$search    = trim($_GET['q']   ?? '');
$statusFilter = $_GET['status']  ?? '';
$govFilter = trim($_GET['gov'] ?? '');
$typeFilter= trim($_GET['type'] ?? '');

$sql    = 'SELECT h.*, u.name AS university_name, u.governorate,
                  own.name AS owner_name, own.phone AS owner_phone
           FROM housing h
           JOIN universities u  ON u.id  = h.university_id
           JOIN users own        ON own.id = h.owner_id
           WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (h.title LIKE ? OR u.name LIKE ? OR own.name LIKE ?)';
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($statusFilter === '1') { $sql .= ' AND h.is_available=1'; }
if ($statusFilter === '0') { $sql .= ' AND h.is_available=0'; }
if ($govFilter !== '')     { $sql .= ' AND u.governorate=?'; $params[] = $govFilter; }
if ($typeFilter !== '')    { $sql .= ' AND h.type=?'; $params[] = $typeFilter; }

$sql .= ' ORDER BY h.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$housings = $stmt->fetchAll();

$governorates = $pdo->query('SELECT DISTINCT governorate FROM universities ORDER BY governorate')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'إدارة الإعلانات';
include __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 px-6 md:px-10 py-8 max-w-7xl mx-auto">

  <div class="flex flex-wrap justify-between items-center mb-8 gap-4">
    <div>
      <h1 class="text-3xl font-extrabold text-gray-900">🏠 إدارة الإعلانات</h1>
      <p class="text-gray-500 text-sm mt-1">إجمالي النتائج: <strong><?= count($housings) ?></strong> إعلان</p>
    </div>
    <div class="flex gap-2 flex-wrap">
      <a href="/ejar-php/owner/add-listing.php" class="bg-primary hover:bg-primary-dark text-white px-4 py-2.5 rounded-lg text-sm font-bold shadow-sm transition">
        ➕ إضافة إعلان جديد
      </a>
      <a href="/ejar-php/admin/dashboard.php" class="border border-gray-300 text-gray-700 px-4 py-2.5 rounded-lg text-sm hover:bg-gray-100 flex items-center justify-center">
        ← لوحة التحكم
      </a>
    </div>
  </div>

  <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl mb-6"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <!-- فلاتر -->
  <form method="GET" class="bg-white rounded-xl shadow-sm p-4 mb-6 flex flex-wrap gap-3">
    <input name="q" value="<?= htmlspecialchars($search) ?>" placeholder="ابحث بالعنوان أو الجامعة أو المالك..."
           class="flex-1 border border-gray-300 p-2.5 rounded-lg min-w-[200px] focus:ring-2 focus:ring-blue-500 outline-none">

    <select name="status" class="border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
      <option value="">كل الحالات</option>
      <option value="1" <?= $statusFilter==='1' ? 'selected':'' ?>>متاح فقط</option>
      <option value="0" <?= $statusFilter==='0' ? 'selected':'' ?>>مؤجر فقط</option>
    </select>

    <select name="gov" class="border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
      <option value="">كل المحافظات</option>
      <?php foreach ($governorates as $g): ?>
        <option value="<?= htmlspecialchars($g) ?>" <?= $govFilter===$g ? 'selected':'' ?>><?= htmlspecialchars($g) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="type" class="border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
      <option value="">كل الأنواع</option>
      <option value="ولاد"   <?= $typeFilter==='ولاد'   ? 'selected':'' ?>>ولاد</option>
      <option value="بنات"   <?= $typeFilter==='بنات'   ? 'selected':'' ?>>بنات</option>
      <option value="مشترك"  <?= $typeFilter==='مشترك'  ? 'selected':'' ?>>مشترك</option>
    </select>

    <button type="submit" class="bg-blue-600 text-white px-4 py-2.5 rounded-lg font-bold">بحث</button>
    <?php if ($search||$statusFilter||$govFilter||$typeFilter): ?>
      <a href="/ejar-php/admin/housings.php" class="border border-gray-300 text-gray-600 px-4 py-2.5 rounded-lg">مسح</a>
    <?php endif; ?>
  </form>

  <!-- جدول الإعلانات -->
  <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-100">
          <tr>
            <th class="text-right p-4 text-gray-600 font-semibold">#</th>
            <th class="text-right p-4 text-gray-600 font-semibold">الإعلان</th>
            <th class="text-right p-4 text-gray-600 font-semibold">الجامعة</th>
            <th class="text-right p-4 text-gray-600 font-semibold">المالك</th>
            <th class="text-right p-4 text-gray-600 font-semibold">السعر</th>
            <th class="text-right p-4 text-gray-600 font-semibold">النوع</th>
            <th class="text-right p-4 text-gray-600 font-semibold">الموقع</th>
            <th class="text-right p-4 text-gray-600 font-semibold">الحالة</th>
            <th class="text-right p-4 text-gray-600 font-semibold">إجراءات</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-50">
          <?php if (empty($housings)): ?>
            <tr><td colspan="9" class="text-center py-12 text-gray-400">لا توجد إعلانات تطابق الفلاتر</td></tr>
          <?php endif; ?>
          <?php foreach ($housings as $i => $h): ?>
            <tr class="hover:bg-gray-50 transition">
              <td class="p-4 text-gray-400"><?= $i + 1 ?></td>
              <td class="p-4">
                <a href="/ejar-php/housing.php?id=<?= $h['id'] ?>" target="_blank"
                   class="font-bold text-gray-800 hover:text-blue-600 line-clamp-1 block max-w-[180px]">
                  <?= htmlspecialchars($h['title']) ?>
                </a>
                <p class="text-xs text-gray-400"><?= date('d/m/Y', strtotime($h['created_at'])) ?></p>
              </td>
              <td class="p-4">
                <p class="text-gray-700"><?= htmlspecialchars($h['university_name']) ?></p>
                <p class="text-xs text-gray-400"><?= htmlspecialchars($h['governorate']) ?></p>
              </td>
              <td class="p-4">
                <p class="text-gray-700"><?= htmlspecialchars($h['owner_name']) ?></p>
                <p class="text-xs text-gray-400"><?= htmlspecialchars($h['owner_phone'] ?? '') ?></p>
              </td>
              <td class="p-4 font-semibold text-green-700"><?= number_format($h['price']) ?> ج</td>
              <td class="p-4">
                <span class="px-2 py-1 rounded-full text-xs font-bold
                  <?= $h['type']==='ولاد' ? 'bg-blue-100 text-blue-700' : ($h['type']==='بنات' ? 'bg-pink-100 text-pink-700' : 'bg-gray-100 text-gray-600') ?>">
                  <?= htmlspecialchars($h['type']) ?>
                </span>
              </td>
              <td class="p-4 text-center">
                <?= ($h['lat'] && $h['lng']) ? '<span class="text-green-600 text-lg" title="له إحداثيات">📍</span>' : '<span class="text-gray-300 text-lg" title="بدون إحداثيات">📍</span>' ?>
              </td>
              <td class="p-4">
                <a href="?toggle=<?= $h['id'] ?>&<?= http_build_query(array_filter(compact('search','statusFilter','govFilter','typeFilter'))) ?>"
                   class="px-2 py-1 rounded-full text-xs font-bold cursor-pointer
                     <?= $h['is_available'] ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-red-100 text-red-600 hover:bg-red-200' ?>">
                  <?= $h['is_available'] ? 'متاح' : 'مؤجر' ?>
                </a>
              </td>
              <td class="p-4">
                <div class="flex items-center gap-2">
                  <a href="/ejar-php/housing.php?id=<?= $h['id'] ?>" target="_blank"
                     class="text-blue-600 hover:underline text-xs">عرض</a>
                  <span class="text-gray-300">|</span>
                  <a href="/ejar-php/owner/edit-listing.php?id=<?= $h['id'] ?>"
                     class="text-blue-600 hover:underline text-xs">تعديل</a>
                  <span class="text-gray-300">|</span>
                  <form method="POST" action="/ejar-php/owner/delete-listing.php" onsubmit="return confirm('حذف الإعلان؟')" style="display:inline;">
                      <input type="hidden" name="id" value="<?= $h['id'] ?>">
                      <button type="submit" class="text-red-500 hover:underline text-xs bg-transparent border-0 cursor-pointer p-0">حذف</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
