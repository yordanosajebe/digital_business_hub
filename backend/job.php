<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("student");

$user_id  = $_SESSION["user_id"];
$name     = $_SESSION["name"] ?? "Student";
$search   = trim($_GET["search"]   ?? "");
$location = trim($_GET["location"] ?? "");
$type     = trim($_GET["type"]     ?? "");
$category = trim($_GET["category"] ?? "");

$totalStmt = $conn->query("SELECT COUNT(*) FROM jobs WHERE status='approved'");
$totalJobs = $totalStmt->fetch_row()[0];

$query = "SELECT j.job_id, j.job_title, j.location, j.type, j.salary,
                 j.deadline, j.category, j.created_at, j.description,
                 COALESCE(cp.company_name, 'Company') AS company_name
          FROM jobs j
          LEFT JOIN company_profiles cp ON cp.company_id = j.company_id
          WHERE j.status = 'approved'";
$params = []; $types = "";
if ($search   !== "") { $query .= " AND j.job_title LIKE ?"; $params[] = "%$search%";   $types .= "s"; }
if ($location !== "") { $query .= " AND j.location LIKE ?";  $params[] = "%$location%"; $types .= "s"; }
if ($type     !== "") { $query .= " AND j.type = ?";         $params[] = $type;         $types .= "s"; }
if ($category !== "") { $query .= " AND j.category = ?";     $params[] = $category;     $types .= "s"; }
$query .= " ORDER BY j.created_at DESC";
$stmt = $conn->prepare($query);
if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$appliedStmt = $pdo->prepare("SELECT job_id FROM applications WHERE student_id = ?");
$appliedStmt->execute([$user_id]);
$appliedSet = array_flip($appliedStmt->fetchAll(PDO::FETCH_COLUMN, 0));

$catResult  = $conn->query("SELECT DISTINCT category FROM jobs WHERE status='approved' AND category IS NOT NULL AND category != '' ORDER BY category");
$categories = [];
while ($row = $catResult->fetch_assoc()) $categories[] = $row["category"];

$initials = strtoupper(substr($name, 0, 1));
$flash = null;
if (isset($_GET["msg"])) {
    if ($_GET["msg"] === "applied_success") $flash = ["type"=>"success","text"=>"Application submitted successfully!"];
    if ($_GET["msg"] === "already_applied") $flash = ["type"=>"warning","text"=>"You have already applied for that job."];
}

