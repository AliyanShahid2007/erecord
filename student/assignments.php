<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$stmt=$pdo->prepare("SELECT s.id,s.course_id,s.name,s.admission_no FROM students s WHERE s.coaching_id=? AND (s.user_id=? OR s.email=?)");
$stmt->execute([$cid,$_SESSION['user_id']??0,$_SESSION['email']??'']);
$student=$stmt->fetch();
if (!$student) { header("Location: /student/dashboard.php"); exit; }
$sid=$student['id']; $course_id=$student['course_id'];

// Handle file submission
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $aid=(int)($_POST['assignment_id']??0);
    $notes=trim($_POST['notes']??'');
    
    if (!$sid) {
        jsonResponse(['success'=>false,'message'=>'Student record not found. Please contact admin.']);
    }
    
    // Check if already submitted
    $check=$pdo->prepare("SELECT id FROM assignment_submissions WHERE assignment_id=? AND student_id=?");
    $check->execute([$aid,$sid]);
    if ($check->fetch()) {
        jsonResponse(['success'=>false,'message'=>'You have already submitted this assignment.']);
    }
    
    $file_path=null;
    if (!empty($_FILES['file']['name'])) {
        $upload=uploadFile($_FILES['file'],'submissions');
        if (isset($upload['error'])) jsonResponse(['success'=>false,'message'=>$upload['error']]);
        $file_path=$upload['path'];
    }
    
    $pdo->prepare("INSERT INTO assignment_submissions (coaching_id,assignment_id,student_id,file_path,notes,submission_date,status) VALUES (?,?,?,?,?,NOW(),'submitted')")
        ->execute([$cid,$aid,$sid,$file_path,$notes]);
    jsonResponse(['success'=>true,'message'=>'Assignment submitted successfully!']);
}

