<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

function getParentChildren($pdo, $cid, $uid, $email) {
    $stmt = $pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?");
    $stmt->execute([$uid, $cid]); $p = $stmt->fetch();
    if ($p) {
        $stmt2 = $pdo->prepare("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?");
        $stmt2->execute([$p['id'], $cid]); $r = $stmt2->fetchAll();
        if (!empty($r)) return $r;
    }
    $stmt2 = $pdo->prepare("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)");
    $stmt2->execute([$cid, $email, $email]); return $stmt2->fetchAll();
}

$uid = $_SESSION['user_id'];
$children = getParentChildren($pdo, $cid, $uid, $_SESSION['email']);
$sel_id = (int)($_GET['student_id'] ?? ($children[0]['id'] ?? 0));
$selected = null;
foreach ($children as $c) { if ($c['id'] == $sel_id) { $selected = $c; break; } }

$assignments = [];
if ($selected && !empty($selected['course_id'])) {
    $stmt = $pdo->prepare("
        SELECT a.*,
            COALESCE(a.max_marks, a.total_marks, 100) as max_marks,
            (SELECT asub.submission_date FROM assignment_submissions asub WHERE asub.assignment_id=a.id AND asub.student_id=? LIMIT 1) as submitted_at,
            (SELECT COALESCE(asub.marks_obtained, asub.obtained_marks) FROM assignment_submissions asub WHERE asub.assignment_id=a.id AND asub.student_id=? LIMIT 1) as marks_obtained,
            (SELECT asub.status FROM assignment_submissions asub WHERE asub.assignment_id=a.id AND asub.student_id=? LIMIT 1) as sub_status
        FROM assignments a
        WHERE a.course_id=? AND a.coaching_id=? AND a.status='active'
        ORDER BY a.due_date ASC
    ");
    $stmt->execute([$sel_id, $sel_id, $sel_id, $selected['course_id'], $cid]);
    $assignments = $stmt->fetchAll();
}

$today = date('Y-m-d');
$submitted = array_filter($assignments, fn($a) => !empty($a['submitted_at']));
$pending = array_filter($assignments, fn($a) => empty($a['submitted_at']) && (!$a['due_date'] || $a['due_date'] >= $today));
$overdue = array_filter($assignments, fn($a) => empty($a['submitted_at']) && $a['due_date'] && $a['due_date'] < $today);

startPage('Assignments', 'View child assignments');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-tasks" style="color:var(--primary);margin-right:8px;"></i>Assignments</h2>
        <p>Track your child's assignment progress</p>
    </div>
</div>

<!-- Child Selector -->
<?php if (count($children) > 1): ?>
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <label class="form-label">Select Child</label>
        <select onchange="window.location.href='/parent/assignments.php?student_id='+this.value" class="form-control" style="max-width:300px;">
            <?php foreach ($children as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $c['id'] == $sel_id ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
<?php endif; ?>

<?php if (!$selected): ?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-user-graduate"></i></div>
    <h4>No Child Selected</h4>
    <p>Please link your children via the coaching admin.</p>
</div></div>
<?php else: ?>

<!-- Summary Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:24px;">
    <div class="stat-card primary animate">
        <div class="stat-icon primary"><i class="fas fa-tasks"></i></div>
        <div class="stat-value"><?= count($assignments) ?></div>
        <div class="stat-label">Total</div>
    </div>
    <div class="stat-card success animate">
        <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value"><?= count($submitted) ?></div>
        <div class="stat-label">Submitted</div>
    </div>
    <div class="stat-card warning animate">
        <div class="stat-icon warning"><i class="fas fa-clock"></i></div>
        <div class="stat-value"><?= count($pending) ?></div>
        <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card danger animate">
        <div class="stat-icon danger"><i class="fas fa-exclamation-triangle"></i></div>
        <div class="stat-value"><?= count($overdue) ?></div>
        <div class="stat-label">Overdue</div>
    </div>
</div>

<?php if (empty($assignments)): ?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-tasks"></i></div>
    <h4>No Assignments</h4>
    <p>No active assignments at the moment for <?= htmlspecialchars($selected['name']) ?>.</p>
    <?php if (empty($selected['course_id'])): ?>
    <p style="font-size:13px;color:var(--text-secondary);">Note: Student is not enrolled in any course.</p>
    <?php endif; ?>
</div></div>
<?php else: ?>

<div style="display:grid;gap:14px;">
<?php foreach ($assignments as $a):
    $submitted_at = $a['submitted_at'] ?? null;
    $due = $a['due_date'] ?? null;
    $is_submitted = !empty($submitted_at);
    $is_overdue = !$is_submitted && $due && $due < $today;
    $is_pending = !$is_submitted && (!$due || $due >= $today);
    $days_left = $due ? (int)((strtotime($due) - time()) / 86400) : null;
?>
<div class="card hover-lift animate">
    <div class="card-body" style="padding:18px 20px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <div style="font-weight:700;font-size:15px;margin-bottom:6px;">
                    <?= htmlspecialchars($a['title']) ?>
                </div>
                <?php if ($a['description']): ?>
                <div style="font-size:13px;color:var(--text-secondary);margin-bottom:8px;line-height:1.5;">
                    <?= htmlspecialchars(substr($a['description'], 0, 120)) ?><?= strlen($a['description']) > 120 ? '...' : '' ?>
                </div>
                <?php endif; ?>
                <div style="display:flex;gap:14px;font-size:12.5px;flex-wrap:wrap;color:var(--text-secondary);">
                    <?php if ($due): ?>
                    <span><i class="fas fa-calendar-alt" style="color:var(--primary);"></i> Due: <?= date('d M Y', strtotime($due)) ?></span>
                    <?php endif; ?>
                    <span><i class="fas fa-star" style="color:var(--warning);"></i> Max Marks: <?= $a['max_marks'] ?></span>
                    <?php if ($is_pending && $days_left !== null): ?>
                    <span style="color:<?= $days_left <= 2 ? 'var(--danger)' : 'var(--warning)' ?>;font-weight:600;">
                        <i class="fas fa-clock"></i> <?= $days_left ?> day<?= $days_left != 1 ? 's' : '' ?> left
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:8px;flex-shrink:0;">
                <?php if ($is_submitted): ?>
                <span class="badge badge-success"><i class="fas fa-check"></i> Submitted</span>
                <?php if ($submitted_at): ?>
                <div style="font-size:11px;color:var(--text-secondary);"><?= date('d M Y', strtotime($submitted_at)) ?></div>
                <?php endif; ?>
                <?php if ($a['marks_obtained'] !== null && $a['marks_obtained'] !== ''): ?>
                <div style="font-size:13px;font-weight:700;color:var(--success);">
                    <i class="fas fa-trophy"></i> <?= $a['marks_obtained'] ?>/<?= $a['max_marks'] ?>
                </div>
                <?php elseif ($a['sub_status'] === 'graded'): ?>
                <span style="font-size:12px;color:var(--info);">Graded</span>
                <?php else: ?>
                <span class="badge badge-info">Awaiting Grade</span>
                <?php endif; ?>
                <?php elseif ($is_overdue): ?>
                <span class="badge badge-danger"><i class="fas fa-times"></i> Overdue</span>
                <div style="font-size:11px;color:var(--danger);font-weight:600;">Not submitted</div>
                <?php else: ?>
                <span class="badge badge-warning"><i class="fas fa-clock"></i> Pending</span>
                <?php if ($days_left !== null && $days_left <= 3): ?>
                <div style="font-size:11px;color:var(--danger);font-weight:600;">
                    ⚠️ Due soon!
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>
<?php endPage(); ?>
