<?php
require_once "auth.php";
require_once "db.php";

requireLogin();
requireRole("student");

$user_id = $_SESSION["user_id"];
$name    = $_SESSION["name"] ?? "Student";
$msg     = null;

/* =========================
   HANDLE UPLOAD
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['resume'])) {
    $file     = $_FILES['resume'];
    $allowed  = ['pdf', 'doc', 'docx'];
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $maxSize  = 5 * 1024 * 1024; // 5MB

    if (!in_array($ext, $allowed)) {
        $msg = ['type' => 'error', 'text' => '❌ Only PDF, DOC, DOCX files allowed.'];
    } elseif ($file['size'] > $maxSize) {
        $msg = ['type' => 'error', 'text' => '❌ File too large. Max 5MB.'];
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $msg = ['type' => 'error', 'text' => '❌ Upload failed. Try again.'];
    } else {
        $filename  = 'resume_' . $user_id . '_' . time() . '.' . $ext;
        $uploadDir = __DIR__ . '/../upload/';

        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            // Save to DB using correct column names
            try {
                $check = $pdo->prepare("SELECT student_id FROM student_profiles WHERE user_id = ?");
                $check->execute([$user_id]);
                if ($check->fetch()) {
                    $pdo->prepare("UPDATE student_profiles SET cv_file = ? WHERE user_id = ?")
                        ->execute([$filename, $user_id]);
                } else {
                    $pdo->prepare("INSERT INTO student_profiles (user_id, cv_file) VALUES (?, ?)")
                        ->execute([$user_id, $filename]);
                }
                $msg = ['type' => 'success', 'text' => '✅ CV uploaded successfully!'];
            } catch (Exception $e) {
                $msg = ['type' => 'error', 'text' => '❌ Database error. Try again.'];
            }
        } else {
            $msg = ['type' => 'error', 'text' => '❌ Could not save file. Check folder permissions.'];
        }
    }
}

/* =========================
   GET CURRENT RESUME
========================= */
$stmt = $pdo->prepare("SELECT cv_file FROM student_profiles WHERE user_id = ?");
$stmt->execute([$user_id]);
$profile     = $stmt->fetch();
$currentFile = $profile['cv_file'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CV / Resume | Digital Business Hub</title>
<link rel="stylesheet" href="../frontend/css/style.css">
<style>
.upload-card {
    background: #fff;
    border-radius: 14px;
    padding: 36px;
    max-width: 600px;
    margin: 30px auto;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}
.upload-card h2 { margin: 0 0 6px; color: #1e293b; }
.upload-card p  { color: #64748b; margin: 0 0 28px; font-size: 14px; }
.drop-zone {
    border: 2px dashed #2563eb;
    border-radius: 10px;
    padding: 40px 20px;
    text-align: center;
    cursor: pointer;
    transition: background 0.2s;
    background: #f0f7ff;
}
.drop-zone:hover { background: #dbeafe; }
.drop-zone input[type=file] { display: none; }
.drop-zone .icon { font-size: 40px; margin-bottom: 10px; }
.drop-zone p { margin: 6px 0; color: #2563eb; font-weight: 600; }
.drop-zone small { color: #94a3b8; font-size: 12px; }
.current-file {
    background: #f0fdf4;
    border: 1px solid #86efac;
    border-radius: 8px;
    padding: 14px 18px;
    margin-top: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.current-file span { font-size: 22px; }
.current-file div p { margin: 0; font-weight: 600; color: #166534; font-size: 14px; }
.current-file div small { color: #64748b; font-size: 12px; }
.current-file a { margin-left: auto; color: #2563eb; font-size: 13px; text-decoration: none; font-weight: 600; }
.alert-success { background:#d1fae5; border:1px solid #6ee7b7; color:#065f46; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:14px; }
.alert-error   { background:#fee2e2; border:1px solid #fca5a5; color:#991b1b; padding:12px 16px; border-radius:8px; margin-bottom:20px; font-size:14px; }
.upload-btn { width:100%; margin-top:20px; padding:13px; background:#2563eb; color:#fff; border:none; border-radius:8px; font-size:15px; font-weight:600; cursor:pointer; transition:background 0.2s; }
.upload-btn:hover { background:#1d4ed8; }
#fileName { margin-top:10px; font-size:13px; color:#2563eb; font-weight:600; min-height:18px; }
</style>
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
            <a href="student-dashboard.php">🏠 Dashboard</a>
            <a href="profile.php">👤 My Profile</a>
            <a href="resume.php" class="active">📄 CV / Resume</a>
            <a href="job.php">💼 Opportunities</a>
            <a href="applications.php">📬 Applications</a>
            <a href="student-resources.php">🎓 Resources</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>

    <!-- Main -->
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div>
                <h1>CV / Resume</h1>
                <p>Upload your CV so companies can find you.</p>
            </div>
            <div class="avatar-box"><?php echo strtoupper(substr($name,0,1)); ?></div>
        </header>

        <div class="upload-card">
            <h2>Upload Your CV</h2>
            <p>Accepted formats: PDF, DOC, DOCX &nbsp;•&nbsp; Max size: 5MB</p>

            <?php if ($msg): ?>
                <div class="alert-<?php echo $msg['type']; ?>"><?php echo $msg['text']; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="drop-zone" onclick="document.getElementById('resumeFile').click()">
                    <div class="icon">📄</div>
                    <p>Click to choose your CV file</p>
                    <small>PDF, DOC, DOCX up to 5MB</small>
                    <input type="file" name="resume" id="resumeFile" accept=".pdf,.doc,.docx" onchange="showFileName(this)">
                </div>
                <div id="fileName"></div>
                <button type="submit" class="upload-btn">⬆️ Upload CV</button>
            </form>

            <?php if ($currentFile): ?>
            <div class="current-file">
                <span>📎</span>
                <div>
                    <p>Current CV on file</p>
                    <small><?php echo htmlspecialchars($currentFile); ?></small>
                </div>
                <a href="../upload/<?php echo urlencode($currentFile); ?>" target="_blank">View ↗</a>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
function showFileName(input) {
    const el = document.getElementById('fileName');
    if (input.files && input.files[0]) {
        el.innerText = '📎 Selected: ' + input.files[0].name;
    }
}
</script>
</body>
</html>
