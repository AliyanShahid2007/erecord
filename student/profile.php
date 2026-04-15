<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$stmt=$pdo->prepare("SELECT s.*,c.name as course_name,co.name as coaching_name FROM students s LEFT JOIN courses c ON c.id=s.course_id JOIN coachings co ON co.id=s.coaching_id WHERE s.coaching_id=? AND (s.user_id=? OR s.email=?)");
$stmt->execute([$cid,$_SESSION['user_id']??0,$_SESSION['email']??'']);
$student=$stmt->fetch();

if (!$student) { header("Location: /student/dashboard.php"); exit; }
$sid=$student['id'];

$msg=''; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='update_profile') {
        $phone=trim($_POST['phone']??'');
        $address=trim($_POST['address']??'');
        
        $photo_path=null;
        if (!empty($_FILES['photo']['name'])) {
            $upload=uploadFile($_FILES['photo'],'students');
            if (isset($upload['error'])) { $error=$upload['error']; }
            else { $photo_path=$upload['path']; }
        }
        
        if (!$error) {
            if ($photo_path) {
                $pdo->prepare("UPDATE students SET phone=?,address=?,photo=? WHERE id=? AND coaching_id=?")->execute([$phone,$address,$photo_path,$sid,$cid]);
            } else {
                $pdo->prepare("UPDATE students SET phone=?,address=? WHERE id=? AND coaching_id=?")->execute([$phone,$address,$sid,$cid]);
            }
            // Refresh
            $stmt=$pdo->prepare("SELECT s.*,c.name as course_name,co.name as coaching_name FROM students s LEFT JOIN courses c ON c.id=s.course_id JOIN coachings co ON co.id=s.coaching_id WHERE s.id=?");
            $stmt->execute([$sid]); $student=$stmt->fetch();
            $msg='Profile updated successfully!';
        }
    } elseif ($a==='change_password') {
        $current=$_POST['current_password']??'';
        $new=$_POST['new_password']??'';
        $confirm=$_POST['confirm_password']??'';
        
        if (!$current||!$new||!$confirm) { $error='All password fields required.'; }
        elseif ($new!==$confirm) { $error='New passwords do not match.'; }
        elseif (strlen($new)<6) { $error='Password must be at least 6 characters.'; }
        else {
            $ucheck=$pdo->prepare("SELECT password FROM users WHERE id=?");
            $ucheck->execute([$_SESSION['user_id']]); $ucheck=$ucheck->fetch();
            if (!$ucheck||!password_verify($current,$ucheck['password'])) {
                $error='Current password is incorrect.';
            } else {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$_SESSION['user_id']]);
                $msg='Password changed successfully!';
            }
        }
    }
}

// Stats
$att=$pdo->prepare("SELECT COUNT(*) as t,SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as p FROM attendance WHERE student_id=? AND coaching_id=?");
$att->execute([$sid,$cid]); $att=$att->fetch();
$att_pct=$att['t']>0?round($att['p']/$att['t']*100):0;

$res=$pdo->prepare("SELECT AVG(percentage) as avg FROM results WHERE student_id=? AND coaching_id=?");
$res->execute([$sid,$cid]); $res=$res->fetch();

startPage('My Profile','View and edit your profile');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL?>/student/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">My Profile</span>
</div>

<?php if($msg):?><div class="alert alert-success animate"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($msg)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif;?>

<div style="display:grid;grid-template-columns:1fr 2fr;gap:20px;">
    <!-- Profile Card -->
    <div>
        <div class="card animate" style="text-align:center;padding:30px 20px;">
            <div style="margin-bottom:16px;">
                <?php if($student['photo']):?>
                <img src="/assets/uploads/<?=htmlspecialchars($student['photo'])?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);">
                <?php else:?>
                <div style="width:90px;height:90px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:900;color:white;margin:0 auto;"><?=strtoupper(substr($student['name'],0,1))?></div>
                <?php endif;?>
            </div>
            <div style="font-size:18px;font-weight:800;"><?=htmlspecialchars($student['name'])?></div>
            <div style="color:var(--text-secondary);font-size:13px;margin-top:4px;"><?=htmlspecialchars($student['admission_no']??'')?></div>
            <div style="margin-top:8px;"><span class="badge badge-success"><?=ucfirst($student['status']??'Active')?></span></div>
            <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);">
                <div style="font-size:12px;color:var(--text-secondary);">📚 <?=htmlspecialchars($student['course_name']??'N/A')?></div>
                <div style="font-size:12px;color:var(--text-secondary);margin-top:4px;">🏫 <?=htmlspecialchars($student['coaching_name']??'')?></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px;">
                <div style="background:#f0fdf4;border-radius:8px;padding:10px;"><div style="font-size:16px;font-weight:800;color:var(--success);"><?=$att_pct?>%</div><div style="font-size:10px;color:var(--text-secondary);">Attendance</div></div>
                <div style="background:var(--primary-light);border-radius:8px;padding:10px;"><div style="font-size:16px;font-weight:800;color:var(--primary);"><?=$res['avg']?round($res['avg'],1).'%':'N/A'?></div><div style="font-size:10px;color:var(--text-secondary);">Avg Score</div></div>
            </div>
        </div>
        <a href="<?= BASE_URL ?>/student/idcard.php" target="_blank" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:12px;"><i class="fas fa-id-card"></i> My ID Card</a>
    </div>
    
    <!-- Edit Forms -->
    <div>
        <!-- Basic Info (Read Only) -->
        <div class="card animate" style="margin-bottom:16px;">
            <div class="card-header"><div class="card-title"><i class="fas fa-user"></i> Personal Information</div></div>
            <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div><div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-bottom:4px;">Full Name</div><div style="font-weight:600;"><?=htmlspecialchars($student['name'])?></div></div>
                <div><div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-bottom:4px;">Father's Name</div><div style="font-weight:600;"><?=htmlspecialchars($student['father_name']??'N/A')?></div></div>
                <div><div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-bottom:4px;">CNIC</div><div style="font-weight:600;"><?=htmlspecialchars($student['cnic']??'N/A')?></div></div>
                <div><div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-bottom:4px;">Date of Birth</div><div style="font-weight:600;"><?=$student['dob']?date('d M Y',strtotime($student['dob'])):'N/A'?></div></div>
                <div><div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-bottom:4px;">Email</div><div style="font-weight:600;"><?=htmlspecialchars($student['email']??$_SESSION['email']??'N/A')?></div></div>
                <div><div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-bottom:4px;">Admission Date</div><div style="font-weight:600;"><?=$student['admission_date']?date('d M Y',strtotime($student['admission_date'])):'N/A'?></div></div>
            </div>
        </div>
        
        <!-- Editable Info -->
        <div class="card animate" style="margin-bottom:16px;">
            <div class="card-header"><div class="card-title"><i class="fas fa-edit"></i> Update Profile</div></div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?=htmlspecialchars($student['phone']??'')?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Profile Photo</label>
                            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?=htmlspecialchars($student['address']??'')?></textarea>
                    </div>
                </div>
                <div class="card-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Profile</button>
                </div>
            </form>
        </div>
        
        <!-- Change Password -->
        <div class="card animate">
            <div class="card-header"><div class="card-title"><i class="fas fa-lock"></i> Change Password</div></div>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="card-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-warning" style="color:white;"><i class="fas fa-lock"></i> Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php endPage();?>
