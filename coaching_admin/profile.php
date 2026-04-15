<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$admin = $pdo->prepare("SELECT u.*, c.name as coaching_name, c.phone as coaching_phone, c.city, c.address, c.subscription_plan, c.subscription_expires, c.status as coaching_status FROM users u LEFT JOIN coachings c ON c.id=u.coaching_id WHERE u.id=? AND u.coaching_id=?");
$admin->execute([$_SESSION['user_id'], $cid]);
$admin = $admin->fetch();

$msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'update_profile') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name) {
            $photo_path = null;
            if (!empty($_FILES['photo']['name'])) {
                $up = uploadFile($_FILES['photo'], 'admins');
                if (isset($up['error'])) { $error = $up['error']; }
                else { $photo_path = $up['path']; }
            }
            if (!$error) {
                if ($photo_path) {
                    $pdo->prepare("UPDATE users SET name=?,phone=?,profile_photo=? WHERE id=?")->execute([$name,$phone,$photo_path,$_SESSION['user_id']]);
                } else {
                    $pdo->prepare("UPDATE users SET name=?,phone=? WHERE id=?")->execute([$name,$phone,$_SESSION['user_id']]);
                }
                $_SESSION['name'] = $name;
                $msg = 'Profile updated!';
                $admin['name'] = $name; $admin['phone'] = $phone;
            }
        }
    } elseif ($act === 'change_password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $cnf = $_POST['confirm_password'] ?? '';
        if (!password_verify($old, $admin['password'])) { $error = 'Current password is incorrect.'; }
        elseif ($new !== $cnf) { $error = 'New passwords do not match.'; }
        elseif (strlen($new) < 6) { $error = 'Minimum 6 characters required.'; }
        else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            $msg = 'Password changed successfully!';
        }
    }
}

// Stats
$total_students = $pdo->prepare("SELECT COUNT(*) FROM students WHERE coaching_id=? AND status='active'"); $total_students->execute([$cid]); $total_students = $total_students->fetchColumn();
$total_teachers = $pdo->prepare("SELECT COUNT(*) FROM teachers WHERE coaching_id=? AND status='active'"); $total_teachers->execute([$cid]); $total_teachers = $total_teachers->fetchColumn();
$total_courses  = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE coaching_id=? AND status='active'"); $total_courses->execute([$cid]);  $total_courses  = $total_courses->fetchColumn();

startPage('My Profile', 'Manage your profile & account');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/coaching_admin/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">My Profile</span>
</div>

<?php if ($msg): ?><div class="alert alert-success animate"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start;">
    <!-- Profile Card -->
    <div>
        <div class="card animate" style="text-align:center;padding:28px 20px;">
            <div style="margin-bottom:14px;">
                <?php if ($admin['profile_photo']): ?>
                <img src="/assets/uploads/<?= htmlspecialchars($admin['profile_photo']) ?>" style="width:88px;height:88px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);">
                <?php else: ?>
                <div style="width:88px;height:88px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;color:white;margin:0 auto;"><?= strtoupper(substr($admin['name'], 0, 1)) ?></div>
                <?php endif; ?>
            </div>
            <div style="font-size:17px;font-weight:800;"><?= htmlspecialchars($admin['name'] ?? '') ?></div>
            <div style="color:var(--text-secondary);font-size:12px;margin-top:3px;"><?= htmlspecialchars($admin['email'] ?? '') ?></div>
            <span class="badge badge-primary" style="margin-top:8px;display:inline-block;">Coaching Admin</span>
            <div style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border);font-size:12.5px;color:var(--text-secondary);">
                🏫 <?= htmlspecialchars($admin['coaching_name'] ?? '') ?>
            </div>
        </div>
        <div class="card animate" style="margin-top:16px;">
            <div class="card-body" style="padding:16px;">
                <div style="font-size:11px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;margin-bottom:12px;">Coaching Overview</div>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);text-align:center;gap:8px;">
                    <div style="background:var(--primary-light);border-radius:8px;padding:10px;"><div style="font-size:20px;font-weight:800;color:var(--primary);"><?= $total_students ?></div><div style="font-size:10px;color:var(--text-secondary);">Students</div></div>
                    <div style="background:#f0fdf4;border-radius:8px;padding:10px;"><div style="font-size:20px;font-weight:800;color:var(--success);"><?= $total_teachers ?></div><div style="font-size:10px;color:var(--text-secondary);">Teachers</div></div>
                    <div style="background:#fff7ed;border-radius:8px;padding:10px;"><div style="font-size:20px;font-weight:800;color:var(--warning);"><?= $total_courses ?></div><div style="font-size:10px;color:var(--text-secondary);">Courses</div></div>
                </div>
                <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--border);font-size:12.5px;">
                    <div style="display:flex;justify-content:space-between;padding:4px 0;"><span style="color:var(--text-secondary);">Plan</span><span class="badge badge-success"><?= strtoupper($admin['subscription_plan'] ?? '') ?></span></div>
                    <div style="display:flex;justify-content:space-between;padding:4px 0;"><span style="color:var(--text-secondary);">Expires</span><strong><?= $admin['subscription_expires'] ? date('d M Y', strtotime($admin['subscription_expires'])) : 'N/A' ?></strong></div>
                </div>
            </div>
        </div>
        <a href="/coaching_admin/settings.php" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:12px;"><i class="fas fa-cog"></i> Center Settings</a>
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
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($admin['name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email (read only)</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" disabled style="background:#f8fafc;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Profile Photo</label>
                            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.gif">
                        </div>
                    </div>
                </div>
                <div class="card-footer" style="justify-content:flex-end;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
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
            <div class="card-header"><div class="card-title"><i class="fas fa-info-circle"></i> Account Information</div></div>
            <div class="card-body" style="font-size:13.5px;">
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">Email</span><strong><?= htmlspecialchars($admin['email'] ?? '') ?></strong></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">Role</span><span class="badge badge-primary">Coaching Admin</span></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;"><span style="color:var(--text-secondary);">Coaching Center</span><strong><?= htmlspecialchars($admin['coaching_name'] ?? '') ?></strong></div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;"><span style="color:var(--text-secondary);">Last Login</span><strong><?= $admin['last_login'] ? date('d M Y, h:i A', strtotime($admin['last_login'])) : 'N/A' ?></strong></div>
            </div>
        </div>
    </div>
</div>
<?php endPage(); ?>
