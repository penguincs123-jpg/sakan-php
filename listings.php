<?php
require_once __DIR__ . '/includes/auth.php';

$governorate = trim($_GET['governorate'] ?? '');
$universityId = (int) ($_GET['university'] ?? 0);
$type = trim($_GET['type'] ?? '');
$view = trim($_GET['view'] ?? 'list'); // 'list' or 'map'

$governorates = $pdo->query('SELECT DISTINCT governorate FROM universities ORDER BY governorate')->fetchAll(PDO::FETCH_COLUMN);

$uniQuery = 'SELECT id, name, governorate FROM universities';
$uniParams = [];
if ($governorate !== '') {
    $uniQuery .= ' WHERE governorate = ?';
    $uniParams[] = $governorate;
}
$uniQuery .= ' ORDER BY name';
$stmt = $pdo->prepare($uniQuery);
$stmt->execute($uniParams);
$universitiesForFilter = $stmt->fetchAll();

$sql = 'SELECT h.*, u.name AS university_name, u.lat AS university_lat, u.lng AS university_lng FROM housing h
        JOIN universities u ON u.id = h.university_id
        WHERE h.is_available = 1';
$params = [];

if ($governorate !== '') {
    $sql .= ' AND u.governorate = ?';
    $params[] = $governorate;
}
if ($universityId > 0) {
    $sql .= ' AND h.university_id = ?';
    $params[] = $universityId;
}
if ($type !== '') {
    $sql .= ' AND h.type = ?';
    $params[] = $type;
}
$sql .= ' ORDER BY h.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$housings = $stmt->fetchAll();

$pageTitle = 'كل السكن المتاح';
include __DIR__ . '/includes/header.php';
?>

