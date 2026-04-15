<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('teacher', BASE_URL . 'index.php');
$pdo = getPDO(); $cid = getCoachingId();
$uid = $_SESSION['user_id'];

// Get teacher record
$stmt=$pdo->prepare("SELECT t.*,c.name as course_name FROM teachers t LEFT JOIN courses c ON c.id=t.course_id WHERE t.coaching_id=? AND t.email=?");
$stmt->execute([$cid,$_SESSION['email']??'']);
$teacher=$stmt->fetch();

if (!$teacher) {
    echo '<div style="padding:40px;text-align:center;"><h2>Teacher profile not found.</h2><a href="/logout.php">Logout</a></div>';
    exit;
}

$tid=$teacher['id'];
$_SESSION['teacher_id']=$tid;

// My courses
$courses_stmt=$pdo->prepare("SELECT DISTINCT c.* FROM courses c JOIN students s ON s.course_id=c.id WHERE c.coaching_id=? AND EXISTS (SELECT 1 FROM timetable t WHERE t.teacher_id=? AND t.course_id=c.id) ORDER BY c.name");
$courses_stmt->execute([$cid,$tid]); $my_courses=$courses_stmt->fetchAll();

// If no timetable-assigned courses, get subjects
if (empty($my_courses)) {
    $courses_stmt2=$pdo->prepare("SELECT DISTINCT c.* FROM courses c JOIN subjects sub ON sub.course_id=c.id WHERE c.coaching_id=? AND sub.teacher_id=? ORDER BY c.name");
    $courses_stmt2->execute([$cid,$tid]); $my_courses=$courses_stmt2->fetchAll();
}

// Student count in my courses
$my_course_ids=array_column($my_courses,'id');
$student_count=0;
if (!empty($my_course_ids)) {
    $placeholders=implode(',',array_fill(0,count($my_course_ids),'?'));
    $sc=$pdo->prepare("SELECT COUNT(*) FROM students WHERE coaching_id=? AND course_id IN($placeholders) AND status='active'");
    $sc->execute(array_merge([$cid],$my_course_ids)); $student_count=$sc->fetchColumn();
}

// Today's attendance marked by this teacher
$today=date('Y-m-d');
$today_att=$pdo->prepare("SELECT COUNT(DISTINCT student_id) FROM attendance WHERE coaching_id=? AND marked_by=? AND date=?");
$today_att->execute([$cid,$uid,$today]); $today_att=$today_att->fetchColumn();

// Pending assignments to grade
$pending_grade=$pdo->prepare("SELECT COUNT(*) FROM assignment_submissions s JOIN assignments a ON a.id=s.assignment_id WHERE a.coaching_id=? AND a.teacher_id=? AND s.status='submitted'");
$pending_grade->execute([$cid,$tid]); $pending_grade=$pending_grade->fetchColumn();

// Recent results entered
$recent_results=$pdo->prepare("SELECT r.*,e.name as exam_name,s.name as student_name FROM results r JOIN exams e ON e.id=r.exam_id JOIN students s ON s.id=r.student_id WHERE r.coaching_id=? AND r.entered_by=? ORDER BY r.created_at DESC LIMIT 8");
$recent_results->execute([$cid,$uid]); $recent_results=$recent_results->fetchAll();

// Today's timetable
$today_day=date('l');
$today_classes=$pdo->prepare("SELECT t.*,sub.name as subject_name,c.name as course_name FROM timetable t LEFT JOIN subjects sub ON sub.id=t.subject_id LEFT JOIN courses c ON c.id=t.course_id WHERE t.coaching_id=? AND t.teacher_id=? AND t.day_of_week=? ORDER BY t.start_time");
$today_classes->execute([$cid,$tid,$today_day]); $today_classes=$today_classes->fetchAll();

// Notifications
$notifs=$pdo->prepare("SELECT * FROM notifications WHERE coaching_id=? ORDER BY created_at DESC LIMIT 5");
$notifs->execute([$cid]); $notifs=$notifs->fetchAll();

startPage('Teacher Dashboard','Welcome back, '.$teacher['name']);
?>

<div class="breadcrumb">
    <i class="fas fa-home"></i><span class="separator">/</span><span class="current">Dashboard</span>
