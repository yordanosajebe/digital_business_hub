<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("admin");

$name    = $_SESSION["name"] ?? "Admin";
$initial = strtoupper(substr($name, 0, 1));

$flash = null;
if (isset($_GET['msg'])) {
    $msgs = [
        'job_approved'     => ['success','✅ Job approved and is now live.'],
        'job_rejected'     => ['error',  '❌ Job rejected successfully.'],
        'already_approved' => ['warning','⚠️ Job was already approved.'],
        'company_verified' => ['success','✅ Company verified successfully.'],
    ];
    if (isset($msgs[$_GET['msg']])) $flash = $msgs[$_GET['msg']];
}

/* ── All KPIs in one query ── */
$kpi = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM users WHERE role='student')               AS students,
        (SELECT COUNT(*) FROM users WHERE role='company')               AS companies,
        (SELECT COUNT(*) FROM jobs   WHERE status='approved')           AS live_jobs,
        (SELECT COUNT(*) FROM jobs   WHERE status='pending')            AS pending_jobs,
        (SELECT COUNT(*) FROM jobs   WHERE status='rejected')           AS rejected_jobs,
        (SELECT COUNT(*) FROM applications)                             AS total_apps,
        (SELECT COUNT(*) FROM applications WHERE status='approved')     AS approved_apps,
        (SELECT COUNT(*) FROM applications WHERE status='pending')      AS pending_apps,
        (SELECT COUNT(*) FROM applications WHERE status='rejected')     AS rejected_apps,
        (SELECT COUNT(*) FROM company_profiles WHERE verified=0)        AS unverified_cos,
        (SELECT COUNT(*) FROM company_profiles WHERE verified=1)        AS verified_cos,
        (SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE())   AS new_today
")->fetch();

$students      = (int)($kpi['students']       ?? 0);
$companies     = (int)($kpi['companies']      ?? 0);
$liveJobs      = (int)($kpi['live_jobs']      ?? 0);
$pendingJobs   = (int)($kpi['pending_jobs']   ?? 0);
$rejectedJobs  = (int)($kpi['rejected_jobs']  ?? 0);
$totalApps     = (int)($kpi['total_apps']     ?? 0);
$approvedApps  = (int)($kpi['approved_apps']  ?? 0);
$pendingApps   = (int)($kpi['pending_apps']   ?? 0);
$rejectedApps  = (int)($kpi['rejected_apps']  ?? 0);
$unverifiedCos = (int)($kpi['unverified_cos'] ?? 0);
$verifiedCos   = (int)($kpi['verified_cos']   ?? 0);
$newToday      = (int)($kpi['new_today']      ?? 0);
$appRate       = $totalApps > 0 ? round($approvedApps / $totalApps * 100) : 0;
$totalJobsAll  = $liveJobs + $pendingJobs + $rejectedJobs;
$jobApprRate   = $totalJobsAll > 0 ? round($liveJobs / $totalJobsAll * 100) : 0;
$coVerRate     = $companies > 0 ? round($verifiedCos / $companies * 100) : 0;

