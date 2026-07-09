<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);

$GOVERNORATES = [
    'القاهرة','الجيزة','القليوبية','الإسكندرية','البحيرة','مطروح',
    'كفر الشيخ','الدقهلية','دمياط','الشرقية','الغربية','المنوفية',
    'بورسعيد','الإسماعيلية','السويس','شمال سيناء','جنوب سيناء',
    'الفيوم','بني سويف','المنيا','أسيوط','سوهاج','قنا','الأقصر',
    'أسوان','البحر الأحمر','الوادي الجديد',
];

$error   = '';
$success = '';
$editing = null;

// حذف
if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM universities WHERE id=?')->execute([(int)$_GET['delete']]);
    header('Location: /ejar-php/admin/universities.php?deleted=1');
    exit;
}

// تجهيز فورم التعديل
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM universities WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

// إضافة أو حفظ تعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name']        ?? '');
    $governorate= trim($_POST['governorate'] ?? '');
    $city       = trim($_POST['city']        ?? '');
    $type       = $_POST['type']             ?? 'حكومية';
    $address    = trim($_POST['address']     ?? '');
    $lat        = ($_POST['lat'] !== '') ? (float)$_POST['lat'] : null;
    $lng        = ($_POST['lng'] !== '') ? (float)$_POST['lng'] : null;
    $editId     = (int)($_POST['edit_id']    ?? 0);

    if ($name === '' || $governorate === '' || $city === '') {
        $error = 'من فضلك املأ الحقول المطلوبة (الاسم، المحافظة، المدينة)';
    } else {
        try {
            if ($editId) {
                $pdo->prepare('UPDATE universities SET name=?,governorate=?,city=?,type=?,lat=?,lng=?,address=? WHERE id=?')
                    ->execute([$name,$governorate,$city,$type,$lat,$lng,$address,$editId]);
                $success = 'تم تحديث الجامعة بنجاح ✅';
                $editing  = null;
            } else {
                $pdo->prepare('INSERT INTO universities (name,governorate,city,type,lat,lng,address) VALUES (?,?,?,?,?,?,?)')
                    ->execute([$name,$governorate,$city,$type,$lat,$lng,$address]);
                $success = 'تم إضافة الجامعة بنجاح ✅';
            }
        } catch (PDOException $e) {
            $error = 'الجامعة دي موجودة بالفعل';
        }
    }
}

if (isset($_GET['deleted'])) $success = 'تم حذف الجامعة بنجاح ✅';

// بحث
$search = trim($_GET['q'] ?? '');
$govFilter = trim($_GET['gov'] ?? '');

$sql    = 'SELECT * FROM universities WHERE 1=1';
$params = [];
if ($search !== '') { $sql .= ' AND name LIKE ?'; $params[] = "%$search%"; }
if ($govFilter !== '') { $sql .= ' AND governorate = ?'; $params[] = $govFilter; }
$sql .= ' ORDER BY governorate, name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$universities = $stmt->fetchAll();

// إحصائيات
$total     = $pdo->query('SELECT COUNT(*) FROM universities')->fetchColumn();
$withCoords= $pdo->query('SELECT COUNT(*) FROM universities WHERE lat IS NOT NULL')->fetchColumn();

