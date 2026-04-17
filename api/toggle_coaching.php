<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('super_admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

$id = $_POST['id'] ?? null;
$status = $_POST['status'] ?? null;

if (!$id || !$status) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $id ?: ($input['id'] ?? null);
    $status = $status ?: ($input['status'] ?? null);
}

if (!$id || !in_array($status, ['active', 'inactive', 'suspended'])) {
    jsonResponse(['success' => false, 'message' => 'Invalid parameters'], 400);
}

$pdo = getPDO();
$stmt = $pdo->prepare("UPDATE coachings SET status = ? WHERE id = ?");
if ($stmt->execute([$status, $id])) {
    logActivity('coaching_status_changed', "Coaching ID $id status changed to '$status'");
    jsonResponse(['success' => true, 'message' => "Coaching status updated to " . ucfirst($status)]);
} else {
    jsonResponse(['success' => false, 'message' => 'Update failed'], 500);
}
?>

