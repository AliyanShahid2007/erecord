<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$course_filter=(int)($_GET['course_id']??0);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    header('Content-Type: application/json');
    $a=$_POST['action']??'';
    if ($a==='add'||$a==='edit') {
        $name=trim($_POST['name']??'');
        $course_id=(int)($_POST['course_id']??0);
        $code=trim($_POST['code']??'');
        $teacher_id=(int)($_POST['teacher_id']??0);
        $description=trim($_POST['description']??'');
        
        if (!$name||!$course_id) {
            echo json_encode(['success'=>false,'message'=>'Subject name and course required.']);
            exit;
        }
        
        try {
            if ($a==='add') {
                $pdo->prepare("INSERT INTO subjects (coaching_id,course_id,name,code,teacher_id,description) VALUES (?,?,?,?,?,?)")
                    ->execute([$cid,$course_id,$name,$code,$teacher_id?:null,$description]);
                logActivity('Created subject',"Created: $name",'subjects');
                echo json_encode(['success'=>true,'message'=>"Subject '$name' added!"]);
            } else {
                $id=(int)($_POST['id']??0);
                $pdo->prepare("UPDATE subjects SET name=?,course_id=?,code=?,teacher_id=?,description=? WHERE id=? AND coaching_id=?")
                    ->execute([$name,$course_id,$code,$teacher_id?:null,$description,$id,$cid]);
                logActivity('Updated subject',"Updated: $name",'subjects',$id);
                echo json_encode(['success'=>true,'message'=>"Subject updated!"]);
            }
        } catch (Exception $e) {
            echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
        }
        exit;
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM subjects WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        echo json_encode(['success'=>true,'message'=>'Subject deleted.']);
        exit;
    } elseif ($a==='get') {
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT * FROM subjects WHERE id=? AND coaching_id=?");
        $stmt->execute([$id,$cid]);
        $s = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($s?:['error'=>'Not found']);
        exit;
    }
    exit;
}

// Get subjects
$where="WHERE s.coaching_id=?"; $params=[$cid];
if ($course_filter) { $where.=" AND s.course_id=?"; $params[]=$course_filter; }
$stmt=$pdo->prepare("SELECT s.*,c.name as course_name,t.name as teacher_name FROM subjects s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN teachers t ON t.id=s.teacher_id $where ORDER BY c.name,s.name");
$stmt->execute($params); $subjects=$stmt->fetchAll();

// Get courses for filter/dropdown
$courses=$pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses=$courses->fetchAll();

// Get teachers
$teachers=$pdo->prepare("SELECT * FROM teachers WHERE coaching_id=? AND status='active' ORDER BY name");
$teachers->execute([$cid]); $teachers=$teachers->fetchAll();

// Selected course name for breadcrumb
$sel_course_name='';
if ($course_filter) {
    foreach($courses as $c) { if ($c['id']==$course_filter) { $sel_course_name=$c['name']; break; } }
}

startPage('Subjects','Manage subjects for each course');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-list-alt" style="color:var(--primary);margin-right:8px;"></i>Subjects</h2>
        <p><?=count($subjects)?> subjects <?=$sel_course_name?'in '.htmlspecialchars($sel_course_name):'total'?></p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="<?= BASE_URL ?>coaching_admin/courses.php" class="btn btn-secondary"><i class="fas fa-book"></i> Courses</a>
        <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Subject</button>
    </div>
</div>

<!-- Course Filter -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;">
            <div>
                <label class="form-label">Filter by Course</label>
                <select name="course_id" class="form-control" onchange="this.form.submit()">
                    <option value="">All Courses</option>
                    <?php foreach($courses as $c):?>
                    <option value="<?=$c['id']?>" <?=$course_filter==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <?php if($course_filter):?>
            <a href="<?= BASE_URL ?>coaching_admin/subjects.php" class="btn btn-secondary">Clear Filter</a>
            <?php endif;?>
        </form>
    </div>
</div>

<?php if(empty($subjects)):?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-list-alt"></i></div>
    <h4>No subjects yet</h4><p><?=$course_filter?'No subjects in this course yet.':'Select a course or add your first subject.'?></p>
    <button class="btn btn-primary btn-sm" onclick="openAddModal()">Add Subject</button>
