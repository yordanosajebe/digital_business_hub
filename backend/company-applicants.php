<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("company");

$company_id = $_SESSION["user_id"];
$name       = $_SESSION["name"] ?? "Company";
$initial    = strtoupper(substr($name, 0, 1));

$cpStmt = $pdo->prepare("SELECT company_name, industry FROM company_profiles WHERE company_id = ?");
$cpStmt->execute([$company_id]);
$cp = $cpStmt->fetch();
$companyName = $cp["company_name"] ?? $name;

$badgeStmt = $pdo->prepare("SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job_id=j.job_id WHERE j.company_id=? AND a.status='pending'");
$badgeStmt->execute([$company_id]);
$pendingApps = (int)$badgeStmt->fetchColumn();

$filter = $_GET["filter"] ?? "all";
$search = trim($_GET["search"] ?? "");
$job_filter = (int)($_GET["job_id"] ?? 0);

$where = "WHERE j.company_id = ?";
$params = [$company_id];

if ($filter === "pending")  { $where .= " AND a.status='pending'"; }
if ($filter === "approved") { $where .= " AND a.status='approved'"; }
if ($filter === "rejected") { $where .= " AND a.status='rejected'"; }
if ($job_filter > 0)        { $where .= " AND j.job_id = ?"; $params[] = $job_filter; }
if ($search !== "")         { $where .= " AND (CONCAT(u.first_name,' ',u.last_name) LIKE ? OR j.job_title LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("
    SELECT a.application_id, a.status, a.applied_at, a.cover_letter,
           j.job_id, j.job_title, j.type, j.location,
           u.user_id, u.first_name, u.last_name, u.email,
           sp.university, sp.department, sp.skills, sp.cv_file, sp.profile_photo
    FROM applications a
    JOIN jobs j ON a.job_id = j.job_id
    JOIN users u ON a.student_id = u.user_id
    LEFT JOIN student_profiles sp ON sp.user_id = u.user_id
    $where
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$applicants = $stmt->fetchAll();

$counts = $pdo->prepare("SELECT a.status, COUNT(*) AS cnt FROM applications a JOIN jobs j ON a.job_id=j.job_id WHERE j.company_id=? GROUP BY a.status");
$counts->execute([$company_id]);
$statusCounts = $counts->fetchAll(PDO::FETCH_KEY_PAIR);
$total    = array_sum($statusCounts);
$pending  = (int)($statusCounts["pending"]  ?? 0);
$approved = (int)($statusCounts["approved"] ?? 0);
$rejected = (int)($statusCounts["rejected"] ?? 0);

$jobsStmt = $pdo->prepare("SELECT job_id, job_title FROM jobs WHERE company_id=? AND status='approved' ORDER BY created_at DESC");
$jobsStmt->execute([$company_id]);
$myJobs = $jobsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Applicants | <?php echo htmlspecialchars($companyName); ?></title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI',system-ui,sans-serif;background:#f1f5f9;display:flex;min-height:100vh}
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
.sb-nav a .nb{margin-left:auto;background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px}
.sb-bottom{margin-top:auto;padding-top:20px;border-top:1px solid #1e293b}
.sb-bottom a{display:flex;align-items:center;gap:10px;padding:11px 14px;color:#64748b;text-decoration:none;border-radius:9px;font-size:14px;transition:all .15s}
.sb-bottom a:hover{background:#1e293b;color:#e2e8f0}
.main{flex:1;padding:28px 32px;overflow-y:auto;min-width:0}
.topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:24px}
.topbar h1{font-size:22px;font-weight:800;color:#0f172a;margin-bottom:3px}
.topbar p{font-size:13px;color:#64748b}
.av{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;font-weight:800;font-size:16px;display:flex;align-items:center;justify-content:center}
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px}
.sc{background:#fff;border-radius:13px;padding:20px;box-shadow:0 1px 6px rgba(0,0,0,.06);display:flex;align-items:center;gap:14px}
.sc-icon{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:21px;flex-shrink:0}
.sc-icon.blue{background:#eff6ff}.sc-icon.yellow{background:#fffbeb}.sc-icon.green{background:#f0fdf4}.sc-icon.red{background:#fef2f2}
.sc-info strong{display:block;font-size:26px;font-weight:800;color:#0f172a;line-height:1;margin-bottom:3px}
.sc-info span{font-size:12px;color:#64748b}
.filter-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap}
.search-form{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.search-form input,.search-form select{padding:9px 14px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:13px;color:#0f172a;outline:none;background:#fff;transition:border-color .15s}
.search-form input{width:240px}
.search-form input:focus,.search-form select:focus{border-color:#2563eb}
.search-form button{padding:9px 14px;background:#2563eb;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px}
.clear-btn{padding:9px 12px;background:#f1f5f9;color:#64748b;border:none;border-radius:8px;cursor:pointer;font-size:13px;text-decoration:none;font-weight:600}
.filter-tabs{display:flex;gap:6px;flex-wrap:wrap}
.ftab{padding:7px 16px;border-radius:99px;border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-size:12px;font-weight:600;text-decoration:none;transition:all .15s}
.ftab:hover{border-color:#2563eb;color:#2563eb}
.ftab.on{background:#2563eb;border-color:#2563eb;color:#fff}
.cards-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:18px}
.app-card{background:#fff;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.07);overflow:hidden;transition:transform .15s,box-shadow .15s;border:1.5px solid transparent}
.app-card:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,.11);border-color:#e0e7ff}
.app-card-head{padding:18px 20px;display:flex;align-items:center;gap:14px;border-bottom:1px solid #f1f5f9}
.student-av{width:46px;height:46px;border-radius:50%;background:linear-gradient(135deg,#eff6ff,#dbeafe);color:#2563eb;font-weight:800;font-size:18px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.student-av img{width:100%;height:100%;border-radius:50%;object-fit:cover}
.student-info{flex:1;min-width:0}
.student-info h3{font-size:15px;font-weight:700;color:#0f172a;margin-bottom:3px}
.student-info p{font-size:12px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.status-pill{display:inline-flex;align-items:center;padding:4px 11px;border-radius:99px;font-size:11px;font-weight:700;flex-shrink:0}
.status-pill.pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.status-pill.approved{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.status-pill.rejected{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.app-card-body{padding:16px 20px}
.meta-row{display:flex;flex-wrap:wrap;gap:6px 14px;margin-bottom:12px}
.meta-item{display:flex;align-items:center;gap:4px;font-size:12px;color:#64748b}
.skill-tags{display:flex;flex-wrap:wrap;gap:5px;margin-bottom:12px}
.skill-tag{background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:99px;padding:2px 10px;font-size:11px;font-weight:600}
.cover-box{background:#f8fafc;border-radius:8px;padding:12px;font-size:13px;color:#374151;line-height:1.7;margin-bottom:14px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.app-card-foot{padding:14px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.btn-approve{padding:8px 16px;background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;transition:all .15s;text-decoration:none}
.btn-approve:hover{background:#16a34a;color:#fff;border-color:#16a34a}
.btn-reject{padding:8px 16px;background:#fef2f2;color:#dc2626;border:1.5px solid #fecaca;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;transition:all .15s;text-decoration:none}
.btn-reject:hover{background:#dc2626;color:#fff;border-color:#dc2626}
.btn-cv{padding:8px 16px;background:#eff6ff;color:#2563eb;border:1.5px solid #bfdbfe;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none;transition:all .15s}
.btn-cv:hover{background:#2563eb;color:#fff;border-color:#2563eb}
.btn-expand{padding:8px 14px;background:#f1f5f9;color:#64748b;border:1.5px solid #e2e8f0;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;transition:all .15s;margin-left:auto}
.btn-expand:hover{background:#e2e8f0}
.job-badge{display:inline-flex;align-items:center;gap:4px;padding:3px 10px;border-radius:6px;font-size:11px;font-weight:700;background:#f5f3ff;color:#7c3aed}
.empty{text-align:center;padding:72px 24px;background:#fff;border-radius:14px;box-shadow:0 1px 6px rgba(0,0,0,.06)}
.empty .ei{font-size:64px;margin-bottom:16px}
.empty h3{font-size:18px;font-weight:700;color:#0f172a;margin-bottom:8px}
.empty p{font-size:14px;color:#64748b}
.flash{padding:13px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:500;display:flex;align-items:center;gap:10px}
.flash.success{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46}
.flash.error{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.6);z-index:999;align-items:center;justify-content:center;padding:20px;backdrop-filter:blur(2px)}
.modal-overlay.open{display:flex}
.modal-box{background:#fff;border-radius:18px;box-shadow:0 24px 64px rgba(0,0,0,.18);width:100%;max-width:600px;padding:32px;position:relative;animation:slideUp .2s ease;max-height:90vh;overflow-y:auto}
@keyframes slideUp{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}
.modal-close{position:absolute;top:14px;right:14px;background:#f1f5f9;border:none;border-radius:50%;width:32px;height:32px;font-size:15px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#64748b;transition:all .15s}
.modal-close:hover{background:#e2e8f0;color:#0f172a}
.modal-head{display:flex;align-items:center;gap:14px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #f1f5f9}
.modal-av{width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,#eff6ff,#dbeafe);color:#2563eb;font-weight:800;font-size:20px;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden}
.modal-av img{width:100%;height:100%;object-fit:cover}
.modal-info h3{font-size:18px;font-weight:800;color:#0f172a;margin-bottom:4px}
.modal-info p{font-size:13px;color:#64748b}
.modal-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px}
.mfield{background:#f8fafc;border-radius:8px;padding:12px}
.mfield label{display:block;font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-bottom:4px}
.mfield span{font-size:13px;color:#0f172a;font-weight:500}
.modal-section{margin-bottom:16px}
.modal-section h4{font-size:12px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.06em;margin-bottom:8px}
.modal-cover{background:#f8fafc;border-radius:10px;padding:14px;font-size:14px;color:#374151;line-height:1.8}
.modal-skills{display:flex;flex-wrap:wrap;gap:6px}
.modal-actions{display:flex;gap:10px;margin-top:20px;padding-top:16px;border-top:1px solid #f1f5f9;flex-wrap:wrap}
</style>
</head>
<body>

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
        <a href="company-dashboard.php">?? Dashboard</a>
        <a href="post-job.php">?? Post a Job</a>
        <a href="company-applicants.php" class="active">?? Applicants
            <?php if($pendingApps > 0): ?><span class="nb"><?php echo $pendingApps; ?></span><?php endif; ?>
        </a>
    </nav>
    <div class="sb-bottom"><a href="logout.php">?? Logout</a></div>
</aside>

<main class="main">
    <div class="topbar">
        <div>
            <h1>?? Applicants</h1>
            <p>Review candidates who applied to your job postings.</p>
        </div>
        <div class="av"><?php echo $initial; ?></div>
    </div>

    <?php if(isset($_GET['msg'])): ?>
    <div class="flash <?php echo $_GET['msg']==='approved'?'success':'error'; ?>">
        <?php echo $_GET['msg']==='approved'?'? Application approved.':'? Application rejected.'; ?>
    </div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-row">
        <div class="sc"><div class="sc-icon blue">??</div><div class="sc-info"><strong><?php echo $total; ?></strong><span>Total</span></div></div>
        <div class="sc"><div class="sc-icon yellow">?</div><div class="sc-info"><strong><?php echo $pending; ?></strong><span>Pending</span></div></div>
        <div class="sc"><div class="sc-icon green">?</div><div class="sc-info"><strong><?php echo $approved; ?></strong><span>Approved</span></div></div>
        <div class="sc"><div class="sc-icon red">?</div><div class="sc-info"><strong><?php echo $rejected; ?></strong><span>Rejected</span></div></div>
    </div>

    <!-- Filters -->
    <div class="filter-bar">
        <form method="GET" class="search-form">
            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <input type="text" name="search" placeholder="Search name or job..." value="<?php echo htmlspecialchars($search); ?>">
            <?php if(!empty($myJobs)): ?>
            <select name="job_id">
                <option value="0">All Jobs</option>
                <?php foreach($myJobs as $j): ?>
                <option value="<?php echo $j['job_id']; ?>" <?php echo $job_filter==$j['job_id']?'selected':''; ?>>
                    <?php echo htmlspecialchars($j['job_title']); ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <button type="submit">??</button>
            <?php if($search || $job_filter): ?><a href="company-applicants.php?filter=<?php echo $filter; ?>" class="clear-btn">? Clear</a><?php endif; ?>
        </form>
        <div class="filter-tabs">
            <?php foreach(['all'=>'All','pending'=>'? Pending','approved'=>'? Approved','rejected'=>'? Rejected'] as $k=>$v): ?>
            <a href="?filter=<?php echo $k; ?><?php echo $search?"&search=".urlencode($search):''; ?><?php echo $job_filter?"&job_id=$job_filter":''; ?>"
               class="ftab <?php echo $filter===$k?'on':''; ?>"><?php echo $v; ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Cards -->
    <?php if(empty($applicants)): ?>
    <div class="empty">
        <div class="ei">??</div>
        <h3>No applicants found</h3>
        <p>Try adjusting your filters or post more jobs to attract candidates.</p>
    </div>
    <?php else: ?>
    <div class="cards-grid">
    <?php foreach($applicants as $app):
        $st  = strtolower($app['status']);
        $ai  = strtoupper(substr($app['first_name'], 0, 1));
        $sn  = htmlspecialchars($app['first_name'].' '.$app['last_name']);
        $skills = array_filter(array_map('trim', explode(',', $app['skills'] ?? '')));
        $cvPath = $app['cv_file'] ? '../upload/'.$app['cv_file'] : '';
    ?>
    <div class="app-card">
        <div class="app-card-head">
            <div class="student-av">
                <?php if($app['profile_photo']): ?>
                <img src="../upload/photos/<?php echo htmlspecialchars($app['profile_photo']); ?>" alt="">
                <?php else: ?><?php echo $ai; ?><?php endif; ?>
            </div>
            <div class="student-info">
                <h3><?php echo $sn; ?></h3>
                <p>?? <?php echo htmlspecialchars($app['email']); ?></p>
                <?php if($app['university']): ?><p>?? <?php echo htmlspecialchars($app['university']); ?></p><?php endif; ?>
            </div>
            <span class="status-pill <?php echo $st; ?>"><?php echo ucfirst($st); ?></span>
        </div>
        <div class="app-card-body">
            <div class="meta-row">
                <span class="job-badge">?? <?php echo htmlspecialchars($app['job_title']); ?></span>
                <?php if($app['location']): ?><span class="meta-item">?? <?php echo htmlspecialchars($app['location']); ?></span><?php endif; ?>
                <?php if($app['department']): ?><span class="meta-item">?? <?php echo htmlspecialchars($app['department']); ?></span><?php endif; ?>
                <span class="meta-item">?? <?php echo date('M j, Y', strtotime($app['applied_at'])); ?></span>
            </div>
            <?php if(!empty($skills)): ?>
            <div class="skill-tags">
                <?php foreach(array_slice($skills,0,5) as $sk): ?>
                <span class="skill-tag"><?php echo htmlspecialchars($sk); ?></span>
                <?php endforeach; ?>
                <?php if(count($skills)>5): ?><span class="skill-tag">+<?php echo count($skills)-5; ?></span><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if($app['cover_letter']): ?>
            <div class="cover-box"><?php echo htmlspecialchars($app['cover_letter']); ?></div>
            <?php endif; ?>
        </div>
        <div class="app-card-foot">
            <?php if($st === 'pending'): ?>
            <form method="POST" action="update-application.php" style="display:contents">
                <input type="hidden" name="application_id" value="<?php echo $app['application_id']; ?>">
                <input type="hidden" name="redirect" value="company-applicants.php">
                <button type="submit" name="action" value="approved" class="btn-approve">? Approve</button>
                <button type="submit" name="action" value="rejected" class="btn-reject">? Reject</button>
            </form>
            <?php endif; ?>
            <?php if($cvPath): ?>
            <a href="<?php echo htmlspecialchars($cvPath); ?>" target="_blank" class="btn-cv">?? View CV</a>
            <?php endif; ?>
            <button class="btn-expand" onclick="openModal(<?php echo htmlspecialchars(json_encode($app)); ?>)">?? Full Profile</button>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
    <?php endif; ?>
</main>

<!-- Full Profile Modal -->
<div class="modal-overlay" id="appModal" onclick="if(event.target===this)closeModal()">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">?</button>
        <div class="modal-head">
            <div class="modal-av" id="mAv"></div>
            <div class="modal-info">
                <h3 id="mName"></h3>
                <p id="mEmail"></p>
            </div>
            <span id="mStatus" class="status-pill" style="margin-left:auto"></span>
        </div>
        <div class="modal-grid" id="mGrid"></div>
        <div class="modal-section" id="mSkillsSection">
            <h4>Skills</h4>
            <div class="modal-skills" id="mSkills"></div>
        </div>
        <div class="modal-section" id="mCoverSection">
            <h4>Cover Letter</h4>
            <div class="modal-cover" id="mCover"></div>
        </div>
        <div class="modal-actions" id="mActions"></div>
    </div>
</div>

<script>
function openModal(app) {
    const st = app.status.toLowerCase();
    document.getElementById('mAv').textContent    = app.first_name.charAt(0).toUpperCase();
    document.getElementById('mName').textContent  = app.first_name + ' ' + app.last_name;
    document.getElementById('mEmail').textContent = app.email;
    const sp = document.getElementById('mStatus');
    sp.textContent = app.status.charAt(0).toUpperCase() + app.status.slice(1);
    sp.className   = 'status-pill ' + st;

    document.getElementById('mGrid').innerHTML = `
        <div class="mfield"><label>Applied For</label><span>${app.job_title}</span></div>
        <div class="mfield"><label>Location</label><span>${app.location||'—'}</span></div>
        <div class="mfield"><label>University</label><span>${app.university||'—'}</span></div>
        <div class="mfield"><label>Department</label><span>${app.department||'—'}</span></div>
        <div class="mfield"><label>Applied On</label><span>${app.applied_at.substring(0,10)}</span></div>
        <div class="mfield"><label>Status</label><span>${app.status.charAt(0).toUpperCase()+app.status.slice(1)}</span></div>
    `;

    const skills = (app.skills||'').split(',').map(s=>s.trim()).filter(Boolean);
    const ss = document.getElementById('mSkillsSection');
    if(skills.length) {
        document.getElementById('mSkills').innerHTML = skills.map(s=>`<span class="skill-tag">${s}</span>`).join('');
        ss.style.display = '';
    } else { ss.style.display = 'none'; }

    const cs = document.getElementById('mCoverSection');
    if(app.cover_letter) {
        document.getElementById('mCover').textContent = app.cover_letter;
        cs.style.display = '';
    } else { cs.style.display = 'none'; }

    let actions = '';
    if(st === 'pending') {
        actions += `
        <form method="POST" action="update-application.php" style="display:contents">
            <input type="hidden" name="application_id" value="${app.application_id}">
            <input type="hidden" name="redirect" value="company-applicants.php">
            <button type="submit" name="action" value="approved" class="btn-approve">? Approve</button>
            <button type="submit" name="action" value="rejected" class="btn-reject">? Reject</button>
        </form>`;
    }
    if(app.cv_file) {
        actions += `<a href="../upload/${app.cv_file}" target="_blank" class="btn-cv">?? Download CV</a>`;
    }
    document.getElementById('mActions').innerHTML = actions;
    document.getElementById('appModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeModal() {
    document.getElementById('appModal').classList.remove('open');
    document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });
</script>
</body>
</html>
