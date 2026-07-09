<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

// إحصائيات
$totalUniversities = $pdo->query('SELECT COUNT(*) FROM universities')->fetchColumn();
$totalHousings     = $pdo->query('SELECT COUNT(*) FROM housing')->fetchColumn();
$availableHousings = $pdo->query('SELECT COUNT(*) FROM housing WHERE is_available=1')->fetchColumn();
$totalUsers        = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalOwners       = $pdo->query("SELECT COUNT(*) FROM users WHERE role='owner'")->fetchColumn();
$totalStudents     = $pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$housingsWithCoords= $pdo->query('SELECT COUNT(*) FROM housing WHERE lat IS NOT NULL AND lng IS NOT NULL')->fetchColumn();
$unisWithCoords    = $pdo->query('SELECT COUNT(*) FROM universities WHERE lat IS NOT NULL')->fetchColumn();

// آخر 10 إعلانات
$recentHousings = $pdo->query(
    'SELECT h.*, u.name AS university_name, own.name AS owner_name
     FROM housing h
     JOIN universities u ON u.id = h.university_id
     JOIN users own ON own.id = h.owner_id
     ORDER BY h.created_at DESC LIMIT 10'
)->fetchAll();

// توزيع الإعلانات بالمحافظة
$byGov = $pdo->query(
    'SELECT u.governorate, COUNT(*) as cnt
     FROM housing h JOIN universities u ON u.id=h.university_id
     GROUP BY u.governorate ORDER BY cnt DESC LIMIT 8'
)->fetchAll();

