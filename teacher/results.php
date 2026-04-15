<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('teacher', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$uid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='enter_results') {
        $exam_id=(int)($_POST['exam_id']??0);
        $results=$_POST['results']??[];
        $saved=0;
        foreach($results as $student_id=>$marks) {
            $student_id=(int)$student_id; $obtained=(float)$marks;
            $exam=$pdo->prepare("SELECT total_marks,pass_marks FROM exams WHERE id=? AND coaching_id=?");
            $exam->execute([$exam_id,$cid]); $e=$exam->fetch();
            if (!$e) continue;
            $pct=round(($obtained/$e['total_marks'])*100,2);
            $grade=calculateGrade($pct);
            $status=$pct>=($e['pass_marks']/$e['total_marks']*100)?'pass':'fail';
            $check=$pdo->prepare("SELECT id FROM results WHERE exam_id=? AND student_id=? AND coaching_id=?");
            $check->execute([$exam_id,$student_id,$cid]);
            if ($existing=$check->fetch()) {
                $pdo->prepare("UPDATE results SET obtained_marks=?,total_marks=?,percentage=?,grade=?,status=?,entered_by=? WHERE id=?")->execute([$obtained,$e['total_marks'],$pct,$grade,$status,$uid,$existing['id']]);
            } else {
                $pdo->prepare("INSERT INTO results (coaching_id,exam_id,student_id,obtained_marks,total_marks,percentage,grade,status,entered_by) VALUES (?,?,?,?,?,?,?,?,?)")->execute([$cid,$exam_id,$student_id,$obtained,$e['total_marks'],$pct,$grade,$status,$uid]);
            }
            $pdo->prepare("UPDATE exams SET status='completed' WHERE id=?")->execute([$exam_id]);
            $saved++;
        }
        jsonResponse(['success'=>true,'message'=>"Saved $saved results!"]);
    }
}

// Get exams for my courses
$courses_stmt=$pdo->prepare("SELECT DISTINCT c.id,c.name FROM courses c LEFT JOIN timetable t ON t.course_id=c.id AND t.teacher_id=? LEFT JOIN subjects s ON s.course_id=c.id AND s.teacher_id=? WHERE c.coaching_id=? AND (t.teacher_id=? OR s.teacher_id=?)");
$courses_stmt->execute([$_SESSION['teacher_id']??0,$_SESSION['teacher_id']??0,$cid,$_SESSION['teacher_id']??0,$_SESSION['teacher_id']??0]);
$my_courses=$courses_stmt->fetchAll();

