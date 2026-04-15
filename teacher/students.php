<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('teacher', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$tid=$_SESSION['teacher_id']??0;

// Get my courses
$courses_stmt=$pdo->prepare("SELECT DISTINCT c.* FROM courses c LEFT JOIN timetable t ON t.course_id=c.id AND t.teacher_id=? LEFT JOIN subjects s ON s.course_id=c.id AND s.teacher_id=? WHERE c.coaching_id=? AND (t.teacher_id=? OR s.teacher_id=?)");
$courses_stmt->execute([$tid,$tid,$cid,$tid,$tid]); $courses=$courses_stmt->fetchAll();

if (empty($courses)) {
    $all=$pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
    $all->execute([$cid]); $courses=$all->fetchAll();
}

$course_filter=(int)($_GET['course']??($courses[0]['id']??0));
$search=$_GET['search']??'';

$where="WHERE s.coaching_id=? AND s.status='active'";
$params=[$cid];
if ($course_filter) { $where.=" AND s.course_id=?"; $params[]=$course_filter; }
if ($search) { $where.=" AND (s.name LIKE ? OR s.admission_no LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; }

$stmt=$pdo->prepare("SELECT s.*,c.name as course_name,
    (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.status='present' AND a.coaching_id=s.coaching_id) as att_present,
    (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.coaching_id=s.coaching_id) as att_total,
    (SELECT AVG(r.percentage) FROM results r WHERE r.student_id=s.id AND r.coaching_id=s.coaching_id) as avg_score
    FROM students s LEFT JOIN courses c ON c.id=s.course_id $where ORDER BY s.name");
$stmt->execute($params); $students=$stmt->fetchAll();

startPage('My Students','View students in your classes');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-users" style="color:var(--primary);margin-right:8px;"></i>My Students</h2>
        <p><?=count($students)?> students</p>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:12px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div style="min-width:200px;">
                <label class="form-label">Course</label>
                <select name="course" class="form-control" onchange="this.form.submit()">
                    <option value="">All My Courses</option>
                    <?php foreach($courses as $c):?>
                    <option value="<?=$c['id']?>" <?=$course_filter==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div style="flex:1;min-width:200px;">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" value="<?=htmlspecialchars($search)?>" placeholder="Search by name or admission no...">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <a href="<?= BASE_URL ?>/teacher/students.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>
</div>

<?php if(empty($students)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-users"></i></div><h4>No students found</h4></div></div>
<?php else:?>
<div class="card animate">
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr><th>#</th><th>Student</th><th>Course</th><th>Phone</th><th>Attendance</th><th>Avg Score</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach($students as $i=>$s):
                $att_pct=$s['att_total']>0?round($s['att_present']/$s['att_total']*100):0;
                ?>
                <tr>
                    <td><?=$i+1?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if($s['photo']):?><img src="/assets/uploads/<?=$s['photo']?>" class="avatar avatar-sm"><?php else:?><div class="avatar avatar-sm" style="background:var(--primary);"><?=strtoupper(substr($s['name'],0,1))?></div><?php endif;?>
                            <div>
                                <div style="font-weight:600;"><?=htmlspecialchars($s['name'])?></div>
                                <div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($s['admission_no']??'')?></div>
                            </div>
                        </div>
                    </td>
                    <td style="font-size:13px;"><?=htmlspecialchars($s['course_name']??'N/A')?></td>
                    <td style="font-size:13px;"><?=htmlspecialchars($s['phone']??'N/A')?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress" style="width:60px;"><div class="progress-bar <?=$att_pct>=75?'success':($att_pct>=50?'warning':'danger')?>" style="width:<?=$att_pct?>%"></div></div>
                            <span style="font-size:12.5px;font-weight:600;color:<?=$att_pct>=75?'var(--success)':'var(--danger)'?>"><?=$att_pct?>%</span>
                        </div>
                    </td>
                    <td>
                        <?php if($s['avg_score']):?>
                        <span style="font-weight:700;color:var(--primary);"><?=round($s['avg_score'],1)?>%</span>
                        <?php else:?><span style="color:var(--text-secondary);font-size:12px;">No exams</span><?php endif;?>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/teacher/attendance.php?course=<?=$s['course_id']?>" class="btn btn-sm btn-success btn-icon" title="Mark Attendance"><i class="fas fa-clipboard-check"></i></a>
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php endif;?>

<?php endPage();?>
