<?php
require_once __DIR__ . '/includes/auth.php';

// كل المحافظات اللي فيها جامعات (عشان القائمة الأولى)
$governorates = $pdo->query('SELECT DISTINCT governorate FROM universities ORDER BY governorate')
    ->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'الرئيسية';
include __DIR__ . '/includes/header.php';
?>

<main class="fade-in">
    <section class="bg-gradient-to-b from-blue-50 to-white px-4 py-20 text-center">
        <h1 class="text-4xl md:text-5xl font-extrabold mb-4 text-gray-900">
            سكنك الجامعي… أسهل من أي وقت
        </h1>
        <p class="text-gray-600 text-lg mb-10">اعرف، قارن، واحجز سكن قريب من جامعتك.</p>

        <div class="flex flex-wrap justify-center gap-3 mb-12">
            <a href="/ejar-php/listings.php" class="bg-primary hover:bg-primary-dark text-white px-8 py-3 rounded-full font-bold shadow">
                شوف السكن المتاح
            </a>
            <a href="/ejar-php/contact.php" class="bg-white border border-gray-300 hover:border-primary text-gray-700 px-8 py-3 rounded-full font-bold">
                تواصل معنا
            </a>
        </div>

        <?php if (empty($governorates)): ?>
            <p class="text-red-600 mb-4">
                لسه مفيش جامعات مضافة في قاعدة البيانات. شغّل ملف <code>seed.php</code> الأول.
            </p>
        <?php endif; ?>

        <form action="/ejar-php/universities.php" method="GET" class="bg-white shadow-lg p-6 rounded-2xl flex flex-wrap gap-4 justify-center max-w-2xl mx-auto">
            <select name="governorate" id="governorate" class="border p-3 rounded-lg flex-1 min-w-[160px]">
                <option value="">اختر المحافظة</option>
                <?php foreach ($governorates as $g): ?>
                    <option value="<?= htmlspecialchars($g) ?>"><?= htmlspecialchars($g) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="type" class="border p-3 rounded-lg flex-1 min-w-[140px]">
                <option value="">نوع السكن</option>
                <option value="ولاد">ولاد</option>
                <option value="بنات">بنات</option>
                <option value="مشترك">مشترك</option>
            </select>

            <button type="submit" class="bg-accent hover:bg-accent-dark text-white px-8 py-3 rounded-lg font-bold">
                ابحث
            </button>
        </form>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
