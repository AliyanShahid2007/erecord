<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$msg=''; $error='';
$action=$_GET['action']??'list';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    
    if ($a==='add') {
        $name=trim($_POST['name']??'');
        $course_id=(int)($_POST['course_id']??0);
        $exam_type=$_POST['exam_type']??'monthly';
        $start_date=$_POST['start_date']??null;
        $end_date=$_POST['end_date']??null;
        $total_marks=(int)($_POST['total_marks']??100);
        $pass_marks=(int)($_POST['pass_marks']??40);
        $instructions=trim($_POST['instructions']??'');
        
        if (!$name) { $error='Exam name required.'; }
        else {
            $pdo->prepare("INSERT INTO exams (coaching_id,name,course_id,exam_type,start_date,end_date,total_marks,pass_marks,status,instructions,created_by) VALUES (?,?,?,?,?,?,?,?,'scheduled',?,?)")
                ->execute([$cid,$name,$course_id?:null,$exam_type,$start_date,$end_date,$total_marks,$pass_marks,$instructions,$_SESSION['user_id']]);
            logActivity('Created exam',"Created: $name",'exams');
            $msg="Exam '$name' created!";
            $action='list';
        }
    } elseif ($a==='enter_results') {
        $exam_id=(int)($_POST['exam_id']??0);
        $results=$_POST['results']??[];
        $saved=0;
        foreach ($results as $student_id => $marks) {
            $student_id=(int)$student_id;
            $obtained=(float)$marks;
            
            $exam=$pdo->prepare("SELECT total_marks,pass_marks FROM exams WHERE id=? AND coaching_id=?");
            $exam->execute([$exam_id,$cid]);
            $e=$exam->fetch();
            if (!$e) continue;
            
            $pct=round(($obtained/$e['total_marks'])*100,2);
            $grade=calculateGrade($pct);
            $status=$pct>=$e['pass_marks']/$e['total_marks']*100?'pass':'fail';
            
            $check=$pdo->prepare("SELECT id FROM results WHERE exam_id=? AND student_id=? AND coaching_id=?");
            $check->execute([$exam_id,$student_id,$cid]);
            
            if ($existing=$check->fetch()) {
                $pdo->prepare("UPDATE results SET obtained_marks=?,total_marks=?,percentage=?,grade=?,status=?,entered_by=? WHERE id=?")
                    ->execute([$obtained,$e['total_marks'],$pct,$grade,$status,$_SESSION['user_id'],$existing['id']]);
            } else {
                $pdo->prepare("INSERT INTO results (coaching_id,exam_id,student_id,obtained_marks,total_marks,percentage,grade,status,entered_by) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$cid,$exam_id,$student_id,$obtained,$e['total_marks'],$pct,$grade,$status,$_SESSION['user_id']]);
            }
            $saved++;
            // Update exam status
            $pdo->prepare("UPDATE exams SET status='completed' WHERE id=?")->execute([$exam_id]);
        }
        jsonResponse(['success'=>true,'message'=>"Saved $saved results!"]);
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM exams WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        jsonResponse(['success'=>true,'message'=>'Exam deleted.']);
    }
}

$exams_stmt=$pdo->prepare("SELECT e.*, c.name as course_name, (SELECT COUNT(*) FROM results r WHERE r.exam_id=e.id) as result_count FROM exams e LEFT JOIN courses c ON c.id=e.course_id WHERE e.coaching_id=? ORDER BY e.created_at DESC");
$exams_stmt->execute([$cid]); $exams=$exams_stmt->fetchAll();

$courses=$pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses=$courses->fetchAll();

$students_for_results=[];
$selected_exam=null;
if ($action==='results'&&isset($_GET['exam_id'])) {
    $eid=(int)$_GET['exam_id'];
    $stmt=$pdo->prepare("SELECT e.*,c.name as course_name FROM exams e LEFT JOIN courses c ON c.id=e.course_id WHERE e.id=? AND e.coaching_id=?");
    $stmt->execute([$eid,$cid]); $selected_exam=$stmt->fetch();
    if ($selected_exam) {
        $stmt2=$pdo->prepare("SELECT s.id,s.name,s.admission_no,r.obtained_marks,r.percentage,r.grade,r.status as res_status FROM students s LEFT JOIN results r ON r.student_id=s.id AND r.exam_id=? AND r.coaching_id=? WHERE s.coaching_id=? AND s.status='active' AND (s.course_id=? OR ?=0) ORDER BY s.name");
        $stmt2->execute([$eid,$cid,$cid,$selected_exam['course_id']??0,$selected_exam['course_id']??0]);
        $students_for_results=$stmt2->fetchAll();
    }
}

