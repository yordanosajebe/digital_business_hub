<?php
/* Shared admin sidebar — included in all admin pages */
$currentPage = basename($_SERVER['PHP_SELF']);

$pendingJobsBadge = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status='pending'")->fetchColumn();
$unverifiedBadge  = (int)$pdo->query("SELECT COUNT(*) FROM company_profiles WHERE verified=0")->fetchColumn();
?>
<aside class="sidebar">
    <div class="sb-logo">
        <div class="sb-logo-icon">🏢</div>
        <div class="sb-logo-text"><h2>Digital Hub</h2><p>Admin Center</p></div>
    </div>
    <div class="sb-profile">
        <div class="sb-av"><?php echo $initial; ?></div>
        <div class="sb-profile-info">
            <h4><?php echo htmlspecialchars($name); ?></h4>
            <span>Super Administrator</span>
        </div>
    </div>
    <div class="sb-section">Main</div>
    <nav class="sb-nav">
        <a href="admin-dashboard.php"    class="<?php echo $currentPage==='admin-dashboard.php'?'on':''; ?>"><span class="ic">🏠</span> Overview</a>
        <a href="admin-jobs.php"         class="<?php echo $currentPage==='admin-jobs.php'?'on':''; ?>">
            <span class="ic">📋</span> Job Approvals
            <?php if($pendingJobsBadge>0):?><span class="nb"><?php echo $pendingJobsBadge;?></span><?php endif;?>
        </a>
        <a href="admin-companies.php"    class="<?php echo $currentPage==='admin-companies.php'?'on':''; ?>">
            <span class="ic">🏢</span> Companies
            <?php if($unverifiedBadge>0):?><span class="nb warn"><?php echo $unverifiedBadge;?></span><?php endif;?>
        </a>
        <a href="admin-users.php"        class="<?php echo $currentPage==='admin-users.php'?'on':''; ?>"><span class="ic">👥</span> Users</a>
        <a href="admin-applications.php" class="<?php echo $currentPage==='admin-applications.php'?'on':''; ?>"><span class="ic">📬</span> Applications</a>
    </nav>
    <div class="sb-divider"></div>
    <div class="sb-bottom">
        <a href="logout.php"><span class="ic">🚪</span> Logout</a>
    </div>
</aside>
