<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("company");

$company_id = $_SESSION["user_id"];
$name       = $_SESSION["name"] ?? "Company";
$initial    = strtoupper(substr($name, 0, 1));

/* ── Flash message ── */
$flash = null;
if (isset($_GET['msg'])) {
    $msgs = [
        'job_posted'     => ['success', '✅ Job posted successfully! Awaiting admin approval.'],
        'app_approved'   => ['success', '✅ Application approved.'],
        'app_rejected'   => ['error',   '❌ Application rejected.'],
    ];
    if (isset($msgs[$_GET['msg']])) {
        $flash = $msgs[$_GET['msg']];
    }
}

/* ── KPI Stats (PDO) ── */
$stats = $pdo->prepare("
    SELECT
        COUNT(CASE WHEN j.status='approved' THEN 1 END)                          AS active_jobs,
        COUNT(CASE WHEN j.status='pending'  THEN 1 END)                          AS pending_jobs,
        COUNT(DISTINCT a.application_id)                                          AS total_applicants,
        COUNT(CASE WHEN a.status='approved' THEN 1 END)                          AS approved,
        COUNT(CASE WHEN a.status='pending'  THEN 1 END)                          AS pending_apps,
        COUNT(CASE WHEN a.status='rejected' THEN 1 END)                          AS rejected
    FROM jobs j
    LEFT JOIN applications a ON a.job_id = j.job_id
    WHERE j.company_id = ?
");
$stats->execute([$company_id]);
$kpi = $stats->fetch();

$activeJobs    = (int)($kpi['active_jobs']      ?? 0);
$pendingJobs   = (int)($kpi['pending_jobs']      ?? 0);
$totalApps     = (int)($kpi['total_applicants']  ?? 0);
$approved      = (int)($kpi['approved']          ?? 0);
$pendingApps   = (int)($kpi['pending_apps']      ?? 0);
$rejected      = (int)($kpi['rejected']          ?? 0);
$hireRate      = $totalApps > 0 ? round(($approved / $totalApps) * 100) : 0;

/* ── Company profile ── */
$cpStmt = $pdo->prepare("SELECT company_name, industry, location, logo FROM company_profiles WHERE company_id = ?");
$cpStmt->execute([$company_id]);
$cp = $cpStmt->fetch();
$companyName = $cp['company_name'] ?? $name;

/* ── Recent applicants ── */
$appStmt = $pdo->prepare("
    SELECT a.application_id, a.status, a.applied_at, a.cover_letter,
           j.job_title, u.user_id, u.first_name, u.last_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.job_id
    JOIN users u ON a.student_id = u.user_id
    WHERE j.company_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 6
");
$appStmt->execute([$company_id]);
$recentApps = $appStmt->fetchAll();

/* ── Recent jobs ── */
$jobStmt = $pdo->prepare("
    SELECT job_id, job_title, type, location, status, created_at,
           (SELECT COUNT(*) FROM applications WHERE job_id = jobs.job_id) AS app_count
    FROM jobs WHERE company_id = ?
    ORDER BY created_at DESC LIMIT 4
");
$jobStmt->execute([$company_id]);
$recentJobs = $jobStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Company Dashboard | Digital Business Hub</title>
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
.sb-company-info h4{font-size:13px;font-weight:700;color:#f1f5f9;margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:140px}
.sb-company-info span{font-size:11px;color:#64748b}
.sb-nav{display:flex;flex-direction:column;gap:3px;flex:1}
.sb-nav a{display:flex;align-items:center;gap:10px;padding:11px 14px;color:#94a3b8;text-decoration:none;border-radius:9px;font-size:14px;font-weight:500;transition:all .15s}
.sb-nav a:hover{background:#1e293b;color:#e2e8f0}
.sb-nav a.active{background:#2563eb;color:#fff}
.sb-nav a .badge{margin-left:auto;background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:2px 7px;border-radius:99px}
.sb-bottom{margin-top:auto;padding-top:20px;border-top:1px solid #1e293b}
.sb-bottom a{display:flex;align-items:center;gap:10px;padding:11px 14px;color:#64748b;text-decoration:none;border-radius:9px;font-size:14px;transition:all .15s}
.sb-bottom a:hover{background:#1e293b;color:#e2e8f0}

/* ── Main ── */
.main{flex:1;padding:28px 32px;overflow-y:auto;min-width:0}

/* ── Topbar ── */
.topbar{display:flex;align-items:center;justify-content:space-between;margin-bottom:28px}
.topbar-left h1{font-size:24px;font-weight:800;color:#0f172a;margin-bottom:4px}
.topbar-left p{font-size:14px;color:#64748b}
.topbar-right{display:flex;align-items:center;gap:12px}
.post-btn{display:inline-flex;align-items:center;gap:8px;padding:11px 22px;background:#2563eb;color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;text-decoration:none;transition:all .15s}
.post-btn:hover{background:#1d4ed8;transform:translateY(-1px)}
.avatar-circle{width:42px;height:42px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#7c3aed);color:#fff;font-weight:800;font-size:16px;display:flex;align-items:center;justify-content:center}

/* ── Flash ── */
.flash{padding:13px 18px;border-radius:10px;margin-bottom:24px;font-size:14px;font-weight:500;display:flex;align-items:center;gap:10px}
.flash.success{background:#d1fae5;border:1px solid #6ee7b7;color:#065f46}
.flash.error{background:#fee2e2;border:1px solid #fca5a5;color:#991b1b}

/* ── Stats grid ── */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
@media(max-width:900px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
.stat-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 1px 8px rgba(0,0,0,.06);display:flex;align-items:center;gap:16px;transition:transform .15s,box-shadow .15s}
.stat-card:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,0,0,.1)}
.stat-icon{width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:24px;flex-shrink:0}
.stat-icon.blue{background:#eff6ff}
.stat-icon.green{background:#f0fdf4}
.stat-icon.yellow{background:#fffbeb}
.stat-icon.purple{background:#f5f3ff}
.stat-info strong{display:block;font-size:28px;font-weight:800;color:#0f172a;line-height:1}
.stat-info span{font-size:12px;color:#64748b;margin-top:3px;display:block}
.stat-info .trend{font-size:11px;color:#16a34a;font-weight:600;margin-top:4px}

/* ── Content grid ── */
.content-grid{display:grid;grid-template-columns:1fr 380px;gap:20px}
@media(max-width:1100px){.content-grid{grid-template-columns:1fr}}

/* ── Panel ── */
.panel{background:#fff;border-radius:14px;box-shadow:0 1px 8px rgba(0,0,0,.06);overflow:hidden}
.panel-head{display:flex;align-items:center;justify-content:space-between;padding:20px 24px;border-bottom:1px solid #f1f5f9}
.panel-head h3{font-size:16px;font-weight:700;color:#0f172a}
.panel-head a{font-size:13px;color:#2563eb;text-decoration:none;font-weight:600}
.panel-head a:hover{text-decoration:underline}

/* ── Applicant rows ── */
.app-row{display:flex;align-items:center;gap:14px;padding:16px 24px;border-bottom:1px solid #f8fafc;transition:background .15s}
.app-row:last-child{border-bottom:none}
.app-row:hover{background:#f8faff}
.app-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#e0e7ff,#c7d2fe);color:#4338ca;font-weight:700;font-size:15px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.app-info{flex:1;min-width:0}
.app-info h4{font-size:14px;font-weight:600;color:#0f172a;margin-bottom:2px}
.app-info p{font-size:12px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.app-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.badge{display:inline-flex;align-items:center;padding:4px 10px;border-radius:99px;font-size:11px;font-weight:700}
.badge.pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.badge.approved{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.badge.rejected{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.btn-approve{padding:6px 14px;background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;transition:all .15s}
.btn-approve:hover{background:#16a34a;color:#fff}
.btn-reject{padding:6px 14px;background:#fef2f2;color:#dc2626;border:1.5px solid #fecaca;border-radius:7px;font-size:12px;font-weight:700;cursor:pointer;transition:all .15s}
.btn-reject:hover{background:#dc2626;color:#fff}

/* ── Jobs list ── */
.job-row{display:flex;align-items:center;gap:14px;padding:16px 24px;border-bottom:1px solid #f8fafc;transition:background .15s}
.job-row:last-child{border-bottom:none}
.job-row:hover{background:#f8faff}
.job-icon{width:40px;height:40px;border-radius:10px;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0}
.job-info{flex:1;min-width:0}
.job-info h4{font-size:14px;font-weight:600;color:#0f172a;margin-bottom:3px}
.job-info p{font-size:12px;color:#64748b}
.job-status{display:inline-flex;align-items:center;padding:3px 10px;border-radius:99px;font-size:11px;font-weight:700}
.job-status.approved{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.job-status.pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.job-apps{font-size:12px;color:#64748b;font-weight:600;white-space:nowrap}

/* ── Pipeline ── */
.pipeline{padding:20px 24px}
.pipe-item{margin-bottom:18px}
.pipe-label{display:flex;justify-content:space-between;font-size:13px;font-weight:600;color:#374151;margin-bottom:7px}
.pipe-label span{color:#64748b;font-weight:400}
.pipe-bar{background:#f1f5f9;border-radius:99px;height:8px;overflow:hidden}
.pipe-fill{height:100%;border-radius:99px;transition:width .6s ease}
.pipe-fill.blue{background:linear-gradient(90deg,#2563eb,#60a5fa)}
.pipe-fill.green{background:linear-gradient(90deg,#16a34a,#4ade80)}
.pipe-fill.red{background:linear-gradient(90deg,#dc2626,#f87171)}
.pipe-fill.yellow{background:linear-gradient(90deg,#d97706,#fbbf24)}
.pipe-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:20px;padding-top:20px;border-top:1px solid #f1f5f9}
.pipe-stat{text-align:center}
.pipe-stat strong{display:block;font-size:20px;font-weight:800;color:#0f172a}
.pipe-stat span{font-size:11px;color:#64748b}

/* ── Empty state ── */
.empty-state{text-align:center;padding:40px 24px;color:#94a3b8}
.empty-state .ei{font-size:40px;margin-bottom:10px}
.empty-state p{font-size:14px}

/* ── Quick actions ── */
.quick-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:20px 24px}
.qa-btn{display:flex;align-items:center;gap:10px;padding:14px;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:10px;text-decoration:none;color:#374151;font-size:13px;font-weight:600;transition:all .15s}
.qa-btn:hover{border-color:#2563eb;background:#eff6ff;color:#2563eb}
.qa-btn .qi{font-size:20px}
</style>
</head>
<body>

<!-- ── SIDEBAR ── -->
<aside class="sidebar">
    <div class="sb-brand">
        <h2>Digital Hub</h2>
        <p>Employer Suite</p>
    </div>

    <div class="sb-company">
        <div class="sb-avatar"><?php echo $initial; ?></div>
        <div class="sb-company-info">
            <h4><?php echo htmlspecialchars($companyName); ?></h4>
            <span><?php echo htmlspecialchars($cp['industry'] ?? 'Company'); ?></span>
        </div>
    </div>

    <nav class="sb-nav">
        <a href="company-dashboard.php" class="active">🏠 Dashboard</a>
        <a href="post-job.php">📝 Post a Job</a>
        <a href="company-applicants.php">📬 Applicants <?php if($pendingApps > 0): ?><span class="badge"><?php echo $pendingApps; ?></span><?php endif; ?></a>
    </nav>

    <div class="sb-bottom">
        <a href="logout.php">🚪 Logout</a>
    </div>
</aside>

<!-- ── MAIN ── -->
<main class="main">

    <!-- Topbar -->
    <div class="topbar">
        <div class="topbar-left">
            <h1>Welcome back, <?php echo htmlspecialchars($name); ?> 👋</h1>
            <p>Here's what's happening with your recruitment today.</p>
        </div>
        <div class="topbar-right">
            <a href="post-job.php" class="post-btn">＋ Post New Job</a>
            <div class="avatar-circle"><?php echo $initial; ?></div>
        </div>
    </div>

    <!-- Flash -->
    <?php if ($flash): ?>
    <div class="flash <?php echo $flash[0]; ?>"><?php echo $flash[1]; ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">💼</div>
            <div class="stat-info">
                <strong><?php echo $activeJobs; ?></strong>
                <span>Active Jobs</span>
                <?php if($pendingJobs > 0): ?><div class="trend">+<?php echo $pendingJobs; ?> pending approval</div><?php endif; ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">👥</div>
            <div class="stat-info">
                <strong><?php echo $totalApps; ?></strong>
                <span>Total Applicants</span>
                <?php if($pendingApps > 0): ?><div class="trend"><?php echo $pendingApps; ?> need review</div><?php endif; ?>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon yellow">✅</div>
            <div class="stat-info">
                <strong><?php echo $approved; ?></strong>
                <span>Approved</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple">📊</div>
            <div class="stat-info">
                <strong><?php echo $hireRate; ?>%</strong>
                <span>Hire Rate</span>
            </div>
        </div>
    </div>

    <!-- Content grid -->
    <div class="content-grid">

        <!-- Left: Recent applicants + Recent jobs -->
        <div style="display:flex;flex-direction:column;gap:20px">

            <!-- Recent Applicants -->
            <div class="panel">
                <div class="panel-head">
                    <h3>📬 Recent Applicants</h3>
                    <a href="company-applicants.php">View all →</a>
                </div>
                <?php if (empty($recentApps)): ?>
                <div class="empty-state"><div class="ei">📭</div><p>No applications yet. Post a job to get started.</p></div>
                <?php else: ?>
                <?php foreach ($recentApps as $row):
                    $status = strtolower($row['status']);
                    $appInitial = strtoupper(substr($row['first_name'], 0, 1));
                ?>
                <div class="app-row">
                    <div class="app-avatar"><?php echo $appInitial; ?></div>
                    <div class="app-info">
                        <h4><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></h4>
                        <p>Applied for: <?php echo htmlspecialchars($row['job_title']); ?> · <?php echo date('M j', strtotime($row['applied_at'])); ?></p>
                    </div>
                    <div class="app-actions">
                        <span class="badge <?php echo $status; ?>"><?php echo ucfirst($status); ?></span>
                        <?php if ($status === 'pending'): ?>
                        <form method="POST" action="update-application.php" style="display:contents">
                            <input type="hidden" name="application_id" value="<?php echo $row['application_id']; ?>">
                            <button type="submit" name="action" value="approved" class="btn-approve">✓</button>
                            <button type="submit" name="action" value="rejected" class="btn-reject">✕</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Recent Jobs -->
            <div class="panel">
                <div class="panel-head">
                    <h3>💼 Your Job Postings</h3>
                    <a href="post-job.php">+ Post New</a>
                </div>
                <?php if (empty($recentJobs)): ?>
                <div class="empty-state"><div class="ei">📋</div><p>No jobs posted yet.</p></div>
                <?php else: ?>
                <?php foreach ($recentJobs as $job):
                    $jstatus = strtolower($job['status']);
                ?>
                <div class="job-row">
                    <div class="job-icon">💼</div>
                    <div class="job-info">
                        <h4><?php echo htmlspecialchars($job['job_title']); ?></h4>
                        <p><?php echo htmlspecialchars($job['type'] ?? ''); ?> · <?php echo htmlspecialchars($job['location'] ?? ''); ?> · Posted <?php echo date('M j', strtotime($job['created_at'])); ?></p>
                    </div>
                    <span class="job-apps"><?php echo $job['app_count']; ?> applicants</span>
                    <span class="job-status <?php echo $jstatus; ?>"><?php echo ucfirst($jstatus); ?></span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Pipeline + Quick actions -->
        <div style="display:flex;flex-direction:column;gap:20px">

            <!-- Recruitment Pipeline -->
            <div class="panel">
                <div class="panel-head"><h3>📊 Recruitment Pipeline</h3></div>
                <div class="pipeline">
                    <?php
                    $total = $pendingApps + $approved + $rejected;
                    $pPct  = $total > 0 ? round($pendingApps / $total * 100) : 0;
                    $aPct  = $total > 0 ? round($approved    / $total * 100) : 0;
                    $rPct  = $total > 0 ? round($rejected     / $total * 100) : 0;
                    ?>
                    <div class="pipe-item">
                        <div class="pipe-label">Pending Review <span><?php echo $pendingApps; ?></span></div>
                        <div class="pipe-bar"><div class="pipe-fill yellow" style="width:<?php echo $pPct; ?>%"></div></div>
                    </div>
                    <div class="pipe-item">
                        <div class="pipe-label">Approved <span><?php echo $approved; ?></span></div>
                        <div class="pipe-bar"><div class="pipe-fill green" style="width:<?php echo $aPct; ?>%"></div></div>
                    </div>
                    <div class="pipe-item">
                        <div class="pipe-label">Rejected <span><?php echo $rejected; ?></span></div>
                        <div class="pipe-bar"><div class="pipe-fill red" style="width:<?php echo $rPct; ?>%"></div></div>
                    </div>
                    <div class="pipe-item">
                        <div class="pipe-label">Hire Rate <span><?php echo $hireRate; ?>%</span></div>
                        <div class="pipe-bar"><div class="pipe-fill blue" style="width:<?php echo $hireRate; ?>%"></div></div>
                    </div>
                    <div class="pipe-stats">
                        <div class="pipe-stat"><strong><?php echo $pendingApps; ?></strong><span>Pending</span></div>
                        <div class="pipe-stat"><strong><?php echo $approved; ?></strong><span>Approved</span></div>
                        <div class="pipe-stat"><strong><?php echo $rejected; ?></strong><span>Rejected</span></div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="panel">
                <div class="panel-head"><h3>⚡ Quick Actions</h3></div>
                <div class="quick-actions">
                    <a href="post-job.php" class="qa-btn"><span class="qi">📝</span>Post a Job</a>
                    <a href="company-applicants.php" class="qa-btn"><span class="qi">📬</span>View Applicants</a>
                    <a href="logout.php" class="qa-btn"><span class="qi">🚪</span>Logout</a>
                </div>
            </div>

        </div>
    </div>
</main>

</body>
</html>
