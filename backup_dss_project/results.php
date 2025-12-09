<?php
// results.php - Candidate Ranking Results (Admin Panel)

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

// ==================== Database Connection (CLEANED) ==================== //
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "dss_recruitment";
$port = 3307;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_errno) {
    die("❌ Database connection failed ({$conn->connect_errno}): {$conn->connect_error}");
}
$conn->set_charset("utf8mb4");

// ======================================================================
// PART X: Utility Function for Status Display (Translation Function)
// ======================================================================

// Helper function to translate the status and display it with the correct Bootstrap CSS class
function getStatusDisplay($status_key) {
    // Ensure the key is not empty and convert it to lowercase for flexible comparison
    $status_key = strtolower($status_key ?? '');
    
    // List of statuses, their translations, and the appropriate Bootstrap CSS class
    $statuses = [
        // Note: The class names here correspond to Bootstrap, but their actual colors 
        // are defined in the <style> block to handle dark/light mode switching.
        'submitted' => ['text' => 'Submitted', 'class' => 'bg-info text-dark'],
        'under review' => ['text' => 'Under Review', 'class' => 'bg-warning text-dark'],
        'reviewed' => ['text' => 'Reviewed', 'class' => 'bg-warning text-dark'],
        'accepted' => ['text' => 'Accepted', 'class' => 'bg-success text-white'],
        'rejected' => ['text' => 'Rejected', 'class' => 'bg-danger text-white'],
        'unknown' => ['text' => 'Unknown', 'class' => 'bg-secondary text-white'],
    ];
    
    // If the status is not found, display 'Unknown'
    return $statuses[$status_key] ?? $statuses['unknown'];
}


// ==================== Delete Candidate (SECURED) ==================== //
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $success = false;

    // Start a Transaction to ensure data consistency
    $conn->begin_transaction();

    try {
        // 1. Retrieve the candidate's email (for deletion from the linked users table)
        $stmt_email = $conn->prepare("SELECT email FROM candidates WHERE id_candidate = ?");
        $stmt_email->bind_param("i", $id);
        $stmt_email->execute();
        $result_email = $stmt_email->get_result();
        $candidate_data = $result_email->fetch_assoc();
        $candidate_email = $candidate_data['email'] ?? null;
        $stmt_email->close();
        
        if (!$candidate_email) {
            throw new Exception("Candidate not found.");
        }

        // 2. Delete from subordinate tables (must be done first)
        
        // a. Delete applications
        $stmt_app = $conn->prepare("DELETE FROM applications WHERE id_candidate = ?");
        $stmt_app->bind_param("i", $id);
        $stmt_app->execute();
        $stmt_app->close();

        // b. Delete criterion values
        $stmt_crit = $conn->prepare("DELETE FROM candidate_criterion_values WHERE id_candidate = ?");
        $stmt_crit->bind_param("i", $id);
        $stmt_crit->execute();
        $stmt_crit->close();
        
        // c. Delete login (users) using the email
        $stmt_user_delete = $conn->prepare("DELETE FROM users WHERE email = ?");
        $stmt_user_delete->bind_param("s", $candidate_email);
        $stmt_user_delete->execute();
        $stmt_user_delete->close();
        
        // 3. Delete from the main table (candidates)
        $stmt_cand = $conn->prepare("DELETE FROM candidates WHERE id_candidate = ?");
        $stmt_cand->bind_param("i", $id);
        $stmt_cand->execute();
        
        if ($stmt_cand->affected_rows === 0) {
            throw new Exception("Failed to delete candidate record from main table.");
        }
        $stmt_cand->close();
        
        // Commit the transaction if all steps succeeded
        $conn->commit();
        $success = true;

    } catch (Exception $e) {
        // Rollback the transaction in case of any error
        $conn->rollback();
    }

    // Redirect with deletion status (1 for success, 0 for failure)
    header("Location: results.php?deleted=" . ($success ? '1' : '0'));
    exit;
}

// ==================== Fetch Ranked Candidates (Dynamically Calculated Rank) ==================== //
$sql = "
    SELECT 
        c.id_candidate,
        c.first_name, 
        c.last_name, 
        a.total_score AS score, 
        a.status,
        -- 🆕 Calculate the rank dynamically using the RANK() window function 
        RANK() OVER (ORDER BY a.total_score DESC) AS calculated_rank 
    FROM applications a
    JOIN candidates c ON c.id_candidate = a.id_candidate
    -- No need for ORDER BY here as RANK() already defines the order.
