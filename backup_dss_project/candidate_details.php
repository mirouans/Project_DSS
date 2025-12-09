<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// إعدادات الاتصال
ini_set('display_errors', 0);
error_reporting(0);
$host = "localhost"; $user = "root"; $pass = ""; $dbname = "dss_recruitment"; $port = 3307;
$conn = new mysqli($host, $user, $pass, $dbname, $port);

// التحقق من الـ ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("❌ Error: No Candidate ID provided.");
}
$id_candidate = (int)$_GET['id'];

// 1. جلب المعلومات الأساسية للمرشح
$sql_basic = "SELECT c.*, a.total_score, a.rank, p.title as position_title
              FROM candidates c
              JOIN applications a ON c.id_candidate = a.id_candidate
              JOIN positions p ON a.id_position = p.id_position
              WHERE c.id_candidate = ?";
$stmt = $conn->prepare($sql_basic);
$stmt->bind_param("i", $id_candidate);
$stmt->execute();
$candidate = $stmt->get_result()->fetch_assoc();

if (!$candidate) die("❌ Candidate not found.");

// 2. جلب تفاصيل المعايير والدرجات لرسم المخطط
$sql_details = "SELECT cr.name, ccv.raw_value, ccv.normalized_value, pc.weight
                FROM candidate_criterion_values ccv
                JOIN criteria cr ON ccv.id_criterion = cr.id_criterion
                JOIN applications a ON ccv.id_candidate = a.id_candidate
                JOIN position_criteria pc ON (a.id_position = pc.id_position AND cr.id_criterion = pc.id_criterion)
                WHERE ccv.id_candidate = ?";
$stmt2 = $conn->prepare($sql_details);
$stmt2->bind_param("i", $id_candidate);
$stmt2->execute();
$result_details = $stmt2->get_result();

$chart_labels = [];
$chart_data = [];
$criteria_list = [];

