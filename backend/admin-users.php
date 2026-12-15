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
if ($filter === 'student') { $where .= " AND u.role='student'"; }
if ($filter === 'company') { $where .= " AND u.role='company'"; }
if ($filter === 'admin')   { $where .= " AND u.role='admin'"; }
if ($search) { $where .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR u.username LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]); }

$stmt = $pdo->prepare("
    SELECT u.user_id, u.first_name, u.middle_name, u.last_name, u.email,
           u.username, u.role, u.created_at,
           sp.university, sp.department, sp.skills, sp.bio, sp.cv_file,
           sp.graduation_year, sp.profile_photo,
           cp.company_name, cp.industry
    FROM users u
    LEFT JOIN student_profiles sp ON sp.user_id=u.user_id
    LEFT JOIN company_profiles cp ON cp.user_id=u.user_id
    $where
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll();

$counts = $pdo->query("SELECT role, COUNT(*) AS cnt FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Users | Admin</title>
<?php include 'admin-style.php'; ?>
</head>
<body>
<?php include 'admin-sidebar.php'; ?>
<div class="main">
<?php include 'admin-topbar.php'; ?>
<div class="content">

<div class="page-header">
    <div><h2>👥 Users</h2><p>View all students, companies, and admins. Click any user to see their full profile.</p></div>
</div>

<div class="mini-stats">
    <div class="ms total"><strong><?php echo array_sum($counts); ?></strong><span>Total</span></div>
    <div class="ms approved"><strong><?php echo $counts['student']??0; ?></strong><span>Students</span></div>
    <div class="ms pending"><strong><?php echo $counts['company']??0; ?></strong><span>Companies</span></div>
    <div class="ms rejected"><strong><?php echo $counts['admin']??0; ?></strong><span>Admins</span></div>
</div>

<div class="filter-bar">
    <form method="GET" class="search-form">
        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
        <input type="text" name="search" placeholder="Search name, email, username..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit">🔍</button>
        <?php if($search): ?><a href="admin-users.php?filter=<?php echo $filter; ?>" class="clear-btn">✕</a><?php endif; ?>
    </form>
    <div class="filter-tabs">
        <?php foreach(['all'=>'All','student'=>'🎓 Students','company'=>'🏢 Companies','admin'=>'🔐 Admins'] as $k=>$v): ?>
        <a href="?filter=<?php echo $k; ?><?php echo $search?"&search=".urlencode($search):''; ?>" class="ftab <?php echo $filter===$k?'on':''; ?>"><?php echo $v; ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="table-card">
<?php if(empty($users)): ?>
<div class="empty"><div class="ei">👥</div><p>No users found.</p></div>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>User</th>
            <th>Username</th>
            <th>Role</th>
            <th>Details</th>
            <th>Joined</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach($users as $i => $u):
        $ui   = strtoupper(substr($u['first_name'],0,1));
        $role = $u['role'];
        $fullName = trim($u['first_name'].' '.($u['middle_name']??'').' '.$u['last_name']);
    ?>
    <tr>
        <td class="num"><?php echo $i+1; ?></td>
        <td>
            <div class="user-cell">
                <div class="user-av <?php echo $role; ?>"><?php echo $ui; ?></div>
                <div>
                    <div class="cell-main"><?php echo htmlspecialchars($fullName); ?></div>
                    <div class="cell-sub"><?php echo htmlspecialchars($u['email']); ?></div>
                </div>
            </div>
        </td>
        <td style="color:#64748b;font-size:12px">@<?php echo htmlspecialchars($u['username']); ?></td>
        <td><span class="role-pill <?php echo $role; ?>"><?php echo ucfirst($role); ?></span></td>
        <td>
            <?php if($role==='student' && $u['university']): ?>
            <div class="cell-main"><?php echo htmlspecialchars($u['university']); ?></div>
            <div class="cell-sub"><?php echo htmlspecialchars($u['department']??''); ?></div>
            <?php elseif($role==='company' && $u['company_name']): ?>
            <div class="cell-main"><?php echo htmlspecialchars($u['company_name']); ?></div>
            <div class="cell-sub"><?php echo htmlspecialchars($u['industry']??''); ?></div>
            <?php else: ?>
            <span style="color:#94a3b8;font-size:12px">—</span>
            <?php endif; ?>
        </td>
        <td class="date-cell"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
        <td>
            <div class="action-btns">
                <a href="admin-user-profile.php?id=<?php echo $u['user_id']; ?>" class="btn-view">👁 Full Profile</a>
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

<!-- User Profile Modal -->
<div class="modal-overlay" id="userModal" onclick="if(event.target===this)closeModal()">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()">✕</button>
        <div class="profile-header">
            <div class="profile-av-lg" id="uAv"></div>
            <div>
                <h3 id="uName" style="font-size:18px;font-weight:800;color:#0f172a;margin-bottom:4px"></h3>
                <div id="uRole"></div>
            </div>
        </div>
        <div class="profile-grid" id="uGrid"></div>
        <div id="uSkills" style="margin-top:14px"></div>
        <div id="uBio" style="margin-top:12px"></div>
        <div id="uCV" style="margin-top:12px"></div>
    </div>
</div>

<script>
function showUser(u) {
    const role = u.role;
    const av   = document.getElementById('uAv');
    av.textContent = u.first_name.charAt(0).toUpperCase();
    av.className   = 'profile-av-lg ' + role;

    const fullName = [u.first_name, u.middle_name, u.last_name].filter(Boolean).join(' ');
    document.getElementById('uName').textContent = fullName;
    document.getElementById('uRole').innerHTML   = `<span class="role-pill ${role}">${role.charAt(0).toUpperCase()+role.slice(1)}</span>`;

    let grid = `
        <div class="profile-field"><label>Email</label><span>${u.email}</span></div>
        <div class="profile-field"><label>Username</label><span>@${u.username}</span></div>
        <div class="profile-field"><label>Joined</label><span>${u.created_at.substring(0,10)}</span></div>
    `;

    if (role === 'student') {
        grid += `
            <div class="profile-field"><label>University</label><span>${u.university||'—'}</span></div>
            <div class="profile-field"><label>Department</label><span>${u.department||'—'}</span></div>
            <div class="profile-field"><label>Graduation Year</label><span>${u.graduation_year||'—'}</span></div>
        `;
    } else if (role === 'company') {
        grid += `
            <div class="profile-field"><label>Company</label><span>${u.company_name||'—'}</span></div>
            <div class="profile-field"><label>Industry</label><span>${u.industry||'—'}</span></div>
        `;
    }

    document.getElementById('uGrid').innerHTML = grid;

    // Skills
    const skillsEl = document.getElementById('uSkills');
    if (role === 'student' && u.skills) {
        const tags = u.skills.split(',').map(s => s.trim()).filter(Boolean)
            .map(s => `<span class="skill-tag">${s}</span>`).join('');
        skillsEl.innerHTML = `<div style="font-size:11px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-bottom:8px">Skills</div><div class="skills-wrap">${tags}</div>`;
    } else { skillsEl.innerHTML = ''; }

    // Bio
    const bioEl = document.getElementById('uBio');
    if (role === 'student' && u.bio) {
        bioEl.innerHTML = `<div style="background:#f8fafc;border-radius:8px;padding:14px;font-size:13px;color:#374151;line-height:1.7"><strong>Bio:</strong><br>${u.bio}</div>`;
    } else { bioEl.innerHTML = ''; }

    // CV
    const cvEl = document.getElementById('uCV');
    if (role === 'student' && u.cv_file) {
        cvEl.innerHTML = `<a href="../upload/${u.cv_file}" target="_blank" class="cv-link">📄 Download CV / Resume</a>`;
    } else { cvEl.innerHTML = ''; }

    document.getElementById('userModal').classList.add('open');
}
function closeModal() {
    document.querySelectorAll('.modal-overlay').forEach(m => m.classList.remove('open'));
}
document.addEventListener('keydown', e => { if(e.key==='Escape') closeModal(); });
</script>
</body>
</html>
