<?php
require_once "auth.php";
require_once "db.php";

requireLogin();
requireRole("student");

$user_id = $_SESSION["user_id"];
$name    = $_SESSION["name"] ?? "Student";

/* =========================
   FETCH APPLICATIONS (PDO)
========================= */
$stmt = $pdo->prepare("
    SELECT a.application_id, j.job_title AS title, j.location, j.type AS job_type,
           a.status, a.applied_at, a.cover_letter
    FROM applications a
    JOIN jobs j ON a.job_id = j.job_id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");
$stmt->execute([$user_id]);
$applications = $stmt->fetchAll();

$total    = count($applications);
$pending  = count(array_filter($applications, fn($r) => strtolower($r['status']) === 'pending'));
$approved = count(array_filter($applications, fn($r) => strtolower($r['status']) === 'approved'));
$rejected = count(array_filter($applications, fn($r) => strtolower($r['status']) === 'rejected'));
$initials = strtoupper(substr($name, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Applications | Digital Business Hub</title>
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
.stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
@media(max-width:700px){.stats-row{grid-template-columns:repeat(2,1fr)}}
.stat-card{background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);padding:20px 22px;display:flex;align-items:center;gap:16px}
.stat-icon{width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
.stat-icon.total{background:#eff6ff}
.stat-icon.pending{background:#fffbeb}
.stat-icon.approved{background:#f0fdf4}
.stat-icon.rejected{background:#fef2f2}
.stat-info strong{display:block;font-size:26px;font-weight:700;color:#1e293b;line-height:1}
.stat-info span{font-size:12px;color:#64748b;margin-top:3px;display:block}
.filter-tabs{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap}
.filter-tab{padding:8px 20px;border-radius:99px;border:1.5px solid #e2e8f0;background:#fff;color:#64748b;font-size:13px;font-weight:600;cursor:pointer;transition:all .18s}
.filter-tab:hover{border-color:#2563eb;color:#2563eb}
.filter-tab.active{background:#2563eb;border-color:#2563eb;color:#fff}
.table-card{background:#fff;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.07);overflow:hidden}
.table-card table{width:100%;border-collapse:collapse}
.table-card thead th{background:#f8fafc;padding:13px 16px;text-align:left;font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.05em;border-bottom:1px solid #f1f5f9}
.table-card tbody td{padding:14px 16px;border-bottom:1px solid #f8fafc;font-size:14px;color:#374151;vertical-align:middle}
.table-card tbody tr:last-child td{border-bottom:none}
.table-card tbody tr{transition:background .15s}
.table-card tbody tr:hover{background:#f8faff}
.badge{display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:99px;font-size:12px;font-weight:700;text-transform:capitalize}
.badge.pending{background:#fffbeb;color:#d97706;border:1px solid #fde68a}
.badge.approved{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.badge.rejected{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.cover-preview{max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#64748b;font-size:13px;cursor:default}
.type-badge{display:inline-block;padding:3px 10px;border-radius:6px;font-size:11px;font-weight:600;background:#eff6ff;color:#2563eb}
.empty-state{text-align:center;padding:64px 24px}
.empty-state .empty-icon{font-size:64px;margin-bottom:16px}
.empty-state h3{margin:0 0 8px;font-size:18px;color:#1e293b}
.empty-state p{margin:0 0 20px;color:#64748b;font-size:14px}
.empty-state a{display:inline-block;padding:11px 28px;background:#2563eb;color:#fff;border-radius:10px;text-decoration:none;font-weight:600;font-size:14px;transition:opacity .18s}
.empty-state a:hover{opacity:.88}
</style>
</head>
<body class="dashboard-body">
<div class="dashboard-layout">
    <aside class="dashboard-sidebar">
        <div class="sidebar-brand"><h2>Digital Hub</h2><p>Student Portal</p></div>
        <nav class="sidebar-menu">
            <a href="student-dashboard.php">🏠 Dashboard</a>
            <a href="profile.php">👤 My Profile</a>
            <a href="resume.php">📄 CV / Resume</a>
            <a href="job.php">💼 Opportunities</a>
            <a href="applications.php" class="active">📬 Applications</a>
            <a href="student-resources.php">🎓 Resources</a>
            <a href="logout.php">🚪 Logout</a>
        </nav>
    </aside>
    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div>
                <h1>My Applications</h1>
                <p>Track every opportunity you've applied for.</p>
            </div>
            <div class="avatar-box"><?php echo $initials; ?></div>
        </header>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card"><div class="stat-icon total">📬</div><div class="stat-info"><strong><?php echo $total; ?></strong><span>Total Applied</span></div></div>
            <div class="stat-card"><div class="stat-icon pending">⏳</div><div class="stat-info"><strong><?php echo $pending; ?></strong><span>Pending</span></div></div>
            <div class="stat-card"><div class="stat-icon approved">✅</div><div class="stat-info"><strong><?php echo $approved; ?></strong><span>Approved</span></div></div>
            <div class="stat-card"><div class="stat-icon rejected">❌</div><div class="stat-info"><strong><?php echo $rejected; ?></strong><span>Rejected</span></div></div>
        </div>

        <?php if ($total === 0): ?>
        <div class="table-card">
            <div class="empty-state">
                <div class="empty-icon">📭</div>
                <h3>No applications yet</h3>
                <p>You haven't applied to any opportunities. Start exploring jobs and internships!</p>
                <a href="job.php">Browse Opportunities →</a>
            </div>
        </div>
        <?php else: ?>

        <!-- Filter tabs -->
        <div class="filter-tabs">
            <button class="filter-tab active" onclick="filterApps('all',this)">All <span style="background:#e2e8f0;color:#64748b;border-radius:99px;padding:1px 8px;font-size:11px;margin-left:4px"><?php echo $total; ?></span></button>
            <button class="filter-tab" onclick="filterApps('pending',this)">⏳ Pending <span style="background:#fffbeb;color:#d97706;border-radius:99px;padding:1px 8px;font-size:11px;margin-left:4px"><?php echo $pending; ?></span></button>
            <button class="filter-tab" onclick="filterApps('approved',this)">✅ Approved <span style="background:#f0fdf4;color:#16a34a;border-radius:99px;padding:1px 8px;font-size:11px;margin-left:4px"><?php echo $approved; ?></span></button>
            <button class="filter-tab" onclick="filterApps('rejected',this)">❌ Rejected <span style="background:#fef2f2;color:#dc2626;border-radius:99px;padding:1px 8px;font-size:11px;margin-left:4px"><?php echo $rejected; ?></span></button>
        </div>

        <div class="table-card">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Job Title</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Date Applied</th>
                        <th>Cover Letter</th>
                    </tr>
                </thead>
                <tbody id="appTableBody">
                <?php foreach ($applications as $i => $row):
                    $status  = strtolower($row['status']);
                    $clFull  = $row['cover_letter'] ?? '';
                    $clShort = mb_strlen($clFull) > 60 ? mb_substr($clFull, 0, 60) . '…' : $clFull;
                    $date    = date('M j, Y', strtotime($row['applied_at']));
                    $icons   = ['pending'=>'⏳','approved'=>'✅','rejected'=>'❌'];
                ?>
                <tr data-status="<?php echo $status; ?>">
                    <td style="color:#94a3b8;font-size:13px"><?php echo $i+1; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['title']); ?></strong></td>
                    <td>📍 <?php echo htmlspecialchars($row['location'] ?? '—'); ?></td>
                    <td><span class="type-badge"><?php echo htmlspecialchars($row['job_type'] ?? '—'); ?></span></td>
                    <td><span class="badge <?php echo $status; ?>"><?php echo ($icons[$status] ?? '') . ' ' . ucfirst($status); ?></span></td>
                    <td style="color:#64748b;font-size:13px"><?php echo $date; ?></td>
                    <td>
                        <?php if ($clFull): ?>
                            <span class="cover-preview" title="<?php echo htmlspecialchars($clFull); ?>"><?php echo htmlspecialchars($clShort); ?></span>
                        <?php else: ?>
                            <span style="color:#cbd5e1;font-size:13px">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </main>
</div>
<script>
function filterApps(status, btn) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('#appTableBody tr').forEach(row => {
        row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
    });
}
</script>
</body>
</html>
