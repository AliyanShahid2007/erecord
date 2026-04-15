<?php
define('BASEPATH', __DIR__);
define('BASE_URL', '/erecord/');
require_once BASEPATH . '/../includes/auth.php';
require_once BASEPATH . '/../includes/layout.php';
requireRole('super_admin', BASE_URL . 'index.php');
$pdo=getPDO();
$id=(int)($_GET['id']??0);
if (!$id) { header("Location: " . BASE_URL . "super_admin/coachings.php"); exit; }
$coaching=$pdo->prepare("SELECT * FROM coachings WHERE id=?"); $coaching->execute([$id]); $coaching=$coaching->fetch();
if (!$coaching) { header("Location: " . BASE_URL . "super_admin/coachings.php"); exit; }
$msg=''; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name=trim($_POST['name']??''); $phone=trim($_POST['phone']??'');
    $address=trim($_POST['address']??''); $city=trim($_POST['city']??'');
    $plan=$_POST['subscription_plan']??'standard'; $expires=$_POST['subscription_expires']??null;
    $status=$_POST['status']??'active'; $limit=(int)($_POST['total_students_limit']??500);
    if ($name) {
        $pdo->prepare("UPDATE coachings SET name=?,phone=?,address=?,city=?,subscription_plan=?,subscription_expires=?,status=?,total_students_limit=? WHERE id=?")
            ->execute([$name,$phone,$address,$city,$plan,$expires?:null,$status,$limit,$id]);
        logActivity('Updated coaching',"Updated: $name",'coachings',$id);
        $msg="Coaching center '$name' updated!";
    }
}
startPage('Edit Coaching Center','Update coaching center information');
?>
<?php if($msg):?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($msg)?></div><?php endif;?>
<div class="breadcrumb"><a href="<?= BASE_URL ?>super_admin/dashboard.php"><i class="fas fa-home"></i></a><span class="separator">/</span><a href="<?= BASE_URL ?>super_admin/coachings.php">Coachings</a><span class="separator">/</span><span class="current">Edit</span></div>
<div style="max-width:600px;">
<form method="POST">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-edit"></i> Edit: <?=htmlspecialchars($coaching['name'])?></div></div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group"><label class="form-label">Center Name</label><input type="text" name="name" class="form-control" value="<?=htmlspecialchars($coaching['name'])?>"></div>
                <div class="form-group"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?=htmlspecialchars($coaching['phone']??'')?>"></div>
                <div class="form-group"><label class="form-label">City</label><input type="text" name="city" class="form-control" value="<?=htmlspecialchars($coaching['city']??'')?>"></div>
                <div class="form-group"><label class="form-label">Status</label><select name="status" class="form-control"><option value="active" <?=$coaching['status']==='active'?'selected':''?>>Active</option><option value="inactive" <?=$coaching['status']==='inactive'?'selected':''?>>Inactive</option><option value="suspended" <?=$coaching['status']==='suspended'?'selected':''?>>Suspended</option></select></div>
                <div class="form-group"><label class="form-label">Subscription Plan</label><select name="subscription_plan" class="form-control"><option value="basic" <?=$coaching['subscription_plan']==='basic'?'selected':''?>>Basic</option><option value="standard" <?=$coaching['subscription_plan']==='standard'?'selected':''?>>Standard</option><option value="premium" <?=$coaching['subscription_plan']==='premium'?'selected':''?>>Premium</option></select></div>
                <div class="form-group"><label class="form-label">Expires</label><input type="date" name="subscription_expires" class="form-control" value="<?=$coaching['subscription_expires']??''?>"></div>
                <div class="form-group"><label class="form-label">Student Limit</label><input type="number" name="total_students_limit" class="form-control" value="<?=$coaching['total_students_limit']?>"></div>
            </div>
            <div class="form-group"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?=htmlspecialchars($coaching['address']??'')?></textarea></div>
        </div>
        <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
            <a href="<?= BASE_URL ?>super_admin/coachings.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
        </div>
    </div>
</form>
</div>
<?php endPage();?>

