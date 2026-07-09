<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['owner']);

$user = current_user();

// جلب الإعلانات الخاصة بالمالك
$stmt = $pdo->prepare(
    'SELECT h.*, u.name AS university_name, u.governorate FROM housing h
     JOIN universities u ON u.id = h.university_id
     WHERE h.owner_id = ? ORDER BY h.created_at DESC'
);
$stmt->execute([$user['id']]);
$housings = $stmt->fetchAll();

// حساب الإحصائيات البسيطة للمالك
$totalListings = count($housings);
$availableCount = 0;
$rentedCount = 0;
foreach ($housings as $h) {
    if ($h['is_available']) {
        $availableCount++;
    } else {
        $rentedCount++;
    }
}

// تفعيل أو تعطيل توفر الإعلان
if (isset($_GET['toggle_avail'])) {
    $id = (int)$_GET['toggle_avail'];
    // التأكد من ملكية الإعلان قبل التعديل
    $check = $pdo->prepare('SELECT id FROM housing WHERE id = ? AND owner_id = ?');
    $check->execute([$id, $user['id']]);
    if ($check->fetch()) {
        $update = $pdo->prepare('UPDATE housing SET is_available = NOT is_available WHERE id = ?');
        $update->execute([$id]);
        header('Location: /ejar-php/owner/dashboard.php?success=1');
        exit;
    }
}

$successMsg = '';
if (isset($_GET['success'])) {
    $successMsg = 'تم حفظ التعديل بنجاح ✅';
}

$pageTitle = 'لوحة تحكم المالك - إعلاناتي';
include __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gray-50 px-6 md:px-10 py-8 max-w-7xl mx-auto fade-in">
    
    <!-- رأس الصفحة -->
    <div class="flex flex-wrap justify-between items-center mb-8 gap-4">
        <div>
            <h2 class="text-3xl font-extrabold text-gray-900">👤 إعلاناتي وسكن الطلاب</h2>
            <p class="text-gray-500 text-sm mt-1">مرحباً بك يا <span class="font-bold text-primary"><?= htmlspecialchars($user['name']) ?></span>، يمكنك إدارة شققك وغرفك السكنية من هنا.</p>
        </div>
        <a href="/ejar-php/owner/add-listing.php" class="bg-primary hover:bg-primary-dark text-white px-6 py-3 rounded-xl font-bold shadow-sm transition">
            ➕ إضافة إعلان سكن جديد
        </a>
    </div>

    <?php if ($successMsg): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 p-4 rounded-xl mb-6">
            <?= htmlspecialchars($successMsg) ?>
        </div>
    <?php endif; ?>

    <!-- بطاقات الإحصائيات -->
    <div class="grid grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center">
            <span class="text-3xl mb-1">🏠</span>
            <span class="text-3xl font-black text-gray-800"><?= $totalListings ?></span>
            <span class="text-xs text-gray-400 mt-1">إجمالي الإعلانات</span>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center">
            <span class="text-3xl mb-1">🟢</span>
            <span class="text-3xl font-black text-green-600"><?= $availableCount ?></span>
            <span class="text-xs text-gray-400 mt-1">متاح للطلاب حالياً</span>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-center justify-center text-center">
            <span class="text-3xl mb-1">🔴</span>
            <span class="text-3xl font-black text-red-500"><?= $rentedCount ?></span>
            <span class="text-xs text-gray-400 mt-1">تم تأجيره / غير متوفر</span>
        </div>
    </div>

    <!-- قائمة الإعلانات -->
    <div class="bg-white rounded-2xl p-6 shadow-sm border border-gray-100">
        <h3 class="font-bold text-lg text-gray-800 mb-6 flex items-center gap-2">
            <span>📋</span> قائمة الإعلانات الحالية (<?= count($housings) ?>)
        </h3>

        <?php if (empty($housings)): ?>
            <div class="text-center py-12 text-gray-400 border border-dashed border-gray-200 rounded-xl">
                <span class="text-5xl block mb-2">🏘️</span>
                أنت لم تقم بإضافة أي إعلانات سكن بعد.
                <a href="/ejar-php/owner/add-listing.php" class="text-primary font-bold hover:underline block mt-2">أضف إعلانك الأول الآن!</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <?php foreach ($housings as $h): 
                    $images = $h['images'] ? explode(',', $h['images']) : [];
                    $firstImg = $images[0] ?? null;
                ?>
                    <div class="border border-gray-100 rounded-2xl p-4 flex gap-4 hover:shadow-md transition bg-gray-50/50">
                        <img 
                            src="<?= $firstImg ? '/ejar-php/' . htmlspecialchars($firstImg) : 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=150&q=80' ?>"
                            class="w-24 h-24 object-cover rounded-xl border border-gray-200 shrink-0" 
                            alt="سكن"
                        >
                        <div class="flex flex-col justify-between w-full">
                            <div>
                                <div class="flex justify-between items-start gap-2">
                                    <h4 class="font-bold text-gray-800 text-base line-clamp-1"><?= htmlspecialchars($h['title']) ?></h4>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0 <?= $h['is_available'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600' ?>">
                                        <?= $h['is_available'] ? 'متاح' : 'مؤجر' ?>
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">🏛️ <?= htmlspecialchars($h['university_name']) ?> (<?= htmlspecialchars($h['governorate']) ?>)</p>
                                <p class="text-sm font-extrabold text-secondary mt-1.5"><?= number_format($h['price']) ?> جنيه / شهرياً</p>
                            </div>
                            
                            <div class="flex justify-between items-center mt-3 pt-2.5 border-t border-gray-200/50 text-xs">
                                <div class="flex gap-3">
                                    <a href="/ejar-php/owner/edit-listing.php?id=<?= $h['id'] ?>" class="text-blue-600 font-bold hover:underline">✏️ تعديل</a>
                                    <form method="POST" action="/ejar-php/owner/delete-listing.php" style="display:inline"
                                          onsubmit="return confirm('متأكد عايز تحذف الإعلان ده نهائياً؟')">
                                        <input type="hidden" name="id" value="<?= $h['id'] ?>">
                                        <button type="submit" class="text-red-600 font-bold bg-transparent border-0 cursor-pointer p-0 hover:underline">🗑️ حذف</button>
                                    </form>
                                </div>
                                <a href="?toggle_avail=<?= $h['id'] ?>" class="text-gray-500 hover:text-gray-800 font-semibold bg-white border border-gray-200 px-2.5 py-1 rounded-lg transition">
                                    ⚙️ تغيير الحالة لـ <?= $h['is_available'] ? 'مؤجر' : 'متاح' ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
