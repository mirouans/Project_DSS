<?php
// ==================== Database Connection ==================== //
$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "dss_recruitment";
$port   = 3307;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_errno) {
    die("❌ Database connection failed ({$conn->connect_errno}): {$conn->connect_error}");
}
$conn->set_charset("utf8mb4");

// ==================== Fetch Candidate Data ==================== //
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("⚠️ Invalid candidate ID.");
}
$id_candidate = intval($_GET['id']);

$query = $conn->prepare("SELECT * FROM candidates WHERE id_candidate = ?");
$query->bind_param("i", $id_candidate);
$query->execute();
$result = $query->get_result();
$candidate = $result->fetch_assoc();

if (!$candidate) {
    die("❌ Candidate not found.");
}

$success_msg = $error_msg = "";

// ==================== Save Changes ==================== //
if (isset($_POST['save_changes'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $degree = $_POST['degree'];
    $years_experience = floatval($_POST['years_experience']);
    $location = trim($_POST['location']);
    $availability = $_POST['availability'];
    $tech_skill = $_POST['tech_skill'];
    $distance = floatval($_POST['distance']);

    // Map skill names to scores
    $skill_scores = [
        'PHP' => 85, 'JavaScript' => 90, 'HTML/CSS' => 80, 'MySQL' => 75,
        'Python' => 95, 'C Language' => 70, 'C++' => 85, 'Java' => 88,
        'Linux Administration' => 78, 'Cybersecurity / Ethical Hacking' => 92,
        'React.js' => 89, 'Node.js' => 88, 'Machine Learning (AI)' => 96,
        'Networking (Cisco / Packet Tracer)' => 83, 'SQL & Databases' => 77
    ];
    $techskills = $skill_scores[$tech_skill] ?? 70;

    if ($first_name === "" || $last_name === "" || $email === "") {
        $error_msg = "⚠️ Please fill in all required fields.";
    } else {
        $update = $conn->prepare("
            UPDATE candidates 
            SET first_name=?, last_name=?, email=?, degree=?, years_experience=?, location=?, availability=?
            WHERE id_candidate=?
        ");
        $update->bind_param("ssssissi", $first_name, $last_name, $email, $degree, $years_experience, $location, $availability, $id_candidate);

        if ($update->execute()) {
            // ===== Ensure all criteria exist =====
            $existingCriteria = [];
            $res = $conn->query("SELECT cr.name FROM candidate_criterion_values ccv JOIN criteria cr ON cr.id_criterion = ccv.id_criterion WHERE id_candidate = $id_candidate");
            while ($row = $res->fetch_assoc()) {
                $existingCriteria[] = $row['name'];
            }

            $needed = ['Experience', 'Education', 'TechSkills', 'Availability', 'Distance'];
            foreach ($needed as $crit) {
                if (!in_array($crit, $existingCriteria)) {
                    $conn->query("
                        INSERT INTO candidate_criterion_values (id_candidate, id_criterion, raw_value, raw_numeric, normalized_value)
                        SELECT $id_candidate, id_criterion,
                            CASE '$crit'
                                WHEN 'Experience' THEN CONCAT($years_experience, ' years')
                                WHEN 'Education' THEN '$degree'
                                WHEN 'Availability' THEN '$availability'
                                WHEN 'TechSkills' THEN '$tech_skill'
                                WHEN 'Distance' THEN CONCAT($distance, ' km')
                            END,
                            CASE '$crit'
                                WHEN 'Experience' THEN $years_experience
                                WHEN 'Education' THEN CASE '$degree' WHEN 'Bachelor' THEN 1 WHEN 'Master' THEN 2 WHEN 'PhD' THEN 3 ELSE 1 END
                                WHEN 'Availability' THEN CASE '$availability' WHEN 'available' THEN 1 ELSE 0 END
                                WHEN 'TechSkills' THEN $techskills
                                WHEN 'Distance' THEN $distance
                            END,
                            NULL
                        FROM criteria WHERE name = '$crit'
                    ");
                }
            }

            // ===== Update all criteria values =====
            $edu_num = ($degree === "PhD") ? 3 : (($degree === "Master") ? 2 : 1);
            $avail_num = ($availability === "available") ? 1 : 0;

            $conn->query("
                UPDATE candidate_criterion_values ccv
                JOIN criteria cr ON cr.id_criterion = ccv.id_criterion
                SET ccv.raw_value = CONCAT($years_experience, ' years'),
                    ccv.raw_numeric = $years_experience
                WHERE ccv.id_candidate = $id_candidate AND cr.name = 'Experience'
            ");

            $conn->query("
                UPDATE candidate_criterion_values ccv
                JOIN criteria cr ON cr.id_criterion = ccv.id_criterion
                SET ccv.raw_value = '$degree',
                    ccv.raw_numeric = $edu_num
                WHERE ccv.id_candidate = $id_candidate AND cr.name = 'Education'
            ");

            $conn->query("
                UPDATE candidate_criterion_values ccv
                JOIN criteria cr ON cr.id_criterion = ccv.id_criterion
                SET ccv.raw_value = '$availability',
                    ccv.raw_numeric = $avail_num
                WHERE ccv.id_candidate = $id_candidate AND cr.name = 'Availability'
            ");

            $conn->query("
                UPDATE candidate_criterion_values ccv
                JOIN criteria cr ON cr.id_criterion = ccv.id_criterion
                SET ccv.raw_value = '$tech_skill',
                    ccv.raw_numeric = $techskills
                WHERE ccv.id_candidate = $id_candidate AND cr.name = 'TechSkills'
            ");

            $conn->query("
                UPDATE candidate_criterion_values ccv
                JOIN criteria cr ON cr.id_criterion = ccv.id_criterion
                SET ccv.raw_value = CONCAT($distance, ' km'),
                    ccv.raw_numeric = $distance
                WHERE ccv.id_candidate = $id_candidate AND cr.name = 'Distance'
            ");

            // ===== Recalculate normalization and total scores =====
            $conn->query("
              UPDATE candidate_criterion_values ccv
              JOIN criteria cr ON ccv.id_criterion = cr.id_criterion
              JOIN v_minmax mm ON ccv.id_criterion = mm.id_criterion
              SET ccv.normalized_value =
                CASE
                  WHEN mm.max_value = mm.min_value THEN 1
                  WHEN cr.is_benefit = 1 THEN (ccv.raw_numeric - mm.min_value) / (mm.max_value - mm.min_value)
                  ELSE (mm.max_value - ccv.raw_numeric) / (mm.max_value - mm.min_value)
                END
            ");

            $conn->query("
              UPDATE applications a
              JOIN (
                SELECT a2.id_application, SUM(ccv.normalized_value * pc.weight) AS score
                FROM applications a2
                JOIN candidate_criterion_values ccv ON ccv.id_candidate = a2.id_candidate
                JOIN position_criteria pc ON pc.id_position = a2.id_position
                                          AND pc.id_criterion = ccv.id_criterion
                GROUP BY a2.id_application
              ) s ON s.id_application = a.id_application
              SET a.total_score = s.score
            ");

            $conn->query("SET @rk := 0");
            $conn->query("
              UPDATE applications a
              JOIN (
                SELECT id_application, (@rk := @rk + 1) AS rnk
                FROM applications
                ORDER BY total_score DESC
              ) t ON t.id_application = a.id_application
              SET a.rank = t.rnk
            ");

            $success_msg = "✅ Candidate updated successfully with tech skill recalculated!";
        } else {
            $error_msg = "❌ Update failed: " . $update->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Edit Candidate</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
  <style>
    body {
      background: linear-gradient(135deg, #0a0a23, #1b1b3a);
      color: #fff;
      font-family: "Poppins", Arial, sans-serif;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 40px;
    }
    .glass-card {
      background: rgba(255, 255, 255, 0.08);
      border-radius: 20px;
      box-shadow: 0 8px 32px rgba(31, 38, 135, 0.37);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.18);
      padding: 40px;
      width: 100%;
      max-width: 750px;
      animation: fadeIn 0.6s ease-in-out;
    }
    h2 { text-align: center; color: #00d4ff; margin-bottom: 30px; }
    .btn-save {
      width: 100%; border-radius: 10px; padding: 12px;
      font-weight: 600; background: linear-gradient(135deg, #586b6dff, #121518ff);
      color: #eee2e2ff; border: none; transition: 0.3s;
    }
    .btn-save:hover { background-color: #00a6cc; }
    .back-link {
      display: block; text-align: center;
      margin-top: 20px; color: #00d4ff;
      text-decoration: none;
    }
    .back-link:hover { text-decoration: underline; }
  </style>
</head>
<body>

<div class="glass-card">
  <h2>Edit Candidate</h2>

  <?php if ($success_msg): ?><div class="alert alert-success"><?= $success_msg ?></div><?php endif; ?>
  <?php if ($error_msg): ?><div class="alert alert-danger"><?= $error_msg ?></div><?php endif; ?>

  <form method="post">
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label">First Name</label>
        <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($candidate['first_name']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Last Name</label>
        <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($candidate['last_name']) ?>" required>
      </div>
      <div class="col-md-12">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($candidate['email']) ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label">Degree</label>
        <select name="degree" class="form-select">
          <option value="Bachelor" <?= $candidate['degree']=="Bachelor"?'selected':'' ?>>Bachelor</option>
          <option value="Master" <?= $candidate['degree']=="Master"?'selected':'' ?>>Master</option>
          <option value="PhD" <?= $candidate['degree']=="PhD"?'selected':'' ?>>PhD</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Years of Experience</label>
        <input type="number" step="0.1" name="years_experience" class="form-control" value="<?= htmlspecialchars($candidate['years_experience']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Availability</label>
        <select name="availability" class="form-select">
          <option value="available" <?= $candidate['availability']=="available"?'selected':'' ?>>Available</option>
          <option value="unavailable" <?= $candidate['availability']=="unavailable"?'selected':'' ?>>Unavailable</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Location</label>
        <input type="text" name="location" class="form-control" value="<?= htmlspecialchars($candidate['location']) ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label">Tech Skill</label>
        <select name="tech_skill" class="form-select" required>
          <option disabled selected>Select Skill</option>
          <option>PHP</option><option>JavaScript</option><option>HTML/CSS</option>
          <option>MySQL</option><option>Python</option><option>C Language</option>
          <option>C++</option><option>Java</option><option>Linux Administration</option>
          <option>Cybersecurity / Ethical Hacking</option><option>React.js</option>
          <option>Node.js</option><option>Machine Learning (AI)</option>
          <option>Networking (Cisco / Packet Tracer)</option><option>SQL & Databases</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label">Distance (km)</label>
        <input type="number" name="distance" min="0" class="form-control" required>
      </div>
    </div>
    <div class="mt-4">
      <button class="btn-save" name="save_changes">Save Changes</button>
    </div>
  </form>
  <a href="results.php" class="back-link">⬅ Back to Results</a>
</div>

</body>
</html>
