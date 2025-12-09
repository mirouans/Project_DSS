<?php
// check_status.php - Candidate Application Status Check Page

session_start(); // ✅ 1. Start Session

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ======================================================================
// PART 1: Database Connection
// ======================================================================

$host = "localhost";
$user = "root";
$pass = ""; 
$dbname = "dss_recruitment"; 
$port = 3307; 

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    // Error message in English
    $error_msg = "❌ Database connection error. Please check your connection settings.";
    die($error_msg); 
}
if (!isset($error_msg)) {
    $conn->set_charset("utf8mb4");
}

$status_result = null;
$error_msg = ""; 

// ✅ 2. Retrieve results/errors stored in the session from the previous POST operation
if (isset($_SESSION['status_result'])) {
    $status_result = $_SESSION['status_result'];
}

if (isset($_SESSION['error_msg_check'])) {
    $error_msg = $_SESSION['error_msg_check'];
    // Clear the error so it appears only once
    unset($_SESSION['error_msg_check']); 
}
// ======================================================================
// PART 2: Form Handler - Check Status (Modified to store results in session and redirect)
// ======================================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = $_POST["email"] ?? '';
    
    // Clear old results from the session before processing the new request
    unset($_SESSION['status_result']);
    unset($_SESSION['search_email']);
    
    if (empty($email)) {
        $_SESSION['error_msg_check'] = "❌ Please enter your email address to check the status.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_msg_check'] = "❌ The email format is incorrect.";
    } else {
        // Store the email for persistence
        $_SESSION['search_email'] = $email; 
        
        // Query the application status and position using the email address
        $query = "
            SELECT 
                c.first_name, 
                c.last_name, 
                a.status, 
                a.applied_on, 
                p.title AS position_name 
            FROM candidates c
            JOIN applications a ON c.id_candidate = a.id_candidate
            JOIN positions p ON a.id_position = p.id_position
            WHERE c.email = ?
            ORDER BY a.applied_on DESC
            LIMIT 1
        ";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $_SESSION['status_result'] = $result->fetch_assoc();
        } else {
            $_SESSION['error_msg_check'] = "❌ No request was found registered with this email address.";
        }
        $stmt->close();
    }
    
    // ✅ Immediate redirect to implement the PRG pattern
    header("Location: check_status.php");
    exit;
}

// ======================================================================
// PART 3: View Helper Functions 
// ======================================================================

/**
 * Function to translate and display the application status for the candidate.
 * @param string $status_key The status key stored in the database.
 * @return array Contains 'text', 'class', and 'icon' for display.
 */
function getStatusDisplay($status_key) {
    $key = strtolower(trim($status_key)); 

    if ($key === 'accepted') {
        return ['text' => 'Accepted', 'class' => 'text-success', 'icon' => 'fas fa-check-circle'];
    } elseif ($key === 'rejected') {
        return ['text' => 'Rejected', 'class' => 'text-danger', 'icon' => 'fas fa-times-circle'];
    } elseif ($key === 'reviewed') {
        return ['text' => 'Under Review', 'class' => 'text-warning', 'icon' => 'fas fa-eye'];
    } elseif ($key === 'submitted') {
        return ['text' => 'Submitted', 'class' => 'text-info', 'icon' => 'fas fa-upload'];
    } else {
        return ['text' => 'Unknown Status', 'class' => 'text-secondary', 'icon' => 'fas fa-question-circle'];
    }
}

