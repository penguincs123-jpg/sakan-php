<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/distance.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT h.*, u.name AS university_name, u.lat AS university_lat, u.lng AS university_lng, u.address AS university_address,
            own.name AS owner_name, own.phone AS owner_phone
     FROM housing h
     JOIN universities u ON u.id = h.university_id
     JOIN users own ON own.id = h.owner_id
     WHERE h.id = ?'
);
$stmt->execute([$id]);
$housing = $stmt->fetch();

if (!$housing) {
    http_response_code(404);
    die('الإعلان مش موجود');
}

$images = $housing['images'] ? explode(',', $housing['images']) : [];
$features = $housing['features'] ? explode(',', $housing['features']) : [];
$whatsappDigits = $housing['whatsapp'] ? preg_replace('/[^0-9]/', '', $housing['whatsapp']) : null;
$whatsappLink = $whatsappDigits ? "https://wa.me/$whatsappDigits" : null;

// حساب المسافة لو الإحداثيات متوفرة
$distanceKm = null;
$timeEstimates = null;
if ($housing['lat'] && $housing['lng'] && $housing['university_lat'] && $housing['university_lng']) {
    $distanceKm = haversine_distance(
        (float)$housing['lat'],
        (float)$housing['lng'],
        (float)$housing['university_lat'],
        (float)$housing['university_lng']
    );
    $timeEstimates = estimate_times($distanceKm);
}

$pageTitle = $housing['title'];
include __DIR__ . '/includes/header.php';
?>

