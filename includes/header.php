<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - StudentSakan' : 'StudentSakan' ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { DEFAULT: '#2563EB', dark: '#1D4ED8' },
                        secondary: { DEFAULT: '#22C55E', dark: '#16A34A' },
                        accent: { DEFAULT: '#F97316', dark: '#EA580C' },
                    },
                },
            },
        };
    </script>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        body { font-family: 'Cairo', 'Tajawal', sans-serif; }
        .card-hover { transition: transform .2s ease, box-shadow .2s ease; }
        .card-hover:hover { transform: translateY(-4px); box-shadow: 0 10px 25px rgba(0,0,0,.08); }
        .fade-in { animation: fadeIn .5s ease both; }
        @keyframes fadeIn { from { opacity:0; transform: translateY(8px);} to {opacity:1; transform:none;} }
    </style>
</head>
<body class="bg-gray-50 text-gray-900">

<nav class="flex justify-between items-center px-6 md:px-10 py-4 bg-white shadow-sm sticky top-0 z-40 flex-wrap gap-3">
    <a href="/ejar-php/index.php" class="text-2xl font-extrabold text-primary">StudentSakan</a>

    <div class="hidden md:flex items-center gap-6 text-gray-600 font-medium">
        <a href="/ejar-php/index.php" class="hover:text-primary">الرئيسية</a>
        <a href="/ejar-php/listings.php" class="hover:text-primary">السكن</a>
        <a href="/ejar-php/tips.php" class="hover:text-primary">نصائح للطلبة</a>
        <a href="/ejar-php/contact.php" class="hover:text-primary">تواصل معنا</a>
    </div>

    <div class="flex items-center gap-3 flex-wrap">
        <?php if (!$user): ?>
            <a href="/ejar-php/login.php" class="text-gray-700 text-sm">تسجيل دخول</a>
            <a href="/ejar-php/register.php" class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-full text-sm font-bold">حساب جديد</a>
        <?php else: ?>
            <?php if ($user['role'] === 'owner'): ?>
                <a href="/ejar-php/owner/dashboard.php" class="text-gray-700 text-sm">إعلاناتي</a>
            <?php endif; ?>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="/ejar-php/admin/universities.php" class="text-gray-700 text-sm">إدارة الجامعات</a>
            <?php endif; ?>
            <span class="text-gray-500 text-sm hidden sm:inline">أهلاً <?= htmlspecialchars($user['name']) ?></span>
            <a href="/ejar-php/logout.php" class="text-red-600 text-sm">خروج</a>
        <?php endif; ?>
        <a href="/ejar-php/listings.php" class="bg-accent hover:bg-accent-dark text-white px-4 py-2 rounded-full text-sm font-bold">احجز الآن</a>
    </div>
</nav>
