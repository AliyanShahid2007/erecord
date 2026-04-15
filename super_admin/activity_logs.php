<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('super_admin', '/index.php');
$pdo=getPDO();
$logs=$pdo->query("SELECT al.*,COALESCE(u.name,sa.name,'System') as user_name FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id AND al.user_role!='super_admin' LEFT JOIN super_admins sa ON sa.id=al.user_id AND al.user_role='super_admin' ORDER BY al.created_at DESC LIMIT 500")->fetchAll();

startPage('Activity Logs','Global system activity');
?>
<div class="page-header"><div class="page-header-left"><h2><i class="fas fa-history" style="color:var(--primary);margin-right:8px;"></i>Global Activity Logs</h2></div></div>
<div class="card">
    <div class="card-header"><div class="card-title"></div><div class="search-box"><i class="fas fa-search search-icon"></i><input type="text" placeholder="Search..." data-search="logsTable"></div></div>
    <div class="table-responsive">
        <table class="custom-table" id="logsTable">
            <thead><tr><th>Time</th><th>User</th><th>Role</th><th>Action</th><th>Module</th><th>IP</th></tr></thead>
            <tbody>
                <?php foreach($logs as $l):?>
                <tr>
                    <td style="font-size:12px;white-space:nowrap;color:var(--text-secondary);"><?=date('d M Y H:i',strtotime($l['created_at']))?></td>
                    <td style="font-weight:600;"><?=htmlspecialchars($l['user_name'])?></td>
                    <td><span class="badge badge-secondary"><?=ucwords(str_replace('_',' ',$l['user_role']??''))?></span></td>
                    <td style="font-weight:600;font-size:13px;"><?=htmlspecialchars($l['action'])?></td>
                    <td><span class="badge badge-info"><?=ucfirst($l['module']??'system')?></span></td>
                    <td style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($l['ip_address']??'')?></td>
                </tr>
                <?php endforeach;?>
                <?php if(empty($logs)):?><tr><td colspan="6"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-history"></i></div><h4>No logs yet</h4></div></td></tr><?php endif;?>
            </tbody>
        </table>
    </div>
</div>
<?php endPage();?>
