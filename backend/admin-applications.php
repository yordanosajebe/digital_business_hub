<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("admin");

$name    = $_SESSION["name"] ?? "Admin";
$initial = strtoupper(substr($name, 0, 1));

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$where = "WHERE 1=1";
$params = [];
if ($filter === 'pending')  { $where .= " AND a.status='pending'"; }
if ($filter === 'approved') { $where .= " AND a.status='approved'"; }
if ($filter === 'rejected') { $where .= " AND a.status='rejected'"; }
if ($search) {
    $where .= " AND (j.job_title LIKE ? OR CONCAT(u.first_name,' ',u.last_name) LIKE ? OR cp.company_name LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%"]);
}

$stmt = $pdo->prepare("
    SELECT a.application_id, a.status, a.applied_at, a.cover_letter,
           j.job_title, j.type, j.location,
           CONCAT(u.first_name,' ',u.last_name) AS student_name,
           u.email AS student_email,
           COALESCE(cp.company_name,'Unknown') AS company_name,
           sp.university, sp.cv_file
    FROM applications a
    JOIN jobs j ON a.job_id=j.job_id
    JOIN users u ON a.student_id=u.user_id
    LEFT JOIN company_profiles cp ON cp.company_id=j.company_id
    LEFT JOIN student_profiles sp ON sp.user_id=u.user_id
    $where
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$apps = $stmt->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) AS cnt FROM applications GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Applications | Admin</title>
<?php include 'admin-style.php'; ?>
</head>
<body>
<?php include 'admin-sidebar.php'; ?>
<div class="main">
<?php include 'admin-topbar.php'; ?>
<div class="content">

<div class="page-header">
    <div><h2>📬 All Applications</h2><p>Monitor every application across the platform.</p></div>
</div>

<div class="mini-stats">
    <div class="ms total"><strong><?php echo array_sum($counts); ?></strong><span>Total</span></div>
    <div class="ms pending"><strong><?php echo $counts['pending']??0; ?></strong><span>Pending</span></div>
    <div class="ms approved"><strong><?php echo $counts['approved']??0; ?></strong><span>Approved</span></div>
    <div class="ms rejected"><strong><?php echo $counts['rejected']??0; ?></strong><span>Rejected</span></div>
</div>

<div class="filter-bar">
    <form method="GET" class="search-form">
        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
        <input type="text" name="search" placeholder="Search student, job, company..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">🔍</button>
        <?php if($search): ?><a href="admin-applications.php?filter=<?php echo $filter; ?>" class="clear-btn">✕</a><?php endif; ?>
    </form>
    <div class="filter-tabs">
        <?php foreach(['all'=>'All','pending'=>'⏳ Pending','approved'=>'✅ Approved','rejected'=>'❌ Rejected'] as $k=>$v): ?>
        <a href="?filter=<?php echo $k; ?><?php echo $search?"&search=".urlencode($search):''; ?>" class="ftab <?php echo $filter===$k?'on':''; ?>"><?php echo $v; ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="table-card">
<?php if(empty($apps)): ?>
<div class="empty"><div class="ei">📭</div><p>No applications found.</p></div>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Student</th>
            <th>Job</th>
            <th>Company</th>
            <th>Type</th>
            <th>Applied</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach($apps as $i => $app):
        $st = strtolower($app['status']);
        $ai = strtoupper(substr($app['student_name'],0,1));
        $jt = strtolower(str_replace(['-',' '],'', $app['type']??''));
        $tc = str_contains($jt,'intern')?'intern':(str_contains($jt,'full')?'full':(str_contains($jt,'part')?'part':'other'));
    ?>
    <tr>
        <td class="num"><?php echo $i+1; ?></td>
        <td>
            <div class="user-cell">
                <div class="user-av student"><?php echo $ai; ?></div>
                <div>
                    <div class="cell-main"><?php echo htmlspecialchars($app['student_name']); ?></div>
                    <div class="cell-sub"><?php echo htmlspecialchars($app['student_email']); ?></div>
                </div>
            </div>
        </td>
        <td>
            <div class="cell-main"><?php echo htmlspecialchars($app['job_title']); ?></div>
            <div class="cell-sub">📍 <?php echo htmlspecialchars($app['location']??''); ?></div>
        </td>
        <td><?php echo htmlspecialchars($app['company_name']); ?></td>
        <td><span class="chip <?php echo $tc; ?>"><?php echo htmlspecialchars($app['type']??'—'); ?></span></td>
        <td class="date-cell"><?php echo date('M j, Y', strtotime($app['applied_at'])); ?></td>
        <td><span class="status-pill <?php echo $st; ?>"><?php echo ucfirst($st); ?></span></td>
        <td>
            <div class="action-btns">
                <button class="btn-view" onclick="showApp(<?php echo htmlspecialchars(json_encode($app)); ?>)">👁 View</button>
                <?php if($app['cv_file']): ?>
                <a href="../upload/<?php echo urlencode($app['cv_file']); ?>" target="_blank" class="btn-blue">📄 CV</a>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>

</div>
</div>

<!-- Application Detail Modal -->
<div class="modal-overlay" id="appModal" onclick="if(event.target===this)closeModal()">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <div class="profile-header">
            <div class="profile-av-lg student" id="appAv"></div>
            <div>
                <h3 id="appStudent" style="font-size:18px;font-weight:800;color:#0f172a;margin-bottom:4px"></h3>
                <div id="appJob" style="font-size:13px;color:#64748b"></div>
            </div>
        </div>
        <div class="profile-grid" id="appGrid"></div>
        <div id="appCover" style="margin-top:14px;background:#f8fafc;border-radius:8px;padding:14px;font-size:13px;color:#374151;line-height:1.7"></div>
        <div id="appCVLink" style="margin-top:12px"></div>
    </div>
</div>

<script>
function showApp(app) {
    document.getElementById('appAv').textContent      = app.student_name.charAt(0).toUpperCase();
    document.getElementById('appStudent').textContent = app.student_name;
    document.getElementById('appJob').textContent     = app.job_title + ' @ ' + app.company_name;
    document.getElementById('appGrid').innerHTML = `
        <div class="profile-field"><label>Email</label><span>${app.student_email}</span></div>
        <div class="profile-field"><label>University</label><span>${app.university||'—'}</span></div>
        <div class="profile-field"><label>Job Type</label><span>${app.type||'—'}</span></div>
        <div class="profile-field"><label>Location</label><span>${app.location||'—'}</span></div>
        <div class="profile-field"><label>Applied</label><span>${app.applied_at.substring(0,10)}</span></div>
        <div class="profile-field"><label>Status</label><span class="status-pill ${app.status.toLowerCase()}">${app.status.charAt(0).toUpperCase()+app.status.slice(1)}</span></div>
    `;
    document.getElementById('appCover').innerHTML = app.cover_letter
        ? '<strong>Cover Letter:</strong><br>' + app.cover_letter
        : '<em style="color:#94a3b8">No cover letter provided.</em>';
    document.getElementById('appCVLink').innerHTML = app.cv_file
        ? `<a href="../upload/${app.cv_file}" target="_blank" class="cv-link">📄 Download CV / Resume</a>`
        : '';
    document.getElementById('appModal').classList.add('open');
}
function closeModal() {
    document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('open'));
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });
</script>
</body>
</html>