</div>

<!-- Teacher Welcome -->
<div class="card animate" style="background:linear-gradient(135deg,#0f172a,#1e3a5f);color:white;margin-bottom:24px;">
    <div style="padding:22px 24px;">
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
            <div style="width:60px;height:60px;border-radius:50%;background:var(--success);display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;flex-shrink:0;border:3px solid rgba(255,255,255,0.2);">
                <?=strtoupper(substr($teacher['name'],0,1))?>
            </div>
            <div style="flex:1;">
                <div style="font-size:20px;font-weight:800;"><?=htmlspecialchars($teacher['name'])?></div>
                <div style="color:rgba(255,255,255,0.7);font-size:13px;margin-top:3px;">
                    <span>👨‍🏫 Teacher</span>
                    <?php if($teacher['qualification']):?><span> &bull; 🎓 <?=htmlspecialchars($teacher['qualification'])?></span><?php endif;?>
                    <?php if($teacher['specialization']):?><span> &bull; 📖 <?=htmlspecialchars($teacher['specialization'])?></span><?php endif;?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin-bottom:24px;">
    <div class="stat-card primary animate"><div class="stat-icon primary"><i class="fas fa-users"></i></div><div class="stat-value"><?=$student_count?></div><div class="stat-label">My Students</div></div>
    <div class="stat-card success animate"><div class="stat-icon success"><i class="fas fa-book"></i></div><div class="stat-value"><?=count($my_courses)?></div><div class="stat-label">My Courses</div></div>
    <div class="stat-card info animate"><div class="stat-icon info"><i class="fas fa-clipboard-check"></i></div><div class="stat-value"><?=$today_att?></div><div class="stat-label">Marked Today</div></div>
    <div class="stat-card <?=$pending_grade>0?'warning':'success'?> animate"><div class="stat-icon <?=$pending_grade>0?'warning':'success'?>"><i class="fas fa-tasks"></i></div><div class="stat-value"><?=$pending_grade?></div><div class="stat-label">Pending Grading</div></div>
</div>

<!-- Quick Actions -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">
    <a href="<?= BASE_URL ?>/teacher/attendance.php" class="btn btn-success"><i class="fas fa-clipboard-check"></i> Mark Attendance</a>
    <a href="<?= BASE_URL ?>/teacher/results.php" class="btn btn-primary"><i class="fas fa-chart-bar"></i> Enter Results</a>
    <a href="<?= BASE_URL ?>/teacher/assignments.php" class="btn btn-warning" style="color:white;"><i class="fas fa-tasks"></i> Assignments</a>
    <a href="<?= BASE_URL ?>/teacher/materials.php" class="btn btn-info" style="color:white;"><i class="fas fa-upload"></i> Upload Materials</a>
</div>

