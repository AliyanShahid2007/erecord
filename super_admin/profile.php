<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('super_admin', '/index.php');
$pdo = getPDO();

$msg = ''; $error = '';
$admin = $pdo->query("SELECT * FROM super_admins LIMIT 1")->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'update') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name) {
            $pdo->prepare("UPDATE super_admins SET name=?,phone=? WHERE id=?")->execute([$name, $phone, $admin['id']]);
            $_SESSION['name'] = $name;
            $msg = 'Profile updated successfully!';
            $admin = $pdo->query("SELECT * FROM super_admins LIMIT 1")->fetch();
        } else { $error = 'Name is required.'; }
    } elseif ($act === 'change_password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $cnf = $_POST['confirm'] ?? '';
        if (!password_verify($old, $admin['password'])) { $error = 'Current password is incorrect.'; }
        elseif ($new !== $cnf) { $error = 'New passwords do not match.'; }
        elseif (strlen($new) < 6) { $error = 'Password must be at least 6 characters.'; }
        else {
            $pdo->prepare("UPDATE super_admins SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            $msg = 'Password changed successfully!';
        }
    }
}

// Stats
$total_coachings = $pdo->query("SELECT COUNT(*) FROM coachings WHERE status='active'")->fetchColumn();
$total_users     = $pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$total_students  = $pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();

startPage('My Profile', 'Super Admin Profile');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/super_admin/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">My Profile</span>
</div>

<?php if ($msg): ?><div class="alert alert-success animate"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;align-items:start;">
    <!-- Profile Card -->
    <div>
        <div class="card animate" style="text-align:center;padding:28px 20px;">
            <div style="margin-bottom:14px;">
                <div style="width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,var(--primary),#8b5cf6);display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:900;color:white;margin:0 auto;">
                    <?= strtoupper(substr($admin['name'] ?? 'S', 0, 1)) ?>
                </div>
            </div>
            <div style="font-size:18px;font-weight:800;"><?= htmlspecialchars($admin['name'] ?? '') ?></div>
            <div style="color:var(--text-secondary);font-size:12px;margin-top:3px;"><?= htmlspecialchars($admin['email'] ?? '') ?></div>
            <span class="badge badge-danger" style="margin-top:8px;display:inline-block;">Super Admin</span>
        </div>

        <div class="card animate" style="margin-top:14px;">
            <div class="card-body" style="padding:14px;">
                <div style="font-size:11px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;margin-bottom:10px;">System Stats</div>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);text-align:center;gap:8px;">
                    <div style="background:var(--primary-light);border-radius:8px;padding:10px;">
                        <div style="font-size:18px;font-weight:800;color:var(--primary);"><?= $total_coachings ?></div>
                        <div style="font-size:10px;color:var(--text-secondary);">Centers</div>
                    </div>
                    <div style="background:#f0fdf4;border-radius:8px;padding:10px;">
                        <div style="font-size:18px;font-weight:800;color:var(--success);"><?= $total_users ?></div>
                        <div style="font-size:10px;color:var(--text-secondary);">Users</div>
                    </div>
                    <div style="background:#fff7ed;border-radius:8px;padding:10px;">
                        <div style="font-size:18px;font-weight:800;color:var(--warning);"><?= $total_students ?></div>
                        <div style="font-size:10px;color:var(--text-secondary);">Students</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Forms -->
    <div style="display:flex;flex-direction:column;gap:20px;">
        <div class="card animate">
            <div class="card-header"><div class="card-title"><i class="fas fa-edit"></i> Edit Profile</div></div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <div class="card-body">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group">
                            <label class="form-label">Full Name <span class="required">*</span></label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($admin['name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($admin['phone'] ?? '') ?>" placeholder="Enter phone number">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email (read only)</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($admin['email'] ?? '') ?>" disabled style="background:#f8fafc;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="Super Administrator" disabled style="background:#f8fafc;">
                        </div>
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
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="old_password" class="form-control" required>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm" class="form-control" required>
                        </div>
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
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                    <span style="color:var(--text-secondary);">Email</span>
                    <strong><?= htmlspecialchars($admin['email'] ?? '') ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                    <span style="color:var(--text-secondary);">Role</span>
                    <span class="badge badge-danger">Super Administrator</span>
                </div>
                <div style="display:flex;justify-content:space-between;padding:8px 0;">
                    <span style="color:var(--text-secondary);">Access Level</span>
                    <strong style="color:var(--danger);">Full System Access</strong>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endPage(); ?>
