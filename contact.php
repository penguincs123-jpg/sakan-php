<?php
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'تواصل معنا';
include __DIR__ . '/includes/header.php';
?>

<div class="px-6 md:px-10 py-16 max-w-lg mx-auto text-center fade-in">
    <h2 class="text-3xl font-extrabold mb-4">تواصل معنا</h2>
    <p class="text-gray-600 mb-8">
        عندك سؤال، اقتراح، أو مشكلة في الموقع؟ إحنا هنا نساعدك.
    </p>

    <div class="bg-white rounded-2xl shadow-sm p-6 flex flex-col gap-4">
        <a href="mailto:support@studentsakan.com" class="text-primary font-bold">
            📧 support@studentsakan.com
        </a>
        <a href="https://wa.me/201123822009" target="_blank" rel="noreferrer" class="text-secondary font-bold">
            💬 تواصل معانا على واتساب (+20 112 382 2009)
        </a>
    </div>

    <p class="text-xs text-gray-400 mt-6">
        (البيانات دي مثال بس - غيّرها ببيانات التواصل الحقيقية بتاعتك في الملف ده)
    </p>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
