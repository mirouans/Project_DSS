<?php
// config.php
// إعدادات الاتصال بقاعدة البيانات
$host = "localhost"; 
$user = "root"; 
$pass = ""; // <--- ضع كلمة المرور الحقيقية هنا إذا لم تكن فارغة
$dbname = "dss_recruitment"; 
$port = 3307; // <--- بما أنك تعمل على هذا المنفذ

// إنشاء الاتصال باستخدام المنفذ المحدد
$conn = new mysqli($host, $user, $pass, $dbname, $port); 

if ($conn->connect_error) {
    // هذا السطر يتسبب في الخروج وعدم تعريف $conn إذا فشل الاتصال
    die("❌ Connection failed: " . $conn->connect_error);
}

// تعيين ترميز الأحرف (يجب أن يتم بعد نجاح الاتصال)
$conn->set_charset("utf8mb4");

// IDS المعايير الثابتة لنظام دعم القرار (DSS)
$criteria_map = [
    'experience'    => 1, // الخبرة
    'education'     => 2, // التعليم
    'tech_skills'   => 3, // المهارات التقنية
    'availability'  => 4, // التوفر
    'distance'      => 5, // المسافة (معيار كلفة)
];
?>