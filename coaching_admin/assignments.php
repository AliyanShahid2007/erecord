<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='add'||$a==='edit') {
        $title=trim($_POST['title']??'');
        $description=trim($_POST['description']??'');
        $course_id=(int)($_POST['course_id']??0);
        $teacher_id=(int)($_POST['teacher_id']??0);
        $due_date=$_POST['due_date']??null;
        $max_marks=(int)($_POST['max_marks']??100);
        
        if (!$title||!$course_id) jsonResponse(['success'=>false,'message'=>'Title and course required.']);
        
        if ($a==='add') {
            $pdo->prepare("INSERT INTO assignments (coaching_id,course_id,teacher_id,title,description,due_date,max_marks,status,created_by) VALUES (?,?,?,?,?,?,?,'active',?)")
                ->execute([$cid,$course_id,$teacher_id?:null,$title,$description,$due_date,$max_marks,$_SESSION['user_id']]);
            logActivity('Created assignment',"Assignment: $title",'assignments');
            jsonResponse(['success'=>true,'message'=>"Assignment '$title' created!"]);
        } else {
            $id=(int)($_POST['id']??0);
            $pdo->prepare("UPDATE assignments SET title=?,description=?,course_id=?,teacher_id=?,due_date=?,max_marks=? WHERE id=? AND coaching_id=?")
                ->execute([$title,$description,$course_id,$teacher_id?:null,$due_date,$max_marks,$id,$cid]);
            jsonResponse(['success'=>true,'message'=>'Assignment updated!']);
        }
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM assignment_submissions WHERE assignment_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM assignments WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        jsonResponse(['success'=>true,'message'=>'Assignment deleted.']);
    } elseif ($a==='get') {
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT * FROM assignments WHERE id=? AND coaching_id=?");
        $stmt->execute([$id,$cid]); jsonResponse($stmt->fetch()?:[]);
    } elseif ($a==='grade') {
        $sub_id=(int)($_POST['submission_id']??0);
        $marks=(int)($_POST['marks']??0);
        $feedback=trim($_POST['feedback']??'');
        $pdo->prepare("UPDATE assignment_submissions SET marks_obtained=?,feedback=?,status='graded',graded_at=NOW(),graded_by=? WHERE id=?")->execute([$marks,$feedback,$_SESSION['user_id'],$sub_id]);
        jsonResponse(['success'=>true,'message'=>'Graded successfully!']);
    }
}

