<?php
/**
 * seed-test-data.php
 * يضيف مستخدمين تجريبيين وإعلانات سكن مع إحداثياتها لتجربة الموقع مباشرة.
 */
require_once __DIR__ . '/config/db.php';

echo "Starting seeding test data...\n";

// 1. إضافة المستخدمين التجريبيين
$users = [
    [
        'name' => 'طالب تجريبي',
        'email' => 'student@sakan.com',
        'password' => password_hash('123456', PASSWORD_DEFAULT),
        'phone' => '01011111111',
        'role' => 'student'
    ],
    [
        'name' => 'صاحب سكن تجريبي',
        'email' => 'owner@sakan.com',
        'password' => password_hash('123456', PASSWORD_DEFAULT),
        'phone' => '01222222222',
        'role' => 'owner'
    ],
    [
        'name' => 'أدمن النظام',
        'email' => 'admin@sakan.com',
        'password' => password_hash('123456', PASSWORD_DEFAULT),
        'phone' => '01555555555',
        'role' => 'admin'
    ]
];

$checkUser = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$insertUser = $pdo->prepare('INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)');

$userIds = [];
foreach ($users as $u) {
    $checkUser->execute([$u['email']]);
    $row = $checkUser->fetch();
    if ($row) {
        echo "User {$u['email']} already exists. Skipping.\n";
        $userIds[$u['role']] = $row['id'];
    } else {
        $insertUser->execute([$u['name'], $u['email'], $u['password'], $u['phone'], $u['role']]);
        $userIds[$u['role']] = $pdo->lastInsertId();
        echo "User {$u['email']} created successfully.\n";
    }
}

// 2. الحصول على معرفات بعض الجامعات لتوزيع الإعلانات عليها
$uniList = [
    'جامعة القاهرة' => 'Cairo',
    'جامعة عين شمس' => 'Ain Shams',
    'الجامعة الأمريكية بالقاهرة' => 'AUC'
];

$uniIds = [];
$getUni = $pdo->prepare('SELECT id, name FROM universities WHERE name = ?');
foreach ($uniList as $uniName => $key) {
    $getUni->execute([$uniName]);
    $row = $getUni->fetch();
    if ($row) {
        $uniIds[$key] = $row['id'];
    }
}

// لو الجامعات مش موجودة في قاعدة البيانات لأي سبب (مثلاً لسه متمش تشغيل seed.php)
if (empty($uniIds)) {
    echo "Universities not found. Please run seed.php and seed-coords.php first.\n";
    exit;
}

$ownerId = $userIds['owner'];

// 3. إضافة إعلانات السكن التجريبية
$listings = [
    [
        'title' => 'شقة مفروشة غرفتين بجوار جامعة القاهرة مباشرة',
        'description' => "شقة سكنية ممتازة ومفروشة بالكامل تقع في الطابق الثالث. قريبة جداً من محطة المترو ومن البوابة الرئيسية لجامعة القاهرة.\nتتكون من:\n- غرفتين نوم (كل غرفة سريرين)\n- ريسبشن واسع مع شاشة تليفزيون\n- مطبخ مجهز بالكامل (ثلاجة، بوتاجاز، غسالة)\n- حمام نظيف وسخان مياه\nالسكن مخصص للطلبة (ذكور فقط). شامل الإنترنت والكهرباء والماء.",
        'price' => 3500.00,
        'type' => 'ولاد',
        'distance_from_university' => '5 دقائق مشياً من البوابة الرئيسية',
        'university_id' => $uniIds['Cairo'] ?? null,
        'owner_id' => $ownerId,
        'whatsapp' => '20122222222',
        'features' => 'واي فاي, تكييف, غسالة, ثلاجة, مطبخ جاهز, مصعد',
        'images' => '', // سيتم تركها فارغة لتستخدم الصورة البديلة الافتراضية
        'lat' => 30.026500,
        'lng' => 31.206500,
        'address' => 'شارع بين السرايات، الدقي، الجيزة'
    ],
    [
        'title' => 'غرفة فردية (سينجل) مكيفة للبنات بجوار جامعة عين شمس',
        'description' => "شقة سكنية هادئة ونظيفة مخصصة للبنات فقط (طالبات ومغتربات).\nالغرفة المتاحة هي غرفة فردية مكيفة ومؤثثة بالكامل (سرير، دولاب، مكتب للمذاكرة).\n- الشقة فيها مطبخ وحمام وصالة مشتركة مجهزة.\n- خدمة تنظيف أسبوعية للمساحات المشتركة.\n- حراسة وأمن للعقار 24 ساعة.\n- قريبة جداً من كليات الآداب والحقوق والعلوم بجامعة عين شمس.",
        'price' => 2200.00,
        'type' => 'بنات',
        'distance_from_university' => '3 دقائق مشياً من كلية الآداب',
        'university_id' => $uniIds['Ain Shams'] ?? null,
        'owner_id' => $ownerId,
        'whatsapp' => '20122222222',
        'features' => 'واي فاي, تكييف, غسالة, أمن, صالة مشتركة, سخان مياه',
        'images' => '',
        'lat' => 30.075000,
        'lng' => 31.282000,
        'address' => 'شارع منشية البكري، الخليفة المأمون، مصر الجديدة'
    ],
    [
        'title' => 'سكن مشترك فاخر للطلاب - التجمع الخامس قريباً من AUC',
        'description' => "شقة دوبلكس فاخرة مجهزة للطلاب المغتربين بالقرب من الجامعة الأمريكية بالقاهرة.\nالشقة مجهزة بأعلى مستوى من الرفاهية:\n- غرف ثنائية وثلاثية واسعة ومكيفة بالكامل.\n- صالة رياضية مصغرة (جيم) داخل الشقة.\n- إنترنت فائق السرعة بلا حدود.\n- خدمة أمن على مدار الساعة.\n- مطبخ أمريكي مفتوح مجهز بالكامل.\nسكن مشترك ممتاز لمن يبحث عن الراحة والتركيز في الدراسة.",
        'price' => 5000.00,
        'type' => 'مشترك',
        'distance_from_university' => '1.2 كم من الجامعة (10 دقائق بالسيارة)',
        'university_id' => $uniIds['AUC'] ?? null,
        'owner_id' => $ownerId,
        'whatsapp' => '20122222222',
        'features' => 'واي فاي, تكييف, شاشة ذكية, صالة رياضية, مطبخ كامل, أمن 24 ساعة',
        'images' => '',
        'lat' => 30.030000,
        'lng' => 31.495000,
        'address' => 'التجمع الخامس، بجوار بوابة 4 الجامعة الأمريكية'
    ]
];

$checkHousing = $pdo->prepare('SELECT id FROM housing WHERE title = ?');
$insertHousing = $pdo->prepare(
    'INSERT INTO housing 
     (title, description, price, type, distance_from_university, university_id, owner_id, whatsapp, features, images, lat, lng, address) 
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

foreach ($listings as $l) {
    if (!$l['university_id']) {
        continue;
    }
    $checkHousing->execute([$l['title']]);
    if ($checkHousing->fetch()) {
        echo "Listing '{$l['title']}' already exists. Skipping.\n";
    } else {
        $insertHousing->execute([
            $l['title'], $l['description'], $l['price'], $l['type'], 
            $l['distance_from_university'], $l['university_id'], $l['owner_id'], 
            $l['whatsapp'], $l['features'], $l['images'], $l['lat'], $l['lng'], $l['address']
        ]);
        echo "Listing '{$l['title']}' created successfully.\n";
    }
}

echo "Seeding completed successfully!\n";
