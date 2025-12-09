<?php
// admin_panel_applications.php - لوحة تحكم المسؤول لإدارة حالة الطلبات

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);


// PART 1: Database Connection & Setup


$host = "localhost";
$user = "root";
$pass = "";
$dbname = "dss_recruitment"; 
$port = 3307; // Ensure this port matches your XAMPP MySQL port

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$success_msg = $error_msg = "";
// ✅ التعديل 1: تغيير الصفحة الافتراضية إلى 'applications'
$page = $_GET['page'] ?? 'applications'; 


// PART 2: AJAX Handlers (For Manage Weights Page)


// 2.1 Get Weights (GET)
if (isset($_GET['action']) && $_GET['action'] == 'get_weights' && isset($_GET['id_position'])) {
    
    $id_position = (int)$_GET['id_position'];

    $stmt = $conn->prepare("
        SELECT c.id_criterion, c.name, IFNULL(pc.weight, 0.00000) AS weight
        FROM criteria AS c
        LEFT JOIN position_criteria AS pc
        ON c.id_criterion = pc.id_criterion AND pc.id_position = ?
        ORDER BY c.id_criterion
    ");
    $stmt->bind_param("i", $id_position);
    $stmt->execute();
    $result = $stmt->get_result();
    $results = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode($results);
    exit; 
}

// 2.2 Save Weight (POST)
if (isset($_POST['action']) && $_POST['action'] == 'save_weight') {
    
    $id_position = (int)$_POST['id_position'];
    $id_criterion = (int)$_POST['id_criterion'];
    $weight = (float)$_POST['weight']; 

    $stmt = $conn->prepare("
        INSERT INTO position_criteria (id_position, id_criterion, weight)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE weight = ?
    ");
    $stmt->bind_param("iidd", $id_position, $id_criterion, $weight, $weight);
    $success = $stmt->execute();
    $stmt->close();

    header('Content-Type: application/json');
    echo json_encode(['status' => $success ? 'success' : 'error']);
    exit; 
}

// PART 3: Form Handler (Add Candidate) - REMOVED INPUT LOGIC


// PART 4: Application Status Management (NEW LOGIC)

$application_message = ""; 
$applications = []; 

// 4.1.1 Form Handler - Update Application Status (Traditional POST) - تم إبقاؤه لضمان التوافق الخلفي إن أمكن
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update_status'])) {
    
    $app_id = $_POST['application_id'] ?? 0;
    $new_status = $_POST['new_status'] ?? ''; 

    if ($app_id > 0 && in_array($new_status, ['submitted', 'reviewed', 'accepted', 'rejected'])) {
        
        $query = "UPDATE applications SET status = LOWER(TRIM(?)) WHERE id_application = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $new_status, $app_id); 
        
        if ($stmt->execute()) {
            $application_message = "Order status updated successfully!";
        } else {
            $application_message = "An error occurred while updating the status:" . $stmt->error;
        }
        $stmt->close();
        
    } else {
        $application_message = "The update data is invalid.";
    }
    
    $page = 'applications'; 
}

// 4.1.2 Form Handler - Update Application Status (AJAX) - NEW
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'update_status_ajax') {
    
    $app_id = $_POST['application_id'] ?? 0;
    $new_status = $_POST['new_status'] ?? ''; 
    $status = 'error';
    $message = ' The update data is invalid.';
    
    if ($app_id > 0 && in_array($new_status, ['submitted', 'reviewed', 'accepted', 'rejected'])) {
        
        $query = "UPDATE applications SET status = LOWER(TRIM(?)) WHERE id_application = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $new_status, $app_id); 
        
        if ($stmt->execute()) {
            $status = 'success';
            $message = 'Order status updated successfully!';
        } else {
            $message = "An error occurred while updating the status: " . $stmt->error;
        }
        $stmt->close();
        
    }
    
    header('Content-Type: application/json');
    echo json_encode(['status' => $status, 'message' => $message]);
    exit; 
}


// 4.2 Fetch All Applications (If needed)
if ($page === 'applications') {
    
   $query_fetch = "
        SELECT 
            a.id_application,
            c.first_name, 
            c.last_name, 
            c.email,
            LOWER(TRIM(COALESCE(a.status, 'submitted'))) AS status,
            a.applied_on, 
            p.title AS position_name,
            -- ✅ التعديل 2: جلب قيمة الـ Rank
            a.rank 
        FROM applications a
        JOIN candidates c ON a.id_candidate = c.id_candidate
        JOIN positions p ON a.id_position = p.id_position
        ORDER BY a.applied_on DESC
    ";

    $result_fetch = $conn->query($query_fetch);
    if ($result_fetch) {
        while ($row = $result_fetch->fetch_assoc()) {
            
            $clean_status = strtolower(trim((string)$row['status']));
            $row['status'] = $clean_status; 
            
            $applications[] = $row;
        }
    }
}