while ($row = $result_details->fetch_assoc()) {
    $criteria_list[] = $row;
    $chart_labels[] = $row['name'];
    // نضرب القيمة المعيارية في 100 لتظهر كنسبة مئوية في الرسم
    $chart_data[] = round($row['normalized_value'] * 100, 1);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Profile: <?= htmlspecialchars($candidate['first_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, #0a0a23, #1b1b4a);
        color: #fff;
        padding: 40px;
        min-height: 100vh;
    }
    .glass-card {
        background: rgba(255,255,255,0.08);
        border-radius: 20px;
        box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(255,255,255,0.2);
        padding: 30px;
        margin-bottom: 30px;
    }
   
    /* Profile Image Placeholder */
    .profile-img {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        background: linear-gradient(45deg, #00e0ff, #0077ff);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 4rem;
        color: #fff;
        margin: 0 auto 20px auto;
        border: 5px solid rgba(255,255,255,0.2);
        box-shadow: 0 0 20px rgba(0, 224, 255, 0.5);
    }

    h2 { color: #00e0ff; font-weight: bold; }
    h4 { color: rgba(255,255,255,0.8); }
   
    .info-item {
        margin-bottom: 15px;
        padding: 10px;
        background: rgba(255,255,255,0.05);
        border-radius: 10px;
    }
    .info-label { color: #aaa; font-size: 0.9rem; }
    .info-value { font-size: 1.1rem; font-weight: 600; }

    .score-badge {
        font-size: 2.5rem;
        font-weight: bold;
        color: #50fa7b;
        text-shadow: 0 0 15px rgba(80, 250, 123, 0.6);
    }
   
    .table-custom {
        color: #fff;
        width: 100%;
    }
    .table-custom th { color: #00e0ff; border-bottom: 1px solid rgba(255,255,255,0.2); }
    .table-custom td { border-bottom: 1px solid rgba(255,255,255,0.05); padding: 12px; }

    .btn-back {
        background: rgba(255,255,255,0.1);
        color: #fff;
        border: 1px solid rgba(255,255,255,0.2);
        padding: 10px 20px;
        border-radius: 50px;
        text-decoration: none;
        transition: 0.3s;
        display: inline-block;
        margin-bottom: 20px;
    }
    .btn-back:hover { background: rgba(255,255,255,0.2); color: #00e0ff; }
   
    .btn-print {
        background: linear-gradient(135deg, #00e0ff, #0077ff);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 50px;
        float: right;
    }
</style>
</head>
<body>

<div class="container">
    <div class="d-flex justify-content-between">
        <a href="admin.php" class="btn-back">⬅️ Back to Dashboard</a>
        <button onclick="window.print()" class="btn-print">🖨️ Print Profile</button>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="glass-card text-center">
                <div class="profile-img">
                    <?= strtoupper(substr($candidate['first_name'], 0, 1)) ?>
                </div>
                <h2><?= htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']) ?></h2>
                <h4 class="mb-4"><?= htmlspecialchars($candidate['position_title']) ?></h4>

                <div class="info-item text-start">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?= htmlspecialchars($candidate['email']) ?></div>
                </div>
                <div class="info-item text-start">
                    <div class="info-label">Location</div>
                    <div class="info-value"><?= htmlspecialchars($candidate['location']) ?></div>
                </div>
                <div class="info-item text-start">
                    <div class="info-label">Availability</div>
                    <div class="info-value">
                        <?php if($candidate['availability'] == 'available'): ?>
                            <span class="badge bg-success">Available</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Unavailable</span>
                        <?php endif; ?>
                    </div>
                </div>

                <hr class="my-4" style="border-color: rgba(255,255,255,0.2);">
               
                <div>
                    <div class="info-label">Total Score</div>
                    <div class="score-badge"><?= number_format($candidate['total_score'] * 100, 1) ?>%</div>
                    <div class="mt-2">Rank: #<?= $candidate['rank'] ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
           
            <div class="glass-card">
                <h3 class="mb-4"><i class="fas fa-chart-radar"></i> Performance Analysis</h3>
                <div style="height: 350px; display: flex; justify-content: center;">
                    <canvas id="candidateChart"></canvas>
                </div>
            </div>

            <div class="glass-card">
                <h3 class="mb-4"><i class="fas fa-list"></i> Detailed Criteria Breakdown</h3>
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Criterion</th>
                            <th>Original Value</th>
                            <th>Score (0-100)</th>
                            <th>Weight Impact</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($criteria_list as $crit): ?>
                        <tr>
                            <td><?= htmlspecialchars($crit['name']) ?></td>
                            <td style="color: #fff; font-weight: bold;"><?= htmlspecialchars($crit['raw_value']) ?></td>
                            <td>
                                <div class="progress" style="height: 8px; background: rgba(255,255,255,0.1);">
                                    <div class="progress-bar bg-info" role="progressbar"
                                         style="width: <?= $crit['normalized_value']*100 ?>%"></div>
                                </div>
                                <small><?= round($crit['normalized_value']*100, 1) ?>%</small>
                            </td>
                            <td><?= number_format($crit['weight'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<script>
    const ctx = document.getElementById('candidateChart').getContext('2d');
   
    // PHP Data to JS
    const labels = <?= json_encode($chart_labels) ?>;
    const data = <?= json_encode($chart_data) ?>;

    new Chart(ctx, {
        type: 'radar', // Spider Chart
        data: {
            labels: labels,
            datasets: [{
                label: 'Candidate Score (%)',
                data: data,
                backgroundColor: 'rgba(0, 224, 255, 0.2)', // لون التعبئة شفاف
                borderColor: '#00e0ff', // لون الخط
                pointBackgroundColor: '#fff',
                pointBorderColor: '#00e0ff',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    angleLines: { color: 'rgba(255, 255, 255, 0.1)' },
                    grid: { color: 'rgba(255, 255, 255, 0.1)' },
                    pointLabels: {
                        color: '#fff', // لون أسماء المعايير
                        font: { size: 14, family: 'Poppins' }
                    },
                    ticks: {
                        backdropColor: 'transparent',
                        color: 'rgba(255, 255, 255, 0.5)',
                        stepSize: 20
                    },
                    suggestedMin: 0,
                    suggestedMax: 100
                }
            },
            plugins: {
                legend: { display: false } // إخفاء العنوان الصغير
            }
        }
    });
</script>

</body>
</html>