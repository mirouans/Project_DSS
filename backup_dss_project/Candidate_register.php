<?php
// Candidate_register.php - واجهة تسجيل المرشحين (Client View)


//  PART 0: SESSION START & AUTHENTICATION)

session_start(); 
// التحقق من أن المستخدم قام بتسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // تحويل إلى صفحة تسجيل الدخول
    exit;
}

ini_set('display_errors', 1); 
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


// PART 1: Database Connection & Setup 


$host = "localhost";
$user = "root";
$pass = ""; 
$dbname = "dss_recruitment"; 
$port = 3307; 

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    $error_msg = "❌ Connection failed: " . $conn->connect_error;
}
if (!isset($error_msg)) {
    $conn->set_charset("utf8mb4");
}

$success_msg = "";
$error_msg = $error_msg ?? ""; 


// PART 1.5: FETCH USER DATA FROM SIGN-UP 

$logged_in_user_id = $_SESSION['user_id']; 

$user_data = [];
$default_first_name = '';
$default_last_name = '';
$default_email = '';

$stmt_user = $conn->prepare("SELECT first_name, last_name, email FROM users WHERE id = ?");
$stmt_user->bind_param("i", $logged_in_user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();

if ($result_user->num_rows === 1) {
    $user_data = $result_user->fetch_assoc();
    $default_first_name = htmlspecialchars($user_data['first_name']);
    $default_last_name = htmlspecialchars($user_data['last_name']);
    $default_email = htmlspecialchars($user_data['email']);
} else {
    $error_msg = "❌ Error fetching user data. Please log in again.";
   
}
$stmt_user->close();



// PART 2: Form Handler (Add Candidate - Client View)


if ($_SERVER["REQUEST_METHOD"] === "POST") {
    
    // --- 1. Fetch Input Data ---
    $first_name = $_POST["first_name_hidden"] ?? $default_first_name; 
    $last_name = $_POST["last_name_hidden"] ?? $default_last_name; 
    $email = $_POST["email_hidden"] ?? $default_email;
    
    $experience = (float) ($_POST["experience"] ?? 0);
    $education = $_POST["education"] ?? 'Bachelor'; 
    $techskills = $_POST["techskills"] ?? ''; 
    $availability = $_POST["availability"] ?? 'unavailable';
    $distance = (float) ($_POST["distance"] ?? 0);
    
   // chose a job 

    $job_map = [
        "Web Development", "Cybersecurity", "Database Management", 
        "Networking", "Cloud Computing", "Data Analysis",
        "AI & Machine Learning", "UI/UX Design", "DevOps",
        "C Programming", "Python", "Java", "PHP", 
        "JavaScript", "Linux Administration"
    ];
    $key = array_search($techskills, $job_map);
    $id_position_applied = ($key !== false) ? ($key + 1) : 1; 
    $location = "Algiers"; 
    
    // --- 2. Insert Candidate ---
    $stmt = $conn->prepare("INSERT INTO candidates (first_name, last_name, email, degree, years_experience, availability, location) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssdsss", $first_name, $last_name, $email, $education, $experience, $availability, $location);

    if (!$stmt->execute()) {
        $error_msg = "❌ Error adding candidate: " . $stmt->error;
    } else {
        $candidate_id = $stmt->insert_id;

        // --- 3. Normalize Scores (نقوم بتكرار نفس منطق admin.php) ---
        $criteria_values = [
            1 => $experience, 2 => $education, 3 => $techskills, 4 => $availability, 5 => $distance
        ];
        $normalized_scores = []; 

        foreach ($criteria_values as $id_criterion => $value) {
            $raw_value = is_numeric($value) ? "{$value}" : $value;
            $raw_numeric = is_numeric($value) ? $value : null;
            $normalized = 0; 

            switch ($id_criterion) {
                case 1: // Experience
                    $normalized = min($experience / 20, 1);
                    break;
                case 2: // Education
                    // المنطق الحالي (0.5 للقيمة الافتراضية) يتعامل تلقائياً مع LICENCE و Bachelor
                    $normalized = ($education === "PhD") ? 1 : (($education === "Master") ? 0.8 : 0.5);
                    break;
                case 3: // TechSkills 
                    $skill_scores = [
                        "Web Development" => 0.9, "Cybersecurity" => 1.0, "Database Management" => 0.85,
                        "Networking" => 0.8, "Cloud Computing" => 0.9, "Data Analysis" => 0.85,
                        "AI & Machine Learning" => 1.0, "UI/UX Design" => 0.8, "DevOps" => 0.9,
                        "C Programming" => 0.8, "Python" => 0.9, "Java" => 0.85, 
                        "PHP" => 0.8, "JavaScript" => 0.9, "Linux Administration" => 0.85
                    ];
                    $normalized = isset($skill_scores[$techskills]) ? $skill_scores[$techskills] : 0.7;
                    break;
                case 4: // Availability
                    $normalized = ($availability === "available") ? 1 : 0;
                    break;
                case 5: // Distance (المسافة: تم توسيع نطاق التطبيع للسماح بالمدخلات الكبيرة)
                    if ($distance <= 10) {
                        $normalized = 1;     // مسافة قريبة جداً (10 كم أو أقل)
                    } else if ($distance <= 50) {
                        $normalized = 0.7;   // مسافة جيدة
                    } else if ($distance <= 100) {
                        $normalized = 0.4;   // مسافة متوسطة (نطاق الـ 100 كم)
                    } else if ($distance <= 200) {
                        $normalized = 0.2;   // مسافة بعيدة 
                    } else {
                        $normalized = 0.1;   // مسافة بعيدة جداً (أكبر من 200 كم)
                    }
                    break;
            }

            $normalized_scores[$id_criterion] = $normalized; 
            
            // إدراج قيم المعيار المطبَّعة في قاعدة البيانات (للتتبع)
            $stmt2 = $conn->prepare("INSERT INTO candidate_criterion_values (id_candidate, id_criterion, raw_value, raw_numeric, normalized_value) VALUES (?, ?, ?, ?, ?)");
            $normalized_float = (float)$normalized;
            $stmt2->bind_param("iissd", $candidate_id, $id_criterion, $raw_value, $raw_numeric, $normalized_float); 
            $stmt2->execute();
            $stmt2->close();
        }

        // 4. Calculate Total Score ) ---
        $total_score = 0;
        $stmt_weights = $conn->prepare("SELECT id_criterion, weight FROM position_criteria WHERE id_position = ?");
        $stmt_weights->bind_param("i", $id_position_applied);
        $stmt_weights->execute();
        $weights_result = $stmt_weights->get_result();

        if ($weights_result->num_rows > 0) {
            while ($row = $weights_result->fetch_assoc()) {
                $id_criterion = $row['id_criterion'];
                $weight = $row['weight'];
                if (isset($normalized_scores[$id_criterion])) {
                    $total_score += $normalized_scores[$id_criterion] * $weight;
                }
            }
            $stmt_weights->close();
        } else {
            $total_score = 0;
        }
        
        // --- 5. Create Application (إدراج النتيجة الكلية) ---
        $rank = 0; 
        $stmt3 = $conn->prepare("INSERT INTO applications (id_candidate, id_position, applied_on, status, total_score, rank) VALUES (?, ?, NOW(), 'submitted', ?, ?)");
        $stmt3->bind_param("iidi", $candidate_id, $id_position_applied, $total_score, $rank);
        
        if ($stmt3->execute()) {
            
            header("Location: index.php?status=success_reg");
            exit;

        } else {
            $error_msg = "❌ Error adding application: " . $stmt3->error;
        }
        $stmt3->close();
    }
    $stmt->close();
}
// ======================================================================
// PART 3: Prepare Data for Views
// ======================================================================
$job_titles = [
    "Web Development", "Cybersecurity", "Database Management", 
    "Networking", "Cloud Computing", "Data Analysis",
    "AI & Machine Learning", "UI/UX Design", "DevOps",
    "C Programming", "Python", "Java", "PHP", 
    "JavaScript", "Linux Administration"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Candidate Registration - DSS Recruitment</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* ⚠️ نفس تصميم admin.php لتوحيد المظهر */
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #0a0a23, #1b1b4a);
    color: #fff;
    padding: 40px;
}
.glass-card {
    background: rgba(255,255,255,0.08);
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255,255,255,0.2);
    padding: 30px;
    max-width: 700px;
    width: 100%;
    margin: 60px auto;
}
h1 {
    text-align: center;
    color: #00e0ff;
    margin-bottom: 30px;
    font-size: 1.8rem;
}
input, select {
    background: rgba(255,255,255,0.1)!important;
    color: white!important;
    border: none!important;
    border-radius: 10px;
}
/* إضافة ستايل خاص للحقول المعطلة */
input:disabled, select:disabled {
    background: rgba(255,255,255,0.05)!important;
    opacity: 0.8;
}
select option {
    background: #1b1b4a;
    color: #fff;
}
.btn-custom {
    border-radius: 10px;
    transition: 0.3s;
}
.btn-custom:hover {
    transform: scale(1.05);
}
.btn-primary {
    background: linear-gradient(135deg, #f72585, #ff5555); /* لون مميز لزر التسجيل */
    border: none;
}

/* ✅ الزر الجديد: Logout Button */
.logout-link {
    position: fixed;
    top: 20px;
    left: 30px;
    z-index: 9999;
    color: #fff;
    text-decoration: none;
    font-weight: bold;
    padding: 8px 15px;
    border-radius: 12px;
    background: rgba(255, 0, 0, 0.7); 
    border: 1px solid rgba(255, 0, 0, 0.9);
    transition: 0.3s;
}
.logout-link:hover {
    background: rgba(255, 0, 0, 1);
    transform: scale(1.05);
}
</style>
</head>
<body>

<a href="logout.php" class="logout-link">Logout</a>


<div class="container glass-card">
    <h1> Candidate Registration Form</h1>

    <?php if ($error_msg): // فقط نعرض رسالة الخطأ، رسالة النجاح تم نقلها لإعادة التوجيه?>
        <div class="alert alert-danger text-center"><?= $error_msg ?></div>
    <?php endif; ?>

    <form method="POST" action="Candidate_register.php" class="row g-3">
        
        <div class="col-md-6">
            <label>First Name</label>
            <input type="text" name="first_name_display" class="form-control" value="<?= $default_first_name ?>" disabled>
            <input type="hidden" name="first_name_hidden" value="<?= $default_first_name ?>"> 
        </div>
        <div class="col-md-6">
            <label>Last Name</label>
            <input type="text" name="last_name_display" class="form-control" value="<?= $default_last_name ?>" disabled>
            <input type="hidden" name="last_name_hidden" value="<?= $default_last_name ?>">
        </div>
        <div class="col-md-12">
            <label>Email</label>
            <input type="email" name="email_display" class="form-control" value="<?= $default_email ?>" disabled>
            <input type="hidden" name="email_hidden" value="<?= $default_email ?>">
        </div>
        
        <hr class="mt-4" style="color: rgba(255,255,255,0.3);">
        <h4 class="text-center mt-2 mb-3"> Evaluation Criteria</h4>

        <div class="col-md-6">
            <label>Experience (years)</label>
            <input type="number" name="experience" min="0" max="20" step="0.1" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label>Education</label>
            <select name="education" class="form-select" required>
                <option>LICENCE</option>
                <option>Bachelor</option>
                <option>Master</option>
                <option>PhD</option>
            </select>
        </div>

        <div class="col-md-12 mt-3">
            <label>Tech Skills</label>
            <select name="techskills" class="form-select" required>
                <?php foreach ($job_titles as $title): ?>
                    <option><?= htmlspecialchars($title) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6 mt-3">
            <label>Availability</label>
            <select name="availability" class="form-select">
                <option value="available">Available</option>
                <option value="unavailable">Unavailable</option>
            </select>
        </div>

        <div class="col-md-6 mt-3">
            <label>Distance (km)</label>
            <input type="number" name="distance" min="0" step="any" class="form-control" required>
        </div>

        <div class="col-12 text-center mt-4">
            <button type="submit" class="btn btn-primary btn-lg btn-custom"> Register Application</button>
        </div>
    </form>
</div>

</body>
</html>