// دالة مساعدة لترجمة الحالة في لوحة التحكم (تم التعديل سابقًا)
function getStatusAdminDisplay($status_key) {
    
    $key_clean = strtolower(trim((string)$status_key));
    
    $statuses = [
        'submitted' => ['text' => 'Submission', 'class' => 'bg-info'],
        'reviewed' => ['text' => 'reviewed', 'class' => 'bg-warning'],
        'accepted' => ['text' => 'accepted', 'class' => 'bg-success'],
        'rejected' => ['text' => 'rejected', 'class' => 'bg-danger'],
    ];
    
    if (isset($statuses[$key_clean])) {
        return $statuses[$key_clean];
    } else {
        // أي حالة غير معروفة تعود إلى "تم التقديم" لضمان عدم ظهور أخطاء
        return $statuses['submitted']; 
    }
}

// ======================================================================
// PART 5: Prepare Data for Views (Positions)
// ======================================================================

$positions = [];
// This block runs for the 'weights' page
if ($page === 'weights') { 
    $job_titles = [
        "Web Development", "Cybersecurity", "Database Management", 
        "Networking", "Cloud Computing", "Data Analysis",
        "AI & Machine Learning", "UI/UX Design", "DevOps",
        "C Programming", "Python", "Java", "PHP", 
        "JavaScript", "Linux Administration"
    ];
    
    $id_counter = 1;
    foreach ($job_titles as $title) {
        $positions[] = [
            'id_position' => $id_counter++, 
            'title' => $title
        ];
    }
}
$conn->close(); // Close connection after all database operations

// ======================================================================
// PART 6: HTML Output
// ======================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title> Admin Panel - Bridge of Competencies</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* ------------------------------------------- */
/* DARK MODE (DEFAULT) STYLES        */
/* ------------------------------------------- */

