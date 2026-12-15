<?php
require_once "db.php";
require_once "auth.php";

requireLogin();
requireRole("company");

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$company_id  = $_SESSION["user_id"];
$name        = $_SESSION["name"] ?? "Company";
$initial     = strtoupper(substr($name, 0, 1));
$error       = "";
$success     = "";

/* ── Company info for sidebar ── */
$cpStmt = $pdo->prepare("SELECT company_name, industry FROM company_profiles WHERE company_id = ?");
$cpStmt->execute([$company_id]);
$cp          = $cpStmt->fetch();
$companyName = $cp['company_name'] ?? $name;

/* ── Pending apps count for badge ── */
$badgeStmt = $pdo->prepare("
    SELECT COUNT(*) FROM applications a
    JOIN jobs j ON a.job_id = j.job_id
    WHERE j.company_id = ? AND a.status = 'pending'
");
$badgeStmt->execute([$company_id]);
$pendingApps = (int)$badgeStmt->fetchColumn();

/* ── Handle POST ── */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Security error: Invalid request.");
    }

    $job_title   = trim($_POST["job_title"]   ?? "");
    $description = trim($_POST["description"] ?? "");
    $location    = trim($_POST["location"]    ?? "");
    $type        = trim($_POST["type"]        ?? "");
    $category    = trim($_POST["category"]    ?? "");
    $salary      = trim($_POST["salary"]      ?? "");
    $deadline    = trim($_POST["deadline"]    ?? "");

    if (empty($job_title) || empty($description) || empty($location) || empty($type)) {
        $error = "Job title, description, location and type are required.";
    } elseif (strlen($description) < 50) {
        $error = "Description must be at least 50 characters.";
    } elseif (!empty($deadline) && strtotime($deadline) < time()) {
        $error = "Deadline must be a future date.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO jobs (company_id, job_title, description, location, type, category, salary, deadline, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        if ($stmt->execute([$company_id, $job_title, $description, $location, $type, $category, $salary, $deadline ?: null])) {
            $success = "success";
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Post a Job | Digital Business Hub</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:#f1f5f9;display:flex;min-height:100vh}

/* ── Sidebar ── */
.sidebar{width:260px;min-width:260px;background:#0f172a;display:flex;flex-direction:column;padding:28px 20px;position:sticky;top:0;height:100vh;overflow-y:auto}
.sb-brand{margin-bottom:36px}
.sb-brand h2{font-size:18px;font-weight:800;color:#fff;margin-bottom:3px}
.sb-brand p{font-size:11px;color:#475569}
.sb-company{display:flex;align-items:center;gap:12px;background:#1e293b;border-radius:12px;padding:14px;margin-bottom:28px}
.sb-avatar{width:40px;height:40px;border-radius:10px;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;font-weight:800;font-size:16px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.sb-info h4{font-size:13px;font-weight:700;color:#f1f5f9;margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px}
.sb-info span{font-size:11px;color:#64748b}
.sb-nav{display:flex;flex-direction:column;gap:3px;flex:1}
.sb-nav a{display:flex;align-items:center;gap:10px;padding:11px 14px;color:#94a3b8;text-decoration:none;border-radius:9px;font-size:14px;font-weight:500;transition:all .15s}
.sb-nav a:hover{background:#1e293b;color:#e2e8f0}
.sb-nav a.active{background:#2563eb;color:#fff}
.sb-nav a .nbadge{margin-left:auto;background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px}
.sb-bottom{margin-top:auto;padding-top:20px;border-top:1px solid #1e293b}
.sb-bottom a{display:flex;align-items:center;gap:10px;padding:11px 14px;color:#64748b;text-decoration:none;border-radius:9px;font-size:14px;transition:all .15s}
.sb-bottom a:hover{background:#1e293b;color:#e2e8f0}

/* ── Main ── */
.main{flex:1;padding:28px 32px;overflow-y:auto}

/* ── Topbar ── */
.topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px}
.topbar h1{font-size:22px;font-weight:800;color:#0f172a;margin-bottom:3px}
.topbar p{font-size:13px;color:#64748b}
.avatar-circle{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;font-weight:800;font-size:16px;display:flex;align-items:center;justify-content:center;flex-shrink:0}

/* ── Layout ── */
.page-grid{display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start}
@media(max-width:1000px){.page-grid{grid-template-columns:1fr}}

/* ── Form card ── */
.form-card{background:#fff;border-radius:16px;box-shadow:0 1px 8px rgba(0,0,0,.07);overflow:hidden}
.form-card-head{padding:24px 28px;border-bottom:1px solid #f1f5f9}
.form-card-head h2{font-size:18px;font-weight:800;color:#0f172a;margin-bottom:3px}
.form-card-head p{font-size:13px;color:#64748b}
.form-body{padding:28px}

/* ── Section label ── */
.sec{font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.1em;margin:24px 0 14px;padding-bottom:8px;border-bottom:1px solid #f8fafc}
.sec:first-child{margin-top:0}

/* ── Grid ── */
.g2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.g3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px}

/* ── Field ── */
.fg{display:flex;flex-direction:column;gap:6px;margin-bottom:16px}
.fg label{font-size:12px;font-weight:700;color:#374151;display:flex;align-items:center;gap:4px}
.fg label .req{color:#ef4444;font-size:13px}
.fg label .opt{font-size:10px;color:#94a3b8;font-weight:400;margin-left:4px}
.fg input,.fg select,.fg textarea{
    padding:11px 14px;border:1.5px solid #e2e8f0;border-radius:9px;
    font-size:14px;color:#0f172a;outline:none;background:#fafafa;
    font-family:inherit;transition:border-color .15s,box-shadow .15s;width:100%
}
.fg input:focus,.fg select:focus,.fg textarea:focus{
    border-color:#2563eb;background:#fff;box-shadow:0 0 0 3px rgba(37,99,235,.08)
}
.fg textarea{resize:vertical;min-height:160px;line-height:1.7}
.char-count{font-size:11px;color:#94a3b8;text-align:right;margin-top:3px}
.char-count.warn{color:#d97706}
.char-count.ok{color:#16a34a}
.field-hint{font-size:11px;color:#94a3b8;margin-top:3px}

/* ── Alerts ── */
.alert-err{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b;padding:13px 16px;border-radius:10px;font-size:14px;margin-bottom:20px;display:flex;align-items:center;gap:8px}
.alert-ok{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46;padding:20px 24px;border-radius:12px;font-size:15px;text-align:center}
.alert-ok h3{font-size:18px;font-weight:800;margin-bottom:8px}
.alert-ok p{font-size:14px;opacity:.85;margin-bottom:16px}
.alert-ok a{display:inline-block;padding:10px 24px;background:#16a34a;color:#fff;border-radius:8px;text-decoration:none;font-weight:700;font-size:14px;margin:4px}
.alert-ok a.sec-link{background:rgba(0,0,0,.1)}

/* ── Submit btn ── */
.submit-btn{width:100%;padding:14px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;transition:opacity .15s,transform .12s;display:flex;align-items:center;justify-content:center;gap:8px;margin-top:8px}
.submit-btn:hover{opacity:.9;transform:translateY(-1px)}

/* ── Tips card ── */
.tips-card{background:#fff;border-radius:16px;box-shadow:0 1px 8px rgba(0,0,0,.07);padding:24px;position:sticky;top:28px}
.tips-card h3{font-size:15px;font-weight:700;color:#0f172a;margin-bottom:16px;display:flex;align-items:center;gap:8px}
.tip{display:flex;gap:12px;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid #f8fafc}
.tip:last-child{border-bottom:none;margin-bottom:0;padding-bottom:0}
.tip-icon{width:36px;height:36px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0}
.tip-icon.blue{background:#eff6ff}
.tip-icon.green{background:#f0fdf4}
.tip-icon.yellow{background:#fffbeb}
.tip-icon.purple{background:#f5f3ff}
.tip-text h4{font-size:13px;font-weight:700;color:#0f172a;margin-bottom:3px}
.tip-text p{font-size:12px;color:#64748b;line-height:1.6}

/* ── Preview badge ── */
.type-preview{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:99px;font-size:12px;font-weight:700;margin-top:6px}
.type-preview.internship{background:#eff6ff;color:#2563eb}
.type-preview.full-time{background:#f0fdf4;color:#16a34a}
.type-preview.part-time{background:#fffbeb;color:#d97706}
</style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
    <div class="sb-brand"><h2>Digital Hub</h2><p>Employer Suite</p></div>
    <div class="sb-company">
        <div class="sb-avatar"><?php echo $initial; ?></div>
        <div class="sb-info">
            <h4><?php echo htmlspecialchars($companyName); ?></h4>
            <span><?php echo htmlspecialchars($cp['industry'] ?? 'Company'); ?></span>
        </div>
    </div>
    <nav class="sb-nav">
        <a href="company-dashboard.php">🏠 Dashboard</a>
        <a href="post-job.php" class="active">📝 Post a Job</a>
        <a href="company-applicants.php">📬 Applicants
            <?php if ($pendingApps > 0): ?>
            <span class="nbadge"><?php echo $pendingApps; ?></span>
            <?php endif; ?>
        </a>
    </nav>
    <div class="sb-bottom"><a href="logout.php">🚪 Logout</a></div>
</aside>

<!-- ── MAIN ── -->
<main class="main">
    <div class="topbar">
        <div>
            <h1>Post a New Job</h1>
            <p>Fill in the details below to attract the best university talent.</p>
        </div>
        <div class="avatar-circle"><?php echo $initial; ?></div>
    </div>

    <?php if ($success === 'success'): ?>
    <!-- Success state -->
    <div class="alert-ok">
        <h3>🎉 Job Posted Successfully!</h3>
        <p>Your job listing is now under review. It will go live once approved by our admin team — usually within 24 hours.</p>
        <a href="post-job.php">＋ Post Another Job</a>
        <a href="company-dashboard.php" class="sec-link">← Back to Dashboard</a>
    </div>

    <?php else: ?>

    <div class="page-grid">
        <!-- ── FORM ── -->
        <div class="form-card">
            <div class="form-card-head">
                <h2>📋 Job Details</h2>
                <p>The more detail you provide, the better candidates you'll attract.</p>
            </div>
            <div class="form-body">

                <?php if ($error): ?>
                <div class="alert-err">⚠️ <?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" id="jobForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                    <div class="sec">Basic Information</div>

                    <div class="fg">
                        <label>Job Title <span class="req">*</span></label>
                        <input type="text" name="job_title" id="jobTitle"
                               placeholder="e.g. Junior Software Developer, Marketing Intern"
                               value="<?php echo htmlspecialchars($_POST['job_title'] ?? ''); ?>"
                               maxlength="100" required
                               oninput="countChars(this,'titleCount',100)">
                        <div class="char-count" id="titleCount">0 / 100</div>
                    </div>

                    <div class="g2">
                        <div class="fg">
                            <label>Job Type <span class="req">*</span></label>
                            <select name="type" id="jobType" required onchange="updateTypePreview(this)">
                                <option value="">Select type</option>
                                <option value="Internship"  <?php echo ($_POST['type']??'')==='Internship'?'selected':''; ?>>🎓 Internship</option>
                                <option value="Full-time"   <?php echo ($_POST['type']??'')==='Full-time'?'selected':''; ?>>💼 Full-time</option>
                                <option value="Part-time"   <?php echo ($_POST['type']??'')==='Part-time'?'selected':''; ?>>⏰ Part-time</option>
                            </select>
                            <div id="typePreview"></div>
                        </div>
                        <div class="fg">
                            <label>Category <span class="opt">(optional)</span></label>
                            <select name="category">
                                <option value="">Select category</option>
                                <option value="Technology">Technology</option>
                                <option value="Finance">Finance</option>
                                <option value="Marketing">Marketing</option>
                                <option value="Design">Design</option>
                                <option value="Healthcare">Healthcare</option>
                                <option value="Education">Education</option>
                                <option value="Engineering">Engineering</option>
                                <option value="Sales">Sales</option>
                                <option value="Operations">Operations</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="g2">
                        <div class="fg">
                            <label>Location <span class="req">*</span></label>
                            <input type="text" name="location"
                                   placeholder="e.g. Addis Ababa, Remote"
                                   value="<?php echo htmlspecialchars($_POST['location'] ?? ''); ?>"
                                   required>
                        </div>
                        <div class="fg">
                            <label>Salary / Compensation <span class="opt">(optional)</span></label>
                            <input type="text" name="salary"
                                   placeholder="e.g. 5,000 ETB/month, Negotiable"
                                   value="<?php echo htmlspecialchars($_POST['salary'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="fg">
                        <label>Application Deadline <span class="opt">(optional)</span></label>
                        <input type="date" name="deadline"
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                               value="<?php echo htmlspecialchars($_POST['deadline'] ?? ''); ?>">
                        <div class="field-hint">Leave blank for no deadline.</div>
                    </div>

                    <div class="sec">Job Description</div>

                    <div class="fg">
                        <label>Full Description <span class="req">*</span></label>
                        <textarea name="description" id="jobDesc"
                                  placeholder="Describe the role, responsibilities, requirements, and what makes this opportunity exciting...&#10;&#10;Example:&#10;• What you'll do&#10;• What we're looking for&#10;• What we offer"
                                  maxlength="3000" required
                                  oninput="countChars(this,'descCount',3000)"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        <div class="char-count" id="descCount">0 / 3000 (min 50)</div>
                    </div>

                    <button type="submit" class="submit-btn">
                        🚀 Submit Job for Review
                    </button>
                </form>
            </div>
        </div>

        <!-- ── TIPS ── -->
        <div class="tips-card">
            <h3>💡 Tips for a Great Listing</h3>

            <div class="tip">
                <div class="tip-icon blue">📝</div>
                <div class="tip-text">
                    <h4>Write a clear title</h4>
                    <p>Use specific titles like "Junior PHP Developer" instead of just "Developer".</p>
                </div>
            </div>

            <div class="tip">
                <div class="tip-icon green">📋</div>
                <div class="tip-text">
                    <h4>Detailed description</h4>
                    <p>Include responsibilities, requirements, and what candidates will gain from the role.</p>
                </div>
            </div>

            <div class="tip">
                <div class="tip-icon yellow">💰</div>
                <div class="tip-text">
                    <h4>Add compensation</h4>
                    <p>Jobs with salary info get 3x more applications. Even "Negotiable" helps.</p>
                </div>
            </div>

            <div class="tip">
                <div class="tip-icon purple">⏰</div>
                <div class="tip-text">
                    <h4>Set a deadline</h4>
                    <p>A deadline creates urgency and helps you manage applications efficiently.</p>
                </div>
            </div>

            <div style="margin-top:20px;padding:14px;background:#f8fafc;border-radius:10px;font-size:12px;color:#64748b;line-height:1.7">
                <strong style="color:#0f172a">📌 Review Process</strong><br>
                All jobs are reviewed by our admin team before going live. This usually takes less than 24 hours.
            </div>
        </div>
    </div>

    <?php endif; ?>
</main>

<script>
function countChars(el, countId, max) {
    const len = el.value.length;
    const el2 = document.getElementById(countId);
    el2.textContent = len + ' / ' + max + (max === 3000 ? ' (min 50)' : '');
    el2.className = 'char-count ' + (len > max * 0.9 ? 'warn' : len >= 50 ? 'ok' : '');
}

function updateTypePreview(sel) {
    const map = {
        'Internship': ['internship', '🎓 Internship'],
        'Full-time':  ['full-time',  '💼 Full-time'],
        'Part-time':  ['part-time',  '⏰ Part-time'],
    };
    const prev = document.getElementById('typePreview');
    if (map[sel.value]) {
        prev.innerHTML = '<span class="type-preview ' + map[sel.value][0] + '">' + map[sel.value][1] + '</span>';
    } else {
        prev.innerHTML = '';
    }
}

// Init char counts on load
window.addEventListener('load', () => {
    const t = document.getElementById('jobTitle');
    const d = document.getElementById('jobDesc');
    if (t) countChars(t, 'titleCount', 100);
    if (d) countChars(d, 'descCount', 3000);
    const type = document.getElementById('jobType');
    if (type) updateTypePreview(type);
});
</script>
</body>
</html>