$result_view=null;
$result_data=[];
if ($action==='view_results'&&isset($_GET['exam_id'])) {
    $eid=(int)$_GET['exam_id'];
    $stmt=$pdo->prepare("SELECT e.*,c.name as course_name FROM exams e LEFT JOIN courses c ON c.id=e.course_id WHERE e.id=? AND e.coaching_id=?");
    $stmt->execute([$eid,$cid]); $result_view=$stmt->fetch();
    $stmt2=$pdo->prepare("SELECT s.name,s.admission_no,r.obtained_marks,r.total_marks,r.percentage,r.grade,r.status FROM results r JOIN students s ON s.id=r.student_id WHERE r.exam_id=? AND r.coaching_id=? ORDER BY r.percentage DESC");
    $stmt2->execute([$eid,$cid]); $result_data=$stmt2->fetchAll();
}

startPage('Exams & Results','Manage exams and student results');
?>
<?php if($msg):?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($msg)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif;?>

<?php if ($action==='add'): ?>
<div class="breadcrumb"><a href="<?= BASE_URL ?>coaching_admin/exams.php"><i class="fas fa-file-alt"></i> Exams</a><span class="separator">/</span><span class="current">Create Exam</span></div>
<div style="max-width:600px;">
<form method="POST">
    <input type="hidden" name="action" value="add">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-file-alt"></i> Exam Details</div></div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Exam Title <span class="required">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g., Monthly Test - October 2024" required>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div class="form-group">
                    <label class="form-label">Course</label>
                    <select name="course_id" class="form-control">
                        <option value="">All Courses</option>
                        <?php foreach($courses as $c):?>
                        <option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Exam Type</label>
                    <select name="exam_type" class="form-control">
                        <option value="class_test">Class Test</option>
                        <option value="monthly" selected>Monthly Test</option>
                        <option value="midterm">Midterm</option>
                        <option value="final">Final Exam</option>
                        <option value="mock">Mock Exam</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Start Date</label>
                    <input type="date" name="start_date" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Total Marks</label>
                    <input type="number" name="total_marks" class="form-control" value="100" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Pass Marks</label>
                    <input type="number" name="pass_marks" class="form-control" value="40" min="1">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Instructions</label>
                <textarea name="instructions" class="form-control" rows="3" placeholder="Exam instructions for students..."></textarea>
            </div>
        </div>
        <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
            <a href="<?= BASE_URL ?>coaching_admin/exams.php" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Create Exam</button>
        </div>
    </div>
</form>
</div>

<?php elseif ($action==='results'&&$selected_exam): ?>
<div class="breadcrumb"><a href="<?= BASE_URL ?>coaching_admin/exams.php">Exams</a><span class="separator">/</span><span class="current">Enter Results - <?=htmlspecialchars($selected_exam['name'])?></span></div>
<div class="card" style="margin-bottom:16px;">
    <div class="card-body" style="padding:14px 20px;">
        <div style="display:flex;gap:24px;flex-wrap:wrap;">
            <div><span style="font-size:12px;color:var(--text-secondary);">EXAM</span><div style="font-weight:700;"><?=htmlspecialchars($selected_exam['name'])?></div></div>
            <div><span style="font-size:12px;color:var(--text-secondary);">COURSE</span><div><?=htmlspecialchars($selected_exam['course_name']??'All')?></div></div>
            <div><span style="font-size:12px;color:var(--text-secondary);">TOTAL MARKS</span><div style="font-weight:700;color:var(--primary);"><?=$selected_exam['total_marks']?></div></div>
            <div><span style="font-size:12px;color:var(--text-secondary);">PASS MARKS</span><div style="color:var(--success);font-weight:600;"><?=$selected_exam['pass_marks']?></div></div>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-chart-bar"></i> Enter Marks (Max: <?=$selected_exam['total_marks']?>)</div>
        <button onclick="saveResults(<?=$selected_exam['id']?>)" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save All Results</button>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>#</th><th>Student</th><th>Adm. No</th><th>Marks (Max: <?=$selected_exam['total_marks']?>)</th><th>Previous %</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach($students_for_results as $i=>$s):?>
                <tr>
                    <td><?=$i+1?></td>
                    <td style="font-weight:600;"><?=htmlspecialchars($s['name'])?></td>
                    <td><code style="font-size:11px;"><?=htmlspecialchars($s['admission_no']??'')?></code></td>
                    <td>
                        <input type="number" class="form-control marks-input" data-student="<?=$s['id']?>" style="width:120px;padding:7px 10px;" 
                               value="<?=$s['obtained_marks']??''?>" min="0" max="<?=$selected_exam['total_marks']?>" 
                               placeholder="Enter marks" onchange="updateRowStatus(this,<?=$selected_exam['total_marks']?>,<?=$selected_exam['pass_marks']?>)">
                    </td>
                    <td>
                        <?php if($s['percentage']):?>
                        <span style="font-weight:600;color:<?=$s['percentage']>=$selected_exam['pass_marks']/$selected_exam['total_marks']*100?'var(--success)':'var(--danger)'?>"><?=$s['percentage']?>%</span>
                        <?php else:?><span style="color:var(--text-secondary);font-size:12px;">Not entered</span><?php endif;?>
                    </td>
                    <td class="status-cell-<?=$s['id']?>">
                        <?php if($s['res_status']):?>
                        <span class="badge badge-<?=$s['res_status']==='pass'?'success':'danger'?>"><?=ucfirst($s['res_status'])?></span>
                        <?php endif;?>
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
    <div class="card-footer" style="display:flex;justify-content:flex-end;">
        <button onclick="saveResults(<?=$selected_exam['id']?>)" class="btn btn-primary"><i class="fas fa-save"></i> Save All Results</button>
    </div>
