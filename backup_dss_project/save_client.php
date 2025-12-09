<?php
// save_client.php
require_once 'db.php';

// جلب القيم من POST مع تنظيف بسيط
$first_name = isset($_POST['first_name']) ? trim($_POST['first_name']) : null;
$last_name  = isset($_POST['last_name']) ? trim($_POST['last_name']) : null;
$email      = isset($_POST['email']) ? trim($_POST['email']) : null;
$phone      = isset($_POST['phone']) ? trim($_POST['phone']) : null;
$date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
$address    = isset($_POST['address']) ? trim($_POST['address']) : null;
$location   = isset($_POST['location']) ? trim($_POST['location']) : null;
$availability = isset($_POST['availability']) ? $_POST['availability'] : null;
$degree     = isset($_POST['degree']) ? $_POST['degree'] : null;
$years_experience = isset($_POST['years_experience']) && $_POST['years_experience'] !== '' ? $_POST['years_experience'] : null;
$tech_skills = isset($_POST['tech_skills']) ? trim($_POST['tech_skills']) : null;
$distance   = isset($_POST['distance']) && $_POST['distance'] !== '' ? $_POST['distance'] : null;

// تحقق بسيط على الحقول المطلوبة
if (empty($first_name) || empty($last_name)) {
    exit('First name and Last name are required.');
}

try {
    // بناء استعلام INSERT مع الاعتماد على الأعمدة الموجودة في جدولك.
    // نتحقق من وجود الأعمدة الاختيارية (tech_skills, distance) في قاعدة البيانات قبل الإدخال
    $columns = [
        'first_name','last_name','date_of_birth','email','phone',
        'address','location','availability','degree','years_experience'
    ];

    // إذا كانت أعمدة إضافية موجودة استخدمها
    $check = $pdo->query("SHOW COLUMNS FROM `candidates` LIKE 'tech_skills'")->fetch();
    if ($check) $columns[] = 'tech_skills';

    $check2 = $pdo->query("SHOW COLUMNS FROM `candidates` LIKE 'distance'")->fetch();
    if ($check2) $columns[] = 'distance';

    // تحضير القيم بالترتيب
    $placeholders = [];
    $values = [];
    foreach ($columns as $col) {
        $placeholders[] = '?';
        switch ($col) {
            case 'first_name': $values[] = $first_name; break;
            case 'last_name': $values[] = $last_name; break;
            case 'date_of_birth': $values[] = $date_of_birth; break;
            case 'email': $values[] = $email; break;
            case 'phone': $values[] = $phone; break;
            case 'address': $values[] = $address; break;
            case 'location': $values[] = $location; break;
            case 'availability': $values[] = $availability; break;
            case 'degree': $values[] = $degree; break;
            case 'years_experience': $values[] = $years_experience; break;
            case 'tech_skills': $values[] = $tech_skills; break;
            case 'distance': $values[] = $distance; break;
            default: $values[] = null;
        }
    }

    $sql = "INSERT INTO `candidates` (`" . implode("`,`", $columns) . "`) VALUES (" . implode(",", $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);

    // نجاح
    echo "Client saved successfully. ID: " . $pdo->lastInsertId();
    // أو redirection:
    // header('Location: client.php?success=1');
    // exit;
} catch (PDOException $e) {
    exit('Database error: ' . $e->getMessage());
}
