<?php
// Start the session (if necessary), although we use a URL parameter here
// session_start(); 
$success_message = "";
$status_set = false;
if (isset($_GET['status']) && $_GET['status'] === 'success_reg') {
    // English success message
    $success_message = "✅ Your application has been successfully entered! Your application will be reviewed soon and we will contact you.";
    $status_set = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<!-- 🌟 Updated the title to reflect the new company name -->
<title>Home - Bridge of Competencies</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Importing Google Fonts: Inter for general text and Poppins for headings -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* 🎨 Complete CSS */
:root {
    /* Light Mode Variables (Default) */
    --body-bg: linear-gradient(135deg, #f0f4f8, #c8dae7);
    --text-color: #1b1b4a;
    --header-color: #0077ff;
    --main-title-color: #1b1b4a;
    --paragraph-color: #333;
    --container-bg: rgba(255, 255, 255, 0.9);
    --shadow-color: rgba(0, 0, 0, 0.1);
    --alert-success-bg: #d4edda;
    --alert-success-text: #155724;
    --btn-secondary-bg: #e9ecef;
    --btn-secondary-border: #adb5bd;
    --btn-secondary-color: #333;
}
body {
    /* Apply Inter font for the main body */
    font-family: 'Inter', sans-serif;
    background: var(--body-bg);
    color: var(--text-color);
    text-align: center;
    padding-top: 50px;
    min-height: 100vh;
    transition: background-color 0.5s, color 0.5s;
    direction: ltr; /* Ensure LTR direction for English */
}
/* Dark Mode Styles */
body.dark-mode {
    --body-bg: linear-gradient(135deg, #0a0a23, #1b1b4a);
    --text-color: #e0e0e0;
    --header-color: #00e0ff;
    --main-title-color: #fff;
    --paragraph-color: rgba(255, 255, 255, 0.7);
    --container-bg: rgba(255, 255, 255, 0.05);
    --shadow-color: rgba(0, 0, 0, 0.5);
    --alert-success-bg: #155724;
    --alert-success-text: #d4edda;
    --btn-secondary-bg: rgba(255, 255, 255, 0.1);
    --btn-secondary-border: rgba(255, 255, 255, 0.3);
    --btn-secondary-color: #fff;
}
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0 40px;
}
/* 🖼️ Logo Styling */
#logo-image {
    
    width: auto; /* Standard logo size */
    height: 110px;

    /* Invert filter to make the white logo visible on a light background */
    filter: none; 
    transition : transform 0.3s ease;

}
#logo-image:hover
{
    background: rgba(149, 149, 149, 0.63);
    border-radius: 100px;
    
    transform : scale(1.05);
}
/* Remove invert filter in dark mode */
body.dark-mode #logo-image {
    filter: invert(100%);
}
.main-content {
    margin-top: 80px;
    max-width: 900px;
    margin-left: auto;
    margin-right: auto;
}
.main-content h2 {
    /* Apply Poppins font for headings */
    font-family: 'Poppins', sans-serif;
    font-size: 3.5rem;
    font-weight: 700;
    line-height: 1.2;
    margin-bottom: 20px;
    color: var(--main-title-color);
}
.main-content p {
    font-size: 1.1rem;
    color: var(--paragraph-color);
    margin-bottom: 40px;
}
.alert-success {
    background-color: var(--alert-success-bg);
    color: var(--alert-success-text);
    border-color: transparent;
}
.action-buttons {
    display: flex;
    justify-content: center;
    flex-wrap: wrap; 
    gap: 20px; 
}
.btn-custom {
    padding: 15px 30px;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1.1rem;
    margin: 0; 
    transition: 0.3s;
}
/* Hover effect */
.btn-custom:hover {
    transform: scale(1.05);
}
.btn-primary {
    background: linear-gradient(135deg, #586b6dff, #121518ff);
    border: none;
    color: #fff;
    /* Pulse animation */
    animation: pulse 2s infinite ease-in-out;
}
.btn-secondary {
    background: var(--btn-secondary-bg);
    border: 1px solid var(--btn-secondary-border);
    color: var(--btn-secondary-color);
}
.btn-admin {
    background: #ff5555;
    border: none;
    color: #fff;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: transform 0.3s ease;
}
.btn-admin:hover
{
 transform: scale(1.1);
}
/* Dark Mode Toggle */
#dark-mode-toggle {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 1.5rem;
    color: var(--text-color);
    margin-left: 20px; 
    transition: color 0.3s ,transform 0.3s ease;
    padding: 10px;
    border-radius: 50%;
    /* Background for visibility */
    background: rgba(255, 255, 255, 0.1); 
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
}
#dark-mode-toggle:hover {
    background: rgba(255, 255, 255, 0.2); 
    transform : scale(1.1);
}