/* ... (كود الـ CSS الخاص بك بدون تغيير) ... */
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
.applications-card {
    max-width: 95%; 
    margin: 60px auto;
}
.applications-card table th,
.applications-card table td {
    color: #fff;
    vertical-align: middle;
}
.applications-card table th {
    background-color: rgba(0, 119, 255, 0.4);
    border: none;
}
.applications-card table {
    --bs-table-bg: rgba(255, 255, 255, 0.05); 
    --bs-table-striped-bg: rgba(255, 255, 255, 0.1);
    --bs-table-hover-bg: rgba(255, 255, 255, 0.15);
}
.status-badge {
    padding: 5px 10px;
    border-radius: 5px;
    font-weight: bold;
    display: inline-block;
    color: white; 
}
.bg-info { background-color: #0dcaf0!important; }
.bg-warning { background-color: #ffc107!important; }
.bg-success { background-color: #198754!important; }
.bg-danger { background-color: #dc3545!important; }
.bg-secondary { background-color: #6c757d!important; } 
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
    background: linear-gradient(135deg, #00e0ff, #0077ff);
    border: none;
}
.btn-view {
    background: linear-gradient(135deg, #c9d70fff, #d14e0cff);
    border: none;
    color: #fff;
    font-weight: 500;
    box-shadow: 0 0 15px rgba(255, 0, 128, 0.5);
}
.btn-view:hover {
    transform: scale(1.07);
    box-shadow: 0 0 25px rgba(255, 0, 128, 0.8);
}
/* Adjustments for Toggle Button */
.btn-logout {
    position: fixed; 
    top: 20px;
    right: 30px;
    background: rgba(255, 77, 77, 0.4);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.3);
    backdrop-filter: blur(10px);
    padding: 10px 18px;
    border-radius: 12px;
    transition: 0.3s;
    text-decoration: none;
    font-weight: 600;
    box-shadow: 0 0 15px rgba(255, 77, 77, 0.6);
    z-index: 9999; 
}
.btn-logout:hover {
    background: rgba(255, 0, 0, 0.7);
    color: #fff;
    transform: scale(1.08);
    box-shadow: 0 0 25px rgba(255, 77, 77, 1);
}

/* Dark/Light Mode Toggle Button */
#mode-toggle {
    right: 140px; /* Positioned next to logout button */
    background: rgba(0, 224, 255, 0.2); 
    box-shadow: 0 0 10px rgba(0, 224, 255, 0.4);
    padding: 10px 15px;
    font-size: 1.1em;
}
#mode-toggle:hover {
    background: rgba(0, 224, 255, 0.5); 
    box-shadow: 0 0 20px rgba(0, 224, 255, 0.8);
    transform: scale(1.08);
}

.admin-nav {
    position: fixed;
    top: 20px;
    left: 30px;
    z-index: 9998;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(10px);
    border-radius: 12px;
    padding: 5px;
}
.admin-nav a {
    color: #fff;
    text-decoration: none;
    padding: 8px 15px;
    border-radius: 8px;
    transition: 0.3s;
    font-weight: 500;
}
.admin-nav a:hover {
    background: rgba(0, 224, 255, 0.2);
}
.admin-nav a.active {
    background: linear-gradient(135deg, #00e0ff, #0077ff);
    box-shadow: 0 0 15px rgba(0, 224, 255, 0.5);
}
.criterion-item {
    display: flex; 
    justify-content: space-between; 
    align-items: center;
    padding: 12px 5px; 
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.criterion-item label { flex-basis: 60%; font-size: 1rem; }
.criterion-item input { flex-basis: 30%; text-align: center; font-weight: bold; }

#total_weight {
    text-align: center; font-size: 1.2em; font-weight: bold;
    margin-top: 20px; padding: 10px; border-radius: 5px;
}
.total-ok { color: #50fa7b; background-color: rgba(80, 250, 123, 0.1); }
.total-error { color: #ff5555; background-color: rgba(255, 85, 85, 0.1); }
#status_message { text-align: center; margin-top: 15px; font-weight: bold; height: 20px; }

/* نمط جديد لرسالة AJAX */
.alert.ajax-message {
    height: auto; 
    min-height: 20px;
    display: none; /* إخفاؤها في البداية */
}

/* ------------------------------------------- */
/* LIGHT MODE OVERRIDES              */
/* ------------------------------------------- */

body.light-mode {
    background: #f4f7f6; /* Light background */
    color: #333; /* Dark text */
}
body.light-mode .glass-card,
body.light-mode .applications-card {
    background: #ffffff; /* White background */
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    backdrop-filter: none;
    border: 1px solid #ddd;
}
body.light-mode h1 {
    color: #0077ff; /* Blue titles */
}
body.light-mode input, 
body.light-mode select {
    background: #f0f0f0!important;
    color: #333!important;
    border: 1px solid #ccc!important;
}
body.light-mode select option {
    background: #fff;
    color: #333;
}
body.light-mode .applications-card table th,
body.light-mode .applications-card table td {
    color: #333;
}
body.light-mode .applications-card table th {
    background-color: #e0f7fa; /* Light blue header */
}
body.light-mode .applications-card table {
    --bs-table-bg: #fff;
    --bs-table-striped-bg: #f5f5f5;
    --bs-table-hover-bg: #eee;
}
body.light-mode .btn-logout {
    background: #fff;
    color: #333;
    border: 1px solid #ccc;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
}
body.light-mode #mode-toggle {
    background: #e0f7fa; /* Light blue toggle background */
    color: #0077ff;
    border: 1px solid #b3e5fc;
    box-shadow: 0 0 10px rgba(0, 119, 255, 0.4);
}
body.light-mode #mode-toggle:hover {
    background: #b3e5fc; 
    box-shadow: 0 0 15px rgba(0, 119, 255, 0.6);
}

body.light-mode .admin-nav {
    background: #fff;
    border: 1px solid #ccc;
}
body.light-mode .admin-nav a {
    color: #333;
}
body.light-mode .admin-nav a:hover {
    background: #eee;
}
body.light-mode .admin-nav a.active {
    background: #0077ff;
    color: #fff;
    box-shadow: 0 0 10px rgba(0, 119, 255, 0.5);
}
body.light-mode .total-ok { color: #198754; background-color: rgba(25, 135, 84, 0.1); }
body.light-mode .total-error { color: #dc3545; background-color: rgba(220, 53, 69, 0.1); }
body.light-mode .criterion-item { border-bottom: 1px solid #eee; }

</style>
</head>
<body>

<a href="logout.php" class="btn-logout">Logout</a>
<!-- DARK MODE TOGGLE BUTTON -->
<button id="mode-toggle" class="btn-logout" title="Switch to Light Mode">
    <i class="fas fa-sun"></i> 
</button>


<nav class="admin-nav">
    <a href="results.php" class=""> View Results</a> 
    <a href="?page=weights" class="<?= ($page === 'weights') ? 'active' : '' ?>"> Manage Weights</a>
    <a href="?page=applications" class="<?= ($page === 'applications') ? 'active' : '' ?>"> Manage Applications</a>
</nav>


<?php // ==================== PAGE 2: Manage Weights ====================
if ($page === 'weights'): 
?>
<div class="container glass-card">
    <h1> Admin Panel - Manage Weights</h1>
    
    <div class="selector mb-3">
        <label for="position_select">Select Job Position:</label>
        <select id="position_select" name="id_position" class="form-select">
            <option value="">-- Select Position --</option>
            <?php foreach ($positions as $pos): ?>
                <option value="<?= htmlspecialchars($pos['id_position']) ?>">
                    <?= htmlspecialchars($pos['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div id="criteria_container">
        </div>

    <div id="total_weight">Total: 0.00</div>
    <div id="status_message" style="color: #50fa7b;"></div>
</div>

<script>
    const positionSelect = document.getElementById('position_select');
    const criteriaContainer = document.getElementById('criteria_container');
    const statusMessage = document.getElementById('status_message');
    const totalWeightEl = document.getElementById('total_weight');

    positionSelect.addEventListener('change', fetchWeights);

    async function fetchWeights() {
        const id_position = positionSelect.value;
        if (!id_position) {
            criteriaContainer.innerHTML = ''; 
            updateTotal();
            return;
        }

        try {
            statusMessage.textContent = 'Loading weights...';
            statusMessage.style.color = 'orange';

            const response = await fetch(`?action=get_weights&id_position=${id_position}`);
            const responseText = await response.text();
            
            const jsonStart = responseText.indexOf('['); 
            let criteria;
            
            if (jsonStart > -1) {
                const cleanJsonText = responseText.substring(jsonStart);
                try {
                    criteria = JSON.parse(cleanJsonText);
                } catch (e) {
                    console.error("JSON Parse Error:", e);
                    statusMessage.textContent = '❌ Data Error. Check server logs.';
                    statusMessage.style.color = '#ff5555';
                    return; 
                }
            } else {
                statusMessage.textContent = '❌ Error: Invalid data received.';
                statusMessage.style.color = '#ff5555';
                return;
            }
            
            criteriaContainer.innerHTML = ''; 
            criteria.forEach(c => {
                const item = document.createElement('div');
                item.className = 'criterion-item';
                
                item.innerHTML = `
                    <label for="crit_${c.id_criterion}">${c.name}</label>
                    <input type="number" class="weight-input" 
                            value="${parseFloat(c.weight).toFixed(5)}" 
                            data-id-criterion="${c.id_criterion}"
                            id="crit_${c.id_criterion}"
                            step="0.01" min="0" max="1">
                `;
                criteriaContainer.appendChild(item);
            });

            addInputListeners();
            updateTotal(); 
            statusMessage.textContent = 'Data loaded successfully.';
            statusMessage.style.color = '#50fa7b';

        } catch (error) {
            statusMessage.textContent = 'Error: ' + error.message;
            statusMessage.style.color = '#ff5555';
        }
    }

    function addInputListeners() {
        document.querySelectorAll('.weight-input').forEach(input => {
            input.addEventListener('change', saveWeight);
        });
    }

    async function saveWeight(event) {
        const input = event.target;
        const id_position = positionSelect.value;
        const id_criterion = input.dataset.idCriterion;
        const weight = parseFloat(input.value).toFixed(5); 

        input.value = weight; 

        statusMessage.textContent = 'Saving...';
        statusMessage.style.color = 'orange';

        const formData = new FormData();
        formData.append('action', 'save_weight');
        formData.append('id_position', id_position);
        formData.append('id_criterion', id_criterion);
        formData.append('weight', weight);

        try {
            const response = await fetch(window.location.pathname, { 
                method: 'POST',
                body: formData
            });

            if (!response.ok) throw new Error('Server connection failed');
            
            const result = await response.json(); 

            if (result.status === 'success') {
                statusMessage.textContent = `Saved!`;
                statusMessage.style.color = '#50fa7b';
            } else {
                throw new Error('Database save failed');
            }
            updateTotal();

        } catch (error) {
            statusMessage.textContent = 'Error saving data.';
            statusMessage.style.color = '#ff5555';
        }
    }

    function updateTotal() {
        let total = 0;
        document.querySelectorAll('.weight-input').forEach(input => {
            total += parseFloat(input.value) || 0;
        });

        total = total.toFixed(5);
        totalWeightEl.textContent = `Total: ${total}`;

        if (Math.abs(parseFloat(total) - 1.00) < 0.0001) {
            totalWeightEl.className = 'total-ok';
        } else {
            totalWeightEl.className = 'total-error';
        }
    }
    
    // Auto-load weights if position is selected on refresh
    document.addEventListener('DOMContentLoaded', () => {
        if (positionSelect.value) {
            fetchWeights();
        }
    });
</script>
<?php // ==================== PAGE 3: Manage Applications ====================
elseif ($page === 'applications'): 
?>
<div class="container applications-card glass-card">
    <h1 style="text-align: right;"><i class="fas fa-list-check"></i>Job application management (Applications)</h1>
    
    <div class="alert text-center mt-3 ajax-message" style="color: #000; background-color: #d4edda; border-color: #c3e6cb;">
        <?= htmlspecialchars($application_message) ?>
    </div>

    <?php if (empty($applications)): ?>
        <div class="alert alert-info text-center mt-3" style="color: #000; background-color: #cce5ff; border-color: #b8daff;">There are no applications currently being accepted.</div>
    <?php else: ?>
        <p class="text-secondary text-center">Total Applications: <span style="font-weight: bold; color: #00e0ff;"><?= count($applications) ?></span></p>

        <div class="table-responsive">
            <table class="table table-striped table-hover table-sm">
                <thead>
                    <tr>
                        <th class="text-center"># ID</th>
                        <th>Candidate</th>
                        <th>Email</th>
                        <th>Applied Position</th>
                        <th class="text-center">Application Date</th>
                        <th class="text-center">Rank</th> 
                        <th class="text-center">Current Status</th>
                        <th class="text-center">Change Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): 
                        $status_admin = getStatusAdminDisplay($app['status']); 
                    ?>
                        <tr>
                            <td class="text-center"><?= htmlspecialchars($app['id_application']) ?></td>
                            <td><?= htmlspecialchars($app['first_name'] . ' ' . $app['last_name']) ?></td>
                            <td><?= htmlspecialchars($app['email']) ?></td>
                            <td><?= htmlspecialchars($app['position_name']) ?></td>
                            <td class="text-center text-nowrap"><?= date('Y-m-d', strtotime($app['applied_on'])) ?></td>
                            <td class="text-center text-white fw-bold"><?= htmlspecialchars($app['rank']) ?></td> 
                            <td class="text-center"><span class="status-badge <?= $status_admin['class'] ?>"><?= $status_admin['text'] ?></span></td>
                            
                            <td class="text-center">
                                <form class="update-status-form d-flex align-items-center justify-content-center">
                                    <input type="hidden" name="action" value="update_status_ajax"> 
                                    <input type="hidden" name="application_id" value="<?= htmlspecialchars($app['id_application']) ?>">
                                    
                                    <select name="new_status" class="form-select form-select-sm me-2 status-select" data-app-id="<?= htmlspecialchars($app['id_application']) ?>" style="width: 150px; background-color: rgba(0, 0, 0, 0.3);">
                                        <option value="submitted" <?= $app['status'] == 'submitted' ? 'selected' : '' ?>>Submission submitted</option>
                                        <option value="reviewed" <?= $app['status'] == 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                                        <option value="accepted" <?= $app['status'] == 'accepted' ? 'selected' : '' ?>>Accepted</option>
                                        <option value="rejected" <?= $app['status'] == 'rejected' ? 'selected' : '' ?>>rejected</option>
                                    </select>
                                    
                                    </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // ----------------------------------------------------
    // Existing: Application Status Update Logic (AJAX)
    // ----------------------------------------------------
    const statusSelects = document.querySelectorAll('.status-select');
    const applicationMessageContainer = document.querySelector('.applications-card .ajax-message');
    
    // دالة لعرض رسالة مؤقتة
    function showMessage(message, type) {
        if (!applicationMessageContainer) return;
        
        // إزالة الفئات القديمة وتعيين الأساس
        applicationMessageContainer.className = `alert text-center mt-3 ajax-message`;
        applicationMessageContainer.style.display = 'block';
        applicationMessageContainer.style.color = '#000';
        applicationMessageContainer.style.borderColor = '#c3e6cb';
        
        if (type === 'success') {
            applicationMessageContainer.classList.add('alert-success');
            applicationMessageContainer.style.backgroundColor = '#d4edda';
        } else if (type === 'error') {
            applicationMessageContainer.classList.add('alert-danger');
            applicationMessageContainer.style.backgroundColor = '#f8d7da';
            applicationMessageContainer.style.borderColor = '#f5c6cb';
        } else if (type === 'loading') {
            applicationMessageContainer.classList.add('alert-info');
            applicationMessageContainer.style.backgroundColor = '#cce5ff';
            applicationMessageContainer.style.borderColor = '#b8daff';
        } else {
            applicationMessageContainer.classList.add('alert-info');
        }
        
        applicationMessageContainer.textContent = message;

        // إخفاء الرسالة بعد 3 ثوانٍ
        if (type !== 'error') {
            setTimeout(() => {
                applicationMessageContainer.style.display = 'none';
            }, 3000);
        }
    }
    
    // الاستماع لحدث التغيير على قوائم التحديد
    statusSelects.forEach(select => {
        select.addEventListener('change', async function() {
            const newStatus = this.value;
            const form = this.closest('form');
            const row = this.closest('tr');
            
            showMessage('⏳ Updating status...', 'loading');
            
            const formData = new FormData(form);
            formData.set('new_status', newStatus); 
            
            try {
                const response = await fetch(window.location.pathname, {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) throw new Error('Network response was not ok');
                
                const result = await response.json();

                if (result.status === 'success') {
                    showMessage(result.message, 'success');
                    
                    // تحديث شارة الحالة في الصف
                    const statusBadge = row.querySelector('.status-badge');
                    if (statusBadge) {
                        const statusData = getStatusDisplay(newStatus); 
                        statusBadge.textContent = statusData.text;
                        statusBadge.className = `status-badge ${statusData.class}`;
                    }
                    
                } else {
                    showMessage(result.message || '❌ Failed to update status. Check server logs.', 'error');
                }
                
            } catch (error) {
                showMessage(`❌ Error: ${error.message}`, 'error');
            }
        });
    });

    // دالة مساعدة لتحديث العرض بعد النجاح (يجب أن تتطابق مع دالة PHP: getStatusAdminDisplay)
    function getStatusDisplay(status_key) {
        const key_clean = status_key.toLowerCase().trim();
        const statuses = {
            'submitted': { 'text': 'Submission', 'class': 'bg-info' },
            'reviewed': { 'text': 'reviewed', 'class': 'bg-warning' },
            'accepted': { 'text': 'accepted', 'class': 'bg-success' },
            'rejected': { 'text': 'rejected', 'class': 'bg-danger' },
        };
        return statuses[key_clean] || statuses['submitted'];
    }
    
    // إخفاء الرسالة الابتدائية إن وجدت (التي قد تأتي من تحديث POST تقليدي سابق)
    if (applicationMessageContainer && applicationMessageContainer.textContent.trim() === '') {
        applicationMessageContainer.style.display = 'none';
    }


    // ----------------------------------------------------
    // NEW: Dark/Light Mode Toggle Logic
    // ----------------------------------------------------
    const toggleButton = document.getElementById('mode-toggle');
    const body = document.body;

    // 1. Check local storage preference (Default is 'dark' since current CSS is dark)
    const currentTheme = localStorage.getItem('theme') || 'dark';

    function setMode(theme) {
        if (theme === 'light') {
            body.classList.add('light-mode');
            toggleButton.innerHTML = '<i class="fas fa-moon"></i>';
            toggleButton.title = 'Switch to Dark Mode';
        } else {
            body.classList.remove('light-mode');
            toggleButton.innerHTML = '<i class="fas fa-sun"></i>';
            toggleButton.title = 'Switch to Light Mode';
        }
    }

    // Set initial mode on load
    setMode(currentTheme);

    // 2. Add event listener to toggle
    toggleButton.addEventListener('click', () => {
        const newTheme = body.classList.contains('light-mode') ? 'dark' : 'light';
        localStorage.setItem('theme', newTheme);
        setMode(newTheme);
    });

});
</script>
<?php 
endif; 
?>
</body>
</html>