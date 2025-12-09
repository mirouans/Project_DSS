<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Email and password are required.";
    } else {
        // Use admins table for login
        $stmt = $conn->prepare("SELECT id, first_name, email, password FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            // Check for plain or hashed password
            $password_plain_match = $password === $admin['password'];
            $password_hashed_match = password_verify($password, $admin['password']);

            if ($password_plain_match || $password_hashed_match) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['first_name'];

                // Redirect to Admin dashboard
                header("Location: admin.php");
                exit();
            } else {
                $message = "Incorrect password.";
            }
        } else {
            $message = "Email not found.";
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
<title>Admin Login - Bridge of Competencies</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    /* ------------------------------------- */
    /* General Dark Mode Styles (Default) */
    /* ------------------------------------- */
    :root {
        --bg-primary: linear-gradient(135deg, #0a0a23, #1b1b4a);
        --card-bg: rgba(255,255,255,0.08);
        --card-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        --text-color: #fff;
        --accent-color: #00e0ff; /* Cyan */
        --input-bg: rgba(255,255,255,0.1);
        --input-placeholder: rgba(255,255,255,0.6);
        --btn-bg: linear-gradient(135deg, #00e0ff, #0077ff);
        --btn-shadow: 0 0 15px rgba(0, 224, 255, 0.6);
        --alert-bg: rgba(255,77,77,0.2);
        --alert-border: 1px solid rgba(255,77,77,0.4);
        --border-color: rgba(255,255,255,0.2);
    }

    /* ------------------------------------- */
    /* Light Mode Styles */
    /* ------------------------------------- */
    .light-mode {
        --bg-primary: linear-gradient(135deg, #f0f4f7, #dce3e9);
        --card-bg: rgba(255, 255, 255, 0.9);
        --card-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        --text-color: #1f2937;
        --accent-color: #1e40af; /* Dark Blue */
        --input-bg: #f8fafd;
        --input-placeholder: #9ca3af;
        --btn-bg: linear-gradient(135deg, #3b82f6, #1e40af);
        --btn-shadow: 0 0 15px rgba(60, 100, 255, 0.4);
        --alert-bg: rgba(220, 38, 38, 0.1); 
        --alert-border: 1px solid rgba(220, 38, 38, 0.3);
        --border-color: #e5e7eb;
    }

    /* ------------------------------------- */
    /* Base Styles */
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
        color: #fff; /* Ensure button text is white */
    }
    .btn-primary:hover { 
        transform: scale(1.02); 
        box-shadow: var(--btn-shadow); 
    }
    .alert { 
        background: var(--alert-bg); 
        border: var(--alert-border); 
        color: var(--text-color); 
        margin-bottom: 15px; 
        transition: background 0.3s, border-color 0.3s, color 0.3s;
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
</style>
</head>
<body id="page-body">

<!-- Dark/Light Mode Toggle -->
<div class="mode-toggle">
    <label class="switch">
        <input type="checkbox" id="darkModeToggle">
        <span class="slider"></span>
    </label>
</div>

<div class="glass-card">
    <h2>Admin Login</h2>

    <?php if ($message): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" action="admin_login.php">
        <input type="email" name="email" class="form-control" placeholder="Email Address" required>
        <input type="password" name="password" class="form-control" placeholder="Password" required>
        <button type="submit" class="btn btn-primary mt-2">Login</button>
    </form>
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
            // Light Mode
            body.classList.add('light-mode');
            localStorage.setItem('theme', 'light');
        } else {
            // Dark Mode
            body.classList.remove('light-mode');
            localStorage.setItem('theme', 'dark');
        }
    });
</script>

</body>
</html>