$jobs = [];
while ($job = $result->fetch_assoc()) $jobs[] = $job;
$filteredCount = count($jobs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Opportunities | Digital Business Hub</title>
<link rel="stylesheet" href="../frontend/css/style.css">
<style>
*,*::before,*::after{box-sizing:border-box}
body{margin:0;font-family:'Segoe UI',system-ui,sans-serif;background:#f1f5f9}
.layout{display:flex;min-height:100vh}
/* Sidebar */
.sidebar{width:260px;min-width:260px;background:#0f172a;padding:28px 20px;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto}
.sidebar-brand h2{margin:0 0 2px;font-size:20px;color:#fff;font-weight:700}
.sidebar-brand p{margin:0 0 32px;font-size:12px;color:#64748b}
.sidebar nav{display:flex;flex-direction:column;gap:3px}
.sidebar nav a{display:flex;align-items:center;gap:10px;padding:11px 14px;color:#94a3b8;text-decoration:none;border-radius:8px;font-size:14px;font-weight:500;transition:all .15s}
.sidebar nav a:hover{background:#1e293b;color:#e2e8f0}
.sidebar nav a.active{background:#2563eb;color:#fff}
/* Main */
.main{flex:1;padding:28px 32px;overflow-y:auto;min-width:0}
/* Topbar */
.topbar{display:flex;align-items:center;justify-content:space-between;background:#fff;border-radius:14px;padding:18px 24px;box-shadow:0 1px 8px rgba(0,0,0,.06);margin-bottom:24px}
.topbar-left h1{margin:0 0 3px;font-size:22px;font-weight:700;color:#0f172a}
.topbar-left p{margin:0;font-size:13px;color:#64748b}
.avatar{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;font-weight:700;font-size:16px;display:flex;align-items:center;justify-content:center}
/* Stats bar */
.stats-bar{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px}
.stat-card{background:#fff;border-radius:12px;padding:18px 20px;box-shadow:0 1px 8px rgba(0,0,0,.06);display:flex;align-items:center;gap:14px}
.stat-icon{width:44px;height:44px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.stat-icon.blue{background:#eff6ff}
.stat-icon.green{background:#f0fdf4}
.stat-icon.purple{background:#f5f3ff}
.stat-info strong{display:block;font-size:22px;font-weight:700;color:#0f172a;line-height:1}
.stat-info span{font-size:12px;color:#64748b;margin-top:2px;display:block}
/* Alert */
.alert{padding:13px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500;display:flex;align-items:center;gap:10px}
.alert.success{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46}
.alert.warning{background:#fffbeb;border:1px solid #fde68a;color:#92400e}
/* Search panel */
.search-panel{background:#fff;border-radius:14px;padding:20px 24px;box-shadow:0 1px 8px rgba(0,0,0,.06);margin-bottom:20px}
.search-panel form{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
.search-field{display:flex;flex-direction:column;gap:5px;flex:1;min-width:150px}
.search-field label{font-size:12px;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:.04em}
.search-field input,.search-field select{padding:10px 14px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:14px;color:#0f172a;outline:none;transition:border-color .15s;background:#fafafa;font-family:inherit}
.search-field input:focus,.search-field select:focus{border-color:#2563eb;background:#fff;box-shadow:0 0 0 3px rgba(37,99,235,.08)}
.search-btn{padding:10px 24px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;transition:opacity .15s;align-self:flex-end}
.search-btn:hover{opacity:.88}
.clear-btn{padding:10px 16px;background:#f1f5f9;color:#64748b;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;white-space:nowrap;transition:background .15s;align-self:flex-end;text-decoration:none;display:inline-flex;align-items:center}
.clear-btn:hover{background:#e2e8f0}
/* Filter tabs */
.filter-row{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px}
.filter-tabs{display:flex;gap:6px;flex-wrap:wrap}
.filter-tab{padding:7px 18px;border-radius:99px;border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-size:13px;font-weight:600;text-decoration:none;transition:all .15s;white-space:nowrap}
.filter-tab:hover{border-color:#2563eb;color:#2563eb}
.filter-tab.active{background:#2563eb;border-color:#2563eb;color:#fff}
.results-count{font-size:13px;color:#64748b;font-weight:500}
.results-count strong{color:#0f172a}
/* Jobs grid */
.jobs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:20px}
/* Job card */
.job-card{background:#fff;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.07);padding:22px;display:flex;flex-direction:column;gap:0;transition:transform .18s,box-shadow .18s;border:1.5px solid transparent;position:relative;overflow:hidden}
.job-card:hover{transform:translateY(-3px);box-shadow:0 10px 28px rgba(0,0,0,.11);border-color:#e0e7ff}
.job-card-top{display:flex;align-items:flex-start;gap:14px;margin-bottom:14px}
.company-avatar{width:50px;height:50px;border-radius:12px;background:linear-gradient(135deg,#eff6ff,#dbeafe);display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0;border:1px solid #e0e7ff}
.job-info h3{margin:0 0 4px;font-size:15px;font-weight:700;color:#0f172a;line-height:1.3}
.job-info .co-name{font-size:13px;color:#64748b;margin:0;font-weight:500}
.job-desc{font-size:13px;color:#64748b;line-height:1.6;margin:0 0 14px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.chips{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px}
.chip{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;border-radius:6px;padding:3px 10px;border:1px solid}
.chip.location{background:#f8fafc;color:#64748b;border-color:#e2e8f0}
.chip.type-internship{background:#eff6ff;color:#2563eb;border-color:#bfdbfe}
.chip.type-fulltime{background:#f0fdf4;color:#16a34a;border-color:#bbf7d0}
.chip.type-parttime{background:#fffbeb;color:#d97706;border-color:#fde68a}
.chip.type-default{background:#f5f3ff;color:#7c3aed;border-color:#ddd6fe}
.chip.salary{background:#fdf4ff;color:#9333ea;border-color:#e9d5ff}
.chip.category{background:#f0f9ff;color:#0284c7;border-color:#bae6fd}
.chip.deadline-urgent{background:#fef2f2;color:#dc2626;border-color:#fecaca}
.chip.deadline-normal{background:#f8fafc;color:#64748b;border-color:#e2e8f0}
.job-card-footer{display:flex;align-items:center;justify-content:space-between;margin-top:auto;padding-top:14px;border-top:1px solid #f1f5f9}
.posted{font-size:11px;color:#94a3b8;font-weight:500}
.apply-btn{padding:8px 20px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;transition:all .15s}
.apply-btn:hover{background:#1d4ed8;transform:translateY(-1px)}
.applied-badge{display:inline-flex;align-items:center;gap:5px;padding:8px 16px;background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;border-radius:8px;font-size:13px;font-weight:700}
.new-badge{position:absolute;top:14px;right:14px;background:#2563eb;color:#fff;font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;text-transform:uppercase;letter-spacing:.05em}
/* Empty */
.empty{grid-column:1/-1;text-align:center;padding:80px 24px;background:#fff;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.06)}
.empty-icon{font-size:64px;margin-bottom:16px}
.empty h3{margin:0 0 8px;font-size:20px;color:#0f172a}
.empty p{margin:0;color:#64748b;font-size:14px}
/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:999;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(2px)}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:18px;box-shadow:0 24px 64px rgba(0,0,0,.18);width:100%;max-width:540px;padding:32px;position:relative;animation:slideUp .22s ease}
@keyframes slideUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
.modal-close{position:absolute;top:16px;right:16px;background:#f1f5f9;border:none;border-radius:50%;width:32px;height:32px;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#64748b;transition:all .15s}
.modal-close:hover{background:#e2e8f0;color:#0f172a}
.modal-header{margin-bottom:20px}
.modal-header h2{margin:0 0 4px;font-size:18px;font-weight:700;color:#0f172a}
.modal-header p{margin:0;font-size:13px;color:#64748b}
.modal label{display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px}
.modal textarea{width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:14px;color:#0f172a;resize:vertical;min-height:140px;outline:none;font-family:inherit;transition:border-color .15s;background:#fafafa}
.modal textarea:focus{border-color:#2563eb;background:#fff;box-shadow:0 0 0 3px rgba(37,99,235,.08)}
.char-count{font-size:11px;color:#94a3b8;text-align:right;margin-top:4px}
.modal-actions{display:flex;gap:10px;margin-top:20px;justify-content:flex-end}
.btn-cancel{padding:10px 22px;background:#f1f5f9;color:#374151;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:background .15s}
.btn-cancel:hover{background:#e2e8f0}
.btn-submit{padding:10px 28px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;transition:opacity .15s;display:flex;align-items:center;gap:6px}
.btn-submit:hover{opacity:.88}
</style>
</head>
<body>
<div class="layout">
<aside class="sidebar">
    <div class="sidebar-brand"><h2>Digital Hub</h2><p>Student Portal</p></div>
    <nav>
        <a href="student-dashboard.php">🏠 Dashboard</a>
        <a href="profile.php">👤 My Profile</a>
        <a href="resume.php">📄 CV / Resume</a>
        <a href="job.php" class="active">💼 Opportunities</a>
        <a href="applications.php">📬 Applications</a>
        <a href="student-resources.php">🎓 Resources</a>
        <a href="logout.php">🚪 Logout</a>
    </nav>
</aside>

<main class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Opportunities 💼</h1>
            <p>Find internships and jobs that match your skills and goals.</p>
        </div>
        <div class="avatar"><?php echo $initials; ?></div>
    </div>

    <?php if ($flash): ?>
    <div class="alert <?php echo $flash['type']; ?>">
        <?php echo $flash['type'] === 'success' ? '✅' : '⚠️'; ?> <?php echo $flash['text']; ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-bar">
        <div class="stat-card">
            <div class="stat-icon blue">💼</div>
            <div class="stat-info"><strong><?php echo $totalJobs; ?></strong><span>Total Jobs</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">✅</div>
            <div class="stat-info"><strong><?php echo count($appliedSet); ?></strong><span>Applied</span></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple">🔍</div>
            <div class="stat-info"><strong><?php echo $filteredCount; ?></strong><span>Showing</span></div>
        </div>
    </div>

    <!-- Search -->
    <div class="search-panel">
        <form method="GET">
            <div class="search-field">
                <label>Job Title</label>
                <input type="text" name="search" placeholder="e.g. Software Engineer" value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="search-field">
                <label>Location</label>
                <input type="text" name="location" placeholder="e.g. Addis Ababa" value="<?php echo htmlspecialchars($location); ?>">
            </div>
            <div class="search-field" style="max-width:160px">
                <label>Type</label>
                <select name="type">
                    <option value="">All Types</option>
                    <?php foreach (['Internship','Full-time','Part-time'] as $t): ?>
                    <option value="<?php echo $t; ?>" <?php echo $type===$t?'selected':''; ?>><?php echo $t; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!empty($categories)): ?>
            <div class="search-field" style="max-width:160px">
                <label>Category</label>
                <select name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category===$cat?'selected':''; ?>><?php echo htmlspecialchars($cat); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            <button type="submit" class="search-btn">🔍 Search</button>
            <?php if ($search||$location||$type||$category): ?>
            <a href="job.php" class="clear-btn">✕ Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Filter tabs + count -->
    <div class="filter-row">
        <div class="filter-tabs">
            <?php
            $tabs = ['' => 'All Jobs', 'Internship' => '🎓 Internship', 'Full-time' => '💼 Full-time', 'Part-time' => '⏰ Part-time'];
            foreach ($tabs as $val => $label):
                $active = ($type === $val) ? 'active' : '';
                $href = '?' . http_build_query(array_filter(['search'=>$search,'location'=>$location,'type'=>$val,'category'=>$category]));
            ?>
            <a href="<?php echo $href; ?>" class="filter-tab <?php echo $active; ?>"><?php echo $label; ?></a>
            <?php endforeach; ?>
        </div>
        <span class="results-count">Showing <strong><?php echo $filteredCount; ?></strong> result<?php echo $filteredCount!==1?'s':''; ?></span>
    </div>

    <!-- Jobs grid -->
    <div class="jobs-grid">
    <?php if (empty($jobs)): ?>
        <div class="empty">
            <div class="empty-icon">🔍</div>
            <h3>No opportunities found</h3>
            <p>Try adjusting your search or filters to discover more jobs.</p>
        </div>
    <?php else: ?>
        <?php foreach ($jobs as $job):
            $jid       = (int)$job['job_id'];
            $applied   = isset($appliedSet[$jid]);
            $jtype     = strtolower(str_replace(['-',' '], '', $job['type'] ?? ''));
            $typeClass = str_contains($jtype,'intern') ? 'type-internship' : (str_contains($jtype,'fulltime') ? 'type-fulltime' : (str_contains($jtype,'parttime') ? 'type-parttime' : 'type-default'));
            $postedDate = date('M j, Y', strtotime($job['created_at']));
            $isNew = (time() - strtotime($job['created_at'])) < 86400 * 3;
            $desc = $job['description'] ?? '';
            $deadlineUrgent = false;
            if (!empty($job['deadline'])) {
                $daysLeft = (strtotime($job['deadline']) - time()) / 86400;
                $deadlineUrgent = $daysLeft <= 3 && $daysLeft >= 0;
            }
            $companyInitial = strtoupper(substr($job['company_name'] ?? 'C', 0, 1));
        ?>
        <div class="job-card">
            <?php if ($isNew): ?><span class="new-badge">New</span><?php endif; ?>
            <div class="job-card-top">
                <div class="company-avatar"><?php echo $companyInitial; ?></div>
                <div class="job-info">
                    <h3><?php echo htmlspecialchars($job['job_title']); ?></h3>
                    <p class="co-name">🏢 <?php echo htmlspecialchars($job['company_name']); ?></p>
                </div>
            </div>
            <?php if ($desc): ?>
            <p class="job-desc"><?php echo htmlspecialchars($desc); ?></p>
            <?php endif; ?>
            <div class="chips">
                <span class="chip location">📍 <?php echo htmlspecialchars($job['location'] ?? 'Remote'); ?></span>
                <span class="chip <?php echo $typeClass; ?>"><?php echo htmlspecialchars($job['type'] ?? 'Job'); ?></span>
                <?php if (!empty($job['salary'])): ?>
                <span class="chip salary">💰 <?php echo htmlspecialchars($job['salary']); ?></span>
                <?php endif; ?>
                <?php if (!empty($job['category'])): ?>
                <span class="chip category">🏷 <?php echo htmlspecialchars($job['category']); ?></span>
                <?php endif; ?>
                <?php if (!empty($job['deadline'])): ?>
                <span class="chip <?php echo $deadlineUrgent ? 'deadline-urgent' : 'deadline-normal'; ?>">
                    <?php echo $deadlineUrgent ? '🔥' : '⏰'; ?> <?php echo date('M j', strtotime($job['deadline'])); ?>
                </span>
                <?php endif; ?>
            </div>
            <div class="job-card-footer">
                <span class="posted">Posted <?php echo $postedDate; ?></span>
                <?php if ($applied): ?>
                    <span class="applied-badge">✓ Applied</span>
                <?php else: ?>
                    <button class="apply-btn" onclick="openModal(<?php echo $jid; ?>,'<?php echo htmlspecialchars(addslashes($job['job_title'])); ?>','<?php echo htmlspecialchars(addslashes($job['company_name'])); ?>','<?php echo htmlspecialchars(addslashes($job['location'] ?? '')); ?>','<?php echo htmlspecialchars(addslashes($job['type'] ?? '')); ?>')">Apply Now →</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
</main>
</div>

<!-- Apply Modal -->
<div class="modal-overlay" id="applyModal" onclick="if(event.target===this)closeModal()">
    <div class="modal">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <div class="modal-header">
            <h2>Apply for <span id="mTitle" style="color:#2563eb"></span></h2>
            <p id="mMeta" style="color:#64748b;font-size:13px;margin-top:4px"></p>
        </div>
        <form action="apply-job.php" method="POST">
            <input type="hidden" name="job_id" id="mJobId">
            <label for="coverLetter">Cover Letter <span style="color:#94a3b8;font-weight:400">(required)</span></label>
            <textarea id="coverLetter" name="cover_letter" placeholder="Introduce yourself, highlight your relevant skills, and explain why you're the right fit for this role..." required maxlength="1000" oninput="document.getElementById('charCount').textContent=this.value.length+'/1000'"></textarea>
            <div class="char-count" id="charCount">0/1000</div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-submit">🚀 Submit Application</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id, title, company, location, type) {
    document.getElementById('mJobId').value = id;
    document.getElementById('mTitle').textContent = title;
    document.getElementById('mMeta').textContent = company + (location ? ' · ' + location : '') + (type ? ' · ' + type : '');
    document.getElementById('coverLetter').value = '';
    document.getElementById('charCount').textContent = '0/1000';
    document.getElementById('applyModal').classList.add('open');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('coverLetter').focus(), 200);
}
function closeModal() {
    document.getElementById('applyModal').classList.remove('open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>
</body>
</html>