<div class="px-4 md:px-10 py-8 max-w-5xl mx-auto fade-in pb-28 md:pb-8">
    
    <!-- زر رجوع -->
    <a href="/ejar-php/listings.php" class="inline-flex items-center gap-2 text-gray-500 hover:text-primary mb-6 transition">
        <span>←</span> العودة لقائمة السكن
    </a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- العمود الأيمن: معرض الصور والتفاصيل والوصف -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- معرض الصور -->
            <?php if (!empty($images)): ?>
                <div class="relative rounded-2xl overflow-hidden bg-gray-100 shadow-sm" style="height: 380px;">
                    <?php foreach ($images as $i => $img): ?>
                        <img src="/ejar-php/<?= htmlspecialchars($img) ?>"
                             class="gallery-img absolute inset-0 w-full h-full object-cover transition-opacity duration-300 <?= $i === 0 ? 'opacity-100' : 'opacity-0 hidden' ?>"
                             data-index="<?= $i ?>" alt="صورة <?= $i + 1 ?>">
                    <?php endforeach; ?>

                    <?php if (count($images) > 1): ?>
                        <button onclick="changeSlide(-1)" class="absolute top-1/2 -translate-y-1/2 right-3 bg-white/80 hover:bg-white text-gray-800 rounded-full w-10 h-10 font-bold shadow flex items-center justify-center transition">‹</button>
                        <button onclick="changeSlide(1)" class="absolute top-1/2 -translate-y-1/2 left-3 bg-white/80 hover:bg-white text-gray-800 rounded-full w-10 h-10 font-bold shadow flex items-center justify-center transition">›</button>
                        
                        <!-- مؤشرات الصور -->
                        <div class="absolute bottom-4 left-1/2 -translate-x-1/2 flex gap-1.5 bg-black/30 px-3 py-1.5 rounded-full">
                            <?php foreach ($images as $i => $img): ?>
                                <span class="indicator w-2.5 h-2.5 rounded-full bg-white/50 cursor-pointer <?= $i === 0 ? 'bg-white' : '' ?>" onclick="goToSlide(<?= $i ?>)"></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="rounded-2xl w-full h-72 bg-gray-100 flex items-center justify-center border border-dashed border-gray-300 shadow-inner">
                    <div class="text-center text-gray-400">
                        <span class="text-5xl block mb-2">🏠</span>
                        لا توجد صور متوفرة لهذا السكن
                    </div>
                </div>
            <?php endif; ?>

            <!-- تفاصيل الإعلان والوصف -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <div class="flex flex-wrap justify-between items-start gap-4 mb-4">
                    <div>
                        <h2 class="text-2xl md:text-3xl font-extrabold text-gray-900"><?= htmlspecialchars($housing['title']) ?></h2>
                        <p class="text-gray-500 mt-2 flex items-center gap-1">
                            <span>🏛️</span>
                            الجامعة القريبة: <span class="font-semibold text-gray-800"><?= htmlspecialchars($housing['university_name']) ?></span>
                        </p>
                    </div>
                    <div class="text-left">
                        <p class="text-secondary font-extrabold text-3xl"><?= number_format($housing['price']) ?> <span class="text-sm font-normal text-gray-400">جنيه / شهرياً</span></p>
                        <span class="inline-block mt-2 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                            سكن <?= htmlspecialchars($housing['type']) ?>
                        </span>
                    </div>
                </div>

                <hr class="my-6 border-gray-100">

                <h3 class="font-bold text-lg mb-3">وصف السكن</h3>
                <p class="text-gray-700 leading-relaxed text-base whitespace-pre-line"><?= htmlspecialchars($housing['description']) ?></p>
            </div>

            <!-- المميزات والخدمات -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <h3 class="font-bold text-lg mb-4">✨ الخدمات والمميزات المتاحة</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    <div class="flex items-center gap-2 bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                        <span class="text-xl">🛏️</span>
                        <span class="text-sm font-semibold text-gray-700"><?= htmlspecialchars($housing['type']) ?></span>
                    </div>
                    <?php if ($housing['distance_from_university']): ?>
                        <div class="flex items-center gap-2 bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                            <span class="text-xl">📍</span>
                            <span class="text-sm font-semibold text-gray-700" title="المسافة المكتوبة من صاحب السكن"><?= htmlspecialchars($housing['distance_from_university']) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($features as $f): ?>
                        <?php if (trim($f) === '') continue; ?>
                        <div class="flex items-center gap-2 bg-gray-50 p-3.5 rounded-xl border border-gray-100">
                            <span class="text-xl">✅</span>
                            <span class="text-sm font-semibold text-gray-700"><?= htmlspecialchars(trim($f)) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- خطوات الحجز -->
            <div class="bg-blue-50/70 border border-blue-100 rounded-2xl p-6">
                <h3 class="font-bold text-blue-900 text-lg mb-4 flex items-center gap-2">
                    <span>💡</span> كيفية الحجز والاستعلام
                </h3>
                <ol class="space-y-4">
                    <li class="flex items-start gap-3">
                        <span class="bg-primary text-white w-6 h-6 flex items-center justify-center rounded-full text-xs font-bold mt-0.5 shrink-0">1</span>
                        <p class="text-gray-700 text-sm">راجع تفاصيل السكن والموقع الجغرافي جيداً.</p>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="bg-primary text-white w-6 h-6 flex items-center justify-center rounded-full text-xs font-bold mt-0.5 shrink-0">2</span>
                        <p class="text-gray-700 text-sm">اضغط على زر الواتساب للتحدث مباشرة مع صاحب السكن وتأكيد التفاصيل.</p>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="bg-primary text-white w-6 h-6 flex items-center justify-center rounded-full text-xs font-bold mt-0.5 shrink-0">3</span>
                        <p class="text-gray-700 text-sm">اتفقا على المعاينة ودفع العربون مباشرة. الموقع لا يتلقى أي مدفوعات حالياً.</p>
                    </li>
                </ol>
                <div class="mt-4 pt-4 border-t border-blue-100/50 text-xs text-gray-500">
                    ⚠️ تذكير: تتم عمليات الحجز والدفع والاتفاق مباشرة بين الطالب وصاحب السكن دون وساطة أو مسؤولية من الموقع.
                </div>
            </div>
        </div>

        <!-- العمود الأيسر: الخريطة الجغرافية والمسافات والاتصال -->
        <div class="space-y-6">
            
            <!-- كارت الموقع والمسافات -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                    <span>🗺️</span> الموقع الجغرافي والمسافة
                </h3>

                <?php if ($housing['lat'] && $housing['lng']): ?>
                    <!-- مكان الخريطة -->
                    <div id="detailMap" class="rounded-xl border border-gray-200 overflow-hidden mb-4" style="height: 250px;"></div>
                    
                    <?php if ($distanceKm !== null): ?>
                        <div class="space-y-3.5 bg-gray-50 p-4 rounded-xl border border-gray-100">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-500 flex items-center gap-1.5">
                                    <span>📍</span> المسافة الفعلية للجامعة:
                                </span>
                                <span class="font-extrabold text-gray-900"><?= format_distance($distanceKm) ?></span>
                            </div>
                            <div class="flex justify-between items-center text-sm border-t border-gray-200/50 pt-2.5">
                                <span class="text-gray-500 flex items-center gap-1.5">
                                    <span>🚶</span> وقت المشي التقريبي:
                                </span>
                                <span class="font-bold text-gray-700"><?= $timeEstimates['walk'] ?></span>
                            </div>
                            <div class="flex justify-between items-center text-sm border-t border-gray-200/50 pt-2.5">
                                <span class="text-gray-500 flex items-center gap-1.5">
                                    <span>🚗</span> وقت القيادة التقريبي:
                                </span>
                                <span class="font-bold text-gray-700"><?= $timeEstimates['drive'] ?></span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <a href="https://www.google.com/maps/dir/?api=1&origin=<?= $housing['lat'] ?>,<?= $housing['lng'] ?>&destination=<?= $housing['university_lat'] ?>,<?= $housing['university_lng'] ?>&travelmode=walking"
                               target="_blank"
                               class="w-full text-center bg-gray-100 hover:bg-gray-200 text-gray-700 py-2.5 rounded-lg text-sm font-semibold flex items-center justify-center gap-2 transition">
                                <span>🗺️</span> الحصول على اتجاهات خرائط جوجل
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="bg-orange-50 text-orange-700 p-3 rounded-xl text-xs border border-orange-100">
                            ⚠️ إحداثيات الجامعة غير متوفرة لحساب المسافة بدقة.
                        </div>
                    <?php endif; ?>

                    <?php if ($housing['address']): ?>
                        <p class="text-xs text-gray-500 mt-3">📍 العنوان: <?= htmlspecialchars($housing['address']) ?></p>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="bg-gray-50 border border-dashed border-gray-200 rounded-xl p-6 text-center text-gray-400">
                        <span class="text-3xl block mb-2">🗺️</span>
                        لم يقم صاحب السكن بتحديد موقعه الجغرافي على الخريطة
                    </div>
                <?php endif; ?>
            </div>

            <!-- كارت صاحب السكن والاتصال -->
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
                <h3 class="font-bold text-lg mb-4">👤 بيانات المعلن</h3>
                <div class="flex items-center gap-3.5 mb-4">
                    <div class="w-12 h-12 bg-primary/10 text-primary rounded-full flex items-center justify-center font-bold text-lg">
                        <?= mb_substr($housing['owner_name'], 0, 1) ?>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900"><?= htmlspecialchars($housing['owner_name']) ?></h4>
                        <p class="text-xs text-gray-400">مالك السكن</p>
                    </div>
                </div>

                <?php if ($whatsappLink): ?>
                    <a href="<?= $whatsappLink ?>" target="_blank" rel="noreferrer"
                       class="w-full text-center bg-secondary hover:bg-secondary-dark text-white py-3.5 rounded-xl font-bold flex items-center justify-center gap-2 shadow-sm transition">
                        <span>💬</span> تواصل عبر واتساب للتأكيد
                    </a>
                <?php else: ?>
                    <div class="text-center text-gray-400 text-sm py-2">
                        صاحب السكن لم يسجل رقم واتساب للتواصل المباشر.
                    </div>
                <?php endif; ?>
                
                <?php if ($housing['owner_phone']): ?>
                    <a href="tel:<?= htmlspecialchars($housing['owner_phone']) ?>" 
                       class="w-full text-center border border-gray-200 hover:bg-gray-50 text-gray-700 py-3 rounded-xl font-semibold flex items-center justify-center gap-2 mt-3 transition text-sm">
                        <span>📞</span> اتصال هاتفي مباشر
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- الاتصال الهاتفي السريع للهواتف فقط -->
<?php if ($whatsappLink): ?>
    <div class="fixed bottom-0 left-0 right-0 md:hidden bg-white border-t border-gray-100 p-4 z-40 shadow-lg">
        <a href="<?= $whatsappLink ?>" target="_blank" rel="noreferrer"
           class="block text-center bg-secondary hover:bg-secondary-dark text-white py-3.5 rounded-xl font-bold transition shadow">
            💬 تواصل عبر واتساب لحجز السكن
        </a>
    </div>
