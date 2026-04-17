<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

// Get children
function getParentChildren($pdo, $cid, $uid, $email) {
    $stmt = $pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?");
    $stmt->execute([$uid,$cid]); $p = $stmt->fetch();
    if ($p) {
        $stmt2 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?");
        $stmt2->execute([$p['id'],$cid]); $r = $stmt2->fetchAll();
        if (!empty($r)) return $r;
    }
    $stmt2 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)");
    $stmt2->execute([$cid,$email,$email]); return $stmt2->fetchAll();
}
$children = getParentChildren($pdo, $cid, $_SESSION['user_id'], $_SESSION['email']);
$sel_id = (int)($_GET['student_id'] ?? ($children[0]['id'] ?? 0));
$selected = null;
foreach ($children as $c) { if ($c['id'] == $sel_id) { $selected = $c; break; } }

$month = $_GET['month'] ?? date('Y-m');
[$y,$m] = explode('-', $month);

$records = [];
if ($selected) {
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE student_id=? AND coaching_id=? AND DATE_FORMAT(date,'%Y-%m')=? ORDER BY date");
    $stmt->execute([$sel_id,$cid,$month]); $records = $stmt->fetchAll();
}
$counts = ['present'=>0,'absent'=>0,'late'=>0,'leave'=>0];
foreach ($records as $r) if (isset($counts[$r['status']])) $counts[$r['status']]++;
$total = array_sum($counts);

startPage('Child Attendance', 'Monthly attendance report');
?>
<div class="page-header">
    <div class="page-header-left"><h2><i class="fas fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i>Attendance</h2></div>
</div>

<!-- Child Selector -->
<?php if (count($children) > 1): ?>
<div class="card" style="margin-bottom:20px;"><div class="card-body" style="padding:14px 20px;">
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
        <div style="flex:1;min-width:200px;">
            <label class="form-label">Select Child</label>
            <select onchange="window.location.href='/parent/attendance.php?student_id='+this.value+'&month=<?= $month ?>'" class="form-control">
                <?php foreach ($children as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id']==$sel_id?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Month</label>
            <input type="month" class="form-control" value="<?= $month ?>" onchange="window.location.href='/parent/attendance.php?student_id=<?= $sel_id ?>&month='+this.value">
        </div>
    </div>
</div></div>
<?php elseif ($selected): ?>
<div style="margin-bottom:16px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
    <strong><?= htmlspecialchars($selected['name']) ?></strong>
    <span style="color:var(--text-secondary);">|</span>
    <input type="month" class="form-control" value="<?= $month ?>" style="width:180px;" onchange="window.location.href='/parent/attendance.php?student_id=<?= $sel_id ?>&month='+this.value">
</div>
<?php endif; ?>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
    <?php $stat_colors=['present'=>'success','absent'=>'danger','late'=>'warning','leave'=>'info']; ?>
    <?php $stat_icons=['present'=>'fas fa-check-circle','absent'=>'fas fa-times-circle','late'=>'fas fa-clock','leave'=>'fas fa-calendar-minus']; ?>
    <?php foreach ($counts as $s=>$cnt): ?>
    <div class="card text-center animate">
        <div class="card-body" style="padding:20px 14px;">
            <div style="font-size:30px;font-weight:800;color:var(--<?= $stat_colors[$s] ?>);"><?= $cnt ?></div>
            <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;margin-top:4px;"><?= ucfirst($s) ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($total > 0): ?>
<div class="card animate" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <span style="font-size:13.5px;font-weight:600;">Attendance Rate</span>
            <span style="font-size:15px;font-weight:700;color:var(--<?= ($counts['present']/$total*100)>=75?'success':'danger' ?>);"><?= round($counts['present']/$total*100) ?>%</span>
        </div>
        <div style="background:#f1f5f9;border-radius:8px;overflow:hidden;height:10px;">
            <div style="height:100%;background:var(--success);width:<?= round($counts['present']/$total*100) ?>%;transition:width 1s;"></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Records Table -->
<div class="card animate">
    <div class="card-header"><div class="card-title"><i class="fas fa-list"></i> Daily Records - <?= date('F Y', strtotime($month.'-01')) ?></div></div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>Date</th><th>Day</th><th>Status</th><th>Remark</th></tr></thead>
            <tbody>
            <?php if (empty($records)): ?>
            <tr><td colspan="4"><div class="empty-state"><p>No attendance records for this month.</p></div></td></tr>
            <?php else: foreach ($records as $r):
                $sc=['present'=>'success','absent'=>'danger','late'=>'warning','leave'=>'info'];
            ?>
            <tr>
                <td><?= date('d M Y', strtotime($r['date'])) ?></td>
                <td><?= date('l', strtotime($r['date'])) ?></td>
                <td><span class="badge badge-<?= $sc[$r['status']]??'secondary' ?>"><?= ucfirst($r['status']) ?></span></td>
                <td style="font-size:13px;color:var(--text-secondary);"><?= htmlspecialchars($r['remark'] ?? '—') ?></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endPage(); ?>
