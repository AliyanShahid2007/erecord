<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');

$pdo = getPDO();
$cid = getCoachingId();
$uid = $_SESSION['user_id'];

// Get parent record
$stmt = $pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?");
$stmt->execute([$uid, $cid]);
$parent = $stmt->fetch();

// Get linked students via student_parents OR parent_email match
if ($parent) {
    $stmt2 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s
        LEFT JOIN courses c ON c.id=s.course_id
        LEFT JOIN student_parents sp ON sp.student_id=s.id
        WHERE sp.parent_id=? AND s.coaching_id=?");
    $stmt2->execute([$parent['id'], $cid]);
    $children = $stmt2->fetchAll();
} else {
    // Fallback: match by parent_email in students
    $children = [];
}

// If no children via parent table, try matching by parent_phone/email in students
if (empty($children)) {
    $stmt3 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s
        LEFT JOIN courses c ON c.id=s.course_id
        WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)");
    $stmt3->execute([$cid, $_SESSION['email'], $_SESSION['email']]);
    $children = $stmt3->fetchAll();
}

// Stats for each child
$stats = [];
foreach ($children as $child) {
    $sid = $child['id'];
    // Attendance this month
    $a = $pdo->prepare("SELECT status,COUNT(*) as cnt FROM attendance WHERE student_id=? AND coaching_id=? AND MONTH(date)=MONTH(NOW()) GROUP BY status");
    $a->execute([$sid,$cid]);
    $att = []; foreach ($a->fetchAll() as $r) $att[$r['status']] = $r['cnt'];
    $total_att = array_sum($att);
    // Pending fees
    $f = $pdo->prepare("SELECT COUNT(*) FROM fees WHERE student_id=? AND coaching_id=? AND status='pending'");
    $f->execute([$sid,$cid]);
    $pending_fees = $f->fetchColumn();
    // Latest result
    $r = $pdo->prepare("SELECT AVG(percentage) as avg_pct FROM results WHERE student_id=? AND coaching_id=?");
    $r->execute([$sid,$cid]);
    $avg_pct = round($r->fetchColumn() ?? 0, 1);
    // Pending assignments
    $as = $pdo->prepare("SELECT COUNT(*) FROM assignments a WHERE a.course_id=? AND a.coaching_id=? AND a.status='active' AND a.due_date >= NOW() AND NOT EXISTS (SELECT 1 FROM assignment_submissions sub WHERE sub.assignment_id=a.id AND sub.student_id=?)");
    $as->execute([$child['course_id'] ?? 0, $cid, $sid]);
    $pending_assignments = $as->fetchColumn();

    $stats[$sid] = [
        'attendance_pct' => $total_att > 0 ? round(($att['present']??0)/$total_att*100) : 0,
        'present' => $att['present'] ?? 0,
        'absent'  => $att['absent']  ?? 0,
        'pending_fees' => $pending_fees,
        'avg_result' => $avg_pct,
        'pending_assignments' => $pending_assignments,
    ];
}

// Recent notifications
$notifs = $pdo->prepare("SELECT * FROM notifications WHERE coaching_id=? AND (target_audience='all' OR target_audience='parent') ORDER BY created_at DESC LIMIT 5");
$notifs->execute([$cid]); $notifs = $notifs->fetchAll();

startPage('Parent Dashboard', 'Monitor your children\'s progress');
?>

<div class="breadcrumb">
    <i class="fas fa-home"></i>
    <span class="separator">/</span>
    <span class="current">Dashboard</span>
</div>

<!-- Welcome Card -->
<div class="card animate" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;padding:28px;margin-bottom:24px;">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
        <div style="width:64px;height:64px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;flex-shrink:0;">
            <?= strtoupper(substr($_SESSION['name'],0,1)) ?>
        </div>
        <div>
            <h2 style="color:white;font-size:20px;margin-bottom:4px;">
                Welcome, <?= htmlspecialchars($_SESSION['name']) ?>!
            </h2>
            <p style="color:rgba(255,255,255,0.8);font-size:14px;">
                <i class="fas fa-users"></i> You have <?= count($children) ?> child<?= count($children) != 1 ? 'ren' : '' ?> enrolled
            </p>
        </div>
        <div style="margin-left:auto;">
            <a href="<?= BASE_URL ?>/parent/students.php" class="btn" style="background:rgba(255,255,255,0.2);color:white;border:1px solid rgba(255,255,255,0.4);">
                <i class="fas fa-user-graduate"></i> View Children
            </a>
        </div>
    </div>
</div>

<?php if (empty($children)): ?>
<div class="card">
    <div class="empty-state">
        <div class="empty-state-icon"><i class="fas fa-user-graduate"></i></div>
        <h4>No Children Linked</h4>
        <p>Please contact your coaching admin to link your children to your parent account.</p>
        <p style="font-size:13px;color:var(--text-secondary);">Your account email: <strong><?= htmlspecialchars($_SESSION['email']) ?></strong></p>
    </div>
</div>
<?php else: ?>