/* ── Pending jobs ── */
$pendingJobsList = $pdo->query("
    SELECT j.job_id, j.job_title, j.type, j.location, j.created_at,
           COALESCE(cp.company_name,'Unknown') AS company_name
    FROM jobs j
    LEFT JOIN company_profiles cp ON cp.company_id = j.company_id
    WHERE j.status='pending'
    ORDER BY j.created_at ASC LIMIT 8
")->fetchAll();

/* ── Unverified companies ── */
$unverifiedList = $pdo->query("
    SELECT cp.company_id, cp.company_name, cp.industry,
           u.email, u.created_at
    FROM company_profiles cp
    JOIN users u ON u.user_id = cp.user_id
    WHERE cp.verified=0
    ORDER BY u.created_at DESC LIMIT 6
")->fetchAll();

/* ── Recent users ── */
$recentUsers = $pdo->query("
    SELECT user_id, first_name, last_name, email, role, created_at
    FROM users ORDER BY created_at DESC LIMIT 8
")->fetchAll();

/* ── Recent applications ── */
$recentApps = $pdo->query("
    SELECT a.status, a.applied_at,
           j.job_title,
           CONCAT(u.first_name,' ',u.last_name) AS student_name,
           COALESCE(cp.company_name,'Unknown') AS company_name
    FROM applications a
    JOIN jobs j ON a.job_id=j.job_id
    JOIN users u ON a.student_id=u.user_id
    LEFT JOIN company_profiles cp ON cp.company_id=j.company_id
    ORDER BY a.applied_at DESC LIMIT 8
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Admin Overview | Digital Business Hub</title>
<?php include 'admin-style.php'; ?>
<style>
.stats-row{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:24px}
@media(max-width:1400px){.stats-row{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.stats-row{grid-template-columns:repeat(2,1fr)}}
.sc{background:#fff;border-radius:14px;padding:20px;box-shadow:0 1px 6px rgba(0,0,0,.06);transition:transform .15s,box-shadow .15s}
.sc:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,.1)}
.sc-top{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:14px}
.sc-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px}
.sc-icon.blue{background:#eff6ff}.sc-icon.green{background:#f0fdf4}.sc-icon.yellow{background:#fffbeb}
.sc-icon.red{background:#fef2f2}.sc-icon.purple{background:#f5f3ff}.sc-icon.orange{background:#fff7ed}
.sc-trend{font-size:11px;font-weight:700;padding:3px 8px;border-radius:99px}
.sc-trend.up{background:#f0fdf4;color:#16a34a}
.sc-trend.warn{background:#fef2f2;color:#dc2626}
.sc-trend.neutral{background:#f1f5f9;color:#64748b}
.sc strong{display:block;font-size:30px;font-weight:800;color:#0f172a;line-height:1;margin-bottom:4px}
.sc span{font-size:12px;color:#64748b;font-weight:500}
.sc-bar{height:3px;background:#f1f5f9;border-radius:99px;margin-top:14px;overflow:hidden}
.sc-bar-fill{height:100%;border-radius:99px}
.row2{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px}
.row3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-bottom:20px}
@media(max-width:1200px){.row2,.row3{grid-template-columns:1fr}}
.panel{background:#fff;border-radius:14px;box-shadow:0 1px 6px rgba(0,0,0,.06);overflow:hidden}
.ph{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.ph-left{display:flex;align-items:center;gap:8px}
.ph-left h3{font-size:14px;font-weight:700;color:#0f172a}
.ph-cnt{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:#f1f5f9;color:#64748b}
.ph-cnt.red{background:#fef2f2;color:#dc2626}
.ph-cnt.green{background:#f0fdf4;color:#16a34a}
.ph a{font-size:12px;color:#2563eb;text-decoration:none;font-weight:600}
.scroll-body{max-height:340px;overflow-y:auto}
.scroll-body::-webkit-scrollbar{width:3px}
.scroll-body::-webkit-scrollbar-thumb{background:#e2e8f0;border-radius:99px}
.jrow{display:flex;align-items:center;gap:10px;padding:12px 20px;border-bottom:1px solid #f8fafc;transition:background .12s}
.jrow:last-child{border-bottom:none}
.jrow:hover{background:#f8faff}
.jrow-num{width:22px;height:22px;border-radius:5px;background:#f1f5f9;color:#64748b;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.jrow-info{flex:1;min-width:0}
.jrow-info h4{font-size:13px;font-weight:700;color:#0f172a;margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.jrow-info p{font-size:11px;color:#64748b}
.jrow-actions{display:flex;gap:5px;flex-shrink:0}
.crow{display:flex;align-items:center;gap:10px;padding:12px 20px;border-bottom:1px solid #f8fafc;transition:background .12s}
.crow:last-child{border-bottom:none}
.crow:hover{background:#f8faff}
.crow-av{width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,#eff6ff,#dbeafe);color:#2563eb;font-weight:800;font-size:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.crow-info{flex:1;min-width:0}
.crow-info h4{font-size:13px;font-weight:700;color:#0f172a;margin-bottom:2px}
.crow-info p{font-size:11px;color:#64748b}
.urow{display:flex;align-items:center;gap:10px;padding:11px 20px;border-bottom:1px solid #f8fafc;transition:background .12s}
.urow:last-child{border-bottom:none}
.urow:hover{background:#f8faff}
.urow-av{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;flex-shrink:0}
.urow-av.student{background:#eff6ff;color:#2563eb}
.urow-av.company{background:#f0fdf4;color:#16a34a}
.urow-av.admin{background:#fef2f2;color:#dc2626}
.urow-info{flex:1;min-width:0}
.urow-info h4{font-size:13px;font-weight:600;color:#0f172a;margin-bottom:1px}
.urow-info p{font-size:11px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.role-pill{font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;text-transform:capitalize;flex-shrink:0}
.role-pill.student{background:#eff6ff;color:#2563eb}
.role-pill.company{background:#f0fdf4;color:#16a34a}
.role-pill.admin{background:#fef2f2;color:#dc2626}
.time-ago{font-size:10px;color:#94a3b8;flex-shrink:0;white-space:nowrap}
.arow{display:flex;align-items:center;gap:10px;padding:11px 20px;border-bottom:1px solid #f8fafc}
.arow:last-child{border-bottom:none}
.arow-av{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#e0e7ff,#c7d2fe);color:#4338ca;font-weight:700;font-size:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.arow-info{flex:1;min-width:0}
.arow-info h4{font-size:13px;font-weight:600;color:#0f172a;margin-bottom:1px}
.arow-info p{font-size:11px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.status-pill{font-size:10px;font-weight:700;padding:2px 8px;border-radius:99px;flex-shrink:0}
.status-pill.pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.status-pill.approved{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.status-pill.rejected{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.chip{display:inline-flex;font-size:10px;font-weight:700;padding:2px 7px;border-radius:5px}
.chip.intern{background:#eff6ff;color:#2563eb}
.chip.full{background:#f0fdf4;color:#16a34a}
.chip.part{background:#fffbeb;color:#d97706}
.chip.other{background:#f5f3ff;color:#7c3aed}
.analytics-body{padding:20px}
.abar-row{margin-bottom:16px}
.abar-head{display:flex;justify-content:space-between;margin-bottom:6px}
.abar-head span{font-size:12px;font-weight:600;color:#374151}
.abar-head strong{font-size:12px;font-weight:800;color:#0f172a}
.abar-track{background:#f1f5f9;border-radius:99px;height:7px;overflow:hidden}
.abar-fill{height:100%;border-radius:99px}
.abar-fill.blue{background:linear-gradient(90deg,#2563eb,#60a5fa)}
.abar-fill.green{background:linear-gradient(90deg,#16a34a,#4ade80)}
.abar-fill.purple{background:linear-gradient(90deg,#7c3aed,#a78bfa)}
.abar-fill.orange{background:linear-gradient(90deg,#ea580c,#fb923c)}
.abar-fill.red{background:linear-gradient(90deg,#dc2626,#f87171)}
.sum-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;padding:14px 20px;border-top:1px solid #f1f5f9}
.sum-box{text-align:center;background:#f8fafc;border-radius:9px;padding:12px 6px}
.sum-box strong{display:block;font-size:20px;font-weight:800;color:#0f172a;line-height:1;margin-bottom:3px}
.sum-box span{font-size:11px;color:#64748b}
.empty{text-align:center;padding:32px 16px;color:#94a3b8}
.empty .ei{font-size:36px;margin-bottom:8px}
.empty p{font-size:13px}
</style>
</head>
<body>
<?php include 'admin-sidebar.php'; ?>
<div class="main">
<?php include 'admin-topbar.php'; ?>
<div class="content">

<?php if($flash): ?>
<div class="flash <?php echo $flash[0]; ?>"><?php echo $flash[1]; ?></div>
<?php endif; ?>

<!-- ── 6 KPI CARDS ── -->
<div class="stats-row">
    <div class="sc">
        <div class="sc-top"><div class="sc-icon blue">🎓</div><span class="sc-trend up">+<?php echo $newToday; ?> today</span></div>
        <strong><?php echo $students; ?></strong><span>Total Students</span>
        <div class="sc-bar"><div class="sc-bar-fill" style="width:<?php echo min(100,$students*2);?>%;background:#2563eb"></div></div>
    </div>
    <div class="sc">
        <div class="sc-top"><div class="sc-icon green">🏢</div>
        <?php if($unverifiedCos>0): ?><span class="sc-trend warn"><?php echo $unverifiedCos; ?> unverified</span>
        <?php else: ?><span class="sc-trend up">All verified</span><?php endif; ?></div>
        <strong><?php echo $companies; ?></strong><span>Companies</span>
        <div class="sc-bar"><div class="sc-bar-fill" style="width:<?php echo $coVerRate;?>%;background:#16a34a"></div></div>
    </div>
    <div class="sc">
        <div class="sc-top"><div class="sc-icon yellow">💼</div>
        <?php if($pendingJobs>0): ?><span class="sc-trend warn"><?php echo $pendingJobs; ?> pending</span>
        <?php else: ?><span class="sc-trend neutral">All approved</span><?php endif; ?></div>
        <strong><?php echo $liveJobs; ?></strong><span>Live Jobs</span>
        <div class="sc-bar"><div class="sc-bar-fill" style="width:<?php echo $jobApprRate;?>%;background:#d97706"></div></div>
    </div>
    <div class="sc">
        <div class="sc-top"><div class="sc-icon purple">📬</div><span class="sc-trend neutral"><?php echo $appRate; ?>% success</span></div>
        <strong><?php echo $totalApps; ?></strong><span>Applications</span>
        <div class="sc-bar"><div class="sc-bar-fill" style="width:<?php echo $appRate;?>%;background:#7c3aed"></div></div>
    </div>
    <div class="sc">
        <div class="sc-top"><div class="sc-icon green">✅</div><span class="sc-trend up"><?php echo $appRate; ?>% rate</span></div>
        <strong><?php echo $approvedApps; ?></strong><span>Hired</span>
        <div class="sc-bar"><div class="sc-bar-fill" style="width:<?php echo $appRate;?>%;background:#16a34a"></div></div>
    </div>
    <div class="sc">
        <div class="sc-top"><div class="sc-icon orange">⏳</div>
        <span class="sc-trend <?php echo $pendingApps>0?'warn':'neutral'; ?>"><?php echo $pendingApps; ?> open</span></div>
        <strong><?php echo $pendingApps; ?></strong><span>Pending Apps</span>
        <div class="sc-bar"><div class="sc-bar-fill" style="width:<?php echo $totalApps>0?round($pendingApps/$totalApps*100):0;?>%;background:#ea580c"></div></div>
    </div>
</div>

<!-- ── Pending Jobs + Unverified Companies ── -->
<div class="row2">
    <div class="panel">
        <div class="ph">
            <div class="ph-left">
                <h3>📋 Pending Job Approvals</h3>
                <span class="ph-cnt <?php echo $pendingJobs>0?'red':'green'; ?>"><?php echo $pendingJobs; ?></span>
            </div>
            <a href="admin-jobs.php?filter=pending">View all →</a>
        </div>
        <div class="scroll-body">
        <?php if(empty($pendingJobsList)): ?>
        <div class="empty"><div class="ei">🎉</div><p>No pending jobs — all clear!</p></div>
        <?php else: ?>
        <?php foreach($pendingJobsList as $i => $job):
            $jt = strtolower(str_replace(['-',' '],'', $job['type']??''));
            $tc = str_contains($jt,'intern')?'intern':(str_contains($jt,'full')?'full':(str_contains($jt,'part')?'part':'other'));
        ?>
        <div class="jrow">
            <div class="jrow-num"><?php echo $i+1; ?></div>
            <div class="jrow-info">
                <h4><?php echo htmlspecialchars($job['job_title']); ?></h4>
                <p>🏢 <?php echo htmlspecialchars($job['company_name']); ?> · 📍 <?php echo htmlspecialchars($job['location']??''); ?> · <?php echo date('M j', strtotime($job['created_at'])); ?> <span class="chip <?php echo $tc; ?>"><?php echo htmlspecialchars($job['type']??''); ?></span></p>
            </div>
            <div class="jrow-actions">
                <a href="approve-job.php?id=<?php echo $job['job_id']; ?>" class="btn-ok">✓</a>
                <a href="reject-job.php?id=<?php echo $job['job_id']; ?>"  class="btn-no">✕</a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="ph">
            <div class="ph-left">
                <h3>🏢 Unverified Companies</h3>
                <span class="ph-cnt <?php echo $unverifiedCos>0?'red':'green'; ?>"><?php echo $unverifiedCos; ?></span>
            </div>
            <a href="admin-companies.php?filter=unverified">View all →</a>
        </div>
        <div class="scroll-body">
        <?php if(empty($unverifiedList)): ?>
        <div class="empty"><div class="ei">✅</div><p>All companies verified!</p></div>
        <?php else: ?>
        <?php foreach($unverifiedList as $co):
            $ci = strtoupper(substr($co['company_name'],0,1));
        ?>
        <div class="crow">
            <div class="crow-av"><?php echo $ci; ?></div>
            <div class="crow-info">
                <h4><?php echo htmlspecialchars($co['company_name']); ?></h4>
                <p><?php echo htmlspecialchars($co['industry']??''); ?> · <?php echo htmlspecialchars($co['email']); ?></p>
            </div>
            <a href="verify-company.php?id=<?php echo $co['company_id']; ?>" class="btn-ok">✓ Verify</a>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
        </div>
    </div>
</div>

<!-- ── Recent Users + Recent Apps + Analytics ── -->
<div class="row3">
    <div class="panel">
        <div class="ph">
            <div class="ph-left"><h3>👥 Recent Users</h3></div>
            <a href="admin-users.php">View all →</a>
        </div>
        <div class="scroll-body">
        <?php foreach($recentUsers as $u):
            $ui   = strtoupper(substr($u['first_name'],0,1));
            $role = $u['role'];
            $ago  = time() - strtotime($u['created_at']);
            $agoStr = $ago < 3600 ? round($ago/60).'m ago' : ($ago < 86400 ? round($ago/3600).'h ago' : date('M j', strtotime($u['created_at'])));
        ?>
        <div class="urow">
            <div class="urow-av <?php echo $role; ?>"><?php echo $ui; ?></div>
            <div class="urow-info">
                <h4><?php echo htmlspecialchars($u['first_name'].' '.$u['last_name']); ?></h4>
                <p><?php echo htmlspecialchars($u['email']); ?></p>
            </div>
            <span class="role-pill <?php echo $role; ?>"><?php echo ucfirst($role); ?></span>
            <span class="time-ago"><?php echo $agoStr; ?></span>
            <a href="admin-user-profile.php?id=<?php echo $u['user_id']; ?>" style="font-size:11px;color:#2563eb;text-decoration:none;font-weight:600;flex-shrink:0;margin-left:4px">→</a>
        </div>
        <?php endforeach; ?>
        </div>
    </div>

    <div class="panel">
        <div class="ph">
            <div class="ph-left"><h3>📬 Recent Applications</h3></div>
            <a href="admin-applications.php">View all →</a>
        </div>
        <div class="scroll-body">
        <?php foreach($recentApps as $app):
            $ai = strtoupper(substr($app['student_name'],0,1));
            $st = strtolower($app['status']);
        ?>
        <div class="arow">
            <div class="arow-av"><?php echo $ai; ?></div>
            <div class="arow-info">
                <h4><?php echo htmlspecialchars($app['student_name']); ?></h4>
                <p><?php echo htmlspecialchars($app['job_title']); ?> @ <?php echo htmlspecialchars($app['company_name']); ?></p>
            </div>
            <span class="status-pill <?php echo $st; ?>"><?php echo ucfirst($st); ?></span>
        </div>
        <?php endforeach; ?>
        </div>
    </div>

    <div class="panel">
        <div class="ph"><div class="ph-left"><h3>📊 Analytics</h3></div></div>
        <div class="analytics-body">
            <?php
            $pPct = $totalApps>0 ? round($pendingApps/$totalApps*100) : 0;
            $rPct = $totalApps>0 ? round($rejectedApps/$totalApps*100) : 0;
            ?>
            <div class="abar-row">
                <div class="abar-head"><span>Job Approval Rate</span><strong><?php echo $jobApprRate; ?>%</strong></div>
                <div class="abar-track"><div class="abar-fill green" style="width:<?php echo $jobApprRate; ?>%"></div></div>
            </div>
            <div class="abar-row">
                <div class="abar-head"><span>Application Success</span><strong><?php echo $appRate; ?>%</strong></div>
                <div class="abar-track"><div class="abar-fill blue" style="width:<?php echo $appRate; ?>%"></div></div>
            </div>
            <div class="abar-row">
                <div class="abar-head"><span>Company Verification</span><strong><?php echo $coVerRate; ?>%</strong></div>
                <div class="abar-track"><div class="abar-fill purple" style="width:<?php echo $coVerRate; ?>%"></div></div>
            </div>
            <div class="abar-row">
                <div class="abar-head"><span>Pending Apps</span><strong><?php echo $pPct; ?>%</strong></div>
                <div class="abar-track"><div class="abar-fill orange" style="width:<?php echo $pPct; ?>%"></div></div>
            </div>
            <div class="abar-row">
                <div class="abar-head"><span>Rejection Rate</span><strong><?php echo $rPct; ?>%</strong></div>
                <div class="abar-track"><div class="abar-fill red" style="width:<?php echo $rPct; ?>%"></div></div>
            </div>
        </div>
        <div class="sum-grid">
            <div class="sum-box"><strong><?php echo $liveJobs; ?></strong><span>Live Jobs</span></div>
            <div class="sum-box"><strong><?php echo $approvedApps; ?></strong><span>Hired</span></div>
            <div class="sum-box"><strong><?php echo $students+$companies; ?></strong><span>Users</span></div>
        </div>
    </div>
</div>

</div><!-- /content -->
</div><!-- /main -->
</body>
</html>