<?php endif; ?>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('.gallery-img');
const indicators = document.querySelectorAll('.indicator');

function changeSlide(dir) {
    if (!slides.length) return;
    slides[currentSlide].classList.add('opacity-0', 'hidden');
    slides[currentSlide].classList.remove('opacity-100');
    if (indicators[currentSlide]) indicators[currentSlide].classList.remove('bg-white');

    currentSlide = (currentSlide + dir + slides.length) % slides.length;

    slides[currentSlide].classList.remove('opacity-0', 'hidden');
    slides[currentSlide].classList.add('opacity-100');
    if (indicators[currentSlide]) indicators[currentSlide].classList.add('bg-white');
}

function goToSlide(index) {
    if (!slides.length || index < 0 || index >= slides.length) return;
    slides[currentSlide].classList.add('opacity-0', 'hidden');
    slides[currentSlide].classList.remove('opacity-100');
    if (indicators[currentSlide]) indicators[currentSlide].classList.remove('bg-white');

    currentSlide = index;

    slides[currentSlide].classList.remove('opacity-0', 'hidden');
    slides[currentSlide].classList.add('opacity-100');
    if (indicators[currentSlide]) indicators[currentSlide].classList.add('bg-white');
}
</script>

<?php if ($housing['lat'] && $housing['lng']): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const hLat = <?= (float)$housing['lat'] ?>;
    const hLng = <?= (float)$housing['lng'] ?>;
    const uLat = <?= $housing['university_lat'] ? (float)$housing['university_lat'] : 'null' ?>;
    const uLng = <?= $housing['university_lng'] ? (float)$housing['university_lng'] : 'null' ?>;

    const map = L.map('detailMap', { scrollWheelZoom: false });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(map);

    // ماركر السكن
    const housingMarker = L.marker([hLat, hLng]).addTo(map)
        .bindPopup("<b>📍 موقع السكن الحالي</b>");

    if (uLat !== null && uLng !== null) {
        // ماركر الجامعة
        const uniMarker = L.marker([uLat, uLng]).addTo(map)
            .bindPopup("<b>🏛️ " + <?= json_encode($housing['university_name'], JSON_UNESCAPED_UNICODE) ?> + "</b>");

        // رسم الخط بين السكن والجامعة
        const polyline = L.polyline([[hLat, hLng], [uLat, uLng]], {
            color: '#2563EB',
            weight: 3,
            dashArray: '5, 10',
            opacity: 0.8
        }).addTo(map);

        // ملاءمة حجم الخريطة لمشاهدة الماركرين
        const bounds = L.latLngBounds([[hLat, hLng], [uLat, uLng]]);
        map.fitBounds(bounds, { padding: [40, 40] });
    } else {
        // في حالة عدم توفر إحداثيات الجامعة، نركز فقط على السكن
        map.setView([hLat, hLng], 15);
    }
</script>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
