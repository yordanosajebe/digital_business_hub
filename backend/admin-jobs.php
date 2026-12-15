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
        'approved' => ['success','✅ Job approved and is now live.'],
        'rejected' => ['error',  '❌ Job rejected.'],
    ];
    if (isset($msgs[$_GET['msg']])) $flash = $msgs[$_GET['msg']];
}

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$where = "WHERE 1=1";
$params = [];
if ($filter === 'pending')  { $where .= " AND j.status='pending'";  }
if ($filter === 'approved') { $where .= " AND j.status='approved'"; }
if ($filter === 'rejected') { $where .= " AND j.status='rejected'"; }
if ($search) { $where .= " AND (j.job_title LIKE ? OR cp.company_name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$stmt = $pdo->prepare("
    SELECT j.job_id, j.job_title, j.type, j.location, j.status, j.created_at,
           j.salary, j.deadline, j.category, j.description,
           COALESCE(cp.company_name,'Unknown') AS company_name,
           (SELECT COUNT(*) FROM applications WHERE job_id=j.job_id) AS app_count
    FROM jobs j
    LEFT JOIN company_profiles cp ON cp.company_id=j.company_id
    $where
    ORDER BY FIELD(j.status,'pending','approved','rejected'), j.created_at DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$counts = $pdo->query("SELECT status, COUNT(*) AS cnt FROM jobs GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$pendingCount  = (int)($counts['pending']  ?? 0);
$approvedCount = (int)($counts['approved'] ?? 0);
$rejectedCount = (int)($counts['rejected'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Job Approvals | Admin</title>
<?php include 'admin-style.php'; ?>
</head>
<body>
<?php include 'admin-sidebar.php'; ?>
<div class="main">
<?php include 'admin-topbar.php'; ?>
<div class="content">

<?php if($flash): ?>
<div class="flash <?php echo $flash[0]; ?>"><?php echo $flash[1]; ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h2>📋 Job Approvals</h2>
        <p>Review and approve or reject job postings from companies.</p>
    </div>
</div>

<!-- Stats -->
<div class="mini-stats">
    <div class="ms pending"><strong><?php echo $pendingCount; ?></strong><span>Pending</span></div>
    <div class="ms approved"><strong><?php echo $approvedCount; ?></strong><span>Approved</span></div>
    <div class="ms rejected"><strong><?php echo $rejectedCount; ?></strong><span>Rejected</span></div>
    <div class="ms total"><strong><?php echo $pendingCount+$approvedCount+$rejectedCount; ?></strong><span>Total</span></div>
</div>

<!-- Filters -->
<div class="filter-bar">
    <form method="GET" class="search-form">
        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
        <input type="text" name="search" placeholder="Search job title or company..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">🔍</button>
        <?php if($search): ?><a href="admin-jobs.php?filter=<?php echo $filter; ?>" class="clear-btn">✕</a><?php endif; ?>
    </form>
    <div class="filter-tabs">
        <?php foreach(['all'=>'All','pending'=>'⏳ Pending','approved'=>'✅ Approved','rejected'=>'❌ Rejected'] as $k=>$v): ?>
        <a href="?filter=<?php echo $k; ?><?php echo $search?"&search=".urlencode($search):''; ?>"
           class="ftab <?php echo $filter===$k?'on':''; ?>"><?php echo $v; ?></a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Table -->
<div class="table-card">
    <?php if(empty($jobs)): ?>
    <div class="empty"><div class="ei">📋</div><p>No jobs found.</p></div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Job Title</th>
                <th>Company</th>
                <th>Type</th>
                <th>Location</th>
                <th>Apps</th>
                <th>Posted</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($jobs as $i => $job):
            $st = strtolower($job['status']);
            $jt = strtolower(str_replace(['-',' '],'', $job['type']??''));
            $tc = str_contains($jt,'intern')?'intern':(str_contains($jt,'full')?'full':(str_contains($jt,'part')?'part':'other'));
        ?>
        <tr>
            <td class="num"><?php echo $i+1; ?></td>
            <td>
                <div class="cell-main"><?php echo htmlspecialchars($job['job_title']); ?></div>
                <?php if($job['salary']): ?><div class="cell-sub">💰 <?php echo htmlspecialchars($job['salary']); ?></div><?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($job['company_name']); ?></td>
            <td><span class="chip <?php echo $tc; ?>"><?php echo htmlspecialchars($job['type']??'—'); ?></span></td>
            <td><?php echo htmlspecialchars($job['location']??'—'); ?></td>
            <td><span class="app-cnt"><?php echo $job['app_count']; ?></span></td>
            <td class="date-cell"><?php echo date('M j, Y', strtotime($job['created_at'])); ?></td>
            <td><span class="status-pill <?php echo $st; ?>"><?php echo ucfirst($st); ?></span></td>
            <td>
                <div class="action-btns">
                    <?php if($st !== 'approved'): ?>
                    <a href="approve-job.php?id=<?php echo $job['job_id']; ?>&from=jobs" class="btn-ok">✓</a>
                    <?php endif; ?>
                    <?php if($st !== 'rejected'): ?>
                    <a href="reject-job.php?id=<?php echo $job['job_id']; ?>&from=jobs" class="btn-no">✕</a>
                    <?php endif; ?>
                    <button class="btn-view" onclick="showDesc(<?php echo $job['job_id']; ?>, '<?php echo htmlspecialchars(addslashes($job['job_title'])); ?>', '<?php echo htmlspecialchars(addslashes($job['description']??'')); ?>')">👁</button>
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

<!-- Description Modal -->
<div class="modal-overlay" id="descModal" onclick="if(event.target===this)closeModal()">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <h3 id="modalTitle" style="margin-bottom:14px;color:#0f172a"></h3>
        <div id="modalDesc" style="font-size:14px;color:#374151;line-height:1.8;white-space:pre-wrap;max-height:400px;overflow-y:auto"></div>
    </div>
</div>

<script>
function showDesc(id, title, desc) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalDesc').textContent  = desc || 'No description provided.';
    document.getElementById('descModal').classList.add('open');
}
function closeModal() {
    document.getElementById('descModal').classList.remove('open');
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });
</script>
</body>
</html>
