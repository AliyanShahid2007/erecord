<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('super_admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Invalid request method'], 405);
}

$id = $_GET['id'] ?? null; // app.js uses GET param

if (!$id) {
    jsonResponse(['success' => false, 'message' => 'Invalid coaching ID'], 400);
}

$pdo = getPDO();

// Check if coaching exists
$stmt = $pdo->prepare("SELECT name FROM coachings WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    jsonResponse(['success' => false, 'message' => 'Coaching not found'], 404);
}

// Delete
$stmt = $pdo->prepare("DELETE FROM coachings WHERE id = ?");
if ($stmt->execute([$id])) {
    logActivity('coaching_deleted', "Coaching ID $id deleted");
    jsonResponse(['success' => true, 'message' => 'Coaching deleted successfully']);
} else {
    jsonResponse(['success' => false, 'message' => 'Delete failed'], 500);
}
?>