// Get assignments for this course
$stmt=$pdo->prepare("SELECT a.*,COALESCE(a.max_marks,a.total_marks,100) as max_marks,c.name as course_name,t.name as teacher_name,
    (SELECT id FROM assignment_submissions WHERE assignment_id=a.id AND student_id=?) as sub_id,
    (SELECT marks_obtained FROM assignment_submissions WHERE assignment_id=a.id AND student_id=?) as marks,
    (SELECT status FROM assignment_submissions WHERE assignment_id=a.id AND student_id=?) as sub_status,
    (SELECT feedback FROM assignment_submissions WHERE assignment_id=a.id AND student_id=?) as feedback
    FROM assignments a LEFT JOIN courses c ON c.id=a.course_id LEFT JOIN teachers t ON t.id=a.teacher_id
    WHERE a.coaching_id=? AND (a.course_id=? OR a.course_id IS NULL) AND a.status='active'
    ORDER BY a.due_date ASC");
$stmt->execute([$sid,$sid,$sid,$sid,$cid,$course_id]);
$assignments=$stmt->fetchAll();

$pending=array_filter($assignments,fn($a)=>!$a['sub_id']);
$submitted=array_filter($assignments,fn($a)=>$a['sub_id']);

startPage('Assignments','View and submit assignments');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/student/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">Assignments</span>
</div>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:20px;">
    <div class="stat-card primary animate"><div class="stat-icon primary"><i class="fas fa-tasks"></i></div><div class="stat-value"><?=count($assignments)?></div><div class="stat-label">Total</div></div>
    <div class="stat-card warning animate"><div class="stat-icon warning"><i class="fas fa-clock"></i></div><div class="stat-value"><?=count($pending)?></div><div class="stat-label">Pending</div></div>
    <div class="stat-card success animate"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-value"><?=count($submitted)?></div><div class="stat-label">Submitted</div></div>
    <div class="stat-card info animate"><div class="stat-icon info"><i class="fas fa-star"></i></div>
        <?php $graded=array_filter($submitted,fn($a)=>$a['sub_status']==='graded'); $avg_grade=count($graded)>0?round(array_sum(array_map(fn($a)=>$a['marks']/$a['max_marks']*100,$graded))/count($graded),1):0;?>
        <div class="stat-value"><?=$avg_grade?>%</div><div class="stat-label">Avg Grade</div>
    </div>
</div>

<!-- Tabs -->
<div style="display:flex;gap:8px;margin-bottom:20px;">
    <button onclick="showTab('pending')" id="tab-pending" class="btn btn-primary btn-sm">⏳ Pending (<?=count($pending)?>)</button>
    <button onclick="showTab('submitted')" id="tab-submitted" class="btn btn-secondary btn-sm">✅ Submitted (<?=count($submitted)?>)</button>
</div>

<!-- Pending Assignments -->
<div id="tab-pending-content">
    <?php if(empty($pending)):?>
    <div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-check-circle" style="color:var(--success);"></i></div><h4 style="color:var(--success);">All done!</h4><p>No pending assignments.</p></div></div>
    <?php else: foreach($pending as $a):
    $due=$a['due_date']?strtotime($a['due_date']):null;
    $overdue=$due&&$due<time();
    $daysLeft=$due?ceil(($due-time())/86400):null;
    ?>
    <div class="card animate" style="margin-bottom:16px;" id="assign-<?=$a['id']?>">
        <div style="padding:18px 20px;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div>
                    <div style="font-weight:700;font-size:15px;margin-bottom:4px;"><?=htmlspecialchars($a['title'])?></div>
                    <div style="font-size:12.5px;color:var(--text-secondary);">
                        📚 <?=htmlspecialchars($a['course_name']??'')?>
                        <?php if($a['teacher_name']):?> &bull; 👨‍🏫 <?=htmlspecialchars($a['teacher_name'])?><?php endif;?>
                    </div>
                </div>
                <span class="badge badge-<?=$overdue?'danger':($daysLeft!==null&&$daysLeft<=3?'warning':'info')?>"><?=$overdue?'Overdue':($daysLeft===0?'Due Today':($daysLeft!==null?$daysLeft.'d left':'Open'))?></span>
            </div>
            <?php if($a['description']):?>
            <p style="font-size:13px;color:var(--text-secondary);margin-top:10px;line-height:1.6;"><?=htmlspecialchars($a['description'])?></p>
            <?php endif;?>
        </div>
        <div style="padding:14px 20px;display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
            <span style="font-size:12.5px;color:var(--text-secondary);"><i class="fas fa-calendar" style="color:var(--primary);"></i> Due: <?=$a['due_date']?date('d M Y',strtotime($a['due_date'])):'No deadline'?></span>
            <span style="font-size:12.5px;color:var(--text-secondary);"><i class="fas fa-star" style="color:var(--warning);"></i> Max Marks: <?=$a['max_marks']?></span>
            <button onclick="openSubmitModal(<?=$a['id']?>,<?=htmlspecialchars(json_encode($a['title']),ENT_QUOTES)?>)" class="btn btn-sm btn-primary" style="margin-left:auto;"><i class="fas fa-paper-plane"></i> Submit Assignment</button>
        </div>
    </div>
    <?php endforeach; endif;?>
</div>

<!-- Submitted Assignments -->
<div id="tab-submitted-content" style="display:none;">
    <?php if(empty($submitted)):?>
    <div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-inbox"></i></div><h4>No submissions yet</h4></div></div>
    <?php else: foreach($submitted as $a):?>
    <div class="card animate" style="margin-bottom:16px;">
        <div style="padding:18px 20px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;">
                <div>
                    <div style="font-weight:700;font-size:15px;margin-bottom:4px;"><?=htmlspecialchars($a['title'])?></div>
                    <div style="font-size:12.5px;color:var(--text-secondary);">📚 <?=htmlspecialchars($a['course_name']??'')?></div>
                </div>
                <div style="text-align:right;">
                    <span class="badge badge-<?=$a['sub_status']==='graded'?'success':'warning'?>"><?=$a['sub_status']==='graded'?'✅ Graded':'⏳ Pending Review'?></span>
                    <?php if($a['sub_status']==='graded'):?>
                    <div style="font-size:20px;font-weight:800;color:var(--primary);margin-top:6px;"><?=round($a['marks']/$a['max_marks']*100)?>%</div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?=$a['marks']?>/<?=$a['max_marks']?> marks</div>
                    <?php endif;?>
                </div>
            </div>
            <?php if($a['feedback']):?>
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;margin-top:12px;">
                <div style="font-size:12px;font-weight:600;color:#065f46;margin-bottom:4px;"><i class="fas fa-comment"></i> Teacher Feedback</div>
                <div style="font-size:13px;color:#166534;"><?=htmlspecialchars($a['feedback'])?></div>
            </div>
            <?php endif;?>
        </div>
    </div>
    <?php endforeach; endif;?>
</div>

<!-- Submit Modal -->
<div class="modal-overlay" id="submitModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-paper-plane"></i> Submit Assignment</div>
            <button class="modal-close" onclick="App.closeModal('submitModal')">&times;</button>
        </div>
        <form id="submitForm" enctype="multipart/form-data">
            <input type="hidden" id="submitAssignId" name="assignment_id">
            <div class="modal-body">
                <div id="assignTitleDisplay" style="background:var(--primary-light);padding:10px 14px;border-radius:8px;margin-bottom:16px;font-weight:600;color:var(--primary);font-size:13.5px;"></div>
                <div class="form-group">
                    <label class="form-label">Upload File (optional)</label>
                    <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip">
                    <div style="font-size:11px;color:var(--text-secondary);margin-top:4px;">Accepted: PDF, Word, Images, ZIP (max 10MB)</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes / Comments</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Add any notes or comments for your teacher..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('submitModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="submitAssignment()" class="btn btn-primary" id="submitBtn"><i class="fas fa-paper-plane"></i> Submit</button>
            </div>
        </form>
    </div>
</div>

<script>
function showTab(tab) {
    document.getElementById('tab-pending-content').style.display=tab==='pending'?'':'none';
    document.getElementById('tab-submitted-content').style.display=tab==='submitted'?'':'none';
    document.getElementById('tab-pending').className='btn btn-sm '+(tab==='pending'?'btn-primary':'btn-secondary');
    document.getElementById('tab-submitted').className='btn btn-sm '+(tab==='submitted'?'btn-primary':'btn-secondary');
}

function openSubmitModal(id, title) {
    document.getElementById('submitAssignId').value=id;
    document.getElementById('assignTitleDisplay').textContent='📋 '+title;
    document.getElementById('submitForm').reset();
    App.openModal('submitModal');
}

async function submitAssignment() {
    const btn=document.getElementById('submitBtn');
    btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Submitting...';
    const fd=new FormData(document.getElementById('submitForm'));
    const d=await(await fetch('<?= BASE_URL ?>student/assignments.php',{method:'POST',body:fd})).json();
    btn.disabled=false; btn.innerHTML='<i class="fas fa-paper-plane"></i> Submit';
    App.toast(d.message,d.success?'success':'error');
    if(d.success){App.closeModal('submitModal');setTimeout(()=>location.reload(),900);}
}
</script>
<?php endPage();?>