</div>

<?php elseif ($action==='view_results'&&$result_view): ?>
<div class="breadcrumb"><a href="<?= BASE_URL ?>coaching_admin/exams.php">Exams</a><span class="separator">/</span><span class="current">Results - <?=htmlspecialchars($result_view['name'])?></span></div>
<div class="card" id="resultSheet">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-chart-bar"></i> Result Sheet - <?=htmlspecialchars($result_view['name'])?></div>
        <div style="display:flex;gap:8px;">
            <button onclick="printElement('resultSheet')" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
    <?php if(!empty($result_data)):
    $pass_count=count(array_filter($result_data,fn($r)=>$r['status']==='pass'));
    $avg=array_sum(array_column($result_data,'percentage'))/count($result_data);
    ?>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:0;border-bottom:1px solid var(--border);">
        <div style="text-align:center;padding:16px;border-right:1px solid var(--border);"><div style="font-size:22px;font-weight:800;color:var(--primary);"><?=count($result_data)?></div><div style="font-size:12px;color:var(--text-secondary);">Total Students</div></div>
        <div style="text-align:center;padding:16px;border-right:1px solid var(--border);"><div style="font-size:22px;font-weight:800;color:var(--success);"><?=$pass_count?></div><div style="font-size:12px;color:var(--text-secondary);">Passed</div></div>
        <div style="text-align:center;padding:16px;border-right:1px solid var(--border);"><div style="font-size:22px;font-weight:800;color:var(--danger);"><?=count($result_data)-$pass_count?></div><div style="font-size:12px;color:var(--text-secondary);">Failed</div></div>
        <div style="text-align:center;padding:16px;"><div style="font-size:22px;font-weight:800;color:var(--warning);"><?=round($avg,1)?>%</div><div style="font-size:12px;color:var(--text-secondary);">Class Average</div></div>
    </div>
    <?php endif;?>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>Rank</th><th>Student</th><th>Obtained</th><th>Total</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach($result_data as $i=>$r):?>
                <tr>
                    <td><div style="width:28px;height:28px;border-radius:50%;background:<?=['#f59e0b','#94a3b8','#cd7c5e'][$i]??'var(--primary)'?>;color:white;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;"><?=$i+1?></div></td>
                    <td style="font-weight:600;"><?=htmlspecialchars($r['name'])?></td>
                    <td style="font-weight:700;color:var(--primary);"><?=$r['obtained_marks']?></td>
                    <td><?=$r['total_marks']?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress" style="width:70px;"><div class="progress-bar <?=$r['status']==='pass'?'success':'danger'?>" style="width:<?=$r['percentage']?>%"></div></div>
                            <strong><?=$r['percentage']?>%</strong>
                        </div>
                    </td>
                    <td><span style="font-size:18px;font-weight:800;color:var(--primary);"><?=$r['grade']?></span></td>
                    <td><span class="badge badge-<?=$r['status']==='pass'?'success':'danger'?>"><?=ucfirst($r['status'])?></span></td>
                </tr>
                <?php endforeach;?>
                <?php if(empty($result_data)):?><tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-secondary);">No results entered yet.</td></tr><?php endif;?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<!-- List of Exams -->
