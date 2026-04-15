<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('teacher', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$user = $pdo->prepare("SELECT u.*, t.id as teacher_id, t.name as t_name, t.phone as t_phone, t.address as t_address, t.qualification, t.specialization, t.cnic, t.photo as t_photo, t.employee_id, t.salary, t.join_date FROM users u LEFT JOIN teachers t ON t.user_id=u.id AND t.coaching_id=? WHERE u.id=?");
$user->execute([$cid, $_SESSION['user_id']]);
$user = $user->fetch();
if (!$user) { header("Location: /teacher/dashboard.php"); exit; }

$msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'update_profile') {
        $phone   = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $qual    = trim($_POST['qualification'] ?? '');
        $spec    = trim($_POST['specialization'] ?? '');
        $exp     = (int)($_POST['experience'] ?? 0);

        $photo_path = null;
        if (!empty($_FILES['photo']['name'])) {
            $up = uploadFile($_FILES['photo'], 'teachers');
            if (isset($up['error'])) { $error = $up['error']; }
            else { $photo_path = $up['path']; }
        }
        if (!$error) {
            $pdo->prepare("UPDATE users SET phone=? WHERE id=?")->execute([$phone, $_SESSION['user_id']]);
            if ($user['teacher_id']) {
                if ($photo_path) {
                    $pdo->prepare("UPDATE teachers SET phone=?,address=?,qualification=?,specialization=?,photo=? WHERE id=?")->execute([$phone,$address,$qual,$spec,$photo_path,$user['teacher_id']]);
                } else {
                    $pdo->prepare("UPDATE teachers SET phone=?,address=?,qualification=?,specialization=? WHERE id=?")->execute([$phone,$address,$qual,$spec,$user['teacher_id']]);
                }
            }
            $msg = 'Profile updated!';
        }
    } elseif ($act === 'change_password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $cnf = $_POST['confirm_password'] ?? '';
        if (!password_verify($old, $user['password'])) { $error = 'Current password is incorrect.'; }
        elseif ($new !== $cnf) { $error = 'Passwords do not match.'; }
        elseif (strlen($new) < 6) { $error = 'Minimum 6 characters required.'; }
        else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            $msg = 'Password changed!';
        }
    }
}

// Stats
$total_students = 0; $total_courses = 0;
if ($user['teacher_id']) {
    $ts = $pdo->prepare("SELECT COUNT(DISTINCT s.id) FROM students s JOIN timetable tt ON tt.course_id=s.course_id WHERE tt.teacher_id=? AND tt.coaching_id=?");
    $ts->execute([$user['teacher_id'], $cid]); $total_students = $ts->fetchColumn();
    $tc = $pdo->prepare("SELECT COUNT(DISTINCT course_id) FROM timetable WHERE teacher_id=? AND coaching_id=?");
    $tc->execute([$user['teacher_id'], $cid]); $total_courses = $tc->fetchColumn();
}
$total_assignments = $pdo->prepare("SELECT COUNT(*) FROM assignments WHERE teacher_id=? AND coaching_id=?");
$total_assignments->execute([$user['teacher_id']??0, $cid]); $total_assignments = $total_assignments->fetchColumn();

$photo = $user['t_photo'] ?? $user['profile_photo'] ?? null;
$display_name = $user['t_name'] ?? $user['name'] ?? '';

startPage('My Profile', 'Manage your profile');
?>

<div class="breadcrumb">
    <a href="/teacher/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">My Profile</span>
</div>

