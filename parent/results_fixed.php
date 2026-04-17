<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

function getParentChildren($pdo,$cid,$uid,$email) {
    $stmt=$pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?");
    $stmt->execute([$uid,$cid]); $p=$stmt->fetch();
    if ($p) {
        $stmt2 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?");
        $stmt2->execute([$p['id'],$cid]); 
        $r = $stmt2->fetchAll(); 
        if (!empty($r)) return $r;
    }
    $stmt2 = $pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)");
    $stmt2->execute([$cid,$email,$email]); 
    return $stmt2->fetchAll();
}
$children = getParentChildren($pdo,$cid,$_SESSION['user_id'],$_SESSION['email']);
$sel_id   = (int)($_GET['student_id'] ?? ($children[0]['id'] ?? 0));
$selected = null;
foreach ($children as $c) { 
    if ($c['id']==$sel_id) { 
        $selected=$c; 
        break; 
    } 
}

$results = $exams = array();
if ($selected) {
    $stmt = $pdo->prepare("SELECT r.*,e.name as exam_name,e.exam_type,s.name as subject_name FROM results r LEFT JOIN exams e ON e.id=r.exam_id LEFT JOIN subjects s ON s.id=r.subject_id WHERE r.student_id=? AND r.coaching_id=? ORDER BY e.start_date DESC, r.id DESC");
    $stmt->execute([$sel_id,$cid]); 
    $results = $stmt->fetchAll();
}

startPage("Results", "View exam results");
?>
<div class="page-header">
    <div class="page-header-left"><h2><i class="fas fa-chart-bar" style="color:var(--primary);margin-right:8px;"></i>Exam Results</h2></div>
</div>

<?php if (count($children)>1): ?>
<div class="card" style="margin-bottom:20px;"><div class="card-body" style="padding:14px 20px;">
    <label class="form-label">Select Child</label>
    <select onchange="window.location.href='/parent/results.php?student_id='+this.value" class="form-control" style="max-width:300px;">
        <?php foreach ($children as $c): ?>
        <option value="<?=$c['id']?>" <?=$c['id']==$sel_id?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
        <?php endforeach; ?>
    </select>
</div></div>
<?php endif; ?>

<?php if ($selected && !empty($results)):
    $total_pct = array_sum(array_column($results,'percentage'));
    $avg_pct   = count($results) > 0 ? round($total_pct/count($results),1) : 0;
    $passed = 0;
    foreach ($results as $r) {
        if ($r['status'] === 'pass') {
            $passed++;
        }
    }
?>
<!-- Summary Cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:16px;margin-bottom:24px;">
    <div class="card text-center animate"><div class="card-body" style="padding:18px;">
        <div style="font-size:28px;font-weight:800;color:var(--primary);"><?=count($results)?></div>
        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Total Exams</div>
    </div></div>
    <div class="card text-center animate"><div class="card-body" style="padding:18px;">
        <div style="font-size:28px;font-weight:800;color:var(--success);"><?=$passed?></div>
        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Passed</div>
    </div></div>
    <div class="card text-center animate"><div class="card-body" style="padding:18px;">
        <div style="font-size:28px;font-weight:800;color:var(--danger);"><?=count($results)-$passed?></div>
        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Failed</div>
    </div></div>
    <div class="card text-center animate"><div class="card-body" style="padding:18px;">
        <div style="font-size:28px;font-weight:800;color:var(--warning);"><?=$avg_pct?>%</div>
        <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Average</div>
    </div></div>
</div>

<div class="card animate">
    <div class="card-header"><div class="card-title"><i class="fas fa-list-alt"></i> Result Details - <?=htmlspecialchars($selected['name'])?></div></div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>Exam</th><th>Type</th><th>Subject</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($results as $r): ?>
            <tr>
                <td style="font-weight:600;"><?=htmlspecialchars($r['exam_name']??'—')?></td>
                <td><span class="badge badge-info"><?=ucfirst($r['exam_type']??'—')?></span></td>
                <td><?=htmlspecialchars($r['subject_name']??'—')?></td>
                <td><?=$r['marks_obtained']?> / <?=$r['total_marks']??100?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div style="flex:1;background:#f1f5f9;border-radius:4px;overflow:hidden;height:6px;min-width:60px;">
                            <div style="height:100%;background:<?=$r['percentage']>=60?'var(--success)':'var(--danger)'?>;width:<?=min(100,$r['percentage'])?>%;"></div>
                    </div>
                    <span><?=$r['percentage']?>%</span>
                </td>
                <td><span style="font-size:16px;font-weight:700;color:var(--primary);"><?=$r['grade']??'—'?></span></td>
                <td><span class="badge badge-<?=$r['status']==='pass'?'success':'danger'?>"><?=$r['status']==='pass'?'Pass':'Fail'?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-chart-bar"></i></div>
    <h4>No Results Yet</h4><p>Exam results will appear here once published.</p>
</div></div>
<?php endif; ?>
<?php endPage(); ?>
