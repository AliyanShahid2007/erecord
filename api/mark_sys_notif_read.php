<?php
/**
 * API: Mark system notification as read
 * POST: id
 */
require_once __DIR__ . '/../includes/auth.php';
requireLogin('/index.php');
$pdo = getPDO();
$cid = getCoachingId();

$id = (int)($_POST['id'] ?? 0);
if ($id && $cid) {
    $pdo->prepare("UPDATE system_notifications SET is_read=1 WHERE id=? AND coaching_id=?")
        ->execute([$id, $cid]);
}
jsonResponse(['success' => true]);