<div class="page-header">
    <div class="page-header-left"><h2><i class="fas fa-file-alt" style="color:var(--primary);margin-right:8px;"></i>Exams</h2><p><?=count($exams)?> exams created</p></div>
    <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Create Exam</a>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px;">
    <?php if(empty($exams)):?>
    <div class="card" style="grid-column:1/-1;"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-file-alt"></i></div><h4>No exams yet</h4><a href="?action=add" class="btn btn-primary btn-sm">Create First Exam</a></div></div>
    <?php else: foreach($exams as $e):
    $type_colors=['class_test'=>'info','monthly'=>'primary','midterm'=>'warning','final'=>'danger','mock'=>'secondary'];
    $stat_colors=['scheduled'=>'info','ongoing'=>'warning','completed'=>'success','cancelled'=>'secondary'];
    ?>
    <div class="card hover-lift">
        <div style="padding:18px 20px;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
                <div>
                    <div style="font-weight:700;font-size:15px;margin-bottom:4px;"><?=htmlspecialchars($e['name'])?></div>
                    <div style="font-size:12px;color:var(--text-secondary);"><?=htmlspecialchars($e['course_name']??'All Courses')?></div>
                </div>
                <span class="badge badge-<?=$stat_colors[$e['status']]??'secondary'?>"><?=ucfirst($e['status'])?></span>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;">
                <span class="badge badge-<?=$type_colors[$e['exam_type']]??'secondary'?>"><?=ucwords(str_replace('_',' ',$e['exam_type']))?></span>
                <span style="font-size:12px;color:var(--text-secondary);"><i class="fas fa-check" style="color:var(--success);"></i> Pass: <?=$e['pass_marks']?>/<?=$e['total_marks']?></span>
                <span style="font-size:12px;color:var(--text-secondary);"><i class="fas fa-users" style="color:var(--primary);"></i> <?=$e['result_count']?> results</span>
            </div>
        </div>
        <?php if($e['start_date']):?>
        <div style="padding:10px 20px;border-bottom:1px solid #f1f5f9;font-size:12.5px;color:var(--text-secondary);">
            <i class="fas fa-calendar"></i> <?=date('d M Y',strtotime($e['start_date']))?><?=$e['end_date']?' - '.date('d M Y',strtotime($e['end_date'])):''?>
        </div>
        <?php endif;?>
        <div class="card-footer" style="display:flex;gap:8px;justify-content:flex-end;">
            <?php if($e['status']!=='cancelled'):?>
            <a href="?action=results&exam_id=<?=$e['id']?>" class="btn btn-sm btn-success"><i class="fas fa-edit"></i> Enter Results</a>
            <a href="?action=view_results&exam_id=<?=$e['id']?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i> View Results</a>
            <?php endif;?>
            <button onclick="deleteExam(<?=$e['id']?>)" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
        </div>
    </div>
    <?php endforeach; endif;?>
</div>
<script>
function deleteExam(id) {
    if (!confirm('Delete this exam?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('<?= BASE_URL ?>coaching_admin/exams.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{
        App.toast(d.message,d.success?'success':'error');
        if(d.success) setTimeout(()=>location.reload(),800);
    });
}
</script>
<?php endif;?>

<script>
function updateRowStatus(input,total,pass) {
    const marks = parseFloat(input.value)||0;
    const pct = (marks/total)*100;
    const sid = input.dataset.student;
    const cell = document.querySelector('.status-cell-'+sid);
    if (cell) {
        cell.innerHTML = pct>=(pass/total*100) ?
            '<span class="badge badge-success">Pass</span>' :
            '<span class="badge badge-danger">Fail</span>';
    }
}

async function saveResults(examId) {
    const fd = new FormData();
    fd.append('action','enter_results');
    fd.append('exam_id',examId);
    document.querySelectorAll('.marks-input').forEach(inp => {
        if (inp.value!=='') fd.append(`results[${inp.dataset.student}]`,inp.value);
    });
    const r = await fetch('<?= BASE_URL ?>coaching_admin/exams.php',{method:'POST',body:fd});
    const d = await r.json();
    App.toast(d.message,d.success?'success':'error');
    if(d.success) setTimeout(()=>window.location.href='<?= BASE_URL ?>coaching_admin/exams.php',1200);
}
</script>
<?php endPage();?>

