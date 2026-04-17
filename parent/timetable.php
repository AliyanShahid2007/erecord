<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

function getParentChildren($pdo,$cid,$uid,$email) {
    $stmt=$pdo->prepare("SELECT * FROM parents WHERE user_id=? AND coaching_id=?"); $stmt->execute([$uid,$cid]); $p=$stmt->fetch();
    if ($p) {
        $stmt2=$pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?"); $stmt2->execute([$p['id'],$cid]); $r=$stmt2->fetchAll(); if(!empty($r)) return $r;
    }
    $stmt2=$pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND (s.parent_email=? OR s.parent_phone=?)"); $stmt2->execute([$cid,$email,$email]); return $stmt2->fetchAll();
}
$children=getParentChildren($pdo,$cid,$_SESSION['user_id'],$_SESSION['email']);
$sel_id=(int)($_GET['student_id']??($children[0]['id']??0));
$selected=null; foreach($children as $c){if($c['id']==$sel_id){$selected=$c;break;}}

$day_filter=$_GET['day']??'';
$tt=[];
if($selected && $selected['course_id']){
    $where="WHERE t.coaching_id=? AND t.course_id=?"; $params=[$cid,$selected['course_id']];
    if($day_filter){ $where.=" AND t.day_of_week=?"; $params[]=$day_filter; }
    $stmt=$pdo->prepare("SELECT t.*,sub.name as subject_name,tea.name as teacher_name FROM timetable t LEFT JOIN subjects sub ON sub.id=t.subject_id LEFT JOIN teachers tea ON tea.id=t.teacher_id $where ORDER BY FIELD(t.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),t.start_time");
    $stmt->execute($params); $tt=$stmt->fetchAll();
}
$days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];

startPage('Timetable','View class schedule');
?>
<div class="page-header">
    <div class="page-header-left"><h2><i class="fas fa-calendar-alt" style="color:var(--primary);margin-right:8px;"></i>Timetable</h2></div>
</div>
<?php if(count($children)>1):?>
<div class="card" style="margin-bottom:20px;"><div class="card-body" style="padding:14px 20px;display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
    <div style="flex:1;min-width:180px;"><label class="form-label">Select Child</label>
    <select onchange="window.location.href='/parent/timetable.php?student_id='+this.value" class="form-control">
        <?php foreach($children as $c):?><option value="<?=$c['id']?>" <?=$c['id']==$sel_id?'selected':''?>><?=htmlspecialchars($c['name'])?></option><?php endforeach;?>
    </select></div>
    <div><label class="form-label">Day</label>
    <select onchange="window.location.href='/parent/timetable.php?student_id=<?=$sel_id?>&day='+this.value" class="form-control">
        <option value="">All Days</option>
        <?php foreach($days as $d):?><option value="<?=$d?>" <?=$d===$day_filter?'selected':''?>><?=$d?></option><?php endforeach;?>
    </select></div>
</div></div>
<?php endif;?>

<?php if(empty($tt)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-calendar-alt"></i></div><h4>No Timetable</h4><p>No schedule found for this course.</p></div></div>
<?php else:
$grouped=[];foreach($tt as $t) $grouped[$t['day_of_week']][]=$t;
$dc=['Monday'=>'#6366f1','Tuesday'=>'#10b981','Wednesday'=>'#f59e0b','Thursday'=>'#3b82f6','Friday'=>'#ef4444','Saturday'=>'#8b5cf6','Sunday'=>'#ec4899'];
?>
<div style="display:flex;flex-direction:column;gap:16px;">
<?php foreach($days as $d): if(!isset($grouped[$d])) continue;?>
<div class="card animate">
    <div style="padding:12px 20px;background:<?=$dc[$d]??'#6366f1'?>15;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;">
        <div style="width:10px;height:10px;border-radius:50%;background:<?=$dc[$d]??'#6366f1'?>;"></div>
        <strong style="color:<?=$dc[$d]??'#6366f1'?>;font-size:14px;"><?=$d?></strong>
        <span style="font-size:12px;color:var(--text-secondary);"><?=count($grouped[$d])?> class<?=count($grouped[$d])>1?'es':''?></span>
    </div>
    <div style="padding:0 20px;">
    <?php foreach($grouped[$d] as $i=>$t):?>
    <div style="display:flex;gap:14px;padding:12px 0;<?=$i>0?'border-top:1px solid #f1f5f9':''?>;">
        <div style="width:80px;text-align:center;background:<?=$dc[$d]??'#6366f1'?>10;border-radius:8px;padding:8px 6px;flex-shrink:0;">
            <div style="font-size:12px;font-weight:700;color:<?=$dc[$d]??'#6366f1'?>;"><?=substr($t['start_time'],0,5)?></div>
            <div style="font-size:10px;color:var(--text-secondary);">to</div>
            <div style="font-size:12px;font-weight:700;color:<?=$dc[$d]??'#6366f1'?>;"><?=substr($t['end_time'],0,5)?></div>
        </div>
        <div style="flex:1;">
            <div style="font-weight:600;font-size:14px;margin-bottom:3px;"><?=htmlspecialchars($t['subject_name']??'General Class')?></div>
            <?php if($t['teacher_name']):?><div style="font-size:12.5px;color:var(--text-secondary);"><i class="fas fa-user-tie"></i> <?=htmlspecialchars($t['teacher_name'])?></div><?php endif;?>
            <?php if($t['room']??$t['room_no']??''):?><div style="font-size:12.5px;color:var(--text-secondary);"><i class="fas fa-door-open"></i> <?=htmlspecialchars($t['room']??$t['room_no']??'')?></div><?php endif;?>
        </div>
    </div>
    <?php endforeach;?>
    </div>
</div>
<?php endforeach;?>
</div>
<?php endif;?>
<?php endPage();?>
