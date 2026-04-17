<?php
define('BASEPATH', __DIR__);
define('BASE_URL', '/erecord/');

require_once BASEPATH . '/includes/auth.php';

if (isLoggedIn()) {
    $role = $_SESSION['role'];
    if ($role === 'super_admin') header("Location: " . BASE_URL . "super_admin/dashboard.php");
    elseif ($role === 'coaching_admin') header("Location: " . BASE_URL . "coaching_admin/dashboard.php");
    elseif ($role === 'teacher') header("Location: " . BASE_URL . "teacher/dashboard.php");
    elseif ($role === 'student') header("Location: " . BASE_URL . "student/dashboard.php");
    elseif ($role === 'parent') header("Location: " . BASE_URL . "parent/dashboard.php");
    else header("Location: " . BASE_URL . "index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'coaching_admin';
    
    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $result = login($email, $password, $role);
        if ($result['success']) {
            $redirects = [
                'super_admin' => BASE_URL . 'super_admin/dashboard.php',
                'coaching_admin' => BASE_URL . 'coaching_admin/dashboard.php',
                'teacher' => BASE_URL . 'teacher/dashboard.php',
                'student' => BASE_URL . 'student/dashboard.php',
                'parent' => BASE_URL . 'parent/dashboard.php',
            ];
            header("Location: " . ($redirects[$result['role']] ?? BASE_URL . 'index.php'));
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E Record System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div style="position:absolute;top:0;left:0;right:0;bottom:0;overflow:hidden;pointer-events:none;">
        <div style="position:absolute;width:500px;height:500px;border-radius:50%;background:rgba(99,102,241,0.08);top:-100px;right:-100px;"></div>
        <div style="position:absolute;width:300px;height:300px;border-radius:50%;background:rgba(139,92,246,0.06);bottom:50px;left:-50px;"></div>
    </div>
    
    <div class="login-card">
        <div class="login-logo">
            <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
            <h1>E Record System</h1>
            <p>Multi Coaching Center Management Platform</p>
        </div>
        
        <?php if (isset($_GET['expired']) && $_GET['expired']): ?>
        <div class="alert alert-danger" style="border-left:4px solid #dc2626;">
            <i class="fas fa-exclamation-triangle"></i>
            <strong>Subscription Expired!</strong> Your coaching subscription has expired. Please contact super admin to renew.
        </div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label">Login As</label>
                <div class="login-tabs">
                    <button type="button" class="login-tab active" data-role="coaching_admin">Admin</button>
                    <button type="button" class="login-tab" data-role="teacher">Teacher</button>
                    <button type="button" class="login-tab" data-role="student">Student</button>
                    <button type="button" class="login-tab" data-role="parent">Parent</button>
                    <button type="button" class="login-tab" data-role="super_admin">Super</button>
                </div>
                <input type="hidden" name="role" id="roleInput" value="coaching_admin">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <div style="position:relative;">
                    <i class="fas fa-envelope" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:14px;"></i>
                    <input type="email" id="email" name="email" class="form-control" 
                           style="padding-left:42px;" placeholder="Enter your email" 
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div style="position:relative;">
                    <i class="fas fa-lock" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:14px;"></i>
                    <input type="password" id="password" name="password" class="form-control" 
                           style="padding-left:42px;" placeholder="Enter your password" required>
                    <button type="button" id="togglePass" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);border:none;background:none;cursor:pointer;color:#94a3b8;">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary w-full" style="width:100%;justify-content:center;padding:13px;">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
        </form>
       
    
    <script>
        document.querySelectorAll('.login-tab').forEach(tab => {
            tab.addEventListener('click', function() {
                document.querySelectorAll('.login-tab').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                document.getElementById('roleInput').value = this.dataset.role;
            });
        });
        
        document.getElementById('togglePass').addEventListener('click', function() {
            const pass = document.getElementById('password');
            const icon = this.querySelector('i');
            if (pass.type === 'password') {
                pass.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                pass.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>
</body>
</html>


