<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$user = $pdo->prepare("SELECT u.*, p.id as parent_rec_id, p.name as p_name, p.phone as p_phone, p.address as p_address, p.occupation, p.relation, p.photo as p_photo FROM users u LEFT JOIN parents p ON p.user_id=u.id AND p.coaching_id=? WHERE u.id=?");
$user->execute([$cid, $_SESSION['user_id']]);
$user = $user->fetch();

$msg = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'update_profile') {
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');

        $photo_path = null;
        if (!empty($_FILES['photo']['name'])) {
            $up = uploadFile($_FILES['photo'], 'parents');
            if (isset($up['error'])) { $error = $up['error']; }
            else { $photo_path = $up['path']; }
        }
        if (!$error) {
            $pdo->prepare("UPDATE users SET phone=? WHERE id=?")->execute([$phone, $_SESSION['user_id']]);
            if ($user['parent_rec_id']) {
                if ($photo_path) {
                    $pdo->prepare("UPDATE parents SET phone=?,address=?,occupation=?,photo=? WHERE id=?")->execute([$phone,$address,$occupation,$photo_path,$user['parent_rec_id']]);
                } else {
                    $pdo->prepare("UPDATE parents SET phone=?,address=?,occupation=? WHERE id=?")->execute([$phone,$address,$occupation,$user['parent_rec_id']]);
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
        elseif (strlen($new) < 6) { $error = 'Minimum 6 characters.'; }
        else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            $msg = 'Password changed!';
        }
    }
}

// Get children
$children_stmt = $pdo->prepare("SELECT s.name, s.admission_no, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?");
$children_stmt->execute([$user['parent_rec_id'] ?? 0, $cid]);
$children = $children_stmt->fetchAll();
if (empty($children)) {
    $children_stmt2 = $pdo->prepare("SELECT s.name, s.admission_no, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)");
    $children_stmt2->execute([$cid, $user['email'] ?? '', $user['p_phone'] ?? '']);
    $children = $children_stmt2->fetchAll();
}

$photo = $user['p_photo'] ?? $user['profile_photo'] ?? null;
$display_name = $user['p_name'] ?? $user['name'] ?? '';

startPage('My Profile', 'Manage your profile');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/parent/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">My Profile</span>
</div>

<?php if ($msg): ?><div class="alert alert-success animate"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:280px 1fr;gap:24px;align-items:start;">
    <!-- Left Sidebar -->
    <div>
        <div class="card animate" style="text-align:center;padding:28px 20px;">
            <div style="margin-bottom:14px;">
                <?php if ($photo): ?>
                <img src="/assets/uploads/<?= htmlspecialchars($photo) ?>" style="width:88px;height:88px;border-radius:50%;object-fit:cover;border:3px solid var(--primary);">
                <?php else: ?>
                <div style="width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,#f59e0b,#d97706);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;color:white;margin:0 auto;"><?= strtoupper(substr($display_name, 0, 1)) ?></div>
                <?php endif; ?>
            </div>
            <div style="font-size:17px;font-weight:800;"><?= htmlspecialchars($display_name) ?></div>
            <div style="color:var(--text-secondary);font-size:12px;margin-top:3px;"><?= htmlspecialchars($user['email'] ?? '') ?></div>
            <span class="badge badge-warning" style="margin-top:8px;display:inline-block;color:#92400e;">Parent / Guardian</span>
            <?php if ($user['relation']): ?>
            <div style="font-size:12px;color:var(--text-secondary);margin-top:8px;">👤 <?= ucfirst($user['relation']) ?></div>
            <?php endif; ?>
        </div>

        <?php if (!empty($children)): ?>
        <div class="card animate" style="margin-top:14px;">
            <div class="card-body" style="padding:14px;">
                <div style="font-size:11px;color:var(--text-secondary);font-weight:700;text-transform:uppercase;margin-bottom:10px;">My Children</div>
                <?php foreach ($children as $ch): ?>
                <div style="padding:8px 0;border-bottom:1px solid var(--border);font-size:13px;">
                    <div style="font-weight:600;"><?= htmlspecialchars($ch['name']) ?></div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars($ch['course_name'] ?? 'N/A') ?> · <?= htmlspecialchars($ch['admission_no'] ?? '') ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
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
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['p_phone'] ?? $user['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Occupation</label>
                            <input type="text" name="occupation" class="form-control" value="<?= htmlspecialchars($user['occupation'] ?? '') ?>" placeholder="e.g. Business, Engineer">
                        </div>
                        <div class="form-group" style="grid-column:span 2;">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($user['p_address'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Profile Photo</label>
                            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.gif">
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
    </div>
</div>
<?php endPage(); ?>
