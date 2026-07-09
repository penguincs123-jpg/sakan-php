<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/distance.php';
require_role(['owner', 'admin']);

$user = current_user();

// جلب الملاك لعرضهم للأدمن
$owners = [];
if ($user['role'] === 'admin') {
    $owners = $pdo->query("SELECT id, name, email FROM users WHERE role = 'owner' ORDER BY name")->fetchAll();
}
$error = '';

// كل الجامعات (هنفلترهم في المتصفح بالـ JavaScript حسب المحافظة)
$universities = $pdo->query('SELECT id, name, governorate FROM universities ORDER BY name')->fetchAll();
$governorates = array_values(array_unique(array_column($universities, 'governorate')));
sort($governorates);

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

        // رفع الصور الحقيقية
        $uploadedImages = [];
        if (!empty($_FILES['images']['name'][0])) {
            $uploadDir = __DIR__ . '/../uploads/';
            
            // تأكيد وجود المجلد أولاً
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
                    $uploadedImages[] = 'uploads/' . $filename;
                }
            }
        }

        $targetOwnerId = $user['role'] === 'admin' ? (int)($_POST['owner_id'] ?? $user['id']) : $user['id'];
        
        $stmt = $pdo->prepare(
            'INSERT INTO housing
             (title, description, price, type, distance_from_university, university_id, owner_id, whatsapp, features, images, lat, lng, address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $title, $description, $price, $type, $distance, $universityId, $targetOwnerId,
            $whatsapp, $features, implode(',', $uploadedImages), $lat, $lng, $address
        ]);

        if ($user['role'] === 'admin') {
            header('Location: /ejar-php/admin/housings.php');
        } else {
            header('Location: /ejar-php/owner/dashboard.php');
        }
        exit;
    }
}

$pageTitle = 'إضافة إعلان جديد';
include __DIR__ . '/../includes/header.php';
?>

