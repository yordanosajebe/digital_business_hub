<?php
$pendingJ = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status='pending'")->fetchColumn();
$unverC   = (int)$pdo->query("SELECT COUNT(*) FROM company_profiles WHERE verified=0")->fetchColumn();
?>
<div class="topbar">
    <div class="topbar-left">
        <h1>Admin Control Center</h1>
        <p><?php echo date('l, F j, Y'); ?></p>
    </div>
    <div class="topbar-right">
        <?php if($pendingJ>0):?>
        <a href="admin-jobs.php?filter=pending" class="tb-badge">🔴 <?php echo $pendingJ;?> Pending Jobs</a>
        <?php endif;?>
        <?php if($unverC>0):?>
        <a href="admin-companies.php?filter=unverified" class="tb-badge warn">⚠️ <?php echo $unverC;?> Unverified</a>
        <?php endif;?>
        <div class="tb-av"><?php echo $initial;?></div>
    </div>
</div>
