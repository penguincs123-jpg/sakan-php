# 🏠 إيجار - نسخة PHP + MySQL (لـ XAMPP)

نسخة كاملة من نفس الموقع، مبنية بـ **PHP خالص + MySQL**، مصممة تشتغل مباشرة على **XAMPP** من غير أي تثبيت إضافي.

---

## ⚙️ التشغيل خطوة بخطوة

### 1. حط المشروع في مكانه الصح

انسخ فولدر `ejar-php` بالكامل جوه فولدر `htdocs` بتاع XAMPP. عادةً بيكون في:
```
C:\xampp\htdocs\ejar-php
```

⚠️ **مهم جدًا**: لازم اسم الفولدر يفضل `ejar-php` بالظبط (كل الروابط في المشروع بتفترض المسار `/ejar-php/...`).

### 2. شغّل Apache و MySQL

افتح **XAMPP Control Panel** ودوس **Start** جنب:
- **Apache**
- **MySQL**

لازم الاتنين يبقوا لون أخضر.

### 3. اعمل قاعدة البيانات

1. افتح المتصفح على: `http://localhost/phpmyadmin`
2. دوس **Import** من فوق
3. اختار ملف `database.sql` الموجود جوه فولدر المشروع
4. دوس **Go**

كده اتعملت قاعدة بيانات اسمها `ejar` وفيها كل الجداول.

### 4. املأ الجامعات

افتح المتصفح على:
```
http://localhost/ejar-php/seed.php
```

هيضيفلك 26 محافظة و~64 جامعة تلقائيًا (مرة واحدة بس، لو شغّلته تاني مش هيكرر البيانات).

### 5. افتح الموقع

```
http://localhost/ejar-php/index.php
```

---

## 👑 عمل حساب Admin

زي النسخة التانية بالظبط:
1. سجل حساب عادي من `/register.php`
2. افتح `http://localhost/phpmyadmin`، روح لجدول `users` في قاعدة بيانات `ejar`
3. عدّل قيمة `role` بتاعت حسابك من `student` لـ `admin`
4. سجل خروج ودخول تاني، هيظهرلك رابط "إدارة الجامعات"

---

## 📁 هيكل المشروع

```
ejar-php/
 ├── config/db.php           → إعدادات الاتصال بقاعدة البيانات
 ├── includes/
 │    ├── auth.php            → تسجيل الدخول والصلاحيات (Session)
 │    ├── header.php          → الهيدر المشترك (Navbar)
 │    └── footer.php
 ├── uploads/                 → الصور المرفوعة فعليًا
 ├── owner/
 │    ├── dashboard.php
 │    ├── add-listing.php
 │    ├── edit-listing.php
 │    └── delete-listing.php
 ├── admin/
 │    └── universities.php
 ├── database.sql             → إنشاء الجداول (تستورده في phpMyAdmin)
 ├── seed.php                 → يملأ المحافظات والجامعات
 ├── index.php / login.php / register.php / logout.php
 ├── universities.php / university.php / housing.php
 └── README.md
```

---

## 🆚 الفرق عن نسخة Node.js

| | نسخة Node.js | نسخة PHP (دي) |
|---|---|---|
| السيرفر | Express (منفصل) | Apache (جوه XAMPP) |
| قاعدة البيانات | MongoDB | MySQL |
| تسجيل الدخول | JWT Token | PHP Session |
| التشغيل | `npm run dev` مرتين (باك اند + فرونت اند) | مجرد تشغيل Apache + MySQL من XAMPP |

المميزات كلها موجودة زي بعضها بالظبط: البحث بالمحافظة والجامعة، رفع الصور، الخريطة التفاعلية، لوحة صاحب السكن، ولوحة الأدمن.

---

## ⚠️ ملاحظات أمان (مهم تعرفها كطالب CS)

النسخة دي مناسبة للتعلّم والعرض (Portfolio)، لكن لو يومًا هتنشرها على الإنترنت فعليًا:
- غيّر إعدادات `config/db.php` (متسيبش يوزر `root` من غير باسورد)
- فعّل HTTPS
- فكّر تضيف CSRF protection للفورمات
