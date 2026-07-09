<?php
// إعدادات الاتصال بقاعدة البيانات (MySQL عن طريق XAMPP)
// الإعدادات الافتراضية دي مظبوطة لـ XAMPP العادي (يوزر root من غير باسورد)

define('DB_HOST', 'localhost');
define('DB_NAME', 'ejar');
define('DB_USER', 'root');
define('DB_PASS', ''); // لو عملت باسورد للـ MySQL في XAMPP، اكتبه هنا

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die("❌ فشل الاتصال بقاعدة البيانات: " . $e->getMessage() .
        "<br>تأكد إن Apache و MySQL شغالين في XAMPP Control Panel، وإنك عملت قاعدة البيانات 'ejar'.");
}
