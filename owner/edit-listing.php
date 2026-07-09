<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/distance.php';
require_role(['owner', 'admin']);

$user = current_user();
$id = (int) ($_GET['id'] ?? 0);
$error = '';

if ($user['role'] === 'admin') {
    $stmt = $pdo->prepare('SELECT * FROM housing WHERE id = ?');
    $stmt->execute([$id]);
} else {
    $stmt = $pdo->prepare('SELECT * FROM housing WHERE id = ? AND owner_id = ?');
    $stmt->execute([$id, $user['id']]);
}
$housing = $stmt->fetch();

if (!$housing) {
    http_response_code(404);
    die('الإعلان مش موجود أو معندكش صلاحية تعدّله');
}

// جلب الملاك للأدمن لتحديد مالك الإعلان
$owners = [];
if ($user['role'] === 'admin') {
    $owners = $pdo->query("SELECT id, name, email FROM users WHERE role = 'owner' ORDER BY name")->fetchAll();
}

$universities = $pdo->query('SELECT id, name, governorate FROM universities ORDER BY name')->fetchAll();
$governorates = array_values(array_unique(array_column($universities, 'governorate')));
sort($governorates);

// نجيب محافظة الجامعة الحالية عشان نظبط القائمة تلقائيًا
$currentUniversity = null;
foreach ($universities as $u) {
    if ($u['id'] == $housing['university_id']) {
        $currentUniversity = $u;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $type = $_POST['type'] ?? 'مشترك';
    $distance = trim($_POST['distance_from_university'] ?? '');
    $universityId = (int) ($_POST['university_id'] ?? 0);
    $whatsapp = trim($_POST['whatsapp'] ?? '');
    $features = trim($_POST['features'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $lat = (isset($_POST['lat']) && $_POST['lat'] !== '') ? (float) $_POST['lat'] : null;
    $lng = (isset($_POST['lng']) && $_POST['lng'] !== '') ? (float) $_POST['lng'] : null;

    $images = $housing['images'] ? explode(',', $housing['images']) : [];

    // حذف صور اتشالت
    $keepImages = $_POST['keep_images'] ?? [];
    $images = array_values(array_intersect($images, $keepImages));

    if ($title === '' || $description === '' || $price <= 0 || $universityId <= 0) {
        $error = 'من فضلك املأ كل الحقول الأساسية';
    } else {
        // ترميز جغرافي تلقائي في حال عدم اختيار الموقع يدوياً
        if (($lat === null || $lng === null) && !empty($address)) {
            $resolved = geocode_address($address);
            if ($resolved) {
                $lat = $resolved['lat'];
                $lng = $resolved['lng'];
            }
        }

        // حساب المسافة تلقائياً وتعبئة حقل المسافة النصي في حال تركه فارغاً
        if (empty($distance) && $lat && $lng) {
            $uniStmt = $pdo->prepare('SELECT lat, lng FROM universities WHERE id = ?');
            $uniStmt->execute([$universityId]);
            $uni = $uniStmt->fetch();
            if ($uni && $uni['lat'] && $uni['lng']) {
                $km = haversine_distance((float)$lat, (float)$lng, (float)$uni['lat'], (float)$uni['lng']);
                $times = estimate_times($km);
                $distance = format_distance($km) . " (🚶 " . $times['walk'] . ")";
            }
        }

        // رفع صور جديدة
        if (!empty($_FILES['images']['name'][0])) {
            $uploadDir = __DIR__ . '/../uploads/';
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {
                if ($_FILES['images']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed)) continue;

                $filename = uniqid('img_', true) . '.' . $ext;
                if (move_uploaded_file($tmpName, $uploadDir . $filename)) {
                    $images[] = 'uploads/' . $filename;
                }
            }
        }

        if ($user['role'] === 'admin') {
            $targetOwnerId = (int)($_POST['owner_id'] ?? $housing['owner_id']);
            $stmt = $pdo->prepare(
                'UPDATE housing SET title=?, description=?, price=?, type=?, distance_from_university=?,
                  university_id=?, whatsapp=?, features=?, images=?, lat=?, lng=?, address=?, owner_id=? WHERE id=?'
            );
            $stmt->execute([
                $title, $description, $price, $type, $distance, $universityId,
                $whatsapp, $features, implode(',', $images), $lat, $lng, $address, $targetOwnerId, $id
            ]);
            header('Location: /ejar-php/admin/housings.php?success=1');
        } else {
            $stmt = $pdo->prepare(
                'UPDATE housing SET title=?, description=?, price=?, type=?, distance_from_university=?,
                  university_id=?, whatsapp=?, features=?, images=?, lat=?, lng=?, address=? WHERE id=? AND owner_id=?'
            );
            $stmt->execute([
                $title, $description, $price, $type, $distance, $universityId,
                $whatsapp, $features, implode(',', $images), $lat, $lng, $address, $id, $user['id']
            ]);
            header('Location: /ejar-php/owner/dashboard.php?success=1');
        }
        exit;
    }
}

$currentImages = $housing['images'] ? explode(',', $housing['images']) : [];
$currentFeatures = $housing['features'] ?? '';

$pageTitle = 'تعديل الإعلان';
include __DIR__ . '/../includes/header.php';
?>

<div class="px-6 md:px-10 py-8 max-w-2xl mx-auto fade-in">
    <div class="mb-6">
        <?php if ($user['role'] === 'admin'): ?>
            <a href="/ejar-php/admin/housings.php" class="text-gray-500 hover:text-primary transition text-sm">← رجوع لإدارة الإعلانات</a>
        <?php else: ?>
            <a href="/ejar-php/owner/dashboard.php" class="text-gray-500 hover:text-primary transition text-sm">← رجوع للوحة التحكم</a>
        <?php endif; ?>
        <h2 class="text-3xl font-extrabold text-gray-900 mt-2">✏️ تعديل الإعلان</h2>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl mb-6"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col gap-5">
        
        <?php if ($user['role'] === 'admin'): ?>
            <div class="bg-blue-50/70 p-4 rounded-xl border border-blue-100/50">
                <label class="block text-sm font-bold text-blue-900 mb-1">صاحب السكن (المالك الفعلي) *</label>
                <select required name="owner_id" class="w-full border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-primary outline-none bg-white text-sm">
                    <option value="<?= $housing['owner_id'] ?>">المالك الحالي المذكور في الإعلان</option>
                    <option value="<?= $user['id'] ?>" <?= $housing['owner_id'] == $user['id'] ? 'selected' : '' ?>>أنا (الأدمن) - مالك الموقع</option>
                    <?php foreach ($owners as $ow): ?>
                        <option value="<?= $ow['id'] ?>" <?= $housing['owner_id'] == $ow['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ow['name']) ?> (<?= htmlspecialchars($ow['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-blue-700/70 mt-1">بصفتك مسؤولاً، يمكنك تعديل وتغيير مالك هذا الإعلان وتعيينه لأي صاحب سكن آخر.</p>
            </div>
        <?php endif; ?>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">عنوان الإعلان *</label>
            <input required name="title" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" value="<?= htmlspecialchars($housing['title']) ?>">
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">وصف السكن والتفاصيل *</label>
            <textarea required name="description" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" rows="4"><?= htmlspecialchars($housing['description']) ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">السعر الشهري (جنيه) *</label>
                <input required type="number" step="0.01" name="price" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" value="<?= htmlspecialchars($housing['price']) ?>">
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">نوع السكن *</label>
                <select name="type" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none">
                    <option value="ولاد" <?= $housing['type'] === 'ولاد' ? 'selected' : '' ?>>سكن شباب (ذكور)</option>
                    <option value="بنات" <?= $housing['type'] === 'بنات' ? 'selected' : '' ?>>سكن طالبات (إناث)</option>
                    <option value="مشترك" <?= $housing['type'] === 'مشترك' ? 'selected' : '' ?>>مشترك (غرف منفصلة)</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">المحافظة *</label>
                <select id="governorate" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none">
                    <option value="">اختر المحافظة</option>
                    <?php foreach ($governorates as $g): ?>
                        <option value="<?= htmlspecialchars($g) ?>" <?= ($currentUniversity && $currentUniversity['governorate'] === $g) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($g) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">الجامعة القريبة *</label>
                <select required name="university_id" id="university" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none">
                    <?php if ($currentUniversity): ?>
                        <option value="<?= $currentUniversity['id'] ?>" selected><?= htmlspecialchars($currentUniversity['name']) ?></option>
                    <?php endif; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">رقم الواتساب للتواصل مباشر</label>
            <input name="whatsapp" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" value="<?= htmlspecialchars($housing['whatsapp'] ?? '') ?>">
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">المميزات والخدمات (مفصولة بفاصلة)</label>
            <input name="features" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" value="<?= htmlspecialchars($currentFeatures) ?>">
        </div>

        <?php if (!empty($currentImages)): ?>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">الصور الحالية (فك التحديد عشان تحذف)</label>
                <div class="flex flex-wrap gap-3 mt-1.5">
                    <?php foreach ($currentImages as $img): ?>
                        <label class="relative cursor-pointer hover:opacity-85 transition block">
                            <img src="/ejar-php/<?= htmlspecialchars($img) ?>" class="w-24 h-24 object-cover rounded-xl border border-gray-200">
                            <input type="checkbox" name="keep_images[]" value="<?= htmlspecialchars($img) ?>" checked class="absolute top-2 right-2 w-4 h-4 rounded accent-primary">
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">إضافة صور جديدة</label>
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
        </div>

        <hr class="my-3 border-gray-100">

        <!-- حقول الموقع التفاعلي -->
        <div>
            <h3 class="font-bold text-base text-gray-800 mb-2">📍 الموقع الجغرافي والعنوان</h3>
            
            <div class="mb-3">
                <label class="block text-sm font-semibold text-gray-600 mb-1">العنوان بالتفصيل</label>
                <input name="address" id="addressInput" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" value="<?= htmlspecialchars($housing['address'] ?? '') ?>" placeholder="مثال: شارع الجامعة، بجوار مكتبة النور، الدقي">
            </div>

            <div class="mb-3">
                <label class="block text-sm font-semibold text-gray-600 mb-1">المسافة اليدوية للجامعة (اختياري)</label>
                <input name="distance_from_university" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" value="<?= htmlspecialchars($housing['distance_from_university'] ?? '') ?>" placeholder="مثال: 5 دقائق مشياً. اتركها فارغة لحسابها تلقائياً بالـ GPS">
            </div>

            <div class="rounded-xl border border-gray-200 overflow-hidden mb-3">
                <div id="map" style="height: 280px;"></div>
            </div>

            <div class="grid grid-cols-2 gap-3 mb-2">
                <input type="text" name="lat" id="lat" readonly class="bg-gray-50 border border-gray-300 p-2.5 rounded-lg text-sm text-gray-600" placeholder="خط العرض Latitude" value="<?= htmlspecialchars($housing['lat'] ?? '') ?>">
                <input type="text" name="lng" id="lng" readonly class="bg-gray-50 border border-gray-300 p-2.5 rounded-lg text-sm text-gray-600" placeholder="خط الطول Longitude" value="<?= htmlspecialchars($housing['lng'] ?? '') ?>">
            </div>
            <p id="locationText" class="text-xs text-green-600 font-semibold">📍 يمكنك النقر على الخريطة لتغيير الموقع المحدد سابقاً.</p>
        </div>

        <button type="submit" class="bg-primary hover:bg-primary-dark text-white py-3.5 rounded-xl font-bold transition shadow-sm text-center">
            💾 حفظ التعديلات
        </button>
    </form>
</div>

<script>
const universities = <?= json_encode($universities, JSON_UNESCAPED_UNICODE) ?>;
const currentUniversityId = <?= $currentUniversity ? $currentUniversity['id'] : 'null' ?>;

const govSelect = document.getElementById('governorate');
const uniSelect = document.getElementById('university');

function fillUniversities(gov, selectedId) {
    uniSelect.innerHTML = '<option value="">اختر الجامعة القريبة</option>';
    universities
        .filter((u) => u.governorate === gov)
        .forEach((u) => {
            const opt = document.createElement('option');
            opt.value = u.id;
            opt.textContent = u.name;
            if (String(u.id) === String(selectedId)) opt.selected = true;
            uniSelect.appendChild(opt);
        });
}

govSelect.addEventListener('change', () => fillUniversities(govSelect.value, null));

if (govSelect.value) fillUniversities(govSelect.value, currentUniversityId);
</script>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const startLat = <?= $housing['lat'] ? (float)$housing['lat'] : 26.8206 ?>;
const startLng = <?= $housing['lng'] ? (float)$housing['lng'] : 30.8025 ?>;
const startZoom = <?= $housing['lat'] ? 15 : 6 ?>;

const map = L.map('map').setView([startLat, startLng], startZoom);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
}).addTo(map);

let marker = <?= $housing['lat'] ? "L.marker([$startLat, $startLng]).addTo(map)" : 'null' ?>;

map.on('click', (e) => {
    const { lat, lng } = e.latlng;
    document.getElementById('lat').value = lat.toFixed(6);
    document.getElementById('lng').value = lng.toFixed(6);
    document.getElementById('locationText').innerHTML =
        `✅ تم تحديث الموقع بنجاح (${lat.toFixed(5)}, ${lng.toFixed(5)})`;

    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng]).addTo(map);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
