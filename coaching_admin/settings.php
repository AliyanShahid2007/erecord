<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo=getPDO(); $cid=getCoachingId();

$coaching=$pdo->prepare("SELECT * FROM coachings WHERE id=?"); $coaching->execute([$cid]); $coaching=$coaching->fetch();
$admin=$pdo->prepare("SELECT * FROM users WHERE coaching_id=? AND role='coaching_admin' AND id=?"); $admin->execute([$cid,$_SESSION['user_id']]); $admin=$admin->fetch();

$msg=''; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='update_coaching') {
        $name=trim($_POST['name']??''); $phone=trim($_POST['phone']??''); $address=trim($_POST['address']??''); $city=trim($_POST['city']??'');
        if ($name) {
            $pdo->prepare("UPDATE coachings SET name=?,phone=?,address=?,city=? WHERE id=?")->execute([$name,$phone,$address,$city,$cid]);
            $msg='Coaching details updated!';
        }
    } elseif ($a==='change_password') {
        $old=$_POST['old_password']??''; $new=$_POST['new_password']??''; $confirm=$_POST['confirm_password']??'';
        if (!password_verify($old,$admin['password'])) { $error='Current password is incorrect.'; }
        elseif ($new!==$confirm) { $error='Passwords do not match.'; }
        elseif (strlen($new)<6) { $error='Password must be at least 6 characters.'; }
        else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['user_id']]);
            $msg='Password changed successfully!';
        }
    }
}

startPage('Settings','Manage coaching center settings');
?>
<?php if($msg):?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($msg)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif;?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-school"></i> Coaching Center Info</div></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="update_coaching">
                <div class="form-group"><label class="form-label">Center Name</label><input type="text" name="name" class="form-control" value="<?=htmlspecialchars($coaching['name']??'')?>"></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?=htmlspecialchars($coaching['phone']??'')?>"></div>
                <div class="form-group"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?=htmlspecialchars($coaching['city']??'')?>"></div>
                <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="3"><?=htmlspecialchars($coaching['address']??'')?></textarea></div>
                
                <div style="padding:16px;background:#f8fafc;border-radius:10px;margin-bottom:16px;font-size:13px;">
                    <div style="font-weight:600;margin-bottom:8px;color:var(--text-secondary);">Subscription Info</div>
                    <div>Plan: <strong style="color:var(--primary);"><?=strtoupper($coaching['subscription_plan']??'')?></strong></div>
                    <div>Expires: <strong><?=$coaching['subscription_expires']?date('d M Y',strtotime($coaching['subscription_expires'])):'N/A'?></strong></div>
                    <div>Status: <span class="badge badge-<?=$coaching['status']==='active'?'success':'secondary'?>"><?=ucfirst($coaching['status']??'')?></span></div>
                </div>
                
                <button type="submit" class="btn btn-primary w-full" style="width:100%;justify-content:center;"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>
    </div>
    
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-lock"></i> Change Password</div></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="old_password" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
                    <div class="form-group"><label class="form-label">Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                    <button type="submit" class="btn btn-primary w-full" style="width:100%;justify-content:center;"><i class="fas fa-key"></i> Change Password</button>
                </form>
            </div>
        </div>
        
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-user"></i> Account Info</div></div>
            <div class="card-body" style="font-size:13.5px;">
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">Name</span><strong><?=htmlspecialchars($_SESSION['name']??'')?></strong></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">Email</span><strong><?=htmlspecialchars($_SESSION['email']??'')?></strong></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;"><span style="color:var(--text-secondary);">Role</span><span class="badge badge-primary">Coaching Admin</span></div>
            </div>
        </div>
    </div>
</div>
<?php endPage();?>