// ======================================================================
// PART 4: HTML View 
// ======================================================================
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Check Application Status - DSS</title>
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
        --accent-color: #00e0ff; /* Light Blue */
        --input-bg: rgba(255,255,255,0.1);
        --input-placeholder: rgba(255,255,255,0.6);
        --btn-bg: linear-gradient(135deg, #586b6dff, #121518ff);
        --btn-shadow: 0 0 15px rgba(0, 224, 255, 0.6);
        --alert-danger-bg: rgba(255,77,77,0.2);
        --alert-danger-border: rgba(255,77,77,0.4);
        --border-color: rgba(255,255,255,0.2);
        --status-box-bg: rgba(255,255,255,0.1);
        --status-title-color: #ff5555; /* Red for summary title */
        --hr-color: rgba(255,255,255,0.3);
        --text-info-color: #0dcaf0;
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
        --alert-danger-bg: rgba(220, 38, 38, 0.1); 
        --alert-danger-border: rgba(220, 38, 38, 0.3);
        --border-color: #e5e7eb;
        --status-box-bg: rgba(0,0,0,0.05);
        --status-title-color: #dc2626; /* Darker Red for summary title */
        --hr-color: rgba(0,0,0,0.15);
        --text-info-color: #0d6efd;
    }

    /* ------------------------------------- */
    /* General Styles */
    /* ------------------------------------- */
    body {
        font-family: 'Poppins', sans-serif;
        background: var(--bg-primary);
        color: var(--text-color);
        padding: 40px;
        direction: ltr; /* Support English LTR */
        text-align: left;
        min-height: 100vh;
        transition: background 0.3s, color 0.3s;
    }
    .glass-card {
        background: var(--card-bg);
        border-radius: 20px;
        box-shadow: var(--card-shadow);
        backdrop-filter: blur(12px);
        border: 1px solid var(--border-color);
        padding: 30px;
        max-width: 600px;
        width: 100%;
        margin: 60px auto;
        transition: background 0.3s, border-color 0.3s;
    }
    h1 {
        text-align: center;
        color: var(--accent-color);
        margin-bottom: 30px;
        font-size: 1.8rem;
        transition: color 0.3s;
    }
    .form-label {
        color: var(--text-color);
    }
    input {
        background: var(--input-bg)!important;
        color: var(--text-color)!important;
        border: 1px solid var(--border-color)!important;
        border-radius: 10px;
        padding: 10px;
        transition: background 0.3s, color 0.3s, border-color 0.3s;
    }
    input::placeholder {
        color: var(--input-placeholder);
    }
    .btn-custom {
        border-radius: 10px;
        transition: 0.3s;
    }
    .btn-custom:hover {
        transform: scale(1.02);
        box-shadow: var(--btn-shadow);
    }
    .btn-primary {
        background: var(--btn-bg);
        border: none;
        color: #fff;
    }
    .alert-danger {
        background: var(--alert-danger-bg);
        border: 1px solid var(--alert-danger-border);
        color: var(--text-color);
    }
    .status-box {
        padding: 20px;
        border-radius: 15px;
        background: var(--status-box-bg);
        margin-top: 20px;
        text-align: left;
        transition: background 0.3s;
    }
    .status-text {
        font-size: 1.2rem;
        font-weight: bold;
        margin-left: 10px; 
    }
    .status-label {
        font-weight: bold;
        color: var(--accent-color);
        transition: color 0.3s;
    }
    .text-info { color: var(--text-info-color)!important; } 
    .text-success { color: #10b981!important; } 
    .text-danger { color: #ef4444!important; } 
    .text-warning { color: #f59e0b!important; } 
    .status-box h4 {
        color: var(--status-title-color);
        transition: color 0.3s;
    }
    .back-link {
        display: block;
        margin-top: 20px;
        text-align: center;
        color: var(--accent-color);
        text-decoration: none;
        transition: color 0.3s;
    }
    .back-link:hover {
        text-decoration: underline;
    }
    hr {
        color: var(--hr-color) !important;
        opacity: 0.5;
        transition: color 0.3s;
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
        transform: translateX(26px); /* Normal LTR movement */
        content: "\f185"; /* Sun icon for Light Mode */
        background-color: #ffc107; 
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

<a href="index.php" class="btn-home"><i class="fas fa-arrow-left"></i> Home Page</a>

<!-- Dark/Light Mode Toggle -->
<div class="mode-toggle">
    <label class="switch">
        <input type="checkbox" id="darkModeToggle">
        <span class="slider"></span>
    </label>
</div>

<div class="container glass-card">
    <h1><i class="fas fa-search"></i> Check Application Status</h1>

    <p class="text-center text-secondary">Please enter the email address you registered your application with.</p>

    <?php if ($error_msg): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <form method="POST" action="check_status.php" class="row g-3 justify-content-center">
        <div class="col-md-8">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" name="email" id="email" class="form-control" required value="<?= htmlspecialchars($_SESSION['search_email'] ?? '') ?>">
        </div>
        <div class="col-md-8 text-center mt-4">
            <button type="submit" class="btn btn-primary btn-lg btn-custom w-100">Check Status</button>
        </div>
    </form>

    <?php if ($status_result): 
        $status_info = getStatusDisplay($status_result['status']);
    ?>
        <hr class="my-4" style="color: var(--hr-color);">
        <div class="status-box">
            <h4 class="text-center mb-4" style="color: var(--status-title-color);">Summary of the Latest Application</h4>
            
            <p><span class="status-label">Name:</span> <?= htmlspecialchars($status_result['first_name'] . ' ' . $status_result['last_name']) ?></p>
            <p><span class="status-label">Position Applied For:</span> <?= htmlspecialchars($status_result['position_name']) ?></p>
            <p><span class="status-label">Application Date:</span> <?= date('Y-m-d', strtotime($status_result['applied_on'])) ?></p>
            
            <div class="text-center mt-4 p-3 rounded" style="background: var(--input-bg);">
                <span class="status-label d-block mb-2">Current Status:</span>
                <span class="status-text <?= $status_info['class'] ?>">
                    <i class="<?= $status_info['icon'] ?>"></i>
                    <?= htmlspecialchars($status_info['text']) ?>
                </span>
            </div>
        </div>
    <?php endif; ?>
    
    <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Return to Home Page</a>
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