<?php if ($msg): ?><div class="alert alert-success animate"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;align-items:start;">
    <!-- Profile Sidebar -->
    <div>
        <div class="card animate" style="text-align:center;padding:28px 20px;">
            <div style="margin-bottom:14px;">
                <?php if ($photo): ?>
                <img src="/assets/uploads/<?= htmlspecialchars($photo) ?>" style="width:88px;height:88px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);">
                <?php else: ?>
                <div style="width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#8b5cf6);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;color:white;margin:0 auto;"><?= strtoupper(substr($display_name, 0, 1)) ?></div>
                <?php endif; ?>
            </div>
            <div style="font-size:17px;font-weight:800;"><?= htmlspecialchars($display_name) ?></div>
            <div style="color:var(--text-secondary);font-size:12px;margin-top:3px;"><?= htmlspecialchars($user['email'] ?? '') ?></div>
            <span class="badge badge-primary" style="margin-top:8px;display:inline-block;">Teacher</span>
            <?php if ($user['qualification']): ?>
            <div style="margin-top:10px;font-size:12px;color:var(--text-secondary);">🎓 <?= htmlspecialchars($user['qualification']) ?></div>
            <?php endif; ?>
            <?php if ($user['specialization']): ?>
            <div style="font-size:12px;color:var(--text-secondary);">📚 <?= htmlspecialchars($user['specialization']) ?></div>
            <?php endif; ?>
        </div>
        <div class="card animate" style="margin-top:14px;">
            <div class="card-body" style="padding:14px;">
                <div style="font-size:11px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;margin-bottom:10px;">My Stats</div>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);text-align:center;gap:8px;">
                    <div style="background:var(--primary-light);border-radius:8px;padding:10px;"><div style="font-size:18px;font-weight:800;color:var(--primary);"><?= $total_students ?></div><div style="font-size:10px;color:var(--text-secondary);">Students</div></div>
                    <div style="background:#f0fdf4;border-radius:8px;padding:10px;"><div style="font-size:18px;font-weight:800;color:var(--success);"><?= $total_courses ?></div><div style="font-size:10px;color:var(--text-secondary);">Courses</div></div>
                    <div style="background:#fff7ed;border-radius:8px;padding:10px;"><div style="font-size:18px;font-weight:800;color:var(--warning);"><?= $total_assignments ?></div><div style="font-size:10px;color:var(--text-secondary);">Assignments</div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Forms -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card animate">
            <div class="card-header"><div class="card-title"><i class="fas fa-edit"></i> Edit Profile</div></div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_profile">
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group">
                            <label class="form-label">Full Name (read only)</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($display_name) ?>" disabled style="background:#f8fafc;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['t_phone'] ?? $user['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Qualification</label>
                            <input type="text" name="qualification" class="form-control" value="<?= htmlspecialchars($user['qualification'] ?? '') ?>" placeholder="e.g. MSc Mathematics">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Specialization</label>
                            <input type="text" name="specialization" class="form-control" value="<?= htmlspecialchars($user['specialization'] ?? '') ?>" placeholder="e.g. Physics, Chemistry">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Employee ID</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($user['employee_id'] ?? '') ?>" disabled style="background:#f8fafc;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Profile Photo</label>
                            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($user['t_address'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="card-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Profile</button>
                </div>
            </form>
        </div>

        <div class="card animate">
            <div class="card-header"><div class="card-title"><i class="fas fa-lock"></i> Change Password</div></div>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                <div class="card-body">
                    <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="old_password" class="form-control" required></div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
                        <div class="form-group"><label class="form-label">Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                    </div>
                </div>
                <div class="card-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-warning" style="color:white;"><i class="fas fa-key"></i> Change Password</button>
                </div>
            </form>
        </div>

        <div class="card animate">
            <div class="card-header"><div class="card-title"><i class="fas fa-info-circle"></i> Account Details</div></div>
            <div class="card-body" style="font-size:13.5px;">
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">Email</span><strong><?= htmlspecialchars($user['email'] ?? '') ?></strong></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">Role</span><span class="badge badge-primary">Teacher</span></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">CNIC</span><strong><?= htmlspecialchars($user['cnic'] ?? 'N/A') ?></strong></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;"><span style="color:var(--text-secondary);">Join Date</span><strong><?= $user['join_date'] ? date('d M Y',strtotime($user['join_date'])) : 'N/A' ?></strong></div>
            </div>
        </div>
    </div>
</div>
<?php endPage(); ?>
