<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    header('Content-Type: application/json');
    $a=$_POST['action']??'';
    if ($a==='add'||$a==='edit') {
        $name=trim($_POST['name']??'');
        $description=trim($_POST['description']??'');
        $duration=trim($_POST['duration']??'');
        $fee=(float)($_POST['fee']??0);
        $status=$_POST['status']??'active';
        $max_students=(int)($_POST['max_students']??30);
        
        if (!$name) {
            echo json_encode(['success'=>false,'message'=>'Course name is required.']);
            exit;
        }
        try {
            if ($a==='add') {
                $pdo->prepare("INSERT INTO courses (coaching_id,name,description,duration,fee,status,max_students) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$cid,$name,$description,$duration,$fee,$status,$max_students]);
                logActivity('Created course',"Created course: $name",'courses');
                echo json_encode(['success'=>true,'message'=>"Course '$name' created successfully!"]);
            } else {
                $id=(int)($_POST['id']??0);
                $pdo->prepare("UPDATE courses SET name=?,description=?,duration=?,fee=?,status=?,max_students=? WHERE id=? AND coaching_id=?")
                    ->execute([$name,$description,$duration,$fee,$status,$max_students,$id,$cid]);
                logActivity('Updated course',"Updated course: $name",'courses',$id);
                echo json_encode(['success'=>true,'message'=>"Course updated successfully!"]);
            }
        } catch (Exception $e) {
            echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
        }
        exit;
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $check=$pdo->prepare("SELECT COUNT(*) FROM students WHERE course_id=? AND coaching_id=?");
        $check->execute([$id,$cid]);
        if ($check->fetchColumn()>0) {
            echo json_encode(['success'=>false,'message'=>'Cannot delete: Students are enrolled in this course.']);
            exit;
        }
        $pdo->prepare("DELETE FROM courses WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        logActivity('Deleted course','Course deleted','courses',$id);
        echo json_encode(['success'=>true,'message'=>'Course deleted.']);
        exit;
    } elseif ($a==='get') {
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT * FROM courses WHERE id=? AND coaching_id=?");
        $stmt->execute([$id,$cid]);
        $c=$stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($c?:['error'=>'Not found']);
        exit;
    }
    exit;
}

// Get courses with stats
$stmt=$pdo->prepare("SELECT c.*, 
    (SELECT COUNT(*) FROM students s WHERE s.course_id=c.id AND s.status='active') as student_count,
    (SELECT COUNT(*) FROM subjects sub WHERE sub.course_id=c.id) as subject_count,
    (SELECT COUNT(*) FROM teacher_courses tc WHERE tc.course_id=c.id) as teacher_count
    FROM courses c WHERE c.coaching_id=? ORDER BY c.created_at DESC");
$stmt->execute([$cid]); 
$courses=$stmt->fetchAll();

$search=$_GET['search']??'';
$status_f=$_GET['status']??'';
if ($search||$status_f) {
    $courses=array_filter($courses, function($c) use ($search,$status_f) {
        $match=true;
        if ($search) $match=$match&&(stripos($c['name'],$search)!==false||stripos($c['description'],$search)!==false);
        if ($status_f) $match=$match&&$c['status']===$status_f;
        return $match;
    });
}

startPage('Course Management','Manage coaching courses and programs');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-book" style="color:var(--primary);margin-right:8px;"></i>Courses</h2>
        <p><?=count($courses)?> courses available</p>
    </div>
    <button class="btn btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Course</button>
</div>

<!-- Search/Filter -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label">Search</label>
                <input type="text" name="search" class="form-control" value="<?=htmlspecialchars($search)?>" placeholder="Search courses...">
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    <option value="active" <?=$status_f==='active'?'selected':''?>>Active</option>
                    <option value="inactive" <?=$status_f==='inactive'?'selected':''?>>Inactive</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <a href="<?= BASE_URL ?>coaching_admin/courses.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>
</div>

<?php if(empty($courses)):?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-book"></i></div>
    <h4>No courses yet</h4><p>Add your first course to get started.</p>
    <button class="btn btn-primary btn-sm" onclick="openAddModal()">Add First Course</button>
</div></div>
<?php else:?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
    <?php foreach($courses as $c):?>
    <div class="card hover-lift animate" id="course-card-<?=$c['id']?>">
        <div style="padding:20px;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div>
                    <div style="font-weight:700;font-size:15px;margin-bottom:4px;"><?=htmlspecialchars($c['name'])?></div>
                    <?php if($c['description']):?>
                    <div style="font-size:12.5px;color:var(--text-secondary);line-height:1.5;max-width:220px;"><?=htmlspecialchars(substr($c['description'],0,80)).(strlen($c['description'])>80?'...':'')?></div>
                    <?php endif;?>
                </div>
                <span class="badge badge-<?=$c['status']==='active'?'success':'secondary'?>"><?=ucfirst($c['status'])?></span>
            </div>
        </div>
        <div style="padding:14px 20px;">
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;text-align:center;margin-bottom:14px;">
                <div>
                    <div style="font-size:20px;font-weight:700;color:var(--primary);"><?=$c['student_count']?></div>
                    <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Students</div>
                </div>
                <div>
                    <div style="font-size:20px;font-weight:700;color:var(--info);"><?=$c['subject_count']?></div>
                    <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Subjects</div>
                </div>
                <div>
                    <div style="font-size:20px;font-weight:700;color:var(--success);"><?=$c['teacher_count']?></div>
                    <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Teachers</div>
                </div>
            </div>
            <?php if($c['fee']>0||$c['duration']):?>
            <div style="display:flex;gap:12px;font-size:12.5px;color:var(--text-secondary);flex-wrap:wrap;">
                <?php if($c['fee']>0):?><span><i class="fas fa-money-bill" style="color:var(--success);"></i> PKR <?=number_format($c['fee'])?>/mo</span><?php endif;?>
                <?php if($c['duration']):?><span><i class="fas fa-clock" style="color:var(--warning);"></i> <?=htmlspecialchars($c['duration'])?></span><?php endif;?>
                <?php if($c['max_students']):?><span><i class="fas fa-users" style="color:var(--primary);"></i> Max <?=$c['max_students']?></span><?php endif;?>
            </div>
            <?php endif;?>
        </div>
        <div class="card-footer" style="display:flex;gap:8px;justify-content:flex-end;">
            <a href="<?= BASE_URL ?>coaching_admin/subjects.php?course_id=<?=$c['id']?>" class="btn btn-sm btn-outline-primary" title="Subjects"><i class="fas fa-list-alt"></i> Subjects</a>
            <button onclick="editCourse(<?=$c['id']?>)" class="btn btn-sm btn-secondary btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
            <button onclick="deleteCourse(<?=$c['id']?>,this)" class="btn btn-sm btn-outline-danger btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="courseModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="courseModalTitle"><i class="fas fa-book"></i> Add Course</div>
            <button class="modal-close" onclick="App.closeModal('courseModal')">&times;</button>
        </div>
        <form id="courseForm">
            <input type="hidden" id="courseId" name="id" value="0">
            <input type="hidden" id="courseAction" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Course Name <span class="required">*</span></label>
                    <input type="text" id="courseName" name="name" class="form-control" required placeholder="e.g., FSc Pre-Medical">
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea id="courseDesc" name="description" class="form-control" rows="2" placeholder="Brief description..."></textarea>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Duration</label>
                        <input type="text" id="courseDuration" name="duration" class="form-control" placeholder="e.g., 2 Years">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Monthly Fee (PKR)</label>
                        <input type="number" id="courseFee" name="fee" class="form-control" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Students</label>
                        <input type="number" id="courseMaxStudents" name="max_students" class="form-control" value="30" min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select id="courseStatus" name="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('courseModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="saveCourse()" class="btn btn-primary" id="saveCourseBtn"><i class="fas fa-save"></i> Save Course</button>
            </div>
        </form>
    </div>
</div>

<script>
const BASE_URL = '<?= BASE_URL ?>';
function openAddModal() {
    document.getElementById('courseModalTitle').innerHTML = '<i class="fas fa-book"></i> Add New Course';
    document.getElementById('courseForm').reset();
    document.getElementById('courseId').value = '0';
    document.getElementById('courseAction').value = 'add';
    App.openModal('courseModal');
}

async function editCourse(id) {
    const fd = new FormData(); fd.append('action','get'); fd.append('id',id);
    const r = await fetch(BASE_URL + 'coaching_admin/courses.php',{method:'POST',body:fd});
    const c = await r.json();
    if (c.error) return App.toast('Error loading course','error');
    document.getElementById('courseModalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Course';
    document.getElementById('courseId').value = c.id;
    document.getElementById('courseAction').value = 'edit';
    document.getElementById('courseName').value = c.name||'';
    document.getElementById('courseDesc').value = c.description||'';
    document.getElementById('courseDuration').value = c.duration||'';
    document.getElementById('courseFee').value = c.fee||0;
    document.getElementById('courseMaxStudents').value = c.max_students||30;
    document.getElementById('courseStatus').value = c.status||'active';
    App.openModal('courseModal');
}

async function saveCourse() {
    const btn = document.getElementById('saveCourseBtn');
    btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Saving...';
    const fd = new FormData(document.getElementById('courseForm'));
    const r = await fetch(BASE_URL + 'coaching_admin/courses.php',{method:'POST',body:fd});
    const d = await r.json();
    btn.disabled=false; btn.innerHTML='<i class="fas fa-save"></i> Save Course';
    App.toast(d.message,d.success?'success':'error');
    if(d.success) { App.closeModal('courseModal'); setTimeout(()=>location.reload(),800); }
}

function deleteCourse(id,btn) {
    if(!confirm('Delete this course? This action cannot be undone.')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
    btn.disabled=true;
    fetch(BASE_URL + 'coaching_admin/courses.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{
        App.toast(d.message,d.success?'success':'error');
        if(d.success) document.getElementById('course-card-'+id)?.remove();
        else btn.disabled=false;
    });
}
</script>
<?php endPage();?>

