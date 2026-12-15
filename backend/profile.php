<?php
require_once "auth.php";
require_once "db.php";

requireLogin();
requireRole("student");

$user_id = $_SESSION["user_id"];
$name    = $_SESSION["name"] ?? "Student";
$msg     = null;

/* =========================
   HANDLE FORM SAVE + PHOTO
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name      = trim($_POST['first_name']      ?? '');
    $last_name       = trim($_POST['last_name']       ?? '');
    $university      = trim($_POST['university']      ?? '');
    $department      = trim($_POST['department']      ?? '');
    $graduation_year = trim($_POST['graduation_year'] ?? '');
    $bio             = trim($_POST['bio']             ?? '');
    $skills          = trim($_POST['skills']          ?? '');

    $photo_filename = null;
    if (!empty($_FILES['profile_photo']['name'])) {
        $file    = $_FILES['profile_photo'];
        $allowed = ['jpg','jpeg','png','gif','webp'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $msg = ['type'=>'error','text'=>'❌ Photo must be JPG, PNG, GIF or WEBP.'];
        } elseif ($file['size'] > 3*1024*1024) {
            $msg = ['type'=>'error','text'=>'❌ Photo too large. Max 3MB.'];
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $msg = ['type'=>'error','text'=>'❌ Photo upload failed.'];
        } else {
            $uploadDir = __DIR__ . '/../upload/photos/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $photo_filename = 'photo_' . $user_id . '_' . time() . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $uploadDir . $photo_filename)) {
                $photo_filename = null;
                $msg = ['type'=>'error','text'=>'❌ Could not save photo.'];
            }
        }
    }

    if ($msg === null) {
        try {
            $pdo->prepare("UPDATE users SET first_name=?, last_name=? WHERE user_id=?")
                ->execute([$first_name, $last_name, $user_id]);

            $check = $pdo->prepare("SELECT student_id FROM student_profiles WHERE user_id=?");
            $check->execute([$user_id]);

            if ($check->fetch()) {
                $sql = "UPDATE student_profiles SET university=?, department=?, graduation_year=?, bio=?, skills=?"
                     . ($photo_filename ? ", profile_photo=?" : "")
                     . " WHERE user_id=?";
                $params = [$university, $department, $graduation_year, $bio, $skills];
                if ($photo_filename) $params[] = $photo_filename;
                $params[] = $user_id;
            } else {
                $sql = "INSERT INTO student_profiles (user_id, university, department, graduation_year, bio, skills"
                     . ($photo_filename ? ", profile_photo" : "")
                     . ") VALUES (?,?,?,?,?,?" . ($photo_filename ? ",?" : "") . ")";
                $params = [$user_id, $university, $department, $graduation_year, $bio, $skills];
                if ($photo_filename) $params[] = $photo_filename;
            }
            $pdo->prepare($sql)->execute($params);

            $_SESSION['name'] = $first_name . ' ' . $last_name;
            $name = $_SESSION['name'];
            $msg  = ['type'=>'success','text'=>'✅ Profile updated successfully!'];
        } catch (Exception $e) {
            $msg = ['type'=>'error','text'=>'❌ Database error. Please try again.'];
        }
    }
}

/* =========================
   LOAD PROFILE DATA
========================= */
$stmt = $pdo->prepare("
    SELECT u.first_name, u.last_name, u.email,
           sp.bio, sp.cv_file, sp.department, sp.graduation_year,
           sp.profile_photo, sp.skills, sp.university
    FROM users u
    LEFT JOIN student_profiles sp ON sp.user_id = u.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$profile = $stmt->fetch();

$completionFields = [
    'first_name'      => $profile['first_name']      ?? '',
    'last_name'       => $profile['last_name']        ?? '',
    'university'      => $profile['university']       ?? '',
    'department'      => $profile['department']       ?? '',
    'bio'             => $profile['bio']              ?? '',
    'skills'          => $profile['skills']           ?? '',
    'cv_file'         => $profile['cv_file']          ?? '',
];
$filled     = count(array_filter($completionFields, fn($v) => $v !== '' && $v !== null));
$completion = (int) round(($filled / count($completionFields)) * 100);
$skillsArr  = array_filter(array_map('trim', explode(',', $profile['skills'] ?? '')));
$initials   = strtoupper(substr($profile['first_name'] ?? 'S', 0, 1) . substr($profile['last_name'] ?? 'U', 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | Digital Business Hub</title>
<link rel="stylesheet" href="../frontend/css/style.css">
<style>
*,*::before,*::after{box-sizing:border-box}
.dashboard-body{margin:0;font-family:'Segoe UI',Arial,sans-serif;background:#f1f5f9}
.dashboard-layout{display:flex;min-height:100vh}
.dashboard-sidebar{width:260px;min-width:260px;background:#0f172a;color:#fff;min-height:100vh;padding:28px 20px;display:flex;flex-direction:column}
.sidebar-brand h2{margin:0 0 4px;font-size:20px;color:#fff}
.sidebar-brand p{margin:0 0 28px;font-size:12px;color:#94a3b8}
.sidebar-menu{display:flex;flex-direction:column;gap:4px}
.sidebar-menu a{display:block;padding:11px 14px;color:#cbd5e1;text-decoration:none;border-radius:8px;font-size:14px;transition:background .18s,color .18s}
.sidebar-menu a:hover,.sidebar-menu a.active{background:#2563eb;color:#fff}
.dashboard-main{flex:1;padding:28px 32px;overflow-y:auto}
.dashboard-topbar{display:flex;align-items:center;justify-content:space-between;background:#fff;border-radius:12px;padding:18px 24px;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:28px}
.dashboard-topbar h1{margin:0 0 4px;font-size:22px;color:#1e293b}
.dashboard-topbar p{margin:0;font-size:13px;color:#64748b}
.avatar-box{width:44px;height:44px;border-radius:50%;background:#2563eb;color:#fff;font-weight:700;font-size:16px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.alert-success{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:13px 18px;border-radius:10px;margin-bottom:22px;font-size:14px}
.alert-error{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:13px 18px;border-radius:10px;margin-bottom:22px;font-size:14px}
.profile-grid{display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start}
@media(max-width:900px){.profile-grid{grid-template-columns:1fr}}
.profile-card-left{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.08);padding:32px 24px;text-align:center}
.profile-photo-wrap{position:relative;display:inline-block;margin-bottom:8px}
.profile-photo-wrap img{width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid #e2e8f0;display:block}
.profile-avatar-initials{width:110px;height:110px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;font-size:36px;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto}
.photo-upload-btn{position:absolute;bottom:4px;right:4px;background:#2563eb;color:#fff;border:none;border-radius:50%;width:30px;height:30px;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 6px rgba(37,99,235,.4);transition:background .18s}
.photo-upload-btn:hover{background:#1d4ed8}
.change-photo-label{display:inline-block;margin-top:10px;margin-bottom:14px;font-size:12px;color:#2563eb;cursor:pointer;font-weight:600;text-decoration:underline;text-underline-offset:2px}
.change-photo-label:hover{color:#1d4ed8}
.photo-hint{font-size:11px;color:#94a3b8;margin:0 0 16px}
.profile-card-left h2{margin:0 0 4px;font-size:20px;color:#1e293b}
.profile-card-left .email-tag{font-size:13px;color:#64748b;margin:0 0 20px}
.completion-wrap{margin-top:4px}
.completion-label{display:flex;justify-content:space-between;font-size:12px;color:#64748b;margin-bottom:6px}
.completion-bar{background:#e2e8f0;border-radius:99px;height:8px;overflow:hidden}
.completion-fill{height:100%;border-radius:99px;background:linear-gradient(90deg,#2563eb,#7c3aed);transition:width .6s ease}
.skills-tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:18px;justify-content:center}
.skill-tag{background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:99px;padding:4px 12px;font-size:12px;font-weight:600}
.profile-card-right{background:#fff;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,.08);padding:32px 28px}
.profile-card-right h3{margin:0 0 22px;font-size:17px;color:#1e293b;padding-bottom:14px;border-bottom:1px solid #f1f5f9}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media(max-width:640px){.form-grid{grid-template-columns:1fr}}
.form-group{display:flex;flex-direction:column;gap:6px}
.form-group.full{grid-column:1/-1}
.form-group label{font-size:13px;font-weight:600;color:#374151}
.form-group input,.form-group select,.form-group textarea{padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:14px;color:#1e293b;background:#fafafa;transition:border-color .18s,box-shadow .18s;outline:none;font-family:inherit}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:#2563eb;box-shadow:0 0 0 3px rgba(37,99,235,.1);background:#fff}
.form-group input[readonly]{background:#f1f5f9;color:#94a3b8;cursor:not-allowed}
.form-group textarea{resize:vertical;min-height:100px}
.save-btn{margin-top:24px;padding:13px 32px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer;transition:opacity .18s,transform .12s;display:inline-flex;align-items:center;gap:8px}
.save-btn:hover{opacity:.92;transform:translateY(-1px)}
</style>
</head>
<body class="dashboard-body">
<div class="dashboard-layout">
    <aside class="dashboard-sidebar">
        <div class="sidebar-brand"><h2>Digital Hub</h2><p>Student Portal</p></div>
        <nav class="sidebar-menu">
            <a href="student-dashboard.php">🏠 Dashboard</a>
            <a href="profile.php" class="active">👤 My Profile</a>
            <a href="resume.php">📄 CV / Resume</a>
            <a href="job.php">💼 Opportunities</a>
            <a href="applications.php">📬 Applications</a>
            <a href="student-resources.php">🎓 Resources</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div>
                <h1>My Profile</h1>
                <p>Keep your information up to date to attract the best opportunities.</p>
            </div>
            <div class="avatar-box"><?php echo $initials; ?></div>
        </header>

        <?php if ($msg): ?>
            <div class="alert-<?php echo $msg['type']; ?>"><?php echo $msg['text']; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
        <div class="profile-grid">
            <div class="profile-card-left">
                <div class="profile-photo-wrap">
                    <?php if (!empty($profile['profile_photo'])): ?>
                        <img src="../upload/photos/<?php echo htmlspecialchars($profile['profile_photo']); ?>" alt="Profile photo" id="photoPreview">
                    <?php else: ?>
                        <div class="profile-avatar-initials" id="photoInitials"><?php echo $initials; ?></div>
                    <?php endif; ?>
                    <button type="button" class="photo-upload-btn" title="Change photo" onclick="document.getElementById('photoInput').click()">✏️</button>
                    <input type="file" id="photoInput" name="profile_photo" accept="image/*" style="display:none" onchange="previewPhoto(this)">
                </div>
                <label for="photoInput" class="change-photo-label">📷 Change Profile Photo</label>
                <p class="photo-hint">JPG, PNG, WEBP — max 3MB</p>
                <h2><?php echo htmlspecialchars(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')); ?></h2>
                <p class="email-tag"><?php echo htmlspecialchars($profile['email'] ?? ''); ?></p>
                <div class="completion-wrap">
                    <div class="completion-label">
                        <span>Profile Completion</span>
                        <span><?php echo $completion; ?>%</span>
                    </div>
                    <div class="completion-bar">
                        <div class="completion-fill" style="width:<?php echo $completion; ?>%"></div>
                    </div>
                </div>
                <?php if (!empty($skillsArr)): ?>
                <div class="skills-tags">
                    <?php foreach ($skillsArr as $skill): ?>
                        <span class="skill-tag"><?php echo htmlspecialchars($skill); ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="profile-card-right">
                <h3>✏️ Edit Profile Information</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($profile['first_name'] ?? ''); ?>" placeholder="First name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($profile['last_name'] ?? ''); ?>" placeholder="Last name" required>
                    </div>
                    <div class="form-group full">
                        <label>Email Address</label>
                        <input type="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>University / Institution</label>
                        <input type="text" name="university" value="<?php echo htmlspecialchars($profile['university'] ?? ''); ?>" placeholder="e.g. Addis Ababa University">
                    </div>
                    <div class="form-group">
                        <label>Department / Major</label>
                        <input type="text" name="department" value="<?php echo htmlspecialchars($profile['department'] ?? ''); ?>" placeholder="e.g. Computer Science">
                    </div>
                    <div class="form-group">
                        <label>Graduation Year</label>
                        <select name="graduation_year">
                            <option value="">-- Select year --</option>
                            <?php for ($y = (int)date('Y')-5; $y <= (int)date('Y')+6; $y++):
                                $sel = ($profile['graduation_year'] ?? '') == $y ? 'selected' : ''; ?>
                                <option value="<?php echo $y; ?>" <?php echo $sel; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label>Skills <small style="color:#94a3b8;font-weight:400">(comma-separated)</small></label>
                        <input type="text" name="skills" value="<?php echo htmlspecialchars($profile['skills'] ?? ''); ?>" placeholder="e.g. PHP, JavaScript, MySQL, UI Design">
                    </div>
                    <div class="form-group full">
                        <label>Bio / About Me</label>
                        <textarea name="bio" placeholder="Tell companies a bit about yourself..."><?php echo htmlspecialchars($profile['bio'] ?? ''); ?></textarea>
                    </div>
                </div>
                <button type="submit" class="save-btn">💾 Save Changes</button>
            </div>
        </div>
        </form>
    </main>
</div>
<script>
function previewPhoto(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const wrap = input.closest('.profile-photo-wrap');
        let img = wrap.querySelector('img');
        const initials = wrap.querySelector('.profile-avatar-initials');
        if (!img) {
            img = document.createElement('img');
            img.alt = 'Profile photo';
            img.id  = 'photoPreview';
            img.style.cssText = 'width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid #e2e8f0;display:block;';
            if (initials) initials.replaceWith(img);
            else wrap.insertBefore(img, wrap.firstChild);
        }
        img.src = e.target.result;
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
</body>
</html>