// Get assignments with submission counts
$stmt=$pdo->prepare("SELECT a.*,COALESCE(a.max_marks,a.total_marks,100) as max_marks,c.name as course_name,t.name as teacher_name,
    (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id) as submission_count,
    (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id AND s.status='graded') as graded_count
    FROM assignments a LEFT JOIN courses c ON c.id=a.course_id LEFT JOIN teachers t ON t.id=a.teacher_id
    WHERE a.coaching_id=? ORDER BY a.created_at DESC");
$stmt->execute([$cid]); $assignments=$stmt->fetchAll();

$courses=$pdo->prepare("SELECT id,name FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses=$courses->fetchAll();

$teachers=$pdo->prepare("SELECT id,name FROM teachers WHERE coaching_id=? AND status='active' ORDER BY name");
$teachers->execute([$cid]); $teachers=$teachers->fetchAll();

// View submissions for specific assignment
$view_submissions=null; $submissions=[];
if (isset($_GET['view']) && isset($_GET['id'])) {
    $aid=(int)$_GET['id'];
    $vstmt=$pdo->prepare("SELECT a.*,c.name as course_name FROM assignments a LEFT JOIN courses c ON c.id=a.course_id WHERE a.id=? AND a.coaching_id=?");
    $vstmt->execute([$aid,$cid]); $view_submissions=$vstmt->fetch();
    if ($view_submissions) {
        $sstmt=$pdo->prepare("SELECT s.*,st.name as student_name,st.admission_no FROM assignment_submissions s JOIN students st ON st.id=s.student_id WHERE s.assignment_id=? ORDER BY s.submission_date DESC");
        $sstmt->execute([$aid]); $submissions=$sstmt->fetchAll();
    }
}

startPage('Assignments','Manage and review student assignments');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-tasks" style="color:var(--primary);margin-right:8px;"></i>Assignments</h2>
        <p><?=count($assignments)?> assignments created</p>
    </div>
    <button onclick="App.openModal('assignModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Create Assignment</button>
</div>

<?php if ($view_submissions && $view_submissions): ?>
<!-- Submission View -->
<div class="breadcrumb">
    <a href="<?= BASE_URL ?>coaching_admin/assignments.php">Assignments</a>
    <span class="separator">/</span><span class="current">Submissions - <?=htmlspecialchars($view_submissions['title'])?></span>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-body" style="padding:14px 20px;">
        <div style="display:flex;gap:24px;flex-wrap:wrap;align-items:center;">
            <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Assignment</span><div style="font-weight:700;"><?=htmlspecialchars($view_submissions['title'])?></div></div>
            <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Course</span><div><?=htmlspecialchars($view_submissions['course_name']??'')?></div></div>
            <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Due Date</span><div style="color:<?=strtotime($view_submissions['due_date']??'')>time()?'var(--success)':'var(--danger)'?>;"><?=$view_submissions['due_date']?date('d M Y',strtotime($view_submissions['due_date'])):'N/A'?></div></div>
            <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Max Marks</span><div style="font-weight:700;color:var(--primary);"><?=$view_submissions['max_marks']?></div></div>
            <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Submissions</span><div style="font-weight:700;color:var(--success);"><?=count($submissions)?></div></div>
            <a href="<?= BASE_URL ?>coaching_admin/assignments.php" class="btn btn-secondary btn-sm" style="margin-left:auto;"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-inbox"></i> Student Submissions</div></div>
    <?php if(empty($submissions)):?>
    <div class="empty-state" style="padding:40px;"><div class="empty-state-icon"><i class="fas fa-inbox"></i></div><h4>No submissions yet</h4></div>
    <?php else:?>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>#</th><th>Student</th><th>Submitted At</th><th>File</th><th>Marks</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach($submissions as $i=>$s):?>
                <tr id="sub-<?=$s['id']?>">
                    <td><?=$i+1?></td>
                    <td><div style="font-weight:600;"><?=htmlspecialchars($s['student_name'])?></div><div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($s['admission_no']??'')?></div></td>
                    <td style="font-size:12.5px;color:var(--text-secondary);"><?=date('d M Y, h:i A',strtotime($s['submission_date'] ?? $s['created_at']))?></td>
                    <td>
                        <?php if($s['file_path']):?>
                        <a href="/assets/uploads/<?=htmlspecialchars($s['file_path'])?>" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-download"></i> Download
                        </a>
                        <?php else:?><span style="color:var(--text-secondary);font-size:12px;">No file</span><?php endif;?>
                    </td>
                    <td>
                        <?php if($s['status']==='graded'):?>
                        <span style="font-weight:700;color:var(--success);"><?=$s['marks_obtained']?>/<?=$view_submissions['max_marks']?></span>
                        <?php else:?>
                        <span style="color:var(--text-secondary);font-size:12px;">Not graded</span>
                        <?php endif;?>
                    </td>
                    <td>
                        <span class="badge badge-<?=$s['status']==='graded'?'success':($s['status']==='submitted'?'warning':'secondary')?>"><?=ucfirst($s['status'])?></span>
                    </td>
                    <td>
                        <button onclick="openGradeModal(<?=$s['id']?>,<?=$view_submissions['max_marks']?>,<?=$s['marks_obtained']??0?>)" class="btn btn-sm btn-primary btn-icon" title="Grade">
                            <i class="fas fa-star"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
    <?php endif;?>
</div>

<?php else: ?>
<!-- Assignment List -->
<?php if(empty($assignments)):?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-tasks"></i></div>
    <h4>No assignments yet</h4>
    <button onclick="App.openModal('assignModal')" class="btn btn-primary btn-sm">Create First Assignment</button>
</div></div>
<?php else:?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:20px;">
    <?php foreach($assignments as $a):
    $due=$a['due_date']?strtotime($a['due_date']):null;
    $overdue=$due&&$due<time();
    $daysLeft=$due?ceil(($due-time())/86400):null;
    ?>
    <div class="card hover-lift animate" id="assign-<?=$a['id']?>">
        <div style="padding:18px 20px;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:8px;">
                <div>
                    <div style="font-weight:700;font-size:14.5px;margin-bottom:4px;"><?=htmlspecialchars($a['title'])?></div>
                    <div style="font-size:12px;color:var(--text-secondary);">
                        <i class="fas fa-book" style="color:var(--primary);"></i> <?=htmlspecialchars($a['course_name']??'')?>
                        <?php if($a['teacher_name']):?>
                        &bull; <i class="fas fa-chalkboard-teacher" style="color:var(--success);"></i> <?=htmlspecialchars($a['teacher_name'])?>
                        <?php endif;?>
                    </div>
                </div>
                <span class="badge badge-<?=$overdue?'danger':($a['status']==='active'?'success':'secondary')?>"><?=$overdue?'Overdue':ucfirst($a['status'])?></span>
            </div>
            <?php if($a['description']):?>
            <p style="font-size:12.5px;color:var(--text-secondary);line-height:1.5;margin-top:8px;"><?=htmlspecialchars(substr($a['description'],0,100)).(strlen($a['description'])>100?'...':'')?></p>
            <?php endif;?>
        </div>
        <div style="padding:12px 20px;">
            <div style="display:flex;gap:16px;font-size:12.5px;flex-wrap:wrap;">
                <span style="color:<?=$overdue?'var(--danger)':($daysLeft<=3&&$daysLeft!==null?'var(--warning)':'var(--text-secondary)')?>;">
                    <i class="fas fa-calendar"></i>
                    <?php if($a['due_date']): echo $overdue?'Overdue: ':(($daysLeft===0)?'Due today! ':'Due: '); echo date('d M Y',strtotime($a['due_date'])); else: echo 'No deadline'; endif;?>
                </span>
                <span style="color:var(--success);"><i class="fas fa-check-circle"></i> Max: <?=$a['max_marks']?> marks</span>
            </div>
            <div style="display:flex;gap:16px;font-size:12px;margin-top:8px;">
                <span style="color:var(--primary);font-weight:600;"><i class="fas fa-inbox"></i> <?=$a['submission_count']?> submissions</span>
                <?php if($a['submission_count']>0):?>
                <span style="color:var(--success);"><i class="fas fa-star"></i> <?=$a['graded_count']?> graded</span>
                <?php endif;?>
            </div>
            <?php if($a['submission_count']>0):?>
            <div class="progress" style="height:5px;margin-top:8px;">
                <div class="progress-bar success" style="width:<?=round($a['graded_count']/max($a['submission_count'],1)*100)?>%"></div>
            </div>
            <?php endif;?>
        </div>
        <div class="card-footer" style="display:flex;gap:8px;justify-content:flex-end;">
            <a href="?view=1&id=<?=$a['id']?>" class="btn btn-sm btn-primary"><i class="fas fa-inbox"></i> View (<?=$a['submission_count']?>)</a>
            <button onclick="editAssignment(<?=$a['id']?>)" class="btn btn-sm btn-secondary btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
            <button onclick="deleteAssignment(<?=$a['id']?>)" class="btn btn-sm btn-outline-danger btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif; endif;?>

<!-- Create/Edit Assignment Modal -->
<div class="modal-overlay" id="assignModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="assignModalTitle"><i class="fas fa-plus"></i> Create Assignment</div>
            <button class="modal-close" onclick="App.closeModal('assignModal')">&times;</button>
        </div>
        <form id="assignForm">
            <input type="hidden" id="assignId" name="id" value="0">
            <input type="hidden" id="assignAction" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Title <span class="required">*</span></label>
                    <input type="text" id="assignTitle" name="title" class="form-control" required placeholder="Assignment title...">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Course <span class="required">*</span></label>
                        <select id="assignCourse" name="course_id" class="form-control" required>
                            <option value="">Select Course</option>
                            <?php foreach($courses as $c):?>
                            <option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option>
                            <?php endforeach;?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assign To Teacher</label>
                        <select id="assignTeacher" name="teacher_id" class="form-control">
                            <option value="">Any Teacher</option>
                            <?php foreach($teachers as $t):?>
                            <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
                            <?php endforeach;?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Due Date</label>
                        <input type="date" id="assignDue" name="due_date" class="form-control" min="<?=date('Y-m-d')?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Marks</label>
                        <input type="number" id="assignMarks" name="max_marks" class="form-control" value="100" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description / Instructions</label>
                    <textarea id="assignDesc" name="description" class="form-control" rows="3" placeholder="Assignment description and instructions..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('assignModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="saveAssignment()" class="btn btn-primary" id="saveAssignBtn"><i class="fas fa-save"></i> Save Assignment</button>
            </div>
        </form>
    </div>
</div>

<!-- Grade Modal -->
<div class="modal-overlay" id="gradeModal">
    <div class="modal-box modal-sm">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-star"></i> Grade Submission</div>
            <button class="modal-close" onclick="App.closeModal('gradeModal')">&times;</button>
        </div>
        <form id="gradeForm">
            <input type="hidden" name="action" value="grade">
            <input type="hidden" id="gradeSubId" name="submission_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Marks Obtained (Max: <span id="gradeMax"></span>)</label>
                    <input type="number" id="gradeMarks" name="marks" class="form-control" required min="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Feedback (Optional)</label>
                    <textarea name="feedback" class="form-control" rows="3" placeholder="Write feedback for the student..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('gradeModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="submitGrade()" class="btn btn-primary"><i class="fas fa-check"></i> Submit Grade</button>
            </div>
        </form>
    </div>
</div>

<script>
async function editAssignment(id) {
    const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
    const d=await(await fetch('<?= BASE_URL ?>coaching_admin/assignments.php',{method:'POST',body:fd})).json();
    document.getElementById('assignModalTitle').innerHTML='<i class="fas fa-edit"></i> Edit Assignment';
    document.getElementById('assignId').value=d.id||0;
    document.getElementById('assignAction').value='edit';
    document.getElementById('assignTitle').value=d.title||'';
    document.getElementById('assignCourse').value=d.course_id||'';
    document.getElementById('assignTeacher').value=d.teacher_id||'';
    document.getElementById('assignDue').value=d.due_date||'';
    document.getElementById('assignMarks').value=d.max_marks||100;
    document.getElementById('assignDesc').value=d.description||'';
    App.openModal('assignModal');
}

async function saveAssignment() {
    const btn=document.getElementById('saveAssignBtn');
    btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Saving...';
    const fd=new FormData(document.getElementById('assignForm'));
    const d=await(await fetch('<?= BASE_URL ?>coaching_admin/assignments.php',{method:'POST',body:fd})).json();
    btn.disabled=false; btn.innerHTML='<i class="fas fa-save"></i> Save Assignment';
    App.toast(d.message,d.success?'success':'error');
    if(d.success){App.closeModal('assignModal');setTimeout(()=>location.reload(),700);}
}

function deleteAssignment(id) {
    if(!confirm('Delete this assignment and all submissions?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('<?= BASE_URL ?>coaching_admin/assignments.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{
        App.toast(d.message,d.success?'success':'error');
        if(d.success) document.getElementById('assign-'+id)?.remove();
    });
}

function openGradeModal(subId, max, current) {
    document.getElementById('gradeSubId').value=subId;
    document.getElementById('gradeMax').textContent=max;
    document.getElementById('gradeMarks').value=current||'';
    document.getElementById('gradeMarks').max=max;
    App.openModal('gradeModal');
}

async function submitGrade() {
    const fd=new FormData(document.getElementById('gradeForm'));
    const d=await(await fetch('<?= BASE_URL ?>coaching_admin/assignments.php',{method:'POST',body:fd})).json();
    App.toast(d.message,d.success?'success':'error');
    if(d.success){App.closeModal('gradeModal');setTimeout(()=>location.reload(),700);}
}
</script>
<?php endPage();?>