<div class="px-6 md:px-10 py-8 max-w-2xl mx-auto fade-in">
    <div class="mb-6">
        <?php if ($user['role'] === 'admin'): ?>
            <a href="/ejar-php/admin/housings.php" class="text-gray-500 hover:text-primary transition text-sm">← رجوع لإدارة الإعلانات</a>
        <?php else: ?>
            <a href="/ejar-php/owner/dashboard.php" class="text-gray-500 hover:text-primary transition text-sm">← رجوع للوحة التحكم</a>
        <?php endif; ?>
        <h2 class="text-3xl font-extrabold text-gray-900 mt-2">➕ إضافة إعلان سكن جديد</h2>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-xl mb-6"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col gap-5">
        
        <?php if ($user['role'] === 'admin'): ?>
            <div class="bg-blue-50/70 p-4 rounded-xl border border-blue-100/50">
                <label class="block text-sm font-bold text-blue-900 mb-1">صاحب السكن (المالك الفعلي) *</label>
                <select required name="owner_id" class="w-full border border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-primary outline-none bg-white text-sm">
                    <option value="<?= $user['id'] ?>">أنا (الأدمن) - مالك الموقع</option>
                    <?php foreach ($owners as $ow): ?>
                        <option value="<?= $ow['id'] ?>"><?= htmlspecialchars($ow['name']) ?> (<?= htmlspecialchars($ow['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <p class="text-xs text-blue-700/70 mt-1">بصفتك مسؤولاً، يمكنك نشر الإعلان مباشرة وتعيين ملكيته لأي صاحب سكن مسجل.</p>
            </div>
        <?php endif; ?>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">عنوان الإعلان *</label>
            <input required name="title" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" placeholder="مثال: شقة مفروشة غرفتين قريبة من جامعة القاهرة">
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">وصف السكن والتفاصيل *</label>
            <textarea required name="description" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" rows="4" placeholder="اكتب تفاصيل السكن، الطابق، عدد الغرف، شروط الإيجار وغيرها..."></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">السعر الشهري (جنيه) *</label>
                <input required type="number" step="0.01" name="price" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" placeholder="مثال: 3000">
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">نوع السكن *</label>
                <select name="type" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none">
                    <option value="ولاد">سكن شباب (ذكور)</option>
                    <option value="بنات">سكن طالبات (إناث)</option>
                    <option value="مشترك">مشترك (غرف منفصلة)</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">المحافظة *</label>
                <select id="governorate" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none">
                    <option value="">اختر المحافظة</option>
                    <?php foreach ($governorates as $g): ?>
                        <option value="<?= htmlspecialchars($g) ?>"><?= htmlspecialchars($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">الجامعة القريبة *</label>
                <select required name="university_id" id="university" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" disabled>
                    <option value="">اختار المحافظة الأول</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">رقم الواتساب للتواصل مباشر</label>
            <input name="whatsapp" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" placeholder="مثال: 201012345678">
            <p class="text-xs text-gray-400 mt-1">اكتب الكود الدولي كامل بدون إشارة (+) أو أصفار في البداية.</p>
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">المميزات والخدمات (مفصولة بفاصلة)</label>
            <input name="features" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" placeholder="مثال: واي فاي, تكييف, غسالة, مطبخ جاهز, أمن">
        </div>

        <div>
            <label class="block text-sm font-bold text-gray-700 mb-1">صور الشقة (يمكنك اختيار أكثر من صورة)</label>
            <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
        </div>

        <hr class="my-3 border-gray-100">

        <!-- حقول الموقع التفاعلي -->
        <div>
            <h3 class="font-bold text-base text-gray-800 mb-2">📍 الموقع الجغرافي والعنوان</h3>
            
            <div class="mb-3">
                <label class="block text-sm font-semibold text-gray-600 mb-1">العنوان بالتفصيل</label>
                <input name="address" id="addressInput" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" placeholder="مثال: شارع الجامعة، بجوار مكتبة النور، الدقي">
            </div>

            <div class="mb-3">
                <label class="block text-sm font-semibold text-gray-600 mb-1">المسافة اليدوية للجامعة (اختياري)</label>
                <input name="distance_from_university" class="w-full border border-gray-300 p-3 rounded-lg focus:ring-2 focus:ring-primary outline-none" placeholder="مثال: 5 دقائق مشياً. اتركها فارغة لحسابها تلقائياً بالـ GPS">
            </div>

            <div class="rounded-xl border border-gray-200 overflow-hidden mb-3">
                <div id="map" style="height: 280px;"></div>
            </div>

            <div class="grid grid-cols-2 gap-3 mb-2">
                <input type="text" name="lat" id="lat" readonly class="bg-gray-50 border border-gray-300 p-2.5 rounded-lg text-sm text-gray-600" placeholder="خط العرض Latitude">
                <input type="text" name="lng" id="lng" readonly class="bg-gray-50 border border-gray-300 p-2.5 rounded-lg text-sm text-gray-600" placeholder="خط الطول Longitude">
            </div>
            <p id="locationText" class="text-xs text-orange-600 font-semibold">📍 اضغط على الخريطة لتحديد مكان السكن بدقة، أو اتركه فارغاً ليتم تحديده تلقائياً من العنوان.</p>
        </div>

        <button type="submit" class="bg-primary hover:bg-primary-dark text-white py-3.5 rounded-xl font-bold transition shadow-sm text-center">
            🚀 نشر الإعلان الآن
        </button>
    </form>
</div>

<script>
const universities = <?= json_encode($universities, JSON_UNESCAPED_UNICODE) ?>;
const govSelect = document.getElementById('governorate');
const uniSelect = document.getElementById('university');

govSelect.addEventListener('change', () => {
    const gov = govSelect.value;
    uniSelect.innerHTML = '';

    if (!gov) {
        uniSelect.disabled = true;
        uniSelect.innerHTML = '<option value="">اختار المحافظة الأول</option>';
        return;
    }

    uniSelect.disabled = false;
    uniSelect.innerHTML = '<option value="">اختر الجامعة القريبة</option>';
    universities
        .filter((u) => u.governorate === gov)
        .forEach((u) => {
            const opt = document.createElement('option');
            opt.value = u.id;
            opt.textContent = u.name;
            uniSelect.appendChild(opt);
        });
});
</script>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const map = L.map('map').setView([26.8206, 30.8025], 6); // وسط مصر تقريباً
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
}).addTo(map);

let marker = null;
map.on('click', (e) => {
    const { lat, lng } = e.latlng;
    document.getElementById('lat').value = lat.toFixed(6);
    document.getElementById('lng').value = lng.toFixed(6);
    document.getElementById('locationText').innerHTML =
        `✅ تم تحديد الموقع بدقة (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
    document.getElementById('locationText').className = "text-xs text-green-600 font-semibold";

    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng]).addTo(map);
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
