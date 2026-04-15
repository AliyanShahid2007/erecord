e <?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$role = $_SESSION['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized - E Record System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    body { background: var(--body-bg); display: flex; align-items: center; justify-content: center; min-height: 100vh; }
    </style>
</head>
<body>
<div style="text-align:center;padding:40px;">
    <div style="font-size:80px;margin-bottom:20px;">🚫</div>
    <h1 style="font-size:28px;font-weight:800;color:var(--text-primary);margin-bottom:10px;">Access Denied</h1>
    <p style="color:var(--text-secondary);margin-bottom:24px;">You don't have permission to access this page.</p>
    <a href="<?= $role === 'super_admin' ? '/super_admin/dashboard.php' : ($role ? '/'.$role.'/dashboard.php' : '/index.php') ?>" class="btn btn-primary">
        <i class="fas fa-home"></i> Go to Dashboard
    </a>
</div>
</body>
</html>