</div></div>
<?php else:?>
<!-- Group by course -->
<?php
$grouped=[];
foreach($subjects as $s) { $grouped[$s['course_name']??'Uncategorized'][]=$s; }
?>
<?php foreach($grouped as $course_name=>$subs):?>
<div class="card animate" style="margin-bottom:20px;">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-book" style="color:var(--primary);"></i> <?=htmlspecialchars($course_name)?> <span style="background:var(--primary-light);color:var(--primary);padding:2px 8px;border-radius:10px;font-size:12px;margin-left:8px;"><?=count($subs)?></span></div>
        <button class="btn btn-sm btn-outline-primary" onclick="openAddModal(<?=$subs[0]['course_id']??0?>)"><i class="fas fa-plus"></i> Add Subject</button>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>#</th><th>Subject Name</th><th>Code</th><th>Assigned Teacher</th><th>Description</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach($subs as $i=>$s):?>
                <tr id="sub-row-<?=$s['id']?>">
                    <td><?=$i+1?></td>
                    <td style="font-weight:600;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div style="width:30px;height:30px;background:var(--primary-light);border-radius:6px;display:flex;align-items:center;justify-content:center;color:var(--primary);font-weight:700;font-size:12px;"><?=strtoupper(substr($s['name'],0,2))?></div>
                            <?=htmlspecialchars($s['name'])?>
                        </div>
                    </td>
                    <td><?=$s['code']?'<code style="font-size:12px;">'.htmlspecialchars($s['code']).'</code>':'<span style="color:var(--text-secondary);">—</span>'?></td>
                    <td>
                        <?php if($s['teacher_name']):?>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <div class="avatar avatar-xs" style="width:24px;height:24px;font-size:10px;background:var(--success);"><?=strtoupper(substr($s['teacher_name'],0,1))?></div>
                            <span style="font-size:13px;"><?=htmlspecialchars($s['teacher_name'])?></span>
                        </div>
                        <?php else:?><span style="color:var(--text-secondary);font-size:12px;">Not assigned</span><?php endif;?>
                    </td>
                    <td style="font-size:12.5px;color:var(--text-secondary);max-width:200px;"><?=$s['description']?htmlspecialchars(substr($s['description'],0,60)):'—'?></td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-secondary btn-icon" onclick="editSubject(<?=$s['id']?>)" title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-sm btn-outline-danger btn-icon" onclick="deleteSubject(<?=$s['id']?>)" title="Delete"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach;?>
<?php endif;?>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="subjectModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="subModalTitle"><i class="fas fa-list-alt"></i> Add Subject</div>
            <button class="modal-close" onclick="App.closeModal('subjectModal')">&times;</button>
        </div>
        <form id="subjectForm">
            <input type="hidden" id="subId" name="id" value="0">
            <input type="hidden" id="subAction" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Course <span class="required">*</span></label>
                    <select id="subCourseId" name="course_id" class="form-control" required>
                        <option value="">Select Course</option>
                        <?php foreach($courses as $c):?>
                        <option value="<?=$c['id']?>" <?=$course_filter==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:2fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Subject Name <span class="required">*</span></label>
                        <input type="text" id="subName" name="name" class="form-control" required placeholder="e.g., Physics">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject Code</label>
                        <input type="text" id="subCode" name="code" class="form-control" placeholder="e.g., PHY101">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Assign Teacher</label>
                    <select id="subTeacher" name="teacher_id" class="form-control">
                        <option value="">Not Assigned</option>
                        <?php foreach($teachers as $t):?>
                        <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea id="subDesc" name="description" class="form-control" rows="2" placeholder="Optional description..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('subjectModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" id="saveSubBtn" onclick="saveSubject()" class="btn btn-primary"><i class="fas fa-save"></i> Save Subject</button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE_URL = '<?= BASE_URL ?>';
function openAddModal(courseId=0) {
    document.getElementById('subModalTitle').innerHTML='<i class="fas fa-plus"></i> Add Subject';
    document.getElementById('subjectForm').reset();
    document.getElementById('subId').value='0';
    document.getElementById('subAction').value='add';
    if(courseId) document.getElementById('subCourseId').value=courseId;
    App.openModal('subjectModal');
}
async function editSubject(id) {
    const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
    const r = await fetch(BASE_URL + 'coaching_admin/subjects.php',{method:'POST',body:fd});
    const d = await r.json();
    document.getElementById('subModalTitle').innerHTML='<i class="fas fa-edit"></i> Edit Subject';
    document.getElementById('subId').value=d.id||0;
    document.getElementById('subAction').value='edit';
    document.getElementById('subCourseId').value=d.course_id||'';
    document.getElementById('subName').value=d.name||'';
    document.getElementById('subCode').value=d.code||'';
    document.getElementById('subTeacher').value=d.teacher_id||'';
    document.getElementById('subDesc').value=d.description||'';
    App.openModal('subjectModal');
}
async function saveSubject() {
    const btn=document.getElementById('saveSubBtn');
    btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Saving...';
    const fd=new FormData(document.getElementById('subjectForm'));
    const r = await fetch(BASE_URL + 'coaching_admin/subjects.php',{method:'POST',body:fd});
    const d = await r.json();
    btn.disabled=false; btn.innerHTML='<i class="fas fa-save"></i> Save Subject';
    App.toast(d.message,d.success?'success':'error');
    if(d.success){App.closeModal('subjectModal');setTimeout(()=>location.reload(),700);}
}
function deleteSubject(id) {
    if(!confirm('Delete this subject?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch(BASE_URL + 'coaching_admin/subjects.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{
        App.toast(d.message,d.success?'success':'error');
        if(d.success) document.getElementById('sub-row-'+id)?.remove();
    });
}
</script>
<?php endPage();?>