body.dark-mode #dark-mode-toggle {
    color: #fff;
    background: rgba(0, 0, 0, 0.2); 
}
body.dark-mode #dark-mode-toggle:hover {
    background: rgba(0, 0, 0, 0.4); 

}

.header-controls {
    display: flex;
    align-items: center;
}

/* 💥 Keyframes for the Pulse Animation */
@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(20, 114, 221, 0.4);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(18, 57, 188, 1);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(0, 119, 255, 0);
    }
}
/* Dark mode pulse color */
body.dark-mode .btn-primary {
    animation-name: pulse-dark;
}

@keyframes pulse-dark {
    0% {
        box-shadow: 0 0 0 0 rgba(190, 191, 223, 0.94);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(190, 191, 223, 0.94);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(190, 191, 223, 0.94);
    }
}
</style>
</head>
<body>
<div class="header">
    <!-- 🖼️ Updated image path and alt text for the new logo -->
    <img id="logo-image" src="Images/BOC.png" alt="Bridge of Competencies Logo">
    <div class="header-controls">
        <a href="admin_login.php" class="btn-admin">Admin Panel</a>
        <!-- Dark mode toggle button -->
        <button id="dark-mode-toggle" aria-label="Toggle Dark Mode">🌙</button>
    </div>
</div>
<div class="main-content">
    <?php if ($success_message): ?>
        <div class="alert alert-success text-center mb-5"><?= $success_message ?></div>
    <?php endif; ?>
    <!-- 🌟 Updated headline to reflect the new company name and English content -->
    <h2>Bridge of Competencies: <span style="color: #00e0ff;">Smart & Accurate Decision Support</span></h2>
    <p>
        An advanced Decision Support System (DSS) designed to help you select the 
        perfect candidate. We analyze raw data, apply your custom weights, and 
        automatically rank candidates based on your exact criteria. Say goodbye to bias.
    </p>
    <div class="action-buttons">
        <!-- Buttons translated to English -->
        <a href="signup.php" class="btn btn-primary btn-custom">Get Started - Sign Up</a>
        <a href="login.php" class="btn btn-secondary btn-custom">I have an account (Login)</a> 
        <a href="check_status.php" class="btn btn-secondary btn-custom">Check Application Status</a> 
    </div>
</div>
<?php if ($status_set): ?>
<script>
// Post/Redirect/Get pattern: to remove the 'status' parameter from the URL after displaying the message
if (window.history.replaceState) {
    const url = new URL(window.location);
    url.searchParams.delete('status');
    window.history.replaceState({path: url.href}, '', url.href);
}
</script>
<?php endif; ?>
<script>
// 💡 Dark Mode Logic - client-side JavaScript
const toggle = document.getElementById('dark-mode-toggle');
const body = document.body;

function loadTheme() {
    const isDarkMode = localStorage.getItem('darkMode') === 'enabled';
    if (isDarkMode) {
        body.classList.add('dark-mode');
        toggle.textContent = '☀️'; // Sun for dark mode
    } else {
        body.classList.remove('dark-mode');
        toggle.textContent = '🌙'; // Moon for light mode
    }
}

function toggleTheme() {
    body.classList.toggle('dark-mode');
    const isDarkMode = body.classList.contains('dark-mode');
    localStorage.setItem('darkMode', isDarkMode ? 'enabled' : 'disabled');
    toggle.textContent = isDarkMode ? '☀️' : '🌙';
}

toggle.addEventListener('click', toggleTheme);

// Load settings on page load
window.addEventListener('load', loadTheme);
</script>
</body>
</html>