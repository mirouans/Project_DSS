<?php
// login.php - مخصص لدخول المرشحين فقط (يوجه دائماً لصفحة التسجيل)

session_start();

// تفعيل عرض الأخطاء
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ======================================================================
// 1. الاتصال بقاعدة البيانات
// ======================================================================
$host = "localhost";
$user = "root";
$pass = ""; 
$dbname = "dss_recruitment"; 
$port = 3307; 

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$message = "";
$msg_type = "";

// ======================================================================
// 2. معالجة تسجيل الدخول
// ======================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Email and password are required.";
        $msg_type = "danger";
    } else {
        // جلب البيانات
        $stmt = $conn->prepare("SELECT id, first_name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // التحقق من كلمة المرور
            if (password_verify($password, $user['password'])) {
                
                // تسجيل الجلسة
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['first_name'];
                $_SESSION['user_role'] = $user['role']; 
                
                // =========================================================
                // 🚨 التعديل هنا: توجيه إجباري لصفحة المرشحين
                // =========================================================
                
                // بغض النظر عن الدور، اذهب إلى صفحة التسجيل
                header("Location: Candidate_register.php");
                exit();
                
            } else {
                $message = "Invalid email or password.";
                $msg_type = "danger";
            }
        } else {
            $message = "Invalid email or password.";
            $msg_type = "danger";
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Bridge of Competencies</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> 
<style>
    /* ------------------------------------- */
    /* General Dark Mode Styles (Default) */
    /* ------------------------------------- */
    :root {
        --bg-primary: linear-gradient(135deg, #161653ff, #171738ff);
        --card-bg: rgba(255,255,255,0.08);
        --card-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        --text-color: #fff;
        --accent-color: #00e0ff;
        --input-bg: rgba(255,255,255,0.1);
        --input-placeholder: rgba(255,255,255,0.6);
        --btn-bg: linear-gradient(135deg, #586b6dff, #121518ff);
        --btn-shadow: 0 0 15px rgba(0, 224, 255, 0.6);
        --alert-bg: rgba(255,77,77,0.2);
        --border-color: rgba(255,255,255,0.2);
        --password-toggle-color: rgba(255, 255, 255, 0.6);
    }

    /* ------------------------------------- */
    /* Light Mode Styles */
    /* ------------------------------------- */
    .light-mode {
        --bg-primary: linear-gradient(135deg, #f0f4f7, #dce3e9);
        --card-bg: rgba(255, 255, 255, 0.9);
        --card-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        --text-color: #1f2937;
        --accent-color: #1e40af; /* أزرق داكن */
        --input-bg: #f8fafd;
        --input-placeholder: #9ca3af;
        --btn-bg: linear-gradient(135deg, #3b82f6, #1e40af);
        --btn-shadow: 0 0 15px rgba(60, 100, 255, 0.4);
        --alert-bg: rgba(220, 38, 38, 0.1); /* أحمر خفيف */
        --border-color: #e5e7eb;
        --password-toggle-color: #9ca3af;
    }

    /* ------------------------------------- */
    /* General Styles using CSS Variables */
    /* ------------------------------------- */
    body { 
        font-family: 'Poppins', sans-serif; 
        background: var(--bg-primary); 
        color: var(--text-color); 
        height: 100vh; 
        display: flex; 
        justify-content: center; 
        align-items: center; 
        transition: background 0.3s, color 0.3s;
    }
    .glass-card { 
        background: var(--card-bg); 
        border-radius: 20px; 
        box-shadow: var(--card-shadow); 
        backdrop-filter: blur(12px); 
        border: 1px solid var(--border-color); 
        padding: 40px; 
        width: 100%; 
        max-width: 450px; 
        text-align: center; 
        transition: background 0.3s, border-color 0.3s;
    }
    h2 { 
        color: var(--accent-color); 
        margin-bottom: 30px; 
        font-weight: bold; 
        transition: color 0.3s;
    }
    .form-control { 
        background: var(--input-bg)!important; 
        color: var(--text-color)!important; 
        border: 1px solid var(--border-color)!important; 
        border-radius: 10px; 
        padding: 12px; 
        margin-bottom: 15px; 
        transition: background 0.3s, color 0.3s, border-color 0.3s;
    }
    .form-control::placeholder {
        color: var(--input-placeholder);
    }
    .btn-primary { 
        background: var(--btn-bg); 
        border: none; 
        width: 100%; 
        padding: 12px; 
        border-radius: 10px; 
        font-weight: bold; 
        font-size: 1.1rem; 
        transition: 0.3s; 
        color: #fff;
    }
    .btn-primary:hover { 
        transform: scale(1.02); 
        box-shadow: var(--btn-shadow); 
    }
    .register-link { 
        margin-top: 20px; 
        font-size: 0.9rem; 
    }
    .register-link a { 
        color: var(--accent-color); 
        text-decoration: none; 
        transition: color 0.3s;
    }
    .alert { 
        background: var(--alert-bg); 
        border: 1px solid var(--border-color); 
        color: var(--text-color); 
        margin-bottom: 15px; 
        transition: background 0.3s, border-color 0.3s, color 0.3s;
    }
    .password-wrapper { 
        position: relative; 
        margin-bottom: 15px; 
    }
    .toggle-password { 
        position: absolute; 
        top: 50%; 
        right: 15px; 
        transform: translateY(-50%); 
        cursor: pointer; 
        color: var(--password-toggle-color); 
        z-index: 10; 
        transition: color 0.3s;
    }
    .toggle-password:hover {
        color: var(--accent-color);
    }
    .password-input { 
        padding-right: 40px !important; 
    }

    /* ------------------------------------- */
    /* Dark Mode Toggle Switch (منقولة من ملف التسجيل) */
    /* ------------------------------------- */
    .mode-toggle {
        position: fixed;
        top: 20px;
        right: 30px;
        z-index: 10000;
    }
    .switch {
        position: relative;
        display: inline-block;
        width: 60px;
        height: 34px;
    }
    .switch input { 
        opacity: 0;
        width: 0;
        height: 0;
    }
    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: var(--input-bg); /* Dark Mode */
        border: 1px solid var(--border-color);
        transition: .4s;
        border-radius: 34px;
    }
    .slider:before {
        position: absolute;
        content: "";
        height: 26px;
        width: 26px;
        left: 4px;
        bottom: 3px;
        background-color: var(--accent-color);
        transition: .4s;
        border-radius: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        font-family: "Font Awesome 6 Free";
        font-weight: 900;
        color: var(--text-color);
        content: "\f186"; /* Moon icon for Dark Mode */
    }
    input:checked + .slider {
        background-color: var(--input-bg); /* Light Mode */
    }
    .light-mode .slider {
        background-color: #f0f4f7;
    }
    input:checked + .slider:before {
        transform: translateX(26px);
        content: "\f185"; /* Sun icon for Light Mode */
        background-color: #ffc107; /* لون الشمس */
        color: #fff;
    }
    .btn-home {
        position: fixed; 
        top: 20px;
        left: 30px;
        background: var(--card-bg);
        color: var(--text-color);
        border: 1px solid var(--border-color);
        backdrop-filter: blur(10px);
        padding: 10px 20px;
        border-radius: 50px;
        transition: 0.3s;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        z-index: 9999; 
    }
    .btn-home:hover {
        background: var(--input-bg);
        color: var(--accent-color);
        border-color: var(--accent-color);
    }
</style>
</head>
<body id="page-body">

<a href="index.php" class="btn-home">Home</a>

<!-- زر تبديل الوضع (Dark/Light Mode Toggle) -->
<div class="mode-toggle">
    <label class="switch">
        <input type="checkbox" id="darkModeToggle">
        <span class="slider"></span>
    </label>
</div>

<div class="glass-card">
    <h2>Login</h2>
    
    <?php if ($message): ?>
        <div class="alert alert-<?= $msg_type ?> text-center"><?= $message ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <input type="email" name="email" class="form-control" placeholder="Email Address" required>
        
        <div class="password-wrapper">
            <input type="password" name="password" id="password" class="form-control password-input" placeholder="Password" required>
            <!-- رمز رؤية كلمة المرور -->
            <i class="fas fa-eye toggle-password" id="togglePassword"></i>
        </div>
        
        <button type="submit" class="btn btn-primary mt-2">Login</button>
    </form>

    <div class="register-link">
        Don't have an account? <a href="signup.php">Sign Up here</a>
    </div>
</div>

<script>
    // -------------------------------------
    // Dark Mode Toggle Logic
    // -------------------------------------
    const body = document.getElementById('page-body');
    const toggle = document.getElementById('darkModeToggle');

    // 1. Load preference from localStorage
    const currentMode = localStorage.getItem('theme');
    // إذا كانت القيمة المحفوظة "light"، نطبقها ونحدد مربع الاختيار (Toggle)
    if (currentMode === 'light') {
        body.classList.add('light-mode');
        toggle.checked = true;
    } 
    // إذا لم تكن هناك قيمة (أول زيارة)، أو كانت "dark" (الافتراضي في CSS)، نتركها كما هي.

    // 2. Event listener for toggle switch
    toggle.addEventListener('change', function() {
        if (this.checked) {
            // Light Mode
            body.classList.add('light-mode');
            localStorage.setItem('theme', 'light');
        } else {
            // Dark Mode
            body.classList.remove('light-mode');
            localStorage.setItem('theme', 'dark');
        }
    });

    // -------------------------------------
    // Password Visibility Logic
    // -------------------------------------
    document.getElementById('togglePassword').addEventListener('click', function (e) {
        const passwordInput = document.getElementById('password');
        // تبديل النوع بين 'password' و 'text'
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        // تبديل الأيقونات: fa-eye-slash (مغلقة/مخفية) و fa-eye (مفتوحة/مرئية)
        this.classList.toggle('fa-eye-slash'); 
        this.classList.toggle('fa-eye');      
    });
</script>

</body>
</html>