$pageTitle = 'لوحة التحكم';
include __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50">
  <div class="px-6 md:px-10 py-8 max-w-7xl mx-auto">

    <!-- Header -->
    <div class="flex flex-wrap justify-between items-center mb-8 gap-4">
      <div>
        <h1 class="text-3xl font-extrabold text-gray-900">🛠️ لوحة التحكم</h1>
        <p class="text-gray-500 mt-1">مرحباً بك في لوحة إدارة StudentSakan</p>
      </div>
      <div class="flex gap-2 flex-wrap">
        <a href="/ejar-php/admin/universities.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-blue-700">🏛️ الجامعات</a>
        <a href="/ejar-php/admin/housings.php"     class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-green-700">🏠 الإعلانات</a>
        <a href="/ejar-php/admin/users.php"        class="bg-purple-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-purple-700">👥 المستخدمين</a>
        <a href="/ejar-php/admin/seed-coords.php"  class="bg-orange-500 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-orange-600">🌍 تحديث الإحداثيات</a>
      </div>
    </div>

    <!-- بطاقات الإحصائيات -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
      <?php
      $cards = [
        ['🏛️', $totalUniversities,    'جامعة',          'bg-blue-50',   'text-blue-600'],
        ['🏠', $totalHousings,         'إعلان سكن',       'bg-green-50',  'text-green-600'],
        ['✅', $availableHousings,     'إعلان متاح',      'bg-emerald-50','text-emerald-600'],
        ['👥', $totalUsers,            'مستخدم',          'bg-purple-50', 'text-purple-600'],
        ['🏘️', $totalOwners,           'صاحب سكن',        'bg-yellow-50', 'text-yellow-600'],
        ['🎓', $totalStudents,         'طالب',            'bg-pink-50',   'text-pink-600'],
        ['📍', $housingsWithCoords,    'سكن له موقع',     'bg-indigo-50', 'text-indigo-600'],
        ['🌍', $unisWithCoords,        'جامعة لها إحداثيات','bg-orange-50','text-orange-600'],
      ];
      foreach ($cards as [$icon,$num,$label,$bg,$color]):
      ?>
        <div class="<?= $bg ?> rounded-2xl p-5 flex flex-col items-center text-center shadow-sm">
          <span class="text-3xl mb-2"><?= $icon ?></span>
          <span class="text-4xl font-extrabold <?= $color ?>"><?= number_format($num) ?></span>
          <span class="text-sm text-gray-500 mt-1"><?= $label ?></span>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- توزيع المحافظات + آخر الإعلانات -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

      <!-- توزيع بالمحافظة -->
      <div class="bg-white rounded-2xl shadow-sm p-6">
        <h2 class="text-lg font-bold mb-5 text-gray-800">📊 الإعلانات بالمحافظة</h2>
        <?php
        $max = $byGov ? max(array_column($byGov, 'cnt')) : 1;
        foreach ($byGov as $row):
            $pct = $max > 0 ? round(($row['cnt'] / $max) * 100) : 0;
        ?>
          <div class="mb-3">
            <div class="flex justify-between text-sm mb-1">
              <span class="text-gray-700"><?= htmlspecialchars($row['governorate']) ?></span>
              <span class="font-bold text-gray-900"><?= $row['cnt'] ?></span>
            </div>
            <div class="w-full bg-gray-100 rounded-full h-2">
              <div class="bg-blue-500 h-2 rounded-full transition-all" style="width:<?= $pct ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
        <?php if (empty($byGov)): ?>
          <p class="text-gray-400 text-sm text-center py-4">لا توجد إعلانات بعد</p>
        <?php endif; ?>
      </div>

      <!-- آخر الإعلانات -->
      <div class="bg-white rounded-2xl shadow-sm lg:col-span-2 overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
          <h2 class="text-lg font-bold text-gray-800">🕐 آخر الإعلانات</h2>
          <a href="/ejar-php/admin/housings.php" class="text-blue-600 text-sm hover:underline">عرض الكل</a>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="text-right p-3 text-gray-600 font-semibold">الإعلان</th>
                <th class="text-right p-3 text-gray-600 font-semibold">الجامعة</th>
                <th class="text-right p-3 text-gray-600 font-semibold">السعر</th>
                <th class="text-right p-3 text-gray-600 font-semibold">الحالة</th>
                <th class="text-right p-3 text-gray-600 font-semibold">إجراء</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
              <?php if (empty($recentHousings)): ?>
                <tr><td colspan="5" class="text-center py-6 text-gray-400">لا توجد إعلانات</td></tr>
              <?php endif; ?>
              <?php foreach ($recentHousings as $h): ?>
                <tr class="hover:bg-gray-50 transition">
                  <td class="p-3">
                    <p class="font-bold text-gray-800 line-clamp-1"><?= htmlspecialchars($h['title']) ?></p>
                    <p class="text-gray-400 text-xs"><?= htmlspecialchars($h['owner_name']) ?></p>
                  </td>
                  <td class="p-3 text-gray-600"><?= htmlspecialchars($h['university_name']) ?></td>
                  <td class="p-3 font-semibold text-green-700"><?= number_format($h['price']) ?> ج</td>
                  <td class="p-3">
                    <span class="px-2 py-1 rounded-full text-xs font-bold <?= $h['is_available'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600' ?>">
                      <?= $h['is_available'] ? 'متاح' : 'مؤجر' ?>
                    </span>
                  </td>
                  <td class="p-3">
                    <div class="flex items-center gap-1.5">
                      <a href="/ejar-php/housing.php?id=<?= $h['id'] ?>" target="_blank" class="text-blue-600 text-xs hover:underline">عرض</a>
                      <span class="text-gray-300">|</span>
                      <a href="/ejar-php/owner/edit-listing.php?id=<?= $h['id'] ?>" class="text-blue-600 text-xs hover:underline">تعديل</a>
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

    <!-- روابط سريعة -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <a href="/ejar-php/admin/universities.php" class="bg-white rounded-2xl shadow-sm p-5 text-center hover:shadow-md transition card-hover">
        <div class="text-3xl mb-2">🏛️</div>
        <p class="font-bold text-gray-800">إدارة الجامعات</p>
        <p class="text-xs text-gray-400 mt-1">إضافة وتعديل وحذف</p>
      </a>
      <a href="/ejar-php/admin/housings.php" class="bg-white rounded-2xl shadow-sm p-5 text-center hover:shadow-md transition card-hover">
        <div class="text-3xl mb-2">🏠</div>
        <p class="font-bold text-gray-800">إدارة الإعلانات</p>
        <p class="text-xs text-gray-400 mt-1">مراجعة وحذف وتغيير الحالة</p>
      </a>
      <a href="/ejar-php/admin/users.php" class="bg-white rounded-2xl shadow-sm p-5 text-center hover:shadow-md transition card-hover">
        <div class="text-3xl mb-2">👥</div>
        <p class="font-bold text-gray-800">إدارة المستخدمين</p>
        <p class="text-xs text-gray-400 mt-1">تغيير الأدوار والصلاحيات</p>
      </a>
      <a href="/ejar-php/listings.php" target="_blank" class="bg-white rounded-2xl shadow-sm p-5 text-center hover:shadow-md transition card-hover">
        <div class="text-3xl mb-2">🌐</div>
        <p class="font-bold text-gray-800">عرض الموقع</p>
        <p class="text-xs text-gray-400 mt-1">الواجهة الأمامية للطلاب</p>
      </a>
    </div>

  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
