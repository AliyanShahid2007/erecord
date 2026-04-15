<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('super_admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

$id = $_POST['id'] ?? null;
$plan = $_POST['plan'] ?? null;
$expiry_date = $_POST['expiry_date'] ?? null;

if (!$id || !$plan || !$expiry_date) {
    jsonResponse(['success' => false, 'message' => 'Missing parameters'], 400);
}

$pdo = getPDO();
$stmt = $pdo->prepare("UPDATE coachings SET subscription_plan = ?, subscription_expires = ? WHERE id = ?");
if ($stmt->execute([$plan, $expiry_date, $id])) {
    logActivity('subscription_renewed', "Coaching ID $id renewed to plan '$plan' expiring $expiry_date");
    jsonResponse(['success' => true, 'message' => 'Subscription renewed successfully']);
} else {
    jsonResponse(['success' => false, 'message' => 'Update failed'], 500);
}
?>