<div style="display:grid;grid-template-columns:3fr 2fr;gap:20px;margin-bottom:20px;">
    <!-- Today's Classes -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-calendar-day"></i> Today's Classes (<?=$today_day?>)</div>
            <a href="<?= BASE_URL ?>/teacher/timetable.php" class="btn btn-sm btn-outline-primary">Full Schedule</a>
        </div>
        <?php if(empty($today_classes)):?>
        <div class="empty-state" style="padding:40px;"><div class="empty-state-icon"><i class="fas fa-calendar-times"></i></div><h4>No classes today</h4></div>
        <?php else:?>
        <div style="padding:8px 0;">
            <?php foreach($today_classes as $cls):?>
            <div style="padding:12px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:14px;">
                <div style="text-align:center;min-width:56px;background:var(--primary-light);border-radius:8px;padding:8px 4px;">
                    <div style="font-size:13px;font-weight:700;color:var(--primary);"><?=date('h:i',strtotime($cls['start_time']))?></div>
                    <div style="font-size:10px;color:var(--text-secondary);"><?=date('A',strtotime($cls['start_time']))?></div>
                </div>
                <div style="flex:1;">
                    <div style="font-weight:700;font-size:14px;"><?=htmlspecialchars($cls['subject_name']??'Class')?></div>
                    <div style="font-size:12px;color:var(--text-secondary);">📚 <?=htmlspecialchars($cls['course_name']??'')?>
                        <?php if($cls['room']):?> &bull; 🚪 <?=htmlspecialchars($cls['room'])?><?php endif;?>
                    </div>
                </div>
                <div style="font-size:12px;color:var(--text-secondary);"><?=date('h:i A',strtotime($cls['end_time']))?></div>
                <a href="<?= BASE_URL ?>/teacher/attendance.php" class="btn btn-sm btn-success btn-icon"><i class="fas fa-clipboard-check"></i></a>
            </div>
            <?php endforeach;?>
        </div>
        <?php endif;?>
    </div>
    
    <!-- My Courses -->
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-book"></i> My Courses</div></div>
        <div style="padding:12px;">
            <?php if(empty($my_courses)):?>
            <div class="empty-state" style="padding:24px;"><div style="font-size:13px;color:var(--text-secondary);">No courses assigned</div></div>
            <?php else: foreach($my_courses as $c):
            $sc=$pdo->prepare("SELECT COUNT(*) FROM students WHERE course_id=? AND coaching_id=? AND status='active'");
            $sc->execute([$c['id'],$cid]); $sc=$sc->fetchColumn();
            ?>
            <div style="background:#f8fafc;border-radius:10px;padding:12px 14px;margin-bottom:8px;display:flex;align-items:center;gap:12px;">
                <div style="width:40px;height:40px;background:var(--primary-light);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--primary);font-weight:700;font-size:14px;"><?=strtoupper(substr($c['name'],0,2))?></div>
                <div style="flex:1;">
                    <div style="font-weight:600;font-size:13.5px;"><?=htmlspecialchars($c['name'])?></div>
                    <div style="font-size:12px;color:var(--text-secondary);"><i class="fas fa-users"></i> <?=$sc?> students</div>
                </div>
                <a href="<?= BASE_URL ?>/teacher/attendance.php?course=<?=$c['id']?>" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:3px 8px;">Attend</a>
            </div>
            <?php endforeach; endif;?>
        </div>
    </div>
</div>

<!-- Recent Results + Notifications -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-bar"></i> Recently Entered Results</div>
            <a href="<?= BASE_URL ?>/teacher/results.php" class="btn btn-sm btn-outline-primary">All</a>
        </div>
        <?php if(empty($recent_results)):?>
        <div class="empty-state" style="padding:30px;"><div style="font-size:13px;color:var(--text-secondary);">No results entered yet</div></div>
        <?php else:?>
        <div style="padding:8px 0;">
            <?php foreach($recent_results as $r):?>
            <div style="padding:10px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                <div style="width:36px;height:36px;border-radius:8px;background:<?=$r['status']==='pass'?'#d1fae5':'#fee2e2'?>;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;color:<?=$r['status']==='pass'?'#065f46':'#991b1b'?>;"><?=$r['grade']?></div>
                <div style="flex:1;">
                    <div style="font-size:13px;font-weight:600;"><?=htmlspecialchars($r['student_name'])?></div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($r['exam_name'])?></div>
                </div>
                <span style="font-weight:700;font-size:14px;color:<?=$r['status']==='pass'?'var(--success)':'var(--danger)'?>"><?=$r['percentage']?>%</span>
            </div>
            <?php endforeach;?>
        </div>
        <?php endif;?>
    </div>
    
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-bell"></i> Notifications</div></div>
        <?php if(empty($notifs)):?>
        <div class="empty-state" style="padding:30px;"><div style="font-size:13px;color:var(--text-secondary);">No notifications</div></div>
        <?php else:?>
        <div style="padding:8px 0;">
            <?php foreach($notifs as $n):?>
            <div style="padding:10px 18px;border-bottom:1px solid #f1f5f9;">
                <div style="font-weight:600;font-size:13.5px;"><?=htmlspecialchars($n['title'])?></div>
                <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;"><?=htmlspecialchars(substr($n['message'],0,80))?></div>
                <div style="font-size:11px;color:var(--text-secondary);margin-top:4px;"><?=timeAgo($n['created_at'])?></div>
            </div>
            <?php endforeach;?>
        </div>
        <?php endif;?>
    </div>
</div>

<?php endPage();?>