<div class="px-6 md:px-10 py-10 fade-in max-w-7xl mx-auto">
    <div class="flex flex-wrap justify-between items-center mb-6 gap-4">
        <div>
            <h2 class="text-3xl font-extrabold text-gray-900">🏠 كل السكن المتاح للطلاب</h2>
            <p class="text-sm text-gray-500 mt-1">ابحث واعثر على سكن مثالي بالقرب من جامعتك</p>
        </div>
        
        <!-- أزرار تبديل طريقة العرض -->
        <div class="flex bg-gray-100 p-1 rounded-xl border border-gray-200">
            <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'list'])) ?>"
               class="px-4 py-2 rounded-lg text-sm font-bold transition flex items-center gap-1.5 <?= $view === 'list' ? 'bg-white text-primary shadow-sm' : 'text-gray-600 hover:text-gray-900' ?>">
                <span>📋</span> القائمة
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'map'])) ?>"
               class="px-4 py-2 rounded-lg text-sm font-bold transition flex items-center gap-1.5 <?= $view === 'map' ? 'bg-white text-primary shadow-sm' : 'text-gray-600 hover:text-gray-900' ?>">
                <span>🗺️</span> الخريطة التفاعلية
            </a>
        </div>
    </div>

    <!-- نموذج الفلترة والبحث -->
    <form method="GET" class="bg-white shadow-sm border border-gray-100 p-4 rounded-2xl flex flex-wrap gap-3 mb-8">
        <input type="hidden" name="view" value="<?= htmlspecialchars($view) ?>">
        
        <select name="governorate" class="border border-gray-300 p-2.5 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none" onchange="this.form.submit()">
            <option value="">كل المحافظات</option>
            <?php foreach ($governorates as $g): ?>
                <option value="<?= htmlspecialchars($g) ?>" <?= $g === $governorate ? 'selected' : '' ?>><?= htmlspecialchars($g) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="university" class="border border-gray-300 p-2.5 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none flex-1 min-w-[200px]">
            <option value="">كل الجامعات</option>
            <?php foreach ($universitiesForFilter as $u): ?>
                <option value="<?= $u['id'] ?>" <?= $u['id'] == $universityId ? 'selected' : '' ?>><?= htmlspecialchars($u['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="type" class="border border-gray-300 p-2.5 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:border-primary outline-none">
            <option value="">كل الأنواع</option>
            <option value="ولاد" <?= $type === 'ولاد' ? 'selected' : '' ?>>ولاد</option>
            <option value="بنات" <?= $type === 'بنات' ? 'selected' : '' ?>>بنات</option>
            <option value="مشترك" <?= $type === 'مشترك' ? 'selected' : '' ?>>مشترك</option>
        </select>

        <button type="submit" class="bg-primary hover:bg-primary-dark text-white px-8 py-2.5 rounded-lg font-bold transition shadow-sm">
            تطبيق الفلترة 🔍
        </button>
        
        <?php if ($governorate || $universityId || $type): ?>
            <a href="?view=<?= $view ?>" class="border border-gray-300 text-gray-600 px-6 py-2.5 rounded-lg text-sm font-semibold flex items-center justify-center hover:bg-gray-50 transition">
                إعادة ضبط
            </a>
        <?php endif; ?>
    </form>

    <!-- عرض النتائج -->
    <?php if (empty($housings)): ?>
        <div class="bg-white border border-gray-100 rounded-2xl p-12 text-center shadow-sm">
            <span class="text-5xl block mb-3">📭</span>
            <h3 class="font-bold text-lg text-gray-700">مفيش سكن متاح بالفلاتر دي دلوقتي</h3>
            <p class="text-gray-400 text-sm mt-1">جرب تغيّر خيارات البحث أو الفلترة أو تصفح المحافظات الأخرى.</p>
        </div>
    <?php else: ?>
        
        <?php if ($view === 'list'): ?>
            <!-- عرض كقائمة كروت -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($housings as $h): include __DIR__ . '/includes/housing-card.php'; endforeach; ?>
            </div>
        <?php else: ?>
            <!-- عرض على الخريطة التفاعلية -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-3">
                <div id="listingsMap" class="rounded-xl overflow-hidden" style="height: 600px; min-height: 50vh;"></div>
            </div>
            
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <script>
                // إحداثيات مركز الخريطة الافتراضي (وسط مصر)
                const map = L.map('listingsMap').setView([26.8206, 30.8025], 6);
                
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                }).addTo(map);

                const markers = [];
                const housingsData = <?= json_encode(array_map(function($h) {
                    $imgs = $h['images'] ? explode(',', $h['images']) : [];
                    $firstImg = $imgs[0] ?? null;
                    return [
                        'id' => $h['id'],
                        'title' => $h['title'],
                        'price' => number_format($h['price']),
                        'type' => $h['type'],
                        'university_name' => $h['university_name'],
                        'lat' => $h['lat'] ? (float)$h['lat'] : null,
                        'lng' => $h['lng'] ? (float)$h['lng'] : null,
                        'image' => $firstImg ? '/ejar-php/' . $firstImg : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=300&q=80'
                    ];
                }, $housings), JSON_UNESCAPED_UNICODE) ?>;

                housingsData.forEach(h => {
                    if (h.lat && h.lng) {
                        const popupContent = `
                            <div class="text-right flex flex-col gap-2 p-1 max-w-[200px]" style="font-family: Cairo, Tajawal, sans-serif;">
                                <img src="${h.image}" class="w-full h-24 object-cover rounded-lg">
                                <h4 class="font-bold text-gray-800 text-sm m-0 line-clamp-1">${h.title}</h4>
                                <p class="text-gray-500 text-xs m-0">🏛️ ${h.university_name}</p>
                                <div class="flex justify-between items-center gap-2 mt-1">
                                    <span class="text-green-600 font-extrabold text-sm">${h.price} ج/شهر</span>
                                    <span class="bg-blue-50 text-blue-700 text-[10px] px-1.5 py-0.5 rounded font-bold">سكن ${h.type}</span>
                                </div>
                                <a href="/ejar-php/housing.php?id=${h.id}" target="_blank" 
                                   class="block text-center bg-primary text-white py-1.5 rounded-lg text-xs font-bold mt-1 text-decoration-none">
                                    عرض السكن 🏠
                                </a>
                            </div>
                        `;

                        const marker = L.marker([h.lat, h.lng]).addTo(map)
                            .bindPopup(popupContent);
                        markers.push(marker);
                    }
                });

                // ملاءمة حجم الخريطة لمشاهدة جميع الماركرز
                if (markers.length > 0) {
                    const group = new L.featureGroup(markers);
                    map.fitBounds(group.getBounds(), { padding: [50, 50] });
                }
            </script>
        <?php endif; ?>
        
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
