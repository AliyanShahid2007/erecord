<?php
require_once __DIR__ . '/../includes/auth.php';
$pdo=getPDO();
$id=(int)($_GET['id']??0);
if ($id) {
    $pdo->prepare("UPDATE study_materials SET downloads=downloads+1 WHERE id=?")->execute([$id]);
}
echo json_encode(['ok'=>true]);
