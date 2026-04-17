<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

function getParentChildren($pdo, $cid, $uid, $email) {
    $stmt = $pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?");
    $stmt->execute([$uid, $cid]); $p = $stmt->fetch();
    if ($p) {
        $stmt2 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?");
        $stmt2->execute([$p['id'],$cid]); $r = $stmt2->fetchAll();
        if (!empty($r)) return $r;
    }
    $stmt2 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)");
    $stmt2->execute([$cid,$email,$email]); return $stmt2->fetchAll();
}

$uid = $_SESSION['user_id'];
$children = getParentChildren($pdo, $cid, $uid, $_SESSION['email']);
$sel_id = (int)($_GET['student_id'] ?? ($children[0]['id'] ?? 0));
$selected = null;
foreach ($children as $c) { if ($c['id'] == $sel_id) { $selected = $c; break; } }

$fees = [];
if ($selected) {
    $stmt = $pdo->prepare("SELECT * FROM fees WHERE student_id=? AND coaching_id=? ORDER BY year DESC, created_at DESC");
    $stmt->execute([$sel_id, $cid]);
    $fees = $stmt->fetchAll();
}

$total_amount = 0; $total_paid = 0; $total_late = 0; $total_pending = 0;
foreach ($fees as $f) {
    $late = $f['late_fee'] ?? 0;
    $net = $f['amount'] + $late - ($f['discount'] ?? 0);
    $total_amount += $net;
    $total_paid += ($f['paid_amount'] ?? 0);
    $total_late += $late;
    if (in_array($f['status'], ['pending','overdue','partial'])) {
        $total_pending += max(0, $net - ($f['paid_amount'] ?? 0));
    }
}

startPage('Fee Status', 'View fee payment status');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-money-bill-wave" style="color:var(--primary);margin-right:8px;"></i>Fee Status</h2>
        <p>View your child's fee records</p>
    </div>
</div>

<!-- Child Selector -->
<?php if (count($children) > 1): ?>
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <label class="form-label">Select Child</label>
        <select onchange="window.location.href='/parent/fees.php?student_id='+this.value" class="form-control" style="max-width:300px;">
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

<!-- Summary Cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:24px;">
    <div class="card text-center animate">
        <div class="card-body" style="padding:18px;">
            <div style="font-size:22px;font-weight:800;color:var(--primary);">PKR <?= number_format($total_amount) ?></div>
            <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-top:4px;">Total Billed</div>
        </div>
    </div>
    <div class="card text-center animate">
        <div class="card-body" style="padding:18px;">
            <div style="font-size:22px;font-weight:800;color:var(--success);">PKR <?= number_format($total_paid) ?></div>
            <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-top:4px;">Paid</div>
        </div>
    </div>
    <div class="card text-center animate">
        <div class="card-body" style="padding:18px;">
            <div style="font-size:22px;font-weight:800;color:var(--danger);">PKR <?= number_format($total_pending) ?></div>
            <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-top:4px;">Pending</div>
        </div>
    </div>
    <?php if ($total_late > 0): ?>
    <div class="card text-center animate">
        <div class="card-body" style="padding:18px;">
            <div style="font-size:22px;font-weight:800;color:var(--warning);">PKR <?= number_format($total_late) ?></div>
            <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-top:4px;">Late Fees</div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($total_pending > 0): ?>
<div class="alert alert-danger animate" style="margin-bottom:20px;">
    <i class="fas fa-exclamation-triangle"></i>
    Your child has <strong>PKR <?= number_format($total_pending) ?></strong> in pending fees. Please contact the coaching admin to make payment.
</div>
<?php endif; ?>

<!-- Fee Records -->
<div class="card animate">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-list"></i> Fee Records — <?= htmlspecialchars($selected['name']) ?></div>
    </div>
    <?php if (empty($fees)): ?>
    <div class="card-body">
        <div class="empty-state" style="padding:30px;">
            <div class="empty-state-icon"><i class="fas fa-receipt"></i></div>
            <h4>No Fee Records</h4>
            <p>No fee records found.</p>
        </div>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Receipt</th>
                    <th>Month/Year</th>
                    <th>Amount</th>
                    <th>Late Fee</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fees as $f):
                    $late = $f['late_fee'] ?? 0;
                    $net = $f['amount'] + $late - ($f['discount'] ?? 0);
                    $bal = max(0, $net - ($f['paid_amount'] ?? 0));
                    $status_colors = ['paid'=>'success','pending'=>'warning','overdue'=>'danger','partial'=>'info'];
                    $st = $f['status'] ?? 'pending';
                ?>
                <tr>
                    <td><code style="font-size:12px;"><?= htmlspecialchars($f['receipt_no'] ?? '—') ?></code></td>
                    <td><?= htmlspecialchars($f['month'] ?? '—') ?> <?= $f['year'] ?? '' ?></td>
                    <td>
                        <div style="font-weight:600;">PKR <?= number_format($f['amount']) ?></div>
                        <?php if ($f['discount'] > 0): ?>
                        <div style="font-size:11px;color:var(--success);">-PKR <?= number_format($f['discount']) ?> discount</div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($late > 0): ?>
                        <span style="color:var(--danger);font-weight:600;font-size:13px;">
                            <i class="fas fa-exclamation-circle"></i> PKR <?= number_format($late) ?>
                        </span>
                        <div style="font-size:11px;color:var(--text-secondary);">Late fee</div>
                        <?php else: ?>
                        <span style="color:var(--text-secondary);font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--success);font-weight:600;">PKR <?= number_format($f['paid_amount'] ?? 0) ?></td>
                    <td style="font-weight:700;color:<?= $bal > 0 ? 'var(--danger)' : 'var(--success)' ?>;">
                        PKR <?= number_format($bal) ?>
                    </td>
                    <td style="font-size:12px;">
                        <?= $f['due_date'] ? date('d M Y', strtotime($f['due_date'])) : '—' ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $status_colors[$st] ?? 'secondary' ?>">
                            <?= ucfirst($st) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div style="margin-top:16px;padding:14px 18px;background:#fef3c7;border-radius:10px;border:1px solid #fde68a;font-size:13px;color:#92400e;">
    <i class="fas fa-info-circle"></i>
    <strong>Note:</strong> A late fee of <strong>PKR 200</strong> is automatically applied if fee is not paid by the <strong>10th of each month</strong>.
    To pay fees, please contact your coaching center directly.
</div>
<?php endif; ?>
<?php endPage(); ?>
