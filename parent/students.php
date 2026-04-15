<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId(); $uid = $_SESSION['user_id'];

// Get all children linked to this parent
$children = [];
$parent = $pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?")->execute([$uid,$cid]) ? null : null;
$stmt = $pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?");
$stmt->execute([$uid,$cid]); $parentRec = $stmt->fetch();

if ($parentRec) {
    $s = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?");
    $s->execute([$parentRec['id'],$cid]); $children = $s->fetchAll();
}
if (empty($children)) {
    $s = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)");
    $s->execute([$cid,$_SESSION['email'],$_SESSION['email']]); $children = $s->fetchAll();
}

startPage('My Children', 'View enrolled children details');
?>
<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-user-graduate" style="color:var(--primary);margin-right:8px;"></i>My Children</h2>
        <p><?= count($children) ?> enrolled</p>
    </div>
</div>

<?php if (empty($children)): ?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-user-graduate"></i></div>
    <h4>No Children Linked</h4>
    <p>Contact your coaching admin to link your children's accounts.</p>
    <p style="font-size:13px;color:var(--text-secondary);">Your account: <strong><?= htmlspecialchars($_SESSION['email']) ?></strong></p>
</div></div>
<?php else: ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
<?php foreach ($children as $child): ?>
<div class="card hover-lift animate">
    <div style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));padding:24px;text-align:center;">
        <div style="width:72px;height:72px;border-radius:50%;background:rgba(255,255,255,0.2);border:3px solid rgba(255,255,255,0.5);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;color:white;margin:0 auto 10px;">
            <?= strtoupper(substr($child['name'],0,1)) ?>
        </div>
        <h3 style="color:white;font-size:16px;margin-bottom:4px;"><?= htmlspecialchars($child['name']) ?></h3>
        <p style="color:rgba(255,255,255,0.7);font-size:12px;"><?= htmlspecialchars($child['course_name'] ?? 'No Course') ?></p>
        <code style="background:rgba(255,255,255,0.15);color:white;padding:3px 8px;border-radius:4px;font-size:12px;"><?= htmlspecialchars($child['admission_no']) ?></code>
    </div>
    <div class="card-body">
        <?php $info = [
            ['Father','father_name'],['Phone','phone'],['Class','class_name'],
            ['Section','section'],['Gender','gender'],['DOB','dob'],['Blood','blood_group']
        ]; ?>
        <?php foreach ($info as [$label,$key]): if (empty($child[$key])) continue; ?>
        <div style="display:flex;justify-content:space-between;padding:5px 0;border-bottom:1px solid #f1f5f9;font-size:13px;">
            <span style="color:var(--text-secondary);"><?= $label ?></span>
            <span style="font-weight:500;"><?= htmlspecialchars($key==='dob'?date('d M Y',strtotime($child[$key])):$child[$key]) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="card-footer" style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/parent/attendance.php?student_id=<?= $child['id'] ?>" class="btn btn-sm btn-outline-primary" style="flex:1;justify-content:center;"><i class="fas fa-clipboard-check"></i> Attendance</a>
        <a href="<?= BASE_URL ?>/parent/results.php?student_id=<?= $child['id'] ?>" class="btn btn-sm btn-outline-primary" style="flex:1;justify-content:center;"><i class="fas fa-chart-bar"></i> Results</a>
        <a href="<?= BASE_URL ?>/parent/fees.php?student_id=<?= $child['id'] ?>" class="btn btn-sm btn-outline-primary" style="flex:1;justify-content:center;"><i class="fas fa-money-bill-wave"></i> Fees</a>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endPage(); ?>
