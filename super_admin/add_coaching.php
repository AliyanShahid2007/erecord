<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('super_admin');

$pdo = getPDO();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $plan = $_POST['subscription_plan'] ?? 'standard';
    $expires = $_POST['subscription_expires'] ?? null;
    $admin_name = trim($_POST['admin_name'] ?? '');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $admin_password = $_POST['admin_password'] ?? '';
    $admin_phone = trim($_POST['admin_phone'] ?? '');
    $limit = (int)($_POST['total_students_limit'] ?? 500);

    if (empty($name) || empty($email) || empty($admin_name) || empty($admin_email) || empty($admin_password)) {
        $error = 'Please fill all required fields.';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Handle logo upload
            $logo = null;
            if (!empty($_FILES['logo']['name'])) {
                $result = uploadFile($_FILES['logo'], 'logos');
                if (isset($result['success'])) $logo = $result['path'];
            }
            
            // Insert coaching
            $stmt = $pdo->prepare("INSERT INTO coachings (name, email, phone, address, city, logo, status, subscription_plan, subscription_expires, total_students_limit, created_by) VALUES (?,?,?,?,?,?,'active',?,?,?,?)");
            $stmt->execute([$name, $email, $phone, $address, $city, $logo, $plan, $expires ?: null, $limit, $_SESSION['user_id']]);
            $coaching_id = $pdo->lastInsertId();
            
            // Create admin user
            $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
            $stmt2 = $pdo->prepare("INSERT INTO users (coaching_id, role, name, email, password, phone, status) VALUES (?,?,?,?,?,?,'active')");
            $stmt2->execute([$coaching_id, 'coaching_admin', $admin_name, $admin_email, $hashed_password, $admin_phone]);
            
            $pdo->commit();
            logActivity('Created coaching center', "Created: $name", 'coachings', $coaching_id);
            $success = "Coaching center '$name' created successfully! Admin login: $admin_email / $admin_password";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

startPage('Add Coaching Center', 'Register a new coaching center');
?>

<div class="breadcrumb">
    <a href="/super_admin/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span>
    <a href="/super_admin/coachings.php">Coaching Centers</a>
    <span class="separator">/</span>
    <span class="current">Add New</span>
</div>

<?php if ($error): ?>
<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
        <!-- Coaching Info -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-school"></i> Coaching Center Details</div>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Center Name <span class="required">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g., Excel Academy" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address <span class="required">*</span></label>
                    <input type="email" name="email" class="form-control" placeholder="center@email.com" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="03xxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-control" placeholder="City name">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="3" placeholder="Full address"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Logo</label>
                    <input type="file" name="logo" class="form-control" accept="image/*" data-photo-preview="logoPreview">
                    <img id="logoPreview" style="max-height:80px;margin-top:8px;border-radius:8px;display:none;">
                </div>
            </div>
        </div>
        
        <!-- Subscription & Admin -->
        <div style="display:flex;flex-direction:column;gap:24px;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-crown"></i> Subscription Plan</div>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Plan</label>
                        <select name="subscription_plan" class="form-control">
                            <option value="basic">Basic</option>
                            <option value="standard" selected>Standard</option>
                            <option value="premium">Premium</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subscription Expires</label>
                        <input type="date" name="subscription_expires" class="form-control" value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Student Limit</label>
                        <input type="number" name="total_students_limit" class="form-control" value="500" min="10">
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-user-shield"></i> Admin Account</div>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Admin Name <span class="required">*</span></label>
                        <input type="text" name="admin_name" class="form-control" placeholder="Full name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Admin Email <span class="required">*</span></label>
                        <input type="email" name="admin_email" class="form-control" placeholder="admin@email.com" required>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label class="form-label">Password <span class="required">*</span></label>
                            <input type="password" name="admin_password" class="form-control" placeholder="Min 6 chars" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="text" name="admin_phone" class="form-control" placeholder="Phone">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:4px;">
        <a href="/super_admin/coachings.php" class="btn btn-secondary">
            <i class="fas fa-times"></i> Cancel
        </a>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-plus-circle"></i> Create Coaching Center
        </button>
    </div>
</form>

<?php endPage(); ?>
