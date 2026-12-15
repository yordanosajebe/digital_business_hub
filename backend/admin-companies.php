<?php
require_once "auth.php";
require_once "db.php";
requireLogin();
requireRole("admin");

$name    = $_SESSION["name"] ?? "Admin";
$initial = strtoupper(substr($name, 0, 1));

$flash = null;
if (isset($_GET['msg'])) {
    $msgs = ['verified'=>['success','✅ Company verified.'],'deleted'=>['error','🗑 Company deleted.']];
    if (isset($msgs[$_GET['msg']])) $flash = $msgs[$_GET['msg']];
}

$filter = $_GET['filter'] ?? 'all';
$search = trim($_GET['search'] ?? '');

$where = "WHERE 1=1";
$params = [];
if ($filter === 'verified')   { $where .= " AND cp.verified=1"; }
if ($filter === 'unverified') { $where .= " AND cp.verified=0"; }
if ($search) { $where .= " AND (cp.company_name LIKE ? OR cp.industry LIKE ? OR u.email LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }

$stmt = $pdo->prepare("
    SELECT cp.company_id, cp.company_name, cp.industry, cp.location,
           cp.website, cp.description, cp.verified, cp.logo,
           u.email, u.first_name, u.last_name, u.created_at, u.user_id,
           (SELECT COUNT(*) FROM jobs WHERE company_id=cp.company_id AND status='approved') AS live_jobs,
           (SELECT COUNT(*) FROM jobs WHERE company_id=cp.company_id AND status='pending')  AS pending_jobs,
           (SELECT COUNT(*) FROM applications a JOIN jobs j ON a.job_id=j.job_id WHERE j.company_id=cp.company_id) AS total_apps
    FROM company_profiles cp
    JOIN users u ON u.user_id=cp.user_id
    $where
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$companies = $stmt->fetchAll();

$totalCo   = (int)$pdo->query("SELECT COUNT(*) FROM company_profiles")->fetchColumn();
$verifiedCo= (int)$pdo->query("SELECT COUNT(*) FROM company_profiles WHERE verified=1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Companies | Admin</title>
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
    <div><h2>🏢 Companies</h2><p>View all registered companies, verify them, and manage their profiles.</p></div>
</div>

<div class="mini-stats">
    <div class="ms total"><strong><?php echo $totalCo; ?></strong><span>Total</span></div>
    <div class="ms approved"><strong><?php echo $verifiedCo; ?></strong><span>Verified</span></div>
    <div class="ms pending"><strong><?php echo $totalCo-$verifiedCo; ?></strong><span>Unverified</span></div>
</div>

<div class="filter-bar">
    <form method="GET" class="search-form">
        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
        <input type="text" name="search" placeholder="Search company, industry, email..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">🔍</button>
        <?php if($search): ?><a href="admin-companies.php?filter=<?php echo $filter; ?>" class="clear-btn">✕</a><?php endif; ?>
    </form>
    <div class="filter-tabs">
        <?php foreach(['all'=>'All','verified'=>'✅ Verified','unverified'=>'⚠️ Unverified'] as $k=>$v): ?>
        <a href="?filter=<?php echo $k; ?><?php echo $search?"&search=".urlencode($search):''; ?>" class="ftab <?php echo $filter===$k?'on':''; ?>"><?php echo $v; ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="table-card">
<?php if(empty($companies)): ?>
<div class="empty"><div class="ei">🏢</div><p>No companies found.</p></div>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Company</th>
            <th>Industry</th>
            <th>Location</th>
            <th>Contact</th>
            <th>Jobs</th>
            <th>Apps</th>
            <th>Joined</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach($companies as $i => $co):
        $ci = strtoupper(substr($co['company_name'],0,1));
    ?>
    <tr>
        <td class="num"><?php echo $i+1; ?></td>
        <td>
            <div class="user-cell">
                <div class="user-av company"><?php echo $ci; ?></div>
                <div>
                    <div class="cell-main"><?php echo htmlspecialchars($co['company_name']); ?></div>
                    <?php if($co['website']): ?><div class="cell-sub"><a href="<?php echo htmlspecialchars($co['website']); ?>" target="_blank" style="color:#2563eb">🌐 Website</a></div><?php endif; ?>
                </div>
            </div>
        </td>
        <td><?php echo htmlspecialchars($co['industry']??'—'); ?></td>
        <td><?php echo htmlspecialchars($co['location']??'—'); ?></td>
        <td>
            <div class="cell-main"><?php echo htmlspecialchars($co['first_name'].' '.$co['last_name']); ?></div>
            <div class="cell-sub"><?php echo htmlspecialchars($co['email']); ?></div>
        </td>
        <td>
            <span class="app-cnt"><?php echo $co['live_jobs']; ?> live</span>
            <?php if($co['pending_jobs']>0): ?><span class="status-pill pending" style="margin-left:4px"><?php echo $co['pending_jobs']; ?> pending</span><?php endif; ?>
        </td>
        <td><span class="app-cnt"><?php echo $co['total_apps']; ?></span></td>
        <td class="date-cell"><?php echo date('M j, Y', strtotime($co['created_at'])); ?></td>
        <td>
            <?php if($co['verified']): ?>
            <span class="status-pill approved">✅ Verified</span>
            <?php else: ?>
            <span class="status-pill pending">⚠️ Unverified</span>
            <?php endif; ?>
        </td>
        <td>
            <div class="action-btns">
                <?php if(!$co['verified']): ?>
                <a href="verify-company.php?id=<?php echo $co['company_id']; ?>" class="btn-ok">✓ Verify</a>
                <?php endif; ?>
                <button class="btn-view" onclick="showCompany(<?php echo htmlspecialchars(json_encode($co)); ?>)">👁 View</button>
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

<!-- Company Profile Modal -->
<div class="modal-overlay" id="coModal" onclick="if(event.target===this)closeModal()">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <div class="profile-header">
            <div class="profile-av-lg company" id="coAv"></div>
            <div>
                <h3 id="coName" style="font-size:18px;font-weight:800;color:#0f172a;margin-bottom:4px"></h3>
                <div id="coIndustry" style="font-size:13px;color:#64748b"></div>
            </div>
        </div>
        <div class="profile-grid" id="coGrid"></div>
        <div id="coDesc" style="margin-top:14px;background:#f8fafc;border-radius:8px;padding:14px;font-size:13px;color:#374151;line-height:1.7"></div>
    </div>
</div>

<script>
function showCompany(co) {
    document.getElementById('coAv').textContent       = co.company_name.charAt(0).toUpperCase();
    document.getElementById('coName').textContent     = co.company_name;
    document.getElementById('coIndustry').textContent = co.industry || 'No industry';
    document.getElementById('coGrid').innerHTML = `
        <div class="profile-field"><label>Contact Person</label><span>${co.first_name} ${co.last_name}</span></div>
        <div class="profile-field"><label>Email</label><span>${co.email}</span></div>
        <div class="profile-field"><label>Location</label><span>${co.location||'—'}</span></div>
        <div class="profile-field"><label>Website</label><span>${co.website?'<a href="'+co.website+'" target="_blank" style="color:#2563eb">'+co.website+'</a>':'—'}</span></div>
        <div class="profile-field"><label>Live Jobs</label><span>${co.live_jobs}</span></div>
        <div class="profile-field"><label>Total Applications</label><span>${co.total_apps}</span></div>
        <div class="profile-field"><label>Joined</label><span>${co.created_at.substring(0,10)}</span></div>
        <div class="profile-field"><label>Status</label><span>${co.verified=='1'?'✅ Verified':'⚠️ Unverified'}</span></div>
    `;
    document.getElementById('coDesc').innerHTML = co.description ? '<strong>About:</strong><br>' + co.description : '<em style="color:#94a3b8">No description provided.</em>';
    document.getElementById('coModal').classList.add('open');
}
function closeModal() {
    document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('open'));
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });
</script>
</body>
</html>
