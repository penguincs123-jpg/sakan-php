<?php
require_once __DIR__ . '/includes/auth.php';

$tips = [
    ['title' => 'حدد ميزانيتك الأول', 'text' => 'قبل ما تدور على سكن، اتفق مع أهلك على ميزانية شهرية واضحة عشان متتفاجئش بعدين.'],
    ['title' => 'شوف السكن بعينك لو قدرت', 'text' => 'الصور مفيدة بس معوضتش عن معاينة حقيقية أو سؤال طالب ساكن هناك قبلك.'],
    ['title' => 'اسأل عن المرافق كلها', 'text' => 'واي فاي، مياه، كهرباء، وهل فيها فواتير منفصلة ولا داخلة في الإيجار.'],
    ['title' => 'اكتب أي اتفاق ماديًا', 'text' => 'حتى لو الاتفاق بسيط، حاول توثقه برسالة واتساب أو ورقة بسيطة فيها التاريخ والمبلغ.'],
    ['title' => 'قرب من الجامعة مش كل حاجة', 'text' => 'أحيانًا سكن أبعد شوية بس أرخص وأحسن يبقى قرار أذكى، خصوصًا لو المواصلات سهلة.'],
];

$pageTitle = 'نصائح للطلبة';
include __DIR__ . '/includes/header.php';
?>

<div class="px-6 md:px-10 py-12 max-w-3xl mx-auto fade-in">
    <h2 class="text-3xl font-extrabold mb-8 text-center">نصائح قبل ما تحجز سكن</h2>

    <div class="space-y-5">
        <?php foreach ($tips as $i => $tip): ?>
            <div class="bg-white rounded-2xl shadow-sm p-5 flex gap-4">
                <span class="bg-primary text-white w-9 h-9 flex-shrink-0 flex items-center justify-center rounded-full font-bold">
                    <?= $i + 1 ?>
                </span>
                <div>
                    <h3 class="font-bold mb-1"><?= htmlspecialchars($tip['title']) ?></h3>
                    <p class="text-gray-600 text-sm"><?= htmlspecialchars($tip['text']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
