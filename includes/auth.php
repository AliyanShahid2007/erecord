<?php
session_start();
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin($redirect = '/index.php') {
    if (!isLoggedIn()) {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Session expired. Please login again.'], 401);
        }
        header("Location: $redirect");
        exit;
    }
}

function requireRole($roles, $redirect = '/index.php') {
    requireLogin($redirect);
    if (!in_array($_SESSION['role'], (array)$roles)) {
        if (isAjaxRequest()) {
            jsonResponse(['success' => false, 'message' => 'Access denied. Insufficient permissions.'], 403);
        }
        header("Location: /unauthorized.php");
        exit;
    }
}

function isAjaxRequest() {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' ||
           !empty($_POST['ajax']) || 
           (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);
}


function getCurrentUser() {
    return $_SESSION ?? null;
}

function getCoachingId() {
    return $_SESSION['coaching_id'] ?? null;
}

function login($email, $password, $role) {
    $pdo = getPDO();
    
    if ($role === 'super_admin') {
        $stmt = $pdo->prepare("SELECT * FROM super_admins WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = 'super_admin';
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['photo'] = $user['profile_photo'];
            $_SESSION['coaching_id'] = null;
            return ['success' => true, 'role' => 'super_admin'];
        }
    } else {
        $stmt = $pdo->prepare("SELECT u.*, c.name as coaching_name, c.status as coaching_status, c.subscription_expires FROM users u LEFT JOIN coachings c ON c.id = u.coaching_id WHERE u.email = ? AND u.role = ?");
        $stmt->execute([$email, $role]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                return ['success' => false, 'message' => 'Your account is inactive. Please contact admin.'];
            }
            if ($user['coaching_status'] !== 'active') {
                return ['success' => false, 'message' => 'Your coaching center account is inactive.'];
            }
            // Subscription expiry check for coaching admins
            if ($user['role'] === 'coaching_admin' && $user['subscription_expires'] && strtotime($user['subscription_expires']) < time()) {
                return ['success' => false, 'message' => 'Your coaching subscription has expired. Please ask super admin to renew it for login access.'];
            }
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['photo'] = $user['profile_photo'];
            $_SESSION['coaching_id'] = $user['coaching_id'];
            $_SESSION['coaching_name'] = $user['coaching_name'];
            
            // Update last login
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            
            return ['success' => true, 'role' => $user['role']];
        }
    }
    return ['success' => false, 'message' => 'Invalid email or password.'];
}

function logout() {
    session_destroy();
    header("Location: " . (defined('BASE_URL') ? BASE_URL : '/erecord/') . "index.php");
    exit;
}

function logActivity($action, $description = '', $module = '', $record_id = null) {
    try {
        $pdo = getPDO();
        $pdo->prepare("INSERT INTO activity_logs (coaching_id, user_id, user_role, action, description, module, record_id, ip_address) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([
                getCoachingId(),
                $_SESSION['user_id'] ?? null,
                $_SESSION['role'] ?? null,
                $action,
                $description,
                $module,
                $record_id,
                $_SERVER['REMOTE_ADDR'] ?? null
            ]);
    } catch (Exception $e) {}
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function generateAdmissionNo($coaching_id) {
    $pdo = getPDO();
    $year = date('Y');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students WHERE coaching_id = ? AND YEAR(created_at) = ?");
    $stmt->execute([$coaching_id, $year]);
    $count = $stmt->fetchColumn() + 1;
    return 'ADM-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function calculateGrade($percentage) {
    if ($percentage >= 90) return 'A+';
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 60) return 'C';
    if ($percentage >= 50) return 'D';
    return 'F';
}

function uploadFile($file, $folder = 'misc') {
$upload_dir = __DIR__ . '/../assets/uploads/' . $folder . '/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'mp4'];
    
    if (!in_array($ext, $allowed)) return ['error' => 'File type not allowed'];
    if ($file['size'] > 10 * 1024 * 1024) return ['error' => 'File size exceeds 10MB'];
    
    $filename = uniqid() . '_' . time() . '.' . $ext;
    $filepath = $upload_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'path' => $folder . '/' . $filename];
    }
    return ['error' => 'Upload failed'];
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function formatMoney($amount) {
    return 'PKR ' . number_format($amount, 2);
}

function formatDate($date) {
    if (!$date) return 'N/A';
    return date('d M, Y', strtotime($date));
}

function timeAgo($datetime) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->y > 0) return $diff->y . ' year(s) ago';
    if ($diff->m > 0) return $diff->m . ' month(s) ago';
    if ($diff->d > 0) return $diff->d . ' day(s) ago';
    if ($diff->h > 0) return $diff->h . ' hour(s) ago';
    if ($diff->i > 0) return $diff->i . ' minute(s) ago';
    return 'Just now';
}
?>