$pageTitle = 'إدارة الجامعات';
include __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 p-6 md:p-10">

  <!-- Header -->
  <div class="flex flex-wrap justify-between items-center mb-8 gap-4">
    <div>
      <h1 class="text-3xl font-extrabold text-gray-900">🏛️ إدارة الجامعات</h1>
      <p class="text-gray-500 text-sm mt-1">
        إجمالي: <strong><?= $total ?></strong> جامعة |
        لها إحداثيات: <strong class="text-green-600"><?= $withCoords ?></strong> |
        بدون إحداثيات: <strong class="text-orange-500"><?= $total - $withCoords ?></strong>
      </p>
    </div>
    <div class="flex gap-2 flex-wrap">
      <a href="/ejar-php/admin/dashboard.php" class="border border-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm hover:bg-gray-100">لوحة التحكم</a>
      <a href="/ejar-php/admin/seed-coords.php" class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg text-sm font-bold">
        🌍 تحديث إحداثيات الجامعات
      </a>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl mb-6"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl mb-6"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

    <!-- فورم الإضافة / التعديل -->
    <div class="lg:col-span-1">
      <div class="bg-white rounded-2xl shadow-sm p-6">
        <h2 class="text-xl font-bold mb-5"><?= $editing ? '✏️ تعديل جامعة' : '➕ إضافة جامعة جديدة' ?></h2>
        <form method="POST" class="flex flex-col gap-3">
          <input type="hidden" name="edit_id" value="<?= $editing['id'] ?? '' ?>">

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">اسم الجامعة *</label>
            <input required name="name" class="w-full border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                   value="<?= htmlspecialchars($editing['name'] ?? '') ?>">
          </div>

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">المحافظة *</label>
            <select required name="governorate" class="w-full border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
              <option value="">اختر المحافظة</option>
              <?php foreach ($GOVERNORATES as $g): ?>
                <option value="<?= htmlspecialchars($g) ?>" <?= (($editing['governorate'] ?? '') === $g) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($g) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">المدينة *</label>
            <input required name="city" class="w-full border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                   value="<?= htmlspecialchars($editing['city'] ?? '') ?>">
          </div>

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">نوع الجامعة</label>
            <select name="type" class="w-full border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
              <option value="حكومية" <?= (($editing['type'] ?? '') === 'حكومية') ? 'selected' : '' ?>>حكومية</option>
              <option value="خاصة"   <?= (($editing['type'] ?? '') === 'خاصة')   ? 'selected' : '' ?>>خاصة</option>
              <option value="أهلية"  <?= (($editing['type'] ?? '') === 'أهلية')  ? 'selected' : '' ?>>أهلية</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">العنوان</label>
            <input name="address" class="w-full border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none"
                   placeholder="عنوان الجامعة كامل"
                   value="<?= htmlspecialchars($editing['address'] ?? '') ?>">
          </div>

          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">الموقع على الخريطة (اضغط لتحديد)</label>
            <div id="uniMap" class="rounded-xl border border-gray-200 mb-2" style="height:220px;"></div>
            <div class="grid grid-cols-2 gap-2">
              <input name="lat" id="lat" class="border border-gray-300 p-2 rounded-lg text-sm" placeholder="خط العرض"
                     value="<?= htmlspecialchars($editing['lat'] ?? '') ?>">
              <input name="lng" id="lng" class="border border-gray-300 p-2 rounded-lg text-sm" placeholder="خط الطول"
                     value="<?= htmlspecialchars($editing['lng'] ?? '') ?>">
            </div>
            <p class="text-xs text-gray-400 mt-1">اضغط على الخريطة أو أدخل الإحداثيات يدوياً</p>
          </div>

          <div class="flex gap-3 pt-2">
            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-lg font-bold">
              <?= $editing ? '💾 حفظ التعديل' : '➕ إضافة' ?>
            </button>
            <?php if ($editing): ?>
              <a href="/ejar-php/admin/universities.php" class="flex-1 text-center border border-gray-300 text-gray-600 py-2.5 rounded-lg">إلغاء</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

    <!-- قائمة الجامعات -->
    <div class="lg:col-span-2">
      <!-- بحث وفلترة -->
      <form method="GET" class="bg-white rounded-xl shadow-sm p-4 mb-4 flex flex-wrap gap-3">
        <input name="q" value="<?= htmlspecialchars($search) ?>" placeholder="ابحث باسم الجامعة..."
               class="flex-1 border border-gray-300 p-2.5 rounded-lg min-w-[160px] focus:ring-2 focus:ring-blue-500 outline-none">
        <select name="gov" class="border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 outline-none">
          <option value="">كل المحافظات</option>
          <?php foreach ($GOVERNORATES as $g): ?>
            <option value="<?= htmlspecialchars($g) ?>" <?= $govFilter === $g ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-blue-600 text-white px-4 py-2.5 rounded-lg font-bold">بحث</button>
        <?php if ($search || $govFilter): ?>
          <a href="/ejar-php/admin/universities.php" class="border border-gray-300 text-gray-600 px-4 py-2.5 rounded-lg">مسح</a>
        <?php endif; ?>
      </form>

      <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-100">
          <h3 class="font-bold text-gray-700">كل الجامعات (<?= count($universities) ?>)</h3>
        </div>
        <div class="divide-y divide-gray-50 max-h-[600px] overflow-y-auto">
          <?php if (empty($universities)): ?>
            <p class="text-center text-gray-400 py-10">لا توجد نتائج</p>
          <?php endif; ?>
          <?php foreach ($universities as $u): ?>
            <div class="p-4 flex justify-between items-center hover:bg-gray-50 transition">
              <div>
                <p class="font-bold text-gray-800"><?= htmlspecialchars($u['name']) ?></p>
                <p class="text-sm text-gray-500 mt-0.5">
                  <?= htmlspecialchars($u['governorate']) ?> — <?= htmlspecialchars($u['city']) ?>
                  <span class="ml-2 px-2 py-0.5 rounded-full text-xs <?= $u['type']==='حكومية' ? 'bg-blue-100 text-blue-700' : ($u['type']==='خاصة' ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700') ?>">
                    <?= htmlspecialchars($u['type']) ?>
                  </span>
                </p>
                <?php if ($u['lat']): ?>
                  <p class="text-xs text-green-600 mt-0.5">📍 إحداثيات موجودة</p>
                <?php else: ?>
                  <p class="text-xs text-orange-500 mt-0.5">⚠️ بدون إحداثيات</p>
                <?php endif; ?>
              </div>
              <div class="flex gap-2">
                <a href="?edit=<?= $u['id'] ?>" class="text-blue-600 text-sm hover:underline">تعديل</a>
                <a href="?delete=<?= $u['id'] ?>" onclick="return confirm('متأكد من حذف <?= htmlspecialchars(addslashes($u['name'])) ?>؟')"
                   class="text-red-600 text-sm hover:underline">حذف</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const initLat = <?= json_encode($editing['lat'] ?? 26.8206) ?>;
const initLng = <?= json_encode($editing['lng'] ?? 30.8025) ?>;
const initZoom = <?= $editing && $editing['lat'] ? 13 : 6 ?>;

const map = L.map('uniMap').setView([initLat, initLng], initZoom);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap'
}).addTo(map);

let marker = <?= ($editing && $editing['lat']) ? "L.marker([{$editing['lat']},{$editing['lng']}]).addTo(map)" : 'null' ?>;

map.on('click', (e) => {
    const {lat, lng} = e.latlng;
    document.getElementById('lat').value = lat.toFixed(6);
    document.getElementById('lng').value = lng.toFixed(6);
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng]).addTo(map);
});

// لو المستخدم أدخل الإحداثيات يدوياً
['lat','lng'].forEach(id => {
    document.getElementById(id).addEventListener('change', () => {
        const lat = parseFloat(document.getElementById('lat').value);
        const lng = parseFloat(document.getElementById('lng').value);
        if (!isNaN(lat) && !isNaN(lng)) {
            map.setView([lat, lng], 13);
            if (marker) map.removeLayer(marker);
            marker = L.marker([lat, lng]).addTo(map);
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
