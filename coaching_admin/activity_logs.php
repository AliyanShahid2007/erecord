<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole(['coaching_admin','super_admin'], '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$page=(int)($_GET['page']??1);
$limit=30;
$offset=($page-1)*$limit;

$module_filter=$_GET['module']??'';
$role_filter=$_GET['role']??'';
$search=$_GET['search']??'';

$where="WHERE 1=1";
$params=[];

if ($_SESSION['role']==='coaching_admin') {
    $where.=" AND al.coaching_id=?"; $params[]=$cid;
} elseif (isset($_GET['coaching_id'])) {
    $where.=" AND al.coaching_id=?"; $params[]=(int)$_GET['coaching_id'];
}

if ($module_filter) { $where.=" AND al.module=?"; $params[]=$module_filter; }
if ($role_filter) { $where.=" AND al.user_role=?"; $params[]=$role_filter; }
if ($search) { $where.=" AND (al.action LIKE ? OR al.description LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; }

$total_stmt=$pdo->prepare("SELECT COUNT(*) FROM activity_logs al $where");
$total_stmt->execute($params); $total=$total_stmt->fetchColumn();
$pages=ceil($total/$limit);

$stmt=$pdo->prepare("SELECT al.*,u.name as username FROM activity_logs al LEFT JOIN users u ON u.id=al.user_id $where ORDER BY al.created_at DESC LIMIT $limit OFFSET $offset");
$stmt->execute($params); $logs=$stmt->fetchAll();

// Get unique modules and roles for filter
$modules=$pdo->prepare("SELECT DISTINCT module FROM activity_logs WHERE module IS NOT NULL AND module!='' ".($_SESSION['role']==='coaching_admin'?"AND coaching_id=$cid":'')." ORDER BY module");
$modules->execute(); $modules=$modules->fetchAll(PDO::FETCH_COLUMN);

$role_icons=['coaching_admin'=>'🛡️','teacher'=>'👨‍🏫','student'=>'👨‍🎓','super_admin'=>'⚡'];
$module_colors=['students'=>'primary','teachers'=>'success','courses'=>'info','attendance'=>'warning','fees'=>'danger','exams'=>'purple','results'=>'secondary','assignments'=>'primary','materials'=>'info','notifications'=>'warning'];

startPage('Activity Logs','System activity audit trail');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-history" style="color:var(--primary);margin-right:8px;"></i>Activity Logs</h2>
        <p><?=number_format($total)?> total entries</p>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:12px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div style="flex:1;min-width:180px;">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" value="<?=htmlspecialchars($search)?>" placeholder="Search actions...">
            </div>
            <div>
                <label class="form-label">Module</label>
                <select name="module" class="form-control">
                    <option value="">All Modules</option>
                    <?php foreach($modules as $m):?>
                    <option value="<?=htmlspecialchars($m)?>" <?=$module_filter===$m?'selected':''?>><?=ucfirst($m)?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div>
                <label class="form-label">Role</label>
                <select name="role" class="form-control">
                    <option value="">All Roles</option>
                    <option value="coaching_admin" <?=$role_filter==='coaching_admin'?'selected':''?>>Admin</option>
                    <option value="teacher" <?=$role_filter==='teacher'?'selected':''?>>Teacher</option>
                    <option value="student" <?=$role_filter==='student'?'selected':''?>>Student</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="/<?=$_SESSION['role']==='super_admin'?'super_admin':'coaching_admin'?>/activity_logs.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>
</div>

<div class="card animate">
    <?php if(empty($logs)):?>
    <div class="empty-state" style="padding:40px;"><div class="empty-state-icon"><i class="fas fa-history"></i></div><h4>No activity logs found</h4></div>
    <?php else:?>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>Time</th><th>User</th><th>Role</th><th>Action</th><th>Description</th><th>Module</th><th>IP</th></tr></thead>
            <tbody>
                <?php foreach($logs as $log):?>
                <tr>
                    <td style="font-size:12px;color:var(--text-secondary);white-space:nowrap;"><?=date('d M y, h:i A',strtotime($log['created_at']))?></td>
                    <td style="font-weight:600;font-size:13px;"><?=htmlspecialchars($log['username']??'System')?></td>
                    <td><?php $role=$log['user_role']??''; echo ($role_icons[$role]??'•').' <span class="badge badge-secondary" style="font-size:10px;">'.ucfirst(str_replace('_',' ',$role)).'</span>'; ?></td>
                    <td style="font-weight:600;font-size:13px;"><?=htmlspecialchars($log['action']??'')?></td>
                    <td style="font-size:12.5px;color:var(--text-secondary);max-width:250px;"><?=htmlspecialchars($log['description']??'')?></td>
                    <td>
                        <?php if($log['module']):?>
                        <span class="badge badge-<?=$module_colors[$log['module']]??'secondary'?>" style="font-size:10px;"><?=ucfirst($log['module'])?></span>
                        <?php else:?>—<?php endif;?>
                    </td>
                    <td style="font-size:11.5px;color:var(--text-secondary);"><?=htmlspecialchars($log['ip_address']??'')?></td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if($pages>1):?>
    <div style="padding:14px 20px;display:flex;gap:6px;justify-content:center;border-top:1px solid var(--border);">
        <?php for($p=max(1,$page-3);$p<=min($pages,$page+3);$p++):?>
        <a href="?page=<?=$p?><?=$module_filter?'&module='.urlencode($module_filter):''?><?=$role_filter?'&role='.urlencode($role_filter):''?><?=$search?'&search='.urlencode($search):''?>" 
           class="btn btn-sm <?=$p==$page?'btn-primary':'btn-secondary'?>"><?=$p?></a>
        <?php endfor;?>
    </div>
    <?php endif;?>
    <?php endif;?>
</div>

<?php endPage();?>
