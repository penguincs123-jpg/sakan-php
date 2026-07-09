<?php
/**
 * كارت عرض إعلان سكن بالتصميم الجديد والمطوّر
 * لازم يكون متغير $h متاح قبل ما تعمل include للملف ده (صف من نتيجة استعلام housing)
 */
$images = $h['images'] ? explode(',', $h['images']) : [];
$image = $images[0] ?? null;
$features = $h['features'] ? explode(',', $h['features']) : [];
$featuresText = implode(' ', $features);

$hasWifi = (strpos($featuresText, 'واي فاي') !== false) || (stripos($featuresText, 'wifi') !== false) || (stripos($featuresText, 'إنترنت') !== false);
$hasAC = (strpos($featuresText, 'تكييف') !== false) || (stripos($featuresText, 'ac') !== false) || (stripos($featuresText, 'تكيف') !== false);

// حساب المسافة لو الإحداثيات متوفرة
$distanceKm = null;
if (isset($h['lat'], $h['lng'], $h['university_lat'], $h['university_lng']) && 
    $h['lat'] && $h['lng'] && $h['university_lat'] && $h['university_lng']) {
    require_once __DIR__ . '/distance.php';
    $distanceKm = haversine_distance(
        (float)$h['lat'],
        (float)$h['lng'],
        (float)$h['university_lat'],
        (float)$h['university_lng']
    );
}
?>
<div class="card-hover bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col justify-between h-full">
    <div>
        <!-- صورة السكن وشارة السعر/النوع -->
        <div class="relative">
            <img
                src="<?= $image ? '/ejar-php/' . htmlspecialchars($image) : '/ejar-php/uploads/placeholder.jpg' ?>"
                loading="lazy"
                class="w-full h-48 object-cover"
                alt="<?= htmlspecialchars($h['title']) ?>"
                onerror="this.src='https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=400&q=80'"
            >
            <div class="absolute top-3 right-3 bg-black/60 backdrop-blur-sm text-white px-2.5 py-1 rounded-full text-xs font-bold">
                سكن <?= htmlspecialchars($h['type']) ?>
            </div>
            
            <?php if ($distanceKm !== null): ?>
                <div class="absolute bottom-3 left-3 bg-primary/95 text-white px-2.5 py-1 rounded-lg text-xs font-semibold flex items-center gap-1 shadow">
                    <span>📍</span> <?= format_distance($distanceKm) ?> من الجامعة
                </div>
            <?php endif; ?>
        </div>

        <!-- محتويات الكارت -->
        <div class="p-5">
            <h4 class="font-bold text-gray-800 text-lg mb-1.5 line-clamp-1" title="<?= htmlspecialchars($h['title']) ?>">
                <?= htmlspecialchars($h['title']) ?>
            </h4>

            <?php if (!empty($h['university_name'])): ?>
                <p class="text-gray-500 text-xs mb-3 flex items-center gap-1">
                    <span>🏛️</span> <?= htmlspecialchars($h['university_name']) ?>
                </p>
            <?php endif; ?>

            <div class="flex items-baseline gap-1.5 mb-3.5">
                <span class="text-secondary font-extrabold text-xl"><?= number_format($h['price']) ?></span>
                <span class="text-gray-400 text-xs">جنيه / شهريًا</span>
            </div>

            <!-- الخدمات المميزة في الكارت -->
            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 mb-4 border-t border-gray-50 pt-3">
                <span class="bg-gray-50 px-2 py-1 rounded border border-gray-100/60">🛏️ <?= htmlspecialchars($h['type']) ?></span>
                <?php if ($hasWifi): ?>
                    <span class="bg-blue-50/50 text-blue-700 px-2 py-1 rounded border border-blue-100/40">📶 واي فاي</span>
                <?php endif; ?>
                <?php if ($hasAC): ?>
                    <span class="bg-orange-50/50 text-orange-700 px-2 py-1 rounded border border-orange-100/40">❄️ تكييف</span>
                <?php endif; ?>
                <?php if ($h['distance_from_university']): ?>
                    <span class="bg-gray-50 px-2 py-1 rounded border border-gray-100/60" title="الوصف المكتوب للمسافة">⏱️ <?= htmlspecialchars($h['distance_from_university']) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- الأزرار السفلية للكارت -->
    <div class="p-5 pt-0 grid grid-cols-2 gap-2">
        <a href="/ejar-php/housing.php?id=<?= $h['id'] ?>"
           class="col-span-2 text-center bg-primary hover:bg-primary-dark text-white py-2.5 rounded-xl text-sm font-bold shadow-sm transition">
            عرض التفاصيل 🏠
        </a>
        
        <?php if (isset($h['lat'], $h['lng']) && $h['lat'] && $h['lng']): ?>
            <a href="https://www.google.com/maps/dir/?api=1&destination=<?= $h['lat'] ?>,<?= $h['lng'] ?>&travelmode=walking"
               target="_blank"
               class="text-center border border-gray-200 hover:bg-gray-50 text-gray-600 py-2 rounded-lg text-xs font-semibold flex items-center justify-center gap-1 transition">
                🚀 الاتجاهات
            </a>
            <a href="/ejar-php/housing.php?id=<?= $h['id'] ?>#detailMap"
               class="text-center border border-gray-200 hover:bg-gray-50 text-gray-600 py-2 rounded-lg text-xs font-semibold flex items-center justify-center gap-1 transition">
                🗺️ الخريطة
            </a>
        <?php endif; ?>
    </div>
</div>