";
$result = $conn->query($sql);

// ---------- Lightweight stats (non-intrusive) ----------
$stats = [
    'total_candidates' => 0,
    'open_positions'   => 0,
    'top_score'        => 0.0
];

// total candidates
$resCnt = $conn->query("SELECT COUNT(*) AS n FROM candidates");
if ($resCnt && ($row = $resCnt->fetch_assoc())) $stats['total_candidates'] = (int)$row['n'];

// open positions
$resPos = $conn->query("SELECT COUNT(*) AS n FROM positions WHERE status='open'");
if ($resPos && ($row = $resPos->fetch_assoc())) $stats['open_positions'] = (int)$row['n'];

// max score
$resTop = $conn->query("SELECT COALESCE(MAX(total_score),0) AS mx FROM applications");
if ($resTop && ($row = $resTop->fetch_assoc())) $stats['top_score'] = (float)$row['mx'];

// ---------- Mini table (first 3 rows) ----------
$miniRows = [];
$allRows = [];
if ($result) {
    // cache rows so we can reuse for main table without losing pointer
    while ($r = $result->fetch_assoc()) $allRows[] = $r;
    $miniRows = array_slice($allRows, 0, 3);
    // recreate result for main table rendering
    $result = new ArrayIterator($allRows);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Candidate Ranking Results</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* --- Dark Mode Variables (Default) --- */
        :root{
            --bg1:#0a0a23; --bg2:#1b1b3a;
            --neo:#00e0ff; --vio:#7b61ff;
            --txt:#eef3ff;
            --glass: rgba(255,255,255,.10);
            --stroke: rgba(255,255,255,.20);
            --shadow: 0 10px 40px rgba(0,0,0,.35);
            --table-bg: rgba(255,255,255,.08);
            --table-hover: rgba(255,255,255,.1);
            --header-bg: rgba(0,212,255,.15);
            --header-txt: #00e0ff;
        }

        /* --- Light Mode Variables --- */
        .light-mode {
            --bg1: #f0f2f5;
            --bg2: #ffffff;
            --neo: #007bff; /* Primary Blue */
            --vio: #6610f2; /* Secondary Purple */
            --txt: #1a202c;
            --glass: rgba(26, 32, 44, 0.05);
            --stroke: rgba(26, 32, 44, 0.1);
            --shadow: 0 5px 20px rgba(0,0,0,.1);
            --table-bg: #ffffff;
            --table-hover: #f0f2f5;
            --header-bg: #e0f7ff;
            --header-txt: #007bff;
        }

        /* --- Global Styles --- */
        *{box-sizing:border-box}
        body{
            /* Dynamic background based on mode */
            background:
                radial-gradient(1200px 1200px at 10% -10%, #15234a40, transparent 60%),
                radial-gradient(1200px 1200px at 110% 10%, #311a7a30, transparent 60%),
                linear-gradient(135deg,var(--bg1),var(--bg2));
            color:var(--txt);
            font-family:"Poppins",system-ui,Arial,sans-serif;
            min-height:100vh; padding:50px;
            transition: background-color 0.5s, color 0.5s; /* Smooth transition */
        }
        .light-mode body {
            background: linear-gradient(135deg, var(--bg1), var(--bg2));
        }

        .wrap{max-width:1200px; margin:auto}

        /* GLASS BLOCK */
        .glass{
            background:var(--glass);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border:1px solid var(--stroke);
            border-radius:20px;
            box-shadow: var(--shadow);
            transition: background 0.5s, border-color 0.5s, box-shadow 0.5s;
        }
        .light-mode .glass {
            background: var(--bg2); /* Solid white in light mode for better visibility */
            border-color: var(--stroke);
        }


        /* HERO */
        .hero{padding:32px; display:flex; gap:20px; align-items:center; flex-wrap:wrap; position:relative; overflow:hidden}
        .hero .badge{
            background:linear-gradient(135deg,var(--neo),#00b6ff);
            color:var(--bg1); /* Dark text on neon */
            font-weight:800; border-radius:999px; padding:8px 14px;
            box-shadow:0 0 18px rgba(0,224,255,.5);
        }
        .hero h1{margin:6px 0 8px; font-weight:800; color:var(--txt);}
        .hero h4{color:var(--txt); opacity:.75;}
        .hero p{margin:0; opacity:.95}
        .hero .cta{margin-left:auto; display:flex; gap:10px; flex-wrap:wrap; align-items: center;}
        
        /* Glass Button */
        .btn-glass{
            border:1px solid var(--stroke);
            color:var(--bg1); font-weight:800;
            background:linear-gradient(135deg,var(--neo),#00b0e0);
            padding:10px 18px; border-radius:12px; text-decoration:none;
            box-shadow:0 0 18px rgba(0,224,255,.45); transition:.25s transform, .25s filter;
        }
        .light-mode .btn-glass {
            color: #fff;
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.45);
        }
        .btn-glass:hover{transform:scale(1.1); translateY(-2px); filter:invert(100%);}
        
        /* Ghost Button */
        .btn-ghost{
            color:var(--txt); text-decoration:none; font-weight:700;
            padding:10px 18px; border-radius:12px; border:1px dashed var(--stroke);
            background:rgba(255,255,255,.06); transition: background 0.3s, color 0.3s, border-color 0.3s;
        }
        .light-mode .btn-ghost{
            background: rgba(26, 32, 44, 0.05);
            color: var(--txt);
            border-color: rgba(26, 32, 44, 0.1);
        }
        
        /* --- START: Enhanced Theme Toggle Button Style --- */
        .theme-toggle {
            cursor: pointer;
            width: 44px;
            height: 44px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            
            /* ENHANCEMENT: Dark Mode Neon Ring Effect */
            border: 2px solid var(--neo); /* Thicker Neon border */
            background: rgba(0, 224, 255, 0.1); /* Slight neon fill */
            border-radius: 50%; /* Make it round */
            box-shadow: 0 0 12px rgba(0, 224, 255, 0.5); /* Neon glow */
            transition: all 0.3s ease;
            
            /* Override .btn-ghost incompatible styles */
            border-style: solid !important; /* Override dashed border from .btn-ghost */
            text-align: center;
        }

        .theme-toggle:hover {
            box-shadow: 0 0 25px rgba(0, 224, 255, 0.9), 0 0 8px rgba(0, 224, 255, 0.6) inset;
            transform: scale(1.05);
        }

        .theme-toggle svg {
            width: 22px; /* Slightly larger icon */
            height: 22px;
            fill: var(--neo); /* Icon color set to neon */
            transition: fill 0.3s;
        }

        /* Light Mode Overrides (to neutralize the neon) */
        .light-mode .theme-toggle {
            border: 1px solid var(--stroke); /* Standard stroke */
            background: var(--bg2); /* White background */
            box-shadow: var(--shadow); /* Use standard shadow */
        }
        
        .light-mode .theme-toggle:hover {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            transform: scale(1.05);
        }
        .light-mode .theme-toggle svg {
            fill: var(--txt); /* Dark text color */
        }
        /* --- END: Enhanced Theme Toggle Button Style --- */

        .orb{position:absolute; right:-120px; bottom:-120px; width:280px; height:280px;
            background: radial-gradient(closest-side,var(--vio),transparent 70%);
            filter: blur(18px); opacity:.45; pointer-events:none;
            transition: background 0.5s, filter 0.5s;
        }
        .light-mode .orb {
            opacity: 0.15;
        }

        /* STAT CARDS */
        .cards{display:grid; gap:18px; grid-template-columns:repeat(12,1fr); margin-top:22px}
        .card-g{grid-column:span 4; padding:18px 18px 16px; position:relative; overflow:hidden}
        @media (max-width: 990px){ .card-g{grid-column: span 6} }
        @media (max-width: 620px){ .card-g{grid-column: span 12} }
        .card-g h4{font-size:14px; opacity:.85; margin:0 0 6px}
        .card-g .num{font-size:28px; font-weight:800; letter-spacing:.5px}
        .chip{position:absolute; right:12px; top:12px; font-size:12px; padding:6px 10px; border-radius:999px;
            background:linear-gradient(135deg,#7b61ff55,#00e0ff55); border:1px solid var(--stroke);
            color:var(--txt);
        }
        .light-mode .chip {
            color: var(--txt);
            background: rgba(123, 97, 255, 0.1);
        }

        /* PANEL */
        .panel{margin-top:22px; padding:0}
        .panel-header{display:flex; align-items:center; justify-content:space-between; padding:16px 18px; border-bottom:1px solid var(--stroke)}
        .panel h3{margin:0; font-size:18px}
        .tag{padding:6px 10px; border-radius:999px; font-size:12px; font-weight:800; color:var(--bg1);
            background:linear-gradient(135deg,var(--neo),#00b6ff)}
        .light-mode .tag {
             color: #fff; /* White text on blue tag in light mode */
        }


        /* MINI TABLE */
        .mini-table{width:100%; border-collapse:collapse}
        .mini-table th,.mini-table td{
            padding:14px 16px; border-bottom:1px solid rgba(255,255,255,.09);
            text-align:left; font-size:14px; color:var(--txt);
        }
        .light-mode .mini-table th, .light-mode .mini-table td {
            border-bottom: 1px solid var(--stroke);
        }
        .mini-table thead th{color:var(--header-txt); background: var(--header-bg) !important;}
        .light-mode .mini-table thead th { background: var(--header-bg) !important;}

        .table-actions a, .table-actions button{
            display:inline-block; margin-right:8px; padding:7px 12px; border-radius:10px; text-decoration:none; font-weight:700; font-size:12px;
            border:1px solid var(--stroke); transition: all 0.2s;
        }
        .act-view { color:var(--txt); background:rgba(255,255,255,.08); }
        .light-mode .act-view { color:var(--txt); background:rgba(26, 32, 44, 0.05); }

        .act-edit{ color:#fff; background:linear-gradient(135deg,#00c3ff,#0078ff) }
        .act-del{ color:#fff; background:linear-gradient(135deg,#ff4b4b,#b30000) }

        /* FULL RANKING TABLE */
        .table-wrap{margin-top:24px}
        table.table{
            width:100%; text-align:center; border-collapse:collapse; border-radius:12px; overflow:hidden;
            background: var(--table-bg) !important; backdrop-filter: blur(10px); box-shadow:var(--shadow);
        }
        .table, .table *{background-color:transparent !important; color:var(--txt)}
        thead{background:var(--header-bg); color:var(--header-txt); font-weight:700}
        tbody tr{transition:.3s}
        tbody tr:hover{background:var(--table-hover); transform:scale(1.01)}
        
        .light-mode tbody tr:hover { background: var(--table-hover) !important; }

        th,td{padding:15px; font-size:16px}
        .btn-view {
            background:linear-gradient(135deg,#7b61ff,#5e47c7); border:none; color:#fff;
            padding:6px 14px; border-radius:8px; transition:.3s; font-weight:600; margin-right: 5px;
        }
        .btn-view:hover{background:linear-gradient(135deg,#6a53e0,#4c38a1); transform:scale(1.05)}
        
        .btn-edit{
            background:linear-gradient(135deg,#00c3ff,#0078ff); border:none; color:#fff;
            padding:6px 14px; border-radius:8px; transition:.3s; font-weight:600
        }
        .btn-edit:hover{background:linear-gradient(135deg,#00a3e0,#005fcc); transform:scale(1.05)}
        .btn-delete{
            background:linear-gradient(135deg,#ff4b4b,#b30000); border:none; color:#fff;
            padding:6px 14px; border-radius:8px; transition:.3s; font-weight:600
        }
        .btn-delete:hover{background:linear-gradient(135deg,#ff1e1e,#8c0000); transform:scale(1.05)}

        .alert{
            background:rgba(0,255,127,.15); color:#00ffb7; border:1px solid rgba(0,255,127,.3); text-align:center; border-radius:12px
        }
        .alert-danger {
            background:rgba(255,0,0,.15) !important; 
            color:#ff4b4b !important; 
            border:1px solid rgba(255,0,0,.3) !important; 
        }
        
        /* Status Badge Styling - Ensuring contrast in both modes */
        .badge {
            font-size: 0.85em;
            padding: 0.5em 0.8em;
            font-weight: 700;
            border-radius: 999px;
            text-shadow: none; /* remove potential Bootstrap shadows */
            transition: transform 0.3s ease;
        }
        .badge:hover
        {
             transform: scale(1.1);
        }
        /* Color definitions */
        .bg-info { background-color: #0dcaf0 !important; }
        .bg-warning { background-color: #ffc107 !important; }
        .bg-success { background-color: #198754 !important; }
        .bg-danger { background-color: #dc3545 !important; }
        .bg-secondary { background-color: #6c757d !important; }
        
        /* Text color overrides for Bootstrap background classes */
        .text-dark { color: #000 !important; }
        .text-white { color: #fff !important; }
        
        /* Modal Styling (Dark theme based) */
        .modal-content{
            background:rgba(255,255,255,.12); color:#fff; backdrop-filter:blur(20px); border-radius:15px; border:1px solid rgba(255,255,255,.2)
        }
        .modal-header{border-bottom:1px solid rgba(255,255,255,.2)}
        .modal-footer{border-top:1px solid rgba(255,255,255,.2)}
        
        /* Modal Styling (Light mode overrides) */
        .light-mode .modal-content {
            background-color: var(--bg2);
            color: var(--txt);
            border-color: var(--stroke);
            box-shadow: var(--shadow);
            backdrop-filter: none;
        }
        .light-mode .modal-header, .light-mode .modal-footer {
            border-color: var(--stroke);
        }
        .light-mode .modal-title {
            color: var(--txt) !important;
        }
        .light-mode .btn-close-white {
            filter: invert(1);
        }
    </style>
</head>
<body>
    <div class="wrap">

        <section class="glass hero">
            <span class="badge">Bridge of Competencies</span>
            <div>
                <h1>Welcome Back, Administrator</h1>
                <h4>Manage candidates, add new profiles, and review ranked results</h4>
            </div>
            <div class="cta">
                <!-- Theme Toggle Button -->
                <button id="themeToggle" class="btn-ghost theme-toggle" title="Toggle Theme">
                    <!-- Default icon (Moon for Dark Mode) - Replaced dynamically by JS -->
                    <svg id="themeIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 3a9 9 0 109 9c0-.47-1.49-1.39-2.73-1.63a7 7 0 01-5.64-5.64C13.39 4.49 12.47 3 12 3z" fill="currentColor"/></svg>
                </button>
                <a class="btn-glass" href="admin.php"> Admin Panel</a>
                <a class="btn-ghost" href="#ranking"> View Rankings</a>
            </div>
            <div class="orb"></div>
        </section>

        <section class="cards">
            <div class="glass card-g">
                <span class="chip">Today</span>
                <h4>Total Candidates</h4>
                <div class="num"><?= htmlspecialchars($stats['total_candidates']) ?></div>
            </div>
            <div class="glass card-g">
                <span class="chip">Updated</span>
                <h4>Open Positions</h4>
                <div class="num"><?= htmlspecialchars($stats['open_positions']) ?></div>
            </div>
            <div class="glass card-g">
                <span class="chip">Ranking</span>
                <h4>Top Score</h4>
                <div class="num"><?= number_format($stats['top_score'], 4) ?></div>
            </div>
        </section>

        <section class="glass panel">
            <div class="panel-header">
                <h3>Recent Candidates</h3>
                <span class="tag">Live Preview</span>
            </div>
            <div class="table-responsive">
                <table class="mini-table">
                    <thead>
                        <tr><th># Rank</th><th>First Name</th><th>Last Name</th><th>Score</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($miniRows)): ?>
                            <?php foreach($miniRows as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['calculated_rank']) ?></td> 
                                    <td><?= htmlspecialchars($r['first_name']) ?></td>
                                    <td><?= htmlspecialchars($r['last_name']) ?></td>
                                    <td><?= number_format((float)$r['score'], 4) ?></td>
                                    <td class="table-actions">
                                        <a class="act-view" href="candidate_details.php?id=<?= $r['id_candidate'] ?>">View Profile</a> 
                                        <a class="act-edit" href="edit_candidate.php?id=<?= $r['id_candidate'] ?>">Edit</a>
                                        <button class="act-del" data-id="<?= $r['id_candidate'] ?>" data-name="<?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?>" data-bs-toggle="modal" data-bs-target="#confirmDelete">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5">No candidates to preview</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="glass table-wrap" id="ranking">
            <h1 class="text-center my-3" style="color:var(--header-txt);">Candidate Ranking Results</h1>

            <?php if (isset($_GET['deleted'])): ?>
                <?php if ($_GET['deleted'] == '1'): ?>
                    <div class="alert alert-success">✅ Candidate and all associated data deleted successfully!</div>
                <?php else: ?>
                    <div class="alert alert-danger">❌ Deletion failed. Data integrity maintained (Transaction rollback).</div>
                <?php endif; ?>
            <?php endif; ?>

            <table class="table table-borderless align-middle">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Total Score</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($result instanceof Traversable): ?>
                    <?php foreach ($result as $row): 
                        // Use the translation function for the status
                        $status_display = getStatusDisplay($row['status']);
                    ?>
                        <tr>
                            <td><b><?= htmlspecialchars($row['calculated_rank']) ?></b></td>
                            <td><?= htmlspecialchars($row['first_name']) ?></td>
                            <td><?= htmlspecialchars($row['last_name']) ?></td>
                            <td><?= number_format((float)$row['score'], 4) ?></td>
                            <td>
                                <span class="badge rounded-pill <?= $status_display['class'] ?>">
                                    <?= $status_display['text'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="candidate_details.php?id=<?= $row['id_candidate'] ?>" class="btn-view"> View Profile</a>
                                <a href="edit_candidate.php?id=<?= $row['id_candidate'] ?>" class="btn-edit"> Edit</a>
                                <button class="btn-delete" data-id="<?= $row['id_candidate'] ?>" data-name="<?= htmlspecialchars($row['first_name'].' '.$row['last_name']) ?>" data-bs-toggle="modal" data-bs-target="#confirmDelete"> Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6">No candidates found</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Confirmation Modal (using Bootstrap) -->
    <div class="modal fade" id="confirmDelete" tabindex="-1" aria-labelledby="confirmDeleteLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeleteLabel">⚠️ Confirm Deletion</h5>
                    <!-- Use btn-close-white for better visibility in dark theme, or rely on light mode CSS override -->
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    Are you sure you want to delete <strong id="candidateName" style="color:var(--neo);"></strong>?
                    <p class="text-danger mt-2">This action is permanent and will remove all associated records from the candidates, applications, criterion values, and users tables.</p>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Yes, Delete</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // --- Modal Deletion Confirmation Logic ---
        document.querySelectorAll('.btn-delete, .act-del').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                document.getElementById('candidateName').textContent = name;
                document.getElementById('confirmDeleteBtn').setAttribute('href', 'results.php?delete=' + id);
            });
        });
        
        // --- Theme Toggle Logic ---
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;
        const LIGHT_MODE_CLASS = 'light-mode';
        const THEME_STORAGE_KEY = 'theme';

        // SVG Icons
        const SUN_ICON = '<svg id="themeIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 2a1 1 0 011 1v1a1 1 0 01-2 0V3a1 1 0 011-1zm6.71 1.71a1 1 0 010 1.41L17.3 6.51a1 1 0 01-1.41-1.41l1.41-1.41a1 1 0 011.41 0zM21 11h-1a1 1 0 010-2h1a1 1 0 010 2zm-9 9a9 9 0 01-6.36-15.36L5.7 6.3a7 7 0 109.9 9.9l-1.06 1.06A9 9 0 0112 20zm5.29-15.29a1 1 0 011.41 0l1.41 1.41a1 1 0 01-1.41 1.41l-1.41-1.41a1 1 0 010-1.41zM11 20v1a1 1 0 01-2 0v-1a1 1 0 012 0zM6.51 16.3l-1.41 1.41a1 1 0 01-1.41 0 1 1 0 010-1.41l1.41-1.41a1 1 0 011.41 1.41zM4 12a1 1 0 010-2H3a1 1 0 010 2h1z" fill="currentColor"/></svg>';
        const MOON_ICON = '<svg id="themeIcon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 3a9 9 0 109 9c0-.47-1.49-1.39-2.73-1.63a7 7 0 01-5.64-5.64C13.39 4.49 12.47 3 12 3z" fill="currentColor"/></svg>';


        function applyTheme(isLightMode) {
            if (isLightMode) {
                body.classList.add(LIGHT_MODE_CLASS);
                themeToggle.innerHTML = MOON_ICON;
                themeToggle.title = "Switch to Dark Mode";
            } else {
                body.classList.remove(LIGHT_MODE_CLASS);
                themeToggle.innerHTML = SUN_ICON;
                themeToggle.title = "Switch to Light Mode";
            }
        }

        function toggleTheme() {
            const isLight = body.classList.contains(LIGHT_MODE_CLASS);
            const newIsLight = !isLight;
            applyTheme(newIsLight);
            localStorage.setItem(THEME_STORAGE_KEY, newIsLight ? 'light' : 'dark');
        }

        // 1. Load preference on startup
        const storedTheme = localStorage.getItem(THEME_STORAGE_KEY);
        const prefersLight = window.matchMedia('(prefers-color-scheme: light)').matches;

        // Determine initial theme: stored preference > system preference > default (dark)
        let initialLightMode = false;

        if (storedTheme) {
            initialLightMode = storedTheme === 'light';
        } else if (prefersLight) {
            initialLightMode = true;
        }

        applyTheme(initialLightMode);

        // 2. Add event listener to toggle button
        themeToggle.addEventListener('click', toggleTheme);
    </script>
</body>
</html>