if (empty($my_courses)) {
    $all=$pdo->prepare("SELECT id,name FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
    $all->execute([$cid]); $my_courses=$all->fetchAll();
}

$my_course_ids=array_column($my_courses,'id');
$exams=[];
if (!empty($my_course_ids)) {
    $pl=implode(',',array_fill(0,count($my_course_ids),'?'));
    $stmt=$pdo->prepare("SELECT e.*,c.name as course_name,(SELECT COUNT(*) FROM results r WHERE r.exam_id=e.id) as result_count FROM exams e LEFT JOIN courses c ON c.id=e.course_id WHERE e.coaching_id=? AND (e.course_id IN($pl) OR e.course_id IS NULL) ORDER BY e.created_at DESC");
    $stmt->execute(array_merge([$cid],$my_course_ids)); $exams=$stmt->fetchAll();
}

$action=$_GET['action']??'list';
$selected_exam=null; $students_for_results=[];
if ($action==='enter'&&isset($_GET['exam_id'])) {
    $eid=(int)$_GET['exam_id'];
    $stmt=$pdo->prepare("SELECT e.*,c.name as course_name FROM exams e LEFT JOIN courses c ON c.id=e.course_id WHERE e.id=? AND e.coaching_id=?");
    $stmt->execute([$eid,$cid]); $selected_exam=$stmt->fetch();
    if ($selected_exam) {
        $stmt2=$pdo->prepare("SELECT s.id,s.name,s.admission_no,r.obtained_marks,r.percentage,r.grade,r.status as res_status FROM students s LEFT JOIN results r ON r.student_id=s.id AND r.exam_id=? AND r.coaching_id=? WHERE s.coaching_id=? AND s.status='active' AND (s.course_id=? OR ?=0) ORDER BY s.name");
        $stmt2->execute([$eid,$cid,$cid,$selected_exam['course_id']??0,$selected_exam['course_id']??0]);
        $students_for_results=$stmt2->fetchAll();
    }
}

startPage('Enter Results','Record exam marks for students');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-chart-bar" style="color:var(--primary);margin-right:8px;"></i>Exam Results</h2>
    </div>
</div>

<?php if ($action==='enter'&&$selected_exam):?>
<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/teacher/results.php">Results</a><span class="separator">/</span>
    <span class="current">Enter Results - <?=htmlspecialchars($selected_exam['name'])?></span>
</div>
<div class="card" style="margin-bottom:16px;">
    <div class="card-body" style="padding:14px 20px;">
        <div style="display:flex;gap:20px;flex-wrap:wrap;">
            <div><span style="font-size:11px;color:var(--text-secondary);">EXAM</span><div style="font-weight:700;"><?=htmlspecialchars($selected_exam['name'])?></div></div>
            <div><span style="font-size:11px;color:var(--text-secondary);">COURSE</span><div><?=htmlspecialchars($selected_exam['course_name']??'All')?></div></div>
            <div><span style="font-size:11px;color:var(--text-secondary);">TOTAL MARKS</span><div style="font-weight:700;color:var(--primary);"><?=$selected_exam['total_marks']?></div></div>
            <div><span style="font-size:11px;color:var(--text-secondary);">PASS MARKS</span><div style="color:var(--success);font-weight:600;"><?=$selected_exam['pass_marks']?></div></div>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-edit"></i> Enter Marks (Max: <?=$selected_exam['total_marks']?>)</div>
        <button onclick="saveResults(<?=$selected_exam['id']?>)" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save All</button>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>#</th><th>Student</th><th>Adm. No</th><th>Marks</th><th>Previous %</th><th>Preview</th></tr></thead>
            <tbody>
                <?php foreach($students_for_results as $i=>$s):?>
                <tr>
                    <td><?=$i+1?></td>
                    <td style="font-weight:600;"><?=htmlspecialchars($s['name'])?></td>
                    <td><code style="font-size:11px;"><?=htmlspecialchars($s['admission_no']??'')?></code></td>
                    <td>
                        <input type="number" class="form-control marks-input" data-student="<?=$s['id']?>" style="width:120px;padding:7px 10px;" value="<?=$s['obtained_marks']??''?>" min="0" max="<?=$selected_exam['total_marks']?>" placeholder="Marks" onchange="updatePreview(this,<?=$selected_exam['total_marks']?>,<?=$selected_exam['pass_marks']?>)">
                    </td>
                    <td><?=$s['percentage']?'<span style="font-weight:600;color:'.($s['res_status']==='pass'?'var(--success)':'var(--danger)').';">'.$s['percentage'].'%</span>':'<span style="color:var(--text-secondary);font-size:12px;">—</span>'?></td>
                    <td class="preview-<?=$s['id']?>"><?php if($s['res_status']):?><span class="badge badge-<?=$s['res_status']==='pass'?'success':'danger'?>"><?=ucfirst($s['res_status'])?></span><?php endif;?></td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
    <div class="card-footer" style="display:flex;justify-content:space-between;align-items:center;">
        <a href="<?= BASE_URL ?>/teacher/results.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
        <button onclick="saveResults(<?=$selected_exam['id']?>)" class="btn btn-primary"><i class="fas fa-save"></i> Save All Results</button>
    </div>
</div>

<?php else:?>
<?php if(empty($exams)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-file-alt"></i></div><h4>No exams available</h4><p>Exams will appear here once created by the admin.</p></div></div>
<?php else:?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
    <?php foreach($exams as $e):
    $type_colors=['class_test'=>'info','monthly'=>'primary','midterm'=>'warning','final'=>'danger','mock'=>'secondary'];
    $stat_colors=['scheduled'=>'info','ongoing'=>'warning','completed'=>'success','cancelled'=>'secondary'];
    ?>
    <div class="card hover-lift animate">
        <div style="padding:18px 20px;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;">
                <div>
                    <div style="font-weight:700;font-size:14.5px;margin-bottom:4px;"><?=htmlspecialchars($e['name'])?></div>
                    <div style="font-size:12px;color:var(--text-secondary);"><?=htmlspecialchars($e['course_name']??'All Courses')?></div>
                </div>
                <span class="badge badge-<?=$stat_colors[$e['status']]??'secondary'?>"><?=ucfirst($e['status'])?></span>
            </div>
            <div style="margin-top:8px;display:flex;gap:8px;">
                <span class="badge badge-<?=$type_colors[$e['exam_type']]??'secondary'?>"><?=ucwords(str_replace('_',' ',$e['exam_type']))?></span>
                <span style="font-size:12px;color:var(--text-secondary);">Pass: <?=$e['pass_marks']?>/<?=$e['total_marks']?></span>
                <span style="font-size:12px;color:var(--text-secondary);"><?=$e['result_count']?> results entered</span>
            </div>
        </div>
        <div class="card-footer" style="display:flex;gap:8px;justify-content:flex-end;">
            <a href="?action=enter&exam_id=<?=$e['id']?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Enter Results</a>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>
<?php endif;?>

<script>
function updatePreview(inp,total,pass){
    const m=parseFloat(inp.value)||0;
    const pct=(m/total)*100;
    const sid=inp.dataset.student;
    const cell=document.querySelector('.preview-'+sid);
    if(cell) cell.innerHTML=pct>=(pass/total*100)?'<span class="badge badge-success">Pass</span>':'<span class="badge badge-danger">Fail</span>';
}
async function saveResults(examId){
    const fd=new FormData();
    fd.append('action','enter_results'); fd.append('exam_id',examId);
    document.querySelectorAll('.marks-input').forEach(i=>{if(i.value!=='')fd.append(`results[${i.dataset.student}]`,i.value);});
    const d=await(await fetch('<?= BASE_URL ?>/teacher/results.php',{method:'POST',body:fd})).json();
    App.toast(d.message,d.success?'success':'error');
    if(d.success) setTimeout(()=>window.location.href='<?= BASE_URL ?>/teacher/results.php',1000);
}
</script>
<?php endPage();?>
