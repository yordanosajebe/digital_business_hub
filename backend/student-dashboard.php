<?php
require_once "auth.php";
require_once "db.php";

requireLogin();
requireRole("student");

$user_id = $_SESSION["user_id"];
$name = $_SESSION["name"] ?? "Student";


$toast = null;

if (isset($_GET['msg'])) {

    switch ($_GET['msg']) {

        case "job_approved":
            $toast = ["type" => "success", "message" => "Job approved successfully!"];
            break;

        case "job_rejected":
            $toast = ["type" => "error", "message" => "Job rejected successfully!"];
            break;

        case "already_approved":
            $toast = ["type" => "warning", "message" => "Job already approved."];
            break;

        default:
            $toast = ["type" => "info", "message" => "Action completed."];
    }
}

/* =========================
   DASHBOARD DATA (REAL)
========================= */

// Applications count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE student_id=?");
$stmt->execute([$user_id]);
$appCount = $stmt->fetchColumn();

// Jobs count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE status='approved'");
$stmt->execute();
$jobCount = $stmt->fetchColumn();

// Messages count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0");
$stmt->execute([$user_id]);
$msgCount = $stmt->fetchColumn();

// Profile completion
$stmt = $pdo->prepare("SELECT first_name,middle_name, last_name, email FROM users WHERE user_id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$profileScore = 0;
$fields = ["first_name","last_name","email","university"];

foreach ($fields as $f) {
    if (!empty($user[$f])) $profileScore += 25;
}

// Latest jobs (REAL)
$stmt = $pdo->prepare("
    SELECT job_id, job_title, company_id, location, type, salary, deadline
    FROM jobs 
    WHERE status='approved' 
    ORDER BY created_at DESC 
    LIMIT 3
");
$stmt->execute();
$jobs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Dashboard | Digital Business Hub</title>

<!-- CSS LINK (IMPORTANT) -->
<link rel="stylesheet" href="../frontend/css/style.css">
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <!-- Sidebar -->
    <aside class="dashboard-sidebar">

        <div class="sidebar-brand">
            <h2>Digital Hub</h2>
            <p>Student Portal</p>
        </div>

        <nav class="sidebar-menu">
            <a href="student-dashboard.php" class="active">🏠 Dashboard</a>
            <a href="profile.php">👤 My Profile</a>
            <a href="resume.php">📄 CV / Resume</a>
            <a href="job.php">💼 Opportunities</a>
            <a href="applications.php">📬 Applications</a>
            <a href="student-resources.php">🎓 Resources</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>

    </aside>

    <!-- Main Content -->
    <main class="dashboard-main">

        <!-- Topbar -->
        <header class="dashboard-topbar">

            <div>
                <h1>Welcome back, <?php echo htmlspecialchars($name); ?> 👋</h1>
                <p>Discover opportunities and grow your professional future.</p>
            </div>

            <div class="avatar-box">
                <?php echo strtoupper(substr($name,0,1)); ?>
            </div>

        </header>

        <!-- KPI Cards -->
        <section class="dashboard-stats">

            <div class="stat-box">
                <h3>Profile Completion</h3>
                <strong><?php echo $profileScore; ?>%</strong>
                <small>Complete profile for better visibility</small>
            </div>

            <div class="stat-box">
                <h3>Applications</h3>
                <strong><?php echo $appCount; ?></strong>
                <small>Submitted this month</small>
            </div>

            <div class="stat-box">
                <h3>New Jobs</h3>
               <strong><?php echo $jobCount; ?></strong>
                <small>Matching your skills</small>
            </div>

            <div class="stat-box">
                <h3>Messages</h3>
                <strong><?php echo $msgCount; ?></strong>
                <small>Unread company replies</small>
            </div>

        </section>

        <!-- Main Panels -->
        <section class="dashboard-panels">

            <!-- Left -->
<div class="panel-box">


    <div class="panel-head">
        <h3>Recommended Opportunities</h3>
        <a href="jobs.php">View All</a>
    </div>

    <?php if (!empty($jobs)): ?>

        <?php foreach ($jobs as $job): ?>

            <div class="job-row">
                <h4>
                    <?php echo htmlspecialchars($job['job_title']); ?>
                </h4>

                <p>
                    <?php echo htmlspecialchars($job['location']); ?>
                    <?php if (!empty($job['salary'])): ?> • 💰 <?php echo htmlspecialchars($job['salary']); ?><?php endif; ?>
                </p>

                <span class="badge"><?php echo htmlspecialchars($job['type'] ?? 'Available'); ?></span>
                <?php if (!empty($job['deadline'])): ?>
                    <small style="color:#94a3b8;font-size:11px;display:block;margin-top:4px">⏰ Deadline: <?php echo date('M j, Y', strtotime($job['deadline'])); ?></small>
                <?php endif; ?>
                <a href="job.php" style="display:inline-block;margin-top:8px;font-size:12px;color:#2563eb;text-decoration:none;font-weight:600;">Apply →</a>
            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p class="empty-state">No jobs available right now.</p>

    <?php endif; ?>

</div>

                <div class="job-row">
                    <h4>UI/UX Assistant</h4>
                    <p>Creative Labs</p>
                    <span>Part Time</span>
                </div>

                <div class="job-row">
                    <h4>Junior Developer</h4>
                    <p>Smart Systems PLC</p>
                    <span>Entry Level</span>
                </div>

            </div>

            <!-- Right -->
            <div class="panel-box">

                <div class="panel-head">
                    <h2>Career Progress</h2>
                </div>

                <p>CV Uploaded</p>
                <div class="progress"><div style="width:100%"></div></div>

                <p>Skills Added</p>
                <div class="progress"><div style="width:70%"></div></div>

                <p>Applications Target</p>
                <div class="progress"><div style="width:45%"></div></div>

            </div>

        </section>

    </main>

</div>
<!-- GLOBAL TOAST SYSTEM -->
<div id="toast-container"></div>

<?php if ($toast): ?>
<script>
window.onload = function () {
    showToast("<?php echo $toast['type']; ?>", "<?php echo $toast['message']; ?>");
};
</script>
<?php endif; ?>

</body>
</html>
