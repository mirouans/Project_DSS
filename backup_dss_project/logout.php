<?php
session_start();

// حذف بيانات الجلسة (تسجيل الخروج)
session_unset();
session_destroy();

// إعادة التوجيه إلى صفحة تسجيل الدخول
header("Location: login.php"); // أو admin.php مؤقتًا إذا لا تملك login.php
exit();
?>
