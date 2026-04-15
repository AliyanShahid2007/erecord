<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('teacher', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$tid=$_SESSION['teacher_id']??0;

$days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$today=date('l');
$day_colors=['Monday'=>'#6366f1','Tuesday'=>'#10b981','Wednesday'=>'#f59e0b','Thursday'=>'#3b82f6','Friday'=>'#ef4444','Saturday'=>'#8b5cf6','Sunday'=>'#64748b'];

$stmt=$pdo->prepare("SELECT t.*,sub.name as subject_name,c.name as course_name FROM timetable t LEFT JOIN subjects sub ON sub.id=t.subject_id LEFT JOIN courses c ON c.id=t.course_id WHERE t.coaching_id=? AND t.teacher_id=? ORDER BY FIELD(t.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),t.start_time");
$stmt->execute([$cid,$tid]); $entries=$stmt->fetchAll();

$by_day=[];
foreach($days as $d) $by_day[$d]=[];
foreach($entries as $e) $by_day[$e['day_of_week']][]=$e;

startPage('My Timetable','Your weekly teaching schedule');
?>

<div class="breadcrumb">
    <a href="/teacher/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">My Timetable</span>
</div>

<?php if(empty($entries)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-calendar-alt"></i></div><h4>No classes assigned</h4><p>Your teaching schedule will appear here once set up by the admin.</p></div></div>
<?php else:?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;">
    <?php foreach($days as $day):
    $classes=$by_day[$day]??[];
    $is_today=$day===$today;
    ?>
    <div class="card animate" style="<?=$is_today?'border:2px solid var(--primary);':''?>">
        <div style="padding:14px 18px;background:<?=$day_colors[$day]?>;border-radius:<?=$is_today?'10px':'var(--radius)'?> <?=$is_today?'10px':'var(--radius)'?> 0 0;">
            <div style="color:white;font-weight:700;font-size:15px;display:flex;align-items:center;gap:8px;">
                <?=$day?>
                <?php if($is_today):?><span style="background:rgba(255,255,255,0.25);padding:2px 8px;border-radius:10px;font-size:11px;">TODAY</span><?php endif;?>
            </div>
            <div style="color:rgba(255,255,255,0.75);font-size:12px;"><?=count($classes)?> class<?=count($classes)!==1?'es':''?></div>
        </div>
        <div style="padding:12px;">
            <?php if(empty($classes)):?>
            <div style="text-align:center;padding:20px;color:var(--text-secondary);font-size:13px;"><i class="fas fa-coffee" style="font-size:24px;opacity:0.3;display:block;margin-bottom:8px;"></i>Free day</div>
            <?php else: foreach($classes as $cls):?>
            <div style="background:<?=$is_today?'var(--primary-light)':'#f8fafc'?>;border-left:3px solid <?=$day_colors[$day]?>;border-radius:0 8px 8px 0;padding:10px 12px;margin-bottom:8px;">
                <div style="font-weight:700;font-size:13.5px;color:<?=$is_today?'var(--primary)':'var(--text-primary)'?>;"><?=htmlspecialchars($cls['subject_name']??'Class')?></div>
                <div style="font-size:11.5px;color:var(--text-secondary);">📚 <?=htmlspecialchars($cls['course_name']??'')?></div>
                <?php if($cls['room']):?><div style="font-size:11px;color:var(--text-secondary);">🚪 <?=htmlspecialchars($cls['room'])?></div><?php endif;?>
                <div style="font-size:12px;font-weight:600;color:<?=$day_colors[$day]?>;margin-top:4px;"><i class="fas fa-clock"></i> <?=date('h:i A',strtotime($cls['start_time']))?> – <?=date('h:i A',strtotime($cls['end_time']))?></div>
            </div>
            <?php endforeach; endif;?>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

<?php endPage();?>
