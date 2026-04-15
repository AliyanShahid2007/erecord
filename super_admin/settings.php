<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('super_admin', '/index.php');
$pdo=getPDO();
$msg=''; $error='';
$admin=$pdo->query("SELECT * FROM super_admins LIMIT 1")->fetch();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='update') {
        $name=trim($_POST['name']??''); $phone=trim($_POST['phone']??'');
        if ($name) { $pdo->prepare("UPDATE super_admins SET name=?,phone=? WHERE id=?")->execute([$name,$phone,$admin['id']]); $msg='Settings saved!'; }
    } elseif ($a==='change_password') {
        $old=$_POST['old_password']??''; $new=$_POST['new_password']??''; $confirm=$_POST['confirm']??'';
        if (!password_verify($old,$admin['password'])) { $error='Wrong current password.'; }
        elseif ($new!==$confirm||strlen($new)<6) { $error='Passwords do not match or too short.'; }
        else { $pdo->prepare("UPDATE super_admins SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$admin['id']]); $msg='Password changed!'; }
    }
}

startPage('Super Admin Settings','System configuration');
?>
<?php if($msg):?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($msg)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif;?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:800px;">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-user-shield"></i> Super Admin Profile</div></div>
        <div class="card-body">
            <form method="POST"><input type="hidden" name="action" value="update">
                <div class="form-group"><label class="form-label">Name</label><input type="text" name="name" class="form-control" value="<?=htmlspecialchars($admin['name']??'')?>"></div>
                <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?=htmlspecialchars($admin['email']??'')?>" disabled></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?=htmlspecialchars($admin['phone']??'')?>"></div>
                <button type="submit" class="btn btn-primary w-full" style="width:100%;justify-content:center;">Save</button>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-lock"></i> Change Password</div></div>
        <div class="card-body">
            <form method="POST"><input type="hidden" name="action" value="change_password">
                <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="old_password" class="form-control" required></div>
                <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Confirm</label><input type="password" name="confirm" class="form-control" required></div>
                <button type="submit" class="btn btn-primary w-full" style="width:100%;justify-content:center;">Change Password</button>
            </form>
        </div>
    </div>
</div>
<?php endPage();?>
