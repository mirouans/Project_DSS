<?php
// settings
ini_set('display_errors', 0);
error_reporting(0);

// 1. Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "dss_recruitment"; 
$port = 3307; 

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";
$msg_type = ""; // success or danger

// 2. Handle Registration Logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = trim($_POST['first_name']); 
    $last_name = trim($_POST['last_name']); 
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']); 
    $dob = trim($_POST['dob']); 
    $password = $_POST['password'];
    
    // حساب عمر المستخدم في PHP
    $birthDate = new DateTime($dob);
    $today = new DateTime('today');
    $age = $birthDate->diff($today)->y;

    // التحقق من أن الاسم الأول والأخير يحتويان على أحرف ومسافات فقط
    $name_pattern = "/^[a-zA-Z\s]+$/";
    
    if (!preg_match($name_pattern, $first_name) || !preg_match($name_pattern, $last_name)) {
        $message = "❌ First and last names must contain only letters and spaces.";
        $msg_type = "danger";
    } elseif (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($dob) || empty($password)) {
        $message = "All fields are required.";
        $msg_type = "danger";
    } elseif ($age < 20) {
        $message = "❌ Registration requires the user to be 20 years of age or older.";
        $msg_type = "danger";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { 
        $message = "❌ Invalid email format.";
        $msg_type = "danger";
    } elseif (!preg_match("/(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}/", $password)) {
        $message = "Password must contain at least 8 characters, one number, one uppercase, and one lowercase letter.";
        $msg_type = "danger";
    } else {
        // التحقق من وجود البريد الإلكتروني
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            $message = "Email already exists.";
            $msg_type = "danger";
        } else {
            // Hash Password & Insert
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $insert = $conn->prepare("INSERT INTO users (first_name, last_name, email, phone, dob, password) VALUES (?, ?, ?, ?, ?, ?)");
            $insert->bind_param("ssssss", $first_name, $last_name, $email, $phone, $dob, $hashed_password); 
            
            if ($insert->execute()) {
                $message = "Account created successfully! You can now login.";
                $msg_type = "success";
            } else {
                $message = "Error: " . $conn->error;
                $msg_type = "danger";
            }
            $insert->close();
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign Up - Bridge of Competencies</title>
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
        --alert-bg: rgba(255,255,255,0.1);
        --border-color: rgba(255,255,255,0.2);
        --valid-color: #50fa7b;
        --invalid-color: #ff5555;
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
        --alert-bg: #ffffff;
        --border-color: #e5e7eb;
        --valid-color: #10b981;
        --invalid-color: #dc2626;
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
        /* هذا يضمن أن ارتفاع الصفحة يكفي لعرض جميع المحتوى على الهاتف المحمول */
        min-height: 100vh; 
        padding: 20px 0; /* إضافة بادينج علوي وسفلي لإفساح المجال للهواتف */
    }
    .glass-card {
        background: var(--card-bg);
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        backdrop-filter: blur(12px);
        border: 1px solid var(--border-color);
        padding: 40px;
        width: 90%; /* أصبح مرنًا */
        max-width: 500px; 
        transition: background 0.3s, border-color 0.3s;
    }
    h2 {
        text-align: center;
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
        transition: background 0.3s, color 0.3s, border-color 0.3s;
    }
    .form-control::placeholder {
        color: var(--input-placeholder);
    }
    /* عكس لون مؤشر التاريخ في وضع الليل فقط */
    body:not(.light-mode) input[type="date"]::-webkit-calendar-picker-indicator {
        filter: invert(1);
        cursor: pointer;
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
    .btn-primary:hover:not(:disabled) {
        transform: scale(1.02);
        box-shadow: 0 0 15px rgba(0, 224, 255, 0.6);
    }
    .light-mode .btn-primary:hover:not(:disabled) {
        box-shadow: var(--btn-shadow);
    }
    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        box-shadow: none;
        transform: none;
    }
    .login-link {
        text-align: center;
        margin-top: 20px;
        font-size: 0.9rem;
    }
    .login-link a {
        color: var(--accent-color);
        text-decoration: none;
        transition: color 0.3s;
    }
    .login-link a:hover {
        text-decoration: underline;
    }
    .alert {
        background: var(--alert-bg);
        border: 1px solid var(--border-color);
        color: var(--text-color);
        margin-bottom: 15px; 
        transition: background 0.3s, border-color 0.3s;
    }
    .alert-success { color: var(--valid-color); }
    .alert-danger { color: var(--invalid-color); }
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
    .toggle-password {
        position: absolute;
        top: 50%;
        right: 15px; 
        transform: translateY(-50%);
        cursor: pointer;
        color: var(--input-placeholder);
    }
    .toggle-password:hover {
        color: var(--accent-color);
    }
    #message {
        background: var(--alert-bg); 
        color: var(--text-color);
        border: 1px solid var(--border-color);
    }
    #message h3 {
        color: var(--accent-color);
    }
    .valid {
        color: var(--valid-color); 
    }
    .invalid {
        color: var(--invalid-color); 
    }
    .validation-error {
        color: var(--invalid-color);
    }

    /* ------------------------------------- */
    /* Dark Mode Toggle Switch */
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
        background-color: var(--input-bg); 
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
        background-color: var(--input-bg); 
    }
    .light-mode .slider {
        background-color: #f0f4f7;
    }
    input:checked + .slider:before {
        transform: translateX(26px);
        content: "\f185"; /* Sun icon for Light Mode */
        background-color: #ffc107; 
        color: #fff;
    }

    /* Rest of the styles are the same */
    .password-wrapper {
        position: relative;
        margin-bottom: 15px;
        margin-top: 15px; 
    }
    .password-input {
        padding-right: 40px !important; 
    }
    .row-fields {
        display: flex;
        gap: 15px;
        margin-bottom: 15px;
    }
    .row-fields > * {
        flex: 1; 
        display: flex;
        flex-direction: column;
    }
    #message {
        display:none;
        position: relative;
        padding: 15px;
        margin-top: 5px;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    #message h3 {
        font-size: 1.1rem;
        margin-bottom: 10px;
    }
    #message p {
        padding: 5px 35px;
        font-size: 0.95rem;
        margin-bottom: 5px;
    }
    .valid:before {
        position: relative;
        left: -35px;
        content: "✔";
    }
    .invalid:before {
        position: relative;
        left: -35px;
        content: "✖";
    }
    .validation-error {
        font-size: 0.85rem;
        margin-top: 5px;
        margin-bottom: 5px;
        display: none;
        padding-left: 5px;
    }

    /* ------------------------------------- */
    /* RESPONSIVENESS (Media Queries) */
    /* ------------------------------------- */
    @media (max-width: 600px) {
        /* Card adjustments */
        .glass-card {
            padding: 25px 20px; /* تقليل البادينج على الهواتف */
            width: 95%; 
            margin: 20px auto; /* لضمان المركزية على الشاشات الصغيرة */
        }

        /* Stacking fields (First Name/Last Name, Phone/DOB) */
        .row-fields {
            flex-direction: column;
            gap: 0; /* إزالة الفجوة بين الحقول المكدسة */
        }
        .row-fields > * {
            margin-bottom: 15px; /* إضافة مسافة بين الحقول المكدسة */
        }
        
        /* Heading adjustment */
        h2 {
            font-size: 1.5rem;
            margin-bottom: 20px;
        }

        /* Positioned elements adjustments for better mobile touch targets */
        .btn-home {
            top: 10px;
            left: 10px;
            padding: 8px 15px;
            font-size: 0.8rem;
        }
        .mode-toggle {
            top: 10px;
            right: 10px;
        }
        .switch {
            width: 50px; /* تصغير المفتاح */
            height: 28px;
        }
        .slider:before {
            height: 20px;
            width: 20px;
            left: 3px;
            bottom: 3px;
            font-size: 0.8rem;
        }
        input:checked + .slider:before {
            transform: translateX(22px);
        }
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
    <h2>Sign Up</h2>
    
    <?php if ($message): ?>
        <div class="alert alert-<?= $msg_type ?> text-center">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" id="registrationForm">
        
        <div class="row-fields">
            <div> <input type="text" name="first_name" id="first_name" class="form-control" placeholder="First Name" required 
                         onkeyup="checkFormValidity()" onblur="checkFormValidity()">
                <div id="first_name_error" class="validation-error">Only letters and spaces are allowed.</div>
            </div>

            <div> <input type="text" name="last_name" id="last_name" class="form-control" placeholder="Last Name" required 
                         onkeyup="checkFormValidity()" onblur="checkFormValidity()">
                <div id="last_name_error" class="validation-error">Only letters and spaces are allowed.</div>
            </div>
        </div>
        
        <div class="mb-3"> 
            <input type="email" name="email" id="email" class="form-control" placeholder="Email Address" required onkeyup="checkFormValidity()" onblur="checkFormValidity()">
            <!-- START: رسالة الخطأ المخصصة للبريد الإلكتروني -->
            <div id="email_error" class="validation-error">Please enter a valid email address (e.g., example@domain.com).</div>
            <!-- END: رسالة الخطأ المخصصة للبريد الإلكتروني -->
        </div>

        <div class="row-fields">
            <input type="tel" name="phone" id="phone" class="form-control" placeholder="Phone Number" required onkeyup="checkFormValidity()">
            <input type="text" onfocus="(this.type='date')" onblur="(this.type='text'); checkFormValidity();" name="dob" id="dob" class="form-control" placeholder="Date of Birth" required onchange="checkFormValidity()">
        </div>
        <div id="dob_error" class="validation-error">Must be 20 years old or older.</div>
        
        <!-- تعديل: استخدام wrapper لوضع الأيقونة بشكل صحيح -->
        <div class="password-wrapper">
            <input 
                type="password" 
                name="password" 
                id="psw" 
                class="form-control password-input" 
                placeholder="Password" 
                pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" 
                title="Must contain at least one number and one uppercase and lowercase letter, and at least 8 or more characters" 
                required
                onkeyup="checkFormValidity()"
            >
            <!-- تعديل: أيقونة العين داخل الـ password-wrapper وموضعها الآن صحيح بفضل CSS -->
            <i class="fas fa-eye toggle-password" id="togglePassword1"></i>
        </div>
        
        <div id="message">
            <h3>Password must contain the following:</h3>
            <p id="letter" class="invalid">A <b>lowercase</b> letter</p>
            <p id="capital" class="invalid">A <b>capital (uppercase)</b> letter</p>
            <p id="number" class="invalid">A <b>number</b></p>
            <p id="length" class="invalid">Minimum <b>8 characters</b></p>
        </div>

        <button type="submit" id="submitBtn" class="btn btn-primary mt-4" disabled>Create Account</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Login here</a>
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
    if (currentMode === 'light') {
        body.classList.add('light-mode');
        toggle.checked = true;
    }

    // 2. Event listener for toggle switch
    toggle.addEventListener('change', function() {
        if (this.checked) {
            body.classList.add('light-mode');
            localStorage.setItem('theme', 'light');
        } else {
            body.classList.remove('light-mode');
            localStorage.setItem('theme', 'dark');
        }
    });

    // -------------------------------------
    // Password Visibility 
    // -------------------------------------
    document.getElementById('togglePassword1').addEventListener('click', function (e) {
        const passwordInput = document.getElementById('psw');
        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
        passwordInput.setAttribute('type', type);
        
        // تبديل الأيقونات بين العين المفتوحة والمغلقة
        this.classList.toggle('fa-eye-slash'); 
        this.classList.toggle('fa-eye'); 
    });

    // -------------------------------------
    // Password Validation Logic
    // -------------------------------------
    const myInput = document.getElementById("psw");
    const letter = document.getElementById("letter");
    const capital = document.getElementById("capital");
    const number = document.getElementById("number");
    const length = document.getElementById("length");

    myInput.onfocus = function() {
        document.getElementById("message").style.display = "block";
    }

    myInput.onblur = function() {
        document.getElementById("message").style.display = "none";
        checkFormValidity();
    }

    myInput.onkeyup = function() {
        // تحديث حالة متطلبات كلمة المرور
        const lowerCaseLetters = /[a-z]/g;
        updateValidation(myInput.value.match(lowerCaseLetters), letter);
        
        const upperCaseLetters = /[A-Z]/g;
        updateValidation(myInput.value.match(upperCaseLetters), capital);

        const numbers = /[0-9]/g;
        updateValidation(myInput.value.match(numbers), number);
        
        updateValidation(myInput.value.length >= 8, length);
        
        checkFormValidity();
    }
    
    function updateValidation(condition, element) {
        if (condition) { 
            element.classList.remove("invalid");
            element.classList.add("valid");
        } else {
            element.classList.remove("valid");
            element.classList.add("invalid");
        }
    }

    // -------------------------------------
    // Name, Age, Email, and Button Toggle Validation
    // -------------------------------------

    function isNameValid(value, errorElement) {
        const namePattern = /^[a-zA-Z\s]+$/; 
        
        if (value.trim() === '') {
            errorElement.style.display = 'none'; 
            return false;
        }

        if (namePattern.test(value)) {
            errorElement.style.display = 'none';
            return true;
        } else {
            errorElement.style.display = 'block';
            return false;
        }
    }
    
    function isAgeValid() {
        const dobInput = document.getElementById('dob');
        const dobError = document.getElementById('dob_error');
        const dobValue = dobInput.value;

        if (dobValue === "") {
            dobError.style.display = 'none';
            return false;
        }

        const dob = new Date(dobValue);
        const today = new Date();
        
        const minimumDate = new Date();
        minimumDate.setFullYear(today.getFullYear() - 20);
        minimumDate.setHours(0, 0, 0, 0); 

        if (dob > minimumDate) {
            dobError.style.display = 'block';
            return false;
        } else {
            dobError.style.display = 'none';
            return true;
        }
    }
    
    function isEmailValid() {
        const emailInput = document.getElementById('email');
        const emailError = document.getElementById('email_error'); 
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; 
        const value = emailInput.value.trim();

        if (value === "") {
            emailError.style.display = 'none';
            return false;
        }

        if (emailPattern.test(value)) {
            emailError.style.display = 'none';
            return true;
        } else {
            emailError.style.display = 'block';
            return false;
        }
    }
    
    function isPasswordValid() {
        return (
            letter.classList.contains("valid") &&
            capital.classList.contains("valid") &&
            number.classList.contains("valid") &&
            length.classList.contains("valid")
        );
    }

    function checkFormValidity() {
        const form = document.getElementById('registrationForm');
        const submitBtn = document.getElementById('submitBtn');
        
        // التحقق من صلاحية الاسم الأول والأخير
        const firstNameValid = isNameValid(document.getElementById('first_name').value, document.getElementById('first_name_error'));
        const lastNameValid = isNameValid(document.getElementById('last_name').value, document.getElementById('last_name_error'));
        
        // التحقق من صلاحية البريد الإلكتروني (تشمل الآن عرض رسالة الخطأ)
        const emailValid = isEmailValid();

        // 1. التحقق من أن جميع الحقول المطلوبة (required) مملوءة
        const requiredInputs = form.querySelectorAll('[required]');
        let allRequiredFilled = true;
        
        requiredInputs.forEach(input => {
            if (input.value.trim() === '') {
                allRequiredFilled = false;
            }
        });

        // 2. تجميع كل شروط التحقق
        const isFormComplete = allRequiredFilled && 
                                emailValid && 
                                isAgeValid() && 
                                isPasswordValid() &&
                                firstNameValid &&
                                lastNameValid;
                                            
        // تفعيل أو تعطيل الزر
        submitBtn.disabled = !isFormComplete;
    }
    
    // ربط الأحداث بـ checkFormValidity للتأكد من تحديث حالة البريد الإلكتروني
    document.getElementById('email').addEventListener('keyup', checkFormValidity);
    document.getElementById('email').addEventListener('blur', checkFormValidity);
    
    // -------------------------------------
    // Initial Setup and Event Linking
    // -------------------------------------
    document.addEventListener('DOMContentLoaded', checkFormValidity);

    document.getElementById('registrationForm').addEventListener('submit', function(event) {
        if (document.getElementById('submitBtn').disabled) {
            event.preventDefault(); 
        }
    });

</script>

</body>
</html>