<!-- Children Cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(340px,1fr));gap:24px;margin-bottom:24px;">
<?php foreach ($children as $child):
    $s = $stats[$child['id']];
    $att_color = $s['attendance_pct'] >= 75 ? 'var(--success)' : ($s['attendance_pct'] >= 50 ? 'var(--warning)' : 'var(--danger)');
?>
<div class="card hover-lift animate">
    <div style="padding:20px;border-bottom:1px solid var(--border);">
        <div style="display:flex;align-items:center;gap:14px;">
            <div style="width:52px;height:52px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;color:white;flex-shrink:0;">
                <?= strtoupper(substr($child['name'],0,1)) ?>
            </div>
            <div>
                <div style="font-weight:700;font-size:15px;"><?= htmlspecialchars($child['name']) ?></div>
                <div style="font-size:12.5px;color:var(--text-secondary);"><?= htmlspecialchars($child['course_name'] ?? 'No Course') ?></div>
                <div style="font-size:12px;margin-top:2px;">
                    <code style="background:#f1f5f9;padding:2px 6px;border-radius:4px;"><?= htmlspecialchars($child['admission_no']) ?></code>
                </div>
            </div>
            <span class="badge badge-<?= $child['status']==='active'?'success':'secondary' ?>" style="margin-left:auto;">
                <?= ucfirst($child['status']) ?>
            </span>
        </div>
    </div>
    <div style="padding:16px 20px;">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;text-align:center;margin-bottom:16px;">
            <div>
                <div style="font-size:22px;font-weight:800;color:<?= $att_color ?>;"><?= $s['attendance_pct'] ?>%</div>
                <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Attendance</div>
            </div>
            <div>
                <div style="font-size:22px;font-weight:800;color:var(--primary);"><?= $s['avg_result'] ?>%</div>
                <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Avg Score</div>
            </div>
            <div>
                <div style="font-size:22px;font-weight:800;color:<?= $s['pending_fees'] > 0 ? 'var(--danger)' : 'var(--success)' ?>;"><?= $s['pending_fees'] ?></div>
                <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Pending Fee</div>
            </div>
        </div>
        <?php if ($s['attendance_pct'] < 75): ?>
        <div style="padding:8px 12px;background:#fef3c7;border-radius:6px;font-size:12px;color:#92400e;margin-bottom:12px;">
            <i class="fas fa-exclamation-triangle"></i> Low attendance warning!
        </div>
        <?php endif; ?>
        <?php if ($s['pending_fees'] > 0): ?>
        <div style="padding:8px 12px;background:#fef2f2;border-radius:6px;font-size:12px;color:#991b1b;margin-bottom:12px;">
            <i class="fas fa-money-bill-wave"></i> <?= $s['pending_fees'] ?> pending fee(s)
        </div>
        <?php endif; ?>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/parent/attendance.php?student_id=<?= $child['id'] ?>" class="btn btn-sm btn-outline-primary" style="flex:1;justify-content:center;">
                <i class="fas fa-clipboard-check"></i> Attendance
            </a>
            <a href="<?= BASE_URL ?>/parent/results.php?student_id=<?= $child['id'] ?>" class="btn btn-sm btn-outline-primary" style="flex:1;justify-content:center;">
                <i class="fas fa-chart-bar"></i> Results
            </a>
            <a href="<?= BASE_URL ?>/parent/fees.php?student_id=<?= $child['id'] ?>" class="btn btn-sm btn-outline-<?= $s['pending_fees']>0?'danger':'primary' ?>" style="flex:1;justify-content:center;">
                <i class="fas fa-money-bill-wave"></i> Fees
            </a>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<?php endif; ?>

<!-- Notifications -->
<?php if (!empty($notifs)): ?>
<div class="card animate">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-bell"></i> Recent Notifications</div>
    </div>
    <div class="card-body" style="padding:0;">
        <?php foreach ($notifs as $n): ?>
        <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;gap:12px;align-items:flex-start;">
            <?php
            $ncolors=['info'=>'#3b82f6','warning'=>'#f59e0b','alert'=>'#ef4444','success'=>'#10b981','general'=>'#6366f1'];
            $nicons=['info'=>'fas fa-info-circle','warning'=>'fas fa-exclamation-triangle','alert'=>'fas fa-bell','success'=>'fas fa-check-circle','general'=>'fas fa-bell'];
            $nt=$n['type']??'general';
            ?>
            <div style="width:36px;height:36px;border-radius:50%;background:<?=$ncolors[$nt]??'#6366f1'?>15;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="<?=$nicons[$nt]??'fas fa-bell'?>" style="color:<?=$ncolors[$nt]??'#6366f1'?>;"></i>
            </div>
            <div style="flex:1;">
                <div style="font-weight:600;font-size:14px;"><?=htmlspecialchars($n['title'])?></div>
                <div style="font-size:13px;color:var(--text-secondary);margin-top:2px;"><?=htmlspecialchars($n['message'])?></div>
                <div style="font-size:11px;color:var(--text-secondary);margin-top:4px;"><?=date('d M Y, h:i A',strtotime($n['created_at']))?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<?php endPage(); ?>
