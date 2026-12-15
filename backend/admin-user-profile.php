<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("admin");

$name    = $_SESSION["name"] ?? "Admin";
$initial = strtoupper(substr($name, 0, 1));

$user_id = (int)($_GET['id'] ?? 0);
if (!$user_id) { header("Location: admin-users.php"); exit(); }

/* ── Full user + both profiles ── */
$stmt = $pdo->prepare("
    SELECT
        u.user_id, u.first_name, u.middle_name, u.last_name,
        u.email, u.username, u.role, u.status, u.created_at,
        sp.student_id, sp.bio, sp.cv_file, sp.department,
        sp.graduation_year, sp.profile_photo, sp.skills, sp.university,
        cp.company_id, cp.company_name, cp.description AS co_desc,
        cp.industry, cp.location AS co_location, cp.logo,
        cp.verified, cp.website
    FROM users u
    LEFT JOIN student_profiles sp ON sp.user_id = u.user_id
    LEFT JOIN company_profiles cp ON cp.user_id  = u.user_id
    WHERE u.user_id = ?
");
$stmt->execute([$user_id]);
$u = $stmt->fetch();
if (!$u) { header("Location: admin-users.php"); exit(); }

$role     = $u['role'];
$fullName = trim(implode(' ', array_filter([$u['first_name'], $u['middle_name'], $u['last_name']])));
$av       = strtoupper(substr($u['first_name'] ?? 'U', 0, 1));
$skills   = array_filter(array_map('trim', explode(',', $u['skills'] ?? '')));

/* ── Student applications ── */
$applications = [];
$appStats = ['total'=>0,'pending'=>0,'approved'=>0,'rejected'=>0];
if ($role === 'student') {
    $s = $pdo->prepare("
        SELECT a.application_id, a.status, a.applied_at, a.cover_letter,
               j.job_id, j.job_title, j.type, j.location, j.salary, j.deadline,
               COALESCE(cp2.company_name,'Unknown') AS company_name
        FROM applications a
        JOIN jobs j ON a.job_id = j.job_id
        LEFT JOIN company_profiles cp2 ON cp2.company_id = j.company_id
        WHERE a.student_id = ?
        ORDER BY a.applied_at DESC
    ");
    $s->execute([$user_id]);
    $applications = $s->fetchAll();
    $appStats['total']    = count($applications);
    $appStats['pending']  = count(array_filter($applications, fn($r)=>$r['status']==='pending'));
    $appStats['approved'] = count(array_filter($applications, fn($r)=>$r['status']==='approved'));
    $appStats['rejected'] = count(array_filter($applications, fn($r)=>$r['status']==='rejected'));
}

/* ── Company jobs ── */
$companyJobs = [];
$jobStats = ['total'=>0,'live'=>0,'pending'=>0,'apps'=>0];
if ($role === 'company') {
    $s = $pdo->prepare("
        SELECT j.job_id, j.job_title, j.type, j.location, j.salary,
               j.deadline, j.status, j.created_at, j.category, j.description,
               COUNT(a.application_id) AS app_count
        FROM jobs j
        LEFT JOIN applications a ON a.job_id = j.job_id
        WHERE j.company_id = ?
        GROUP BY j.job_id
        ORDER BY j.created_at DESC
    ");
    $s->execute([$user_id]);
    $companyJobs = $s->fetchAll();
    $jobStats['total']   = count($companyJobs);
    $jobStats['live']    = count(array_filter($companyJobs, fn($r)=>$r['status']==='approved'));
    $jobStats['pending'] = count(array_filter($companyJobs, fn($r)=>$r['status']==='pending'));
    $jobStats['apps']    = array_sum(array_column($companyJobs, 'app_count'));
}

$cvExt  = $u['cv_file'] ? strtolower(pathinfo($u['cv_file'], PATHINFO_EXTENSION)) : '';
$cvPath = $u['cv_file'] ? '../upload/' . $u['cv_file'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?php echo htmlspecialchars($fullName); ?> | Admin Profile</title>
<?php include 'admin-style.php'; ?>
<style>
/* HERO */
.hero{background:linear-gradient(135deg,#0f172a,#1e293b,#1e3a8a);border-radius:18px;padding:36px;margin-bottom:24px;display:flex;align-items:center;gap:28px;position:relative;overflow:hidden}
.hero::before{content:'';position:absolute;top:-60px;right:-60px;width:280px;height:280px;border-radius:50%;background:rgba(37,99,235,.12);pointer-events:none}
.hero::after{content:'';position:absolute;bottom:-80px;right:120px;width:200px;height:200px;border-radius:50%;background:rgba(124,58,237,.1);pointer-events:none}
.hero-photo{width:96px;height:96px;border-radius:22px;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:38px;border:3px solid rgba(255,255,255,.18);position:relative;z-index:1;overflow:hidden}
.hero-photo img{width:100%;height:100%;object-fit:cover}
.hero-photo.student{background:linear-gradient(135deg,#2563eb,#7c3aed)}
.hero-photo.company{background:linear-gradient(135deg,#16a34a,#0891b2)}
.hero-photo.admin{background:linear-gradient(135deg,#dc2626,#9333ea)}
.hero-body{flex:1;position:relative;z-index:1;min-width:0}
.hero-role-badge{display:inline-flex;align-items:center;gap:6px;padding:4px 14px;border-radius:99px;font-size:11px;font-weight:700;margin-bottom:10px;letter-spacing:.03em}
.hero-role-badge.student{background:rgba(37,99,235,.25);color:#93c5fd;border:1px solid rgba(37,99,235,.35)}
.hero-role-badge.company{background:rgba(22,163,74,.25);color:#86efac;border:1px solid rgba(22,163,74,.35)}
.hero-role-badge.admin{background:rgba(220,38,38,.25);color:#fca5a5;border:1px solid rgba(220,38,38,.35)}
.hero-name{font-size:26px;font-weight:800;color:#fff;margin-bottom:8px;line-height:1.2}
.hero-meta{display:flex;flex-wrap:wrap;gap:6px 16px}
.hero-meta-item{display:flex;align-items:center;gap:5px;font-size:13px;color:rgba(255,255,255,.6)}
.hero-meta-item strong{color:rgba(255,255,255,.9);font-weight:600}
.hero-status{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:99px;font-size:11px;font-weight:700}
.hero-status.active{background:rgba(22,163,74,.25);color:#86efac;border:1px solid rgba(22,163,74,.3)}
.hero-status.inactive{background:rgba(100,116,139,.2);color:#94a3b8;border:1px solid rgba(100,116,139,.3)}
.hero-actions{display:flex;flex-direction:column;gap:8px;flex-shrink:0;position:relative;z-index:1}
.hbtn{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;border-radius:10px;font-size:13px;font-weight:700;text-decoration:none;transition:all .15s;white-space:nowrap;border:none;cursor:pointer}
.hbtn.back{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.18)}
.hbtn.back:hover{background:rgba(255,255,255,.2)}
.hbtn.cv-dl{background:#2563eb;color:#fff}
.hbtn.cv-dl:hover{background:#1d4ed8;transform:translateY(-1px)}
.hbtn.verify{background:rgba(22,163,74,.2);color:#86efac;border:1px solid rgba(22,163,74,.3)}
.hbtn.verify:hover{background:#16a34a;color:#fff}

/* STATS STRIP */
.stats-strip{display:grid;gap:14px;margin-bottom:24px}
.stats-strip.s4{grid-template-columns:repeat(4,1fr)}
@media(max-width:900px){.stats-strip.s4{grid-template-columns:repeat(2,1fr)}}
.ssc{background:#fff;border-radius:13px;padding:20px;box-shadow:0 1px 6px rgba(0,0,0,.06);display:flex;align-items:center;gap:14px}
.ssc-icon{width:48px;height:48px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
.ssc-icon.blue{background:#eff6ff}.ssc-icon.green{background:#f0fdf4}
.ssc-icon.yellow{background:#fffbeb}.ssc-icon.red{background:#fef2f2}
.ssc-icon.purple{background:#f5f3ff}.ssc-icon.orange{background:#fff7ed}
.ssc-info strong{display:block;font-size:28px;font-weight:800;color:#0f172a;line-height:1;margin-bottom:3px}
.ssc-info span{font-size:12px;color:#64748b}

/* LAYOUT */
.profile-layout{display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start}
@media(max-width:1100px){.profile-layout{grid-template-columns:1fr}}
.left-col{display:flex;flex-direction:column;gap:16px}
.right-col{display:flex;flex-direction:column;gap:20px}

/* CARDS */
.pcard{background:#fff;border-radius:14px;box-shadow:0 1px 6px rgba(0,0,0,.06);overflow:hidden}
.pcard-head{display:flex;align-items:center;gap:8px;padding:16px 20px;border-bottom:1px solid #f1f5f9}
.pcard-head h3{font-size:14px;font-weight:700;color:#0f172a}
.pcard-head .hcnt{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:#f1f5f9;color:#64748b;margin-left:auto}
.pcard-body{padding:20px}

/* INFO ROWS */
.irow{display:flex;flex-direction:column;gap:3px;padding:12px 0;border-bottom:1px solid #f8fafc}
.irow:first-child{padding-top:0}
.irow:last-child{border-bottom:none;padding-bottom:0}
.irow-label{font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.07em}
.irow-val{font-size:14px;color:#0f172a;font-weight:500;word-break:break-word}
.irow-val a{color:#2563eb;text-decoration:none}
.irow-val a:hover{text-decoration:underline}

/* SKILLS */
.skills-wrap{display:flex;flex-wrap:wrap;gap:7px}
.skill-tag{background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:99px;padding:4px 13px;font-size:12px;font-weight:600}

/* BIO */
.bio-text{background:#f8fafc;border-radius:10px;padding:16px;font-size:14px;color:#374151;line-height:1.8}

/* CV VIEWER */
.cv-actions{display:flex;gap:10px;padding:16px 20px;border-bottom:1px solid #f1f5f9;flex-wrap:wrap;align-items:center}
.cv-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;transition:all .15s}
.cv-btn.primary{background:#2563eb;color:#fff}
.cv-btn.primary:hover{background:#1d4ed8}
.cv-btn.secondary{background:#f0fdf4;color:#16a34a;border:1.5px solid #bbf7d0}
.cv-btn.secondary:hover{background:#16a34a;color:#fff}
.cv-ext-badge{font-size:11px;font-weight:700;padding:4px 10px;border-radius:6px;background:#f1f5f9;color:#64748b;margin-left:auto}
.cv-frame{width:100%;height:680px;border:none;background:#f8fafc;display:block}
.cv-no-preview{text-align:center;padding:48px 24px}
.cv-no-preview .cv-icon{font-size:56px;margin-bottom:14px}
.cv-no-preview h4{font-size:16px;font-weight:700;color:#0f172a;margin-bottom:6px}
.cv-no-preview p{font-size:13px;color:#64748b;margin-bottom:20px}
.cv-empty{text-align:center;padding:40px 20px}
.cv-empty .ei{font-size:48px;margin-bottom:12px}
.cv-empty p{font-size:13px;color:#94a3b8}

/* APP / JOB ROWS */
.arow{display:flex;align-items:flex-start;gap:14px;padding:16px 20px;border-bottom:1px solid #f8fafc;transition:background .12s}
.arow:last-child{border-bottom:none}
.arow:hover{background:#f8faff}
.arow-icon{width:42px;height:42px;border-radius:11px;background:#eff6ff;display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;margin-top:1px}
.arow-body{flex:1;min-width:0}
.arow-body h4{font-size:14px;font-weight:700;color:#0f172a;margin-bottom:4px}
.arow-meta{display:flex;flex-wrap:wrap;gap:6px 12px;margin-bottom:6px}
.arow-meta span{font-size:11px;color:#64748b;display:flex;align-items:center;gap:3px}
.arow-cover{font-size:12px;color:#64748b;background:#f8fafc;border-radius:7px;padding:8px 12px;margin-top:6px;line-height:1.6;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.arow-right{display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0}
.spill{display:inline-flex;align-items:center;padding:4px 11px;border-radius:99px;font-size:11px;font-weight:700}
.spill.pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.spill.approved{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.spill.rejected{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.chip{display:inline-flex;font-size:10px;font-weight:700;padding:2px 8px;border-radius:5px}
.chip.intern{background:#eff6ff;color:#2563eb}
.chip.full{background:#f0fdf4;color:#16a34a}
.chip.part{background:#fffbeb;color:#d97706}
.chip.other{background:#f5f3ff;color:#7c3aed}
.app-cnt{background:#eff6ff;color:#2563eb;font-size:11px;font-weight:700;padding:3px 9px;border-radius:99px}
.empty-state{text-align:center;padding:48px 20px;color:#94a3b8}
.empty-state .ei{font-size:48px;margin-bottom:12px}
.empty-state p{font-size:13px}
.verified-pill{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:99px;font-size:12px;font-weight:700;background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.unverified-pill{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:99px;font-size:12px;font-weight:700;background:#fffbeb;color:#d97706;border:1px solid #fde68a}
</style>
</head>
<body>
<?php include 'admin-sidebar.php'; ?>
<div class="main">
<?php include 'admin-topbar.php'; ?>
<div class="content">

<!-- ══ HERO ══ -->
<div class="hero">
    <div class="hero-photo <?php echo $role; ?>">
        <?php if($role==='student' && $u['profile_photo']): ?>
            <img src="../upload/photos/<?php echo htmlspecialchars($u['profile_photo']); ?>" alt="">
        <?php elseif($role==='company' && $u['logo']): ?>
            <img src="../upload/<?php echo htmlspecialchars($u['logo']); ?>" alt="">
        <?php else: ?>
            <?php echo $av; ?>
        <?php endif; ?>
    </div>
    <div class="hero-body">
        <div class="hero-role-badge <?php echo $role; ?>">
            <?php echo $role==='student'?'🎓 Student':($role==='company'?'🏢 Company':'🔐 Admin'); ?>
        </div>
        <div class="hero-name"><?php echo htmlspecialchars($fullName); ?></div>
        <div class="hero-meta">
            <div class="hero-meta-item">✉️ <strong><?php echo htmlspecialchars($u['email']); ?></strong></div>
            <div class="hero-meta-item">👤 <strong>@<?php echo htmlspecialchars($u['username']); ?></strong></div>
            <div class="hero-meta-item">📅 Joined <strong><?php echo date('M j, Y', strtotime($u['created_at'])); ?></strong></div>
            <?php if($u['status']): ?>
            <div class="hero-meta-item">
                <span class="hero-status <?php echo $u['status']==='active'?'active':'inactive'; ?>">
                    <?php echo $u['status']==='active'?'● Active':'● Inactive'; ?>
                </span>
            </div>
            <?php endif; ?>
            <?php if($role==='student' && $u['university']): ?>
            <div class="hero-meta-item">🎓 <strong><?php echo htmlspecialchars($u['university']); ?></strong></div>
            <?php endif; ?>
            <?php if($role==='company' && $u['company_name']): ?>
            <div class="hero-meta-item">🏢 <strong><?php echo htmlspecialchars($u['company_name']); ?></strong></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-actions">
        <a href="admin-users.php" class="hbtn back">← Back to Users</a>
        <?php if($role==='student' && $u['cv_file']): ?>
        <a href="<?php echo htmlspecialchars($cvPath); ?>" download class="hbtn cv-dl">⬇️ Download CV</a>
        <?php endif; ?>
        <?php if($role==='company' && !$u['verified']): ?>
        <a href="verify-company.php?id=<?php echo $user_id; ?>" class="hbtn verify">✓ Verify Company</a>
        <?php endif; ?>
    </div>
</div>

<!-- ══ STATS ══ -->
<?php if($role==='student'): ?>
<div class="stats-strip s4">
    <div class="ssc"><div class="ssc-icon blue">📬</div><div class="ssc-info"><strong><?php echo $appStats['total']; ?></strong><span>Total Applications</span></div></div>
    <div class="ssc"><div class="ssc-icon yellow">⏳</div><div class="ssc-info"><strong><?php echo $appStats['pending']; ?></strong><span>Pending</span></div></div>
    <div class="ssc"><div class="ssc-icon green">✅</div><div class="ssc-info"><strong><?php echo $appStats['approved']; ?></strong><span>Approved</span></div></div>
    <div class="ssc"><div class="ssc-icon red">❌</div><div class="ssc-info"><strong><?php echo $appStats['rejected']; ?></strong><span>Rejected</span></div></div>
</div>
<?php elseif($role==='company'): ?>
<div class="stats-strip s4">
    <div class="ssc"><div class="ssc-icon blue">💼</div><div class="ssc-info"><strong><?php echo $jobStats['total']; ?></strong><span>Jobs Posted</span></div></div>
    <div class="ssc"><div class="ssc-icon green">🟢</div><div class="ssc-info"><strong><?php echo $jobStats['live']; ?></strong><span>Live Jobs</span></div></div>
    <div class="ssc"><div class="ssc-icon yellow">⏳</div><div class="ssc-info"><strong><?php echo $jobStats['pending']; ?></strong><span>Pending Approval</span></div></div>
    <div class="ssc"><div class="ssc-icon purple">👥</div><div class="ssc-info"><strong><?php echo $jobStats['apps']; ?></strong><span>Total Applicants</span></div></div>
</div>
<?php endif; ?>

<!-- ══ MAIN LAYOUT ══ -->
<div class="profile-layout">

<!-- ══ LEFT COLUMN ══ -->
<div class="left-col">

<?php if($role==='student'): ?>

    <!-- Personal Info -->
    <div class="pcard">
        <div class="pcard-head"><h3>👤 Personal Information</h3></div>
        <div class="pcard-body">
            <div class="irow"><div class="irow-label">Full Name</div><div class="irow-val"><?php echo htmlspecialchars($fullName); ?></div></div>
            <div class="irow"><div class="irow-label">Email Address</div><div class="irow-val"><?php echo htmlspecialchars($u['email']); ?></div></div>
            <div class="irow"><div class="irow-label">Username</div><div class="irow-val">@<?php echo htmlspecialchars($u['username']); ?></div></div>
            <div class="irow"><div class="irow-label">Account Status</div><div class="irow-val"><?php echo ucfirst($u['status']??'active'); ?></div></div>
            <div class="irow"><div class="irow-label">Joined Platform</div><div class="irow-val"><?php echo date('F j, Y', strtotime($u['created_at'])); ?></div></div>
        </div>
    </div>

    <!-- Academic Info -->
    <div class="pcard">
        <div class="pcard-head"><h3>🎓 Academic Information</h3></div>
        <div class="pcard-body">
            <div class="irow"><div class="irow-label">University</div><div class="irow-val"><?php echo htmlspecialchars($u['university']??'—'); ?></div></div>
            <div class="irow"><div class="irow-label">Department / Major</div><div class="irow-val"><?php echo htmlspecialchars($u['department']??'—'); ?></div></div>
            <div class="irow"><div class="irow-label">Graduation Year</div><div class="irow-val"><?php echo htmlspecialchars($u['graduation_year']??'—'); ?></div></div>
        </div>
    </div>

    <!-- Skills -->
    <?php if(!empty($skills)): ?>
    <div class="pcard">
        <div class="pcard-head"><h3>🛠 Skills</h3><span class="hcnt"><?php echo count($skills); ?></span></div>
        <div class="pcard-body">
            <div class="skills-wrap">
                <?php foreach($skills as $sk): ?>
                <span class="skill-tag"><?php echo htmlspecialchars($sk); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Bio -->
    <?php if($u['bio']): ?>
    <div class="pcard">
        <div class="pcard-head"><h3>📝 About</h3></div>
        <div class="pcard-body">
            <div class="bio-text"><?php echo nl2br(htmlspecialchars($u['bio'])); ?></div>
        </div>
    </div>
    <?php endif; ?>

<?php elseif($role==='company'): ?>

    <!-- Company Info -->
    <div class="pcard">
        <div class="pcard-head"><h3>🏢 Company Information</h3></div>
        <div class="pcard-body">
            <div class="irow"><div class="irow-label">Company Name</div><div class="irow-val"><?php echo htmlspecialchars($u['company_name']??'—'); ?></div></div>
            <div class="irow"><div class="irow-label">Industry</div><div class="irow-val"><?php echo htmlspecialchars($u['industry']??'—'); ?></div></div>
            <div class="irow"><div class="irow-label">Location</div><div class="irow-val"><?php echo htmlspecialchars($u['co_location']??'—'); ?></div></div>
            <div class="irow"><div class="irow-label">Website</div><div class="irow-val">
                <?php if($u['website']): ?><a href="<?php echo htmlspecialchars($u['website']); ?>" target="_blank">🌐 <?php echo htmlspecialchars($u['website']); ?></a>
                <?php else: ?>—<?php endif; ?>
            </div></div>
            <div class="irow"><div class="irow-label">Verification</div><div class="irow-val">
                <?php if($u['verified']): ?>
                <span class="verified-pill">✅ Verified</span>
                <?php else: ?>
                <span class="unverified-pill">⚠️ Not Verified</span>
                <a href="verify-company.php?id=<?php echo $user_id; ?>" style="margin-left:8px;font-size:12px;color:#2563eb;font-weight:600">Verify →</a>
                <?php endif; ?>
            </div></div>
        </div>
    </div>

    <!-- Representative -->
    <div class="pcard">
        <div class="pcard-head"><h3>👤 Company Representative</h3></div>
        <div class="pcard-body">
            <div class="irow"><div class="irow-label">Full Name</div><div class="irow-val"><?php echo htmlspecialchars($fullName); ?></div></div>
            <div class="irow"><div class="irow-label">Email</div><div class="irow-val"><?php echo htmlspecialchars($u['email']); ?></div></div>
            <div class="irow"><div class="irow-label">Username</div><div class="irow-val">@<?php echo htmlspecialchars($u['username']); ?></div></div>
            <div class="irow"><div class="irow-label">Joined</div><div class="irow-val"><?php echo date('F j, Y', strtotime($u['created_at'])); ?></div></div>
        </div>
    </div>

    <!-- About -->
    <?php if($u['co_desc']): ?>
    <div class="pcard">
        <div class="pcard-head"><h3>📝 About Company</h3></div>
        <div class="pcard-body">
            <div class="bio-text"><?php echo nl2br(htmlspecialchars($u['co_desc'])); ?></div>
        </div>
    </div>
    <?php endif; ?>

<?php else: ?>
    <!-- Admin -->
    <div class="pcard">
        <div class="pcard-head"><h3>🔐 Admin Information</h3></div>
        <div class="pcard-body">
            <div class="irow"><div class="irow-label">Full Name</div><div class="irow-val"><?php echo htmlspecialchars($fullName); ?></div></div>
            <div class="irow"><div class="irow-label">Email</div><div class="irow-val"><?php echo htmlspecialchars($u['email']); ?></div></div>
            <div class="irow"><div class="irow-label">Username</div><div class="irow-val">@<?php echo htmlspecialchars($u['username']); ?></div></div>
            <div class="irow"><div class="irow-label">Joined</div><div class="irow-val"><?php echo date('F j, Y', strtotime($u['created_at'])); ?></div></div>
        </div>
    </div>
<?php endif; ?>

</div><!-- /left-col -->

<!-- ══ RIGHT COLUMN ══ -->
<div class="right-col">

<?php if($role==='student'): ?>

    <!-- CV Viewer -->
    <div class="pcard">
        <div class="pcard-head"><h3>📄 CV / Resume</h3></div>
        <?php if($u['cv_file']): ?>
        <div class="cv-actions">
            <a href="<?php echo htmlspecialchars($cvPath); ?>" target="_blank" class="cv-btn primary">📄 Open Full Screen</a>
            <a href="<?php echo htmlspecialchars($cvPath); ?>" download="<?php echo htmlspecialchars($u['first_name'].'_'.$u['last_name'].'_CV.'.$cvExt); ?>" class="cv-btn secondary">⬇️ Download</a>
            <span class="cv-ext-badge"><?php echo strtoupper($cvExt); ?> File</span>
        </div>
        <?php if($cvExt === 'pdf'): ?>
        <iframe src="<?php echo htmlspecialchars($cvPath); ?>#toolbar=1&navpanes=0&scrollbar=1" class="cv-frame" title="CV Preview"></iframe>
        <?php else: ?>
        <div class="cv-no-preview">
            <div class="cv-icon">📎</div>
            <h4><?php echo htmlspecialchars($u['first_name']); ?>'s CV — <?php echo strtoupper($cvExt); ?> Format</h4>
            <p>This file type cannot be previewed in the browser. Download it to view.</p>
            <a href="<?php echo htmlspecialchars($cvPath); ?>" download class="cv-btn primary">⬇️ Download CV</a>
        </div>
        <?php endif; ?>
        <?php else: ?>
        <div class="cv-empty"><div class="ei">📭</div><p>This student has not uploaded a CV yet.</p></div>
        <?php endif; ?>
    </div>

    <!-- Applications -->
    <div class="pcard">
        <div class="pcard-head">
            <h3>📬 Application History</h3>
            <span class="hcnt"><?php echo $appStats['total']; ?></span>
        </div>
        <?php if(empty($applications)): ?>
        <div class="empty-state"><div class="ei">📭</div><p>No applications submitted yet.</p></div>
        <?php else: ?>
        <?php foreach($applications as $app):
            $st = strtolower($app['status']);
            $jt = strtolower(str_replace(['-',' '],'', $app['type']??''));
            $tc = str_contains($jt,'intern')?'intern':(str_contains($jt,'full')?'full':(str_contains($jt,'part')?'part':'other'));
        ?>
        <div class="arow">
            <div class="arow-icon">💼</div>
            <div class="arow-body">
                <h4><?php echo htmlspecialchars($app['job_title']); ?></h4>
                <div class="arow-meta">
                    <span>🏢 <?php echo htmlspecialchars($app['company_name']); ?></span>
                    <?php if($app['location']): ?><span>📍 <?php echo htmlspecialchars($app['location']); ?></span><?php endif; ?>
                    <span><span class="chip <?php echo $tc; ?>"><?php echo htmlspecialchars($app['type']??''); ?></span></span>
                    <?php if($app['salary']): ?><span>💰 <?php echo htmlspecialchars($app['salary']); ?></span><?php endif; ?>
                    <span>🗓 <?php echo date('M j, Y', strtotime($app['applied_at'])); ?></span>
                    <?php if($app['deadline']): ?><span>⏰ Deadline: <?php echo date('M j, Y', strtotime($app['deadline'])); ?></span><?php endif; ?>
                </div>
                <?php if($app['cover_letter']): ?>
                <div class="arow-cover"><?php echo htmlspecialchars($app['cover_letter']); ?></div>
                <?php endif; ?>
            </div>
            <div class="arow-right">
                <span class="spill <?php echo $st; ?>"><?php echo ucfirst($st); ?></span>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

<?php elseif($role==='company'): ?>

    <!-- Jobs Posted -->
    <div class="pcard">
        <div class="pcard-head">
            <h3>💼 Jobs Posted</h3>
            <span class="hcnt"><?php echo $jobStats['total']; ?></span>
        </div>
        <?php if(empty($companyJobs)): ?>
        <div class="empty-state"><div class="ei">📋</div><p>No jobs posted yet.</p></div>
        <?php else: ?>
        <?php foreach($companyJobs as $job):
            $jst = strtolower($job['status']);
            $jt  = strtolower(str_replace(['-',' '],'', $job['type']??''));
            $tc  = str_contains($jt,'intern')?'intern':(str_contains($jt,'full')?'full':(str_contains($jt,'part')?'part':'other'));
        ?>
        <div class="arow">
            <div class="arow-icon">💼</div>
            <div class="arow-body">
                <h4><?php echo htmlspecialchars($job['job_title']); ?></h4>
                <div class="arow-meta">
                    <?php if($job['location']): ?><span>📍 <?php echo htmlspecialchars($job['location']); ?></span><?php endif; ?>
                    <span><span class="chip <?php echo $tc; ?>"><?php echo htmlspecialchars($job['type']??''); ?></span></span>
                    <?php if($job['category']): ?><span>🏷 <?php echo htmlspecialchars($job['category']); ?></span><?php endif; ?>
                    <?php if($job['salary']): ?><span>💰 <?php echo htmlspecialchars($job['salary']); ?></span><?php endif; ?>
                    <?php if($job['deadline']): ?><span>⏰ <?php echo date('M j, Y', strtotime($job['deadline'])); ?></span><?php endif; ?>
                    <span>🗓 <?php echo date('M j, Y', strtotime($job['created_at'])); ?></span>
                </div>
                <?php if($job['description']): ?>
                <div class="arow-cover"><?php echo htmlspecialchars(mb_substr($job['description'],0,150)).(mb_strlen($job['description'])>150?'…':''); ?></div>
                <?php endif; ?>
            </div>
            <div class="arow-right">
                <span class="spill <?php echo $jst; ?>"><?php echo ucfirst($jst); ?></span>
                <span class="app-cnt"><?php echo $job['app_count']; ?> applicants</span>
                <?php if($jst==='pending'): ?>
                <a href="approve-job.php?id=<?php echo $job['job_id']; ?>&from=profile" style="font-size:11px;color:#16a34a;font-weight:700;text-decoration:none">✓ Approve</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

<?php endif; ?>

</div><!-- /right-col -->
</div><!-- /profile-layout -->

</div><!-- /content -->
</div><!-- /main -->
</body>
</html>
