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
        $course_id=(int)($_POST['course_id']??0);
        $teacher_id=(int)($_POST['teacher_id']??0);
        $subject_id=(int)($_POST['subject_id']??0);
        $day_of_week=$_POST['day_of_week']??'';
        $start_time=$_POST['start_time']??'';
        $end_time=$_POST['end_time']??'';
        $room=trim($_POST['room']??'');
        
        if (!$course_id||!$day_of_week||!$start_time||!$end_time) {
            jsonResponse(['success'=>false,'message'=>'Please fill all required fields.']);
        }
        
        if ($a==='add') {
            // Check for time conflict
            $conflict=$pdo->prepare("SELECT id FROM timetable WHERE coaching_id=? AND teacher_id=? AND day_of_week=? AND ((start_time<=? AND end_time>?) OR (start_time<? AND end_time>=?))");
            $conflict->execute([$cid,$teacher_id?:null,$day_of_week,$end_time,$start_time,$end_time,$start_time]);
            if ($teacher_id && $conflict->fetch()) {
                jsonResponse(['success'=>false,'message'=>'Teacher has a time conflict on this day.']);
            }
            $pdo->prepare("INSERT INTO timetable (coaching_id,course_id,teacher_id,subject_id,day_of_week,start_time,end_time,room) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$cid,$course_id,$teacher_id?:null,$subject_id?:null,$day_of_week,$start_time,$end_time,$room]);
            logActivity('Added timetable','Added class schedule','timetable');
            jsonResponse(['success'=>true,'message'=>'Class added to timetable!']);
        } else {
            $id=(int)($_POST['id']??0);
            $pdo->prepare("UPDATE timetable SET course_id=?,teacher_id=?,subject_id=?,day_of_week=?,start_time=?,end_time=?,room=? WHERE id=? AND coaching_id=?")
                ->execute([$course_id,$teacher_id?:null,$subject_id?:null,$day_of_week,$start_time,$end_time,$room,$id,$cid]);
            jsonResponse(['success'=>true,'message'=>'Timetable updated!']);
        }
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM timetable WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        jsonResponse(['success'=>true,'message'=>'Entry removed.']);
    } elseif ($a==='get') {
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT * FROM timetable WHERE id=? AND coaching_id=?");
        $stmt->execute([$id,$cid]); jsonResponse($stmt->fetch()?:[]);
    } elseif ($a==='get_subjects') {
        $course_id=(int)($_POST['course_id']??0);
        $stmt=$pdo->prepare("SELECT id,name FROM subjects WHERE course_id=? AND coaching_id=? ORDER BY name");
        $stmt->execute([$course_id,$cid]); jsonResponse($stmt->fetchAll());
    }
}

// Get all timetable entries
$course_filter=(int)($_GET['course']??0);
$day_filter=$_GET['day']??'';

$where="WHERE t.coaching_id=?"; $params=[$cid];
if ($course_filter) { $where.=" AND t.course_id=?"; $params[]=$course_filter; }
if ($day_filter) { $where.=" AND t.day_of_week=?"; $params[]=$day_filter; }

$stmt=$pdo->prepare("SELECT t.*,c.name as course_name,te.name as teacher_name,s.name as subject_name FROM timetable t LEFT JOIN courses c ON c.id=t.course_id LEFT JOIN teachers te ON te.id=t.teacher_id LEFT JOIN subjects s ON s.id=t.subject_id $where ORDER BY FIELD(t.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),t.start_time");
$stmt->execute($params); $entries=$stmt->fetchAll();

$courses=$pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses=$courses->fetchAll();

$teachers=$pdo->prepare("SELECT * FROM teachers WHERE coaching_id=? AND status='active' ORDER BY name");
$teachers->execute([$cid]); $teachers=$teachers->fetchAll();

$days=['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$day_colors=['Monday'=>'#6366f1','Tuesday'=>'#10b981','Wednesday'=>'#f59e0b','Thursday'=>'#3b82f6','Friday'=>'#ef4444','Saturday'=>'#8b5cf6','Sunday'=>'#64748b'];

// Group by day
$by_day=[];
foreach($days as $d) $by_day[$d]=[];
foreach($entries as $e) $by_day[$e['day_of_week']][]=$e;

startPage('Timetable','Class schedule and assignments');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-calendar-alt" style="color:var(--primary);margin-right:8px;"></i>Timetable</h2>
        <p>Weekly class schedule</p>
    </div>
    <div style="display:flex;gap:10px;">
        <button onclick="switchView('grid')" id="gridViewBtn" class="btn btn-primary btn-sm"><i class="fas fa-th"></i> Grid</button>
        <button onclick="switchView('list')" id="listViewBtn" class="btn btn-secondary btn-sm"><i class="fas fa-list"></i> List</button>
        <button onclick="App.openModal('ttModal')" class="btn btn-primary"><i class="fas fa-plus"></i> Add Class</button>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:12px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;">
            <div>
                <label class="form-label">Course</label>
                <select name="course" class="form-control" onchange="this.form.submit()">
                    <option value="">All Courses</option>
                    <?php foreach($courses as $c):?>
                    <option value="<?=$c['id']?>" <?=$course_filter==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div>
                <label class="form-label">Day</label>
                <select name="day" class="form-control" onchange="this.form.submit()">
                    <option value="">All Days</option>
                    <?php foreach($days as $d):?>
                    <option value="<?=$d?>" <?=$day_filter===$d?'selected':''?>><?=$d?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <a href="<?= BASE_URL ?>coaching_admin/timetable.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>
</div>

<!-- Grid View -->
<div id="gridView">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
        <?php foreach($days as $day):
        $day_entries=$by_day[$day]??[];
        if ($day_filter&&$day!==$day_filter) continue;
        ?>
        <div class="card animate">
            <div style="padding:14px 18px;background:<?=$day_colors[$day]??'var(--primary)'?>;border-radius:var(--radius) var(--radius) 0 0;">
                <div style="color:white;font-weight:700;font-size:15px;"><?=$day?></div>
                <div style="color:rgba(255,255,255,0.75);font-size:12px;"><?=count($day_entries)?> class<?=count($day_entries)!==1?'es':''?></div>
            </div>
            <div style="padding:12px;">
                <?php if(empty($day_entries)):?>
                <div style="text-align:center;padding:20px;color:var(--text-secondary);font-size:13px;">
                    <i class="fas fa-calendar-times" style="font-size:24px;margin-bottom:8px;opacity:0.3;display:block;"></i>No classes
                </div>
                <?php else: foreach($day_entries as $e):?>
                <div style="background:#f8fafc;border-left:3px solid <?=$day_colors[$day]??'var(--primary)'?>;border-radius:0 8px 8px 0;padding:10px 12px;margin-bottom:8px;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                        <div style="flex:1;">
                            <div style="font-weight:600;font-size:13.5px;"><?=htmlspecialchars($e['subject_name']??'Class')?></div>
                            <div style="font-size:11px;color:var(--text-secondary);margin-top:2px;">
                                <i class="fas fa-book" style="color:var(--primary);"></i> <?=htmlspecialchars($e['course_name']??'')?>
                            </div>
                            <?php if($e['teacher_name']):?>
                            <div style="font-size:11px;color:var(--text-secondary);">
                                <i class="fas fa-chalkboard-teacher" style="color:var(--success);"></i> <?=htmlspecialchars($e['teacher_name'])?>
                            </div>
                            <?php endif;?>
                            <?php if($e['room']):?>
                            <div style="font-size:11px;color:var(--text-secondary);">
                                <i class="fas fa-door-open" style="color:var(--warning);"></i> <?=htmlspecialchars($e['room'])?>
                            </div>
                            <?php endif;?>
                        </div>
                        <div style="text-align:right;flex-shrink:0;">
                            <div style="font-size:12px;font-weight:700;color:<?=$day_colors[$day]??'var(--primary)'?>;">
                                <?=date('h:i A',strtotime($e['start_time']))?></div>
                            <div style="font-size:11px;color:var(--text-secondary);"><?=date('h:i A',strtotime($e['end_time']))?></div>
                            <div style="margin-top:4px;display:flex;gap:4px;justify-content:flex-end;">
                                <button onclick="editEntry(<?=$e['id']?>)" class="btn btn-xs btn-secondary" style="padding:2px 6px;font-size:10px;"><i class="fas fa-edit"></i></button>
                                <button onclick="deleteEntry(<?=$e['id']?>)" class="btn btn-xs btn-outline-danger" style="padding:2px 6px;font-size:10px;"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; endif;?>
            </div>
        </div>
        <?php endforeach;?>
    </div>
</div>

<!-- List View -->
<div id="listView" style="display:none;">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fas fa-list"></i> All Classes</div></div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead><tr><th>Day</th><th>Time</th><th>Subject</th><th>Course</th><th>Teacher</th><th>Room</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if(empty($entries)):?>
                    <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--text-secondary);">No timetable entries</td></tr>
                    <?php else: foreach($entries as $e):?>
                    <tr id="tt-row-<?=$e['id']?>">
                        <td><span class="badge" style="background:<?=$day_colors[$e['day_of_week']]??'#64748b'?>15;color:<?=$day_colors[$e['day_of_week']]??'#64748b'?>;font-weight:600;"><?=$e['day_of_week']?></span></td>
                        <td style="font-weight:600;font-size:13px;color:var(--primary);"><?=date('h:i A',strtotime($e['start_time']))?> - <?=date('h:i A',strtotime($e['end_time']))?></td>
                        <td style="font-weight:600;"><?=htmlspecialchars($e['subject_name']??'—')?></td>
                        <td><?=htmlspecialchars($e['course_name']??'—')?></td>
                        <td><?=htmlspecialchars($e['teacher_name']??'Not assigned')?></td>
                        <td><?=htmlspecialchars($e['room']??'—')?></td>
                        <td>
                            <div class="btn-group">
                                <button onclick="editEntry(<?=$e['id']?>)" class="btn btn-sm btn-secondary btn-icon"><i class="fas fa-edit"></i></button>
                                <button onclick="deleteEntry(<?=$e['id']?>)" class="btn btn-sm btn-outline-danger btn-icon"><i class="fas fa-trash"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif;?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="ttModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="ttModalTitle"><i class="fas fa-calendar-plus"></i> Add Class</div>
            <button class="modal-close" onclick="App.closeModal('ttModal')">&times;</button>
        </div>
        <form id="ttForm">
    <input type="hidden" id="ttId" name="id" value="0">
    <input type="hidden" id="ttAction" name="action" value="add">
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Course <span class="required">*</span></label>
                        <select id="ttCourse" name="course_id" class="form-control" required onchange="loadSubjects(this.value)">
                            <option value="">Select Course</option>
                            <?php foreach($courses as $c):?>
                            <option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option>
                            <?php endforeach;?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <select id="ttSubject" name="subject_id" class="form-control">
                            <option value="">Select Subject</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teacher</label>
                        <select id="ttTeacher" name="teacher_id" class="form-control">
                            <option value="">Not Assigned</option>
                            <?php foreach($teachers as $t):?>
                            <option value="<?=$t['id']?>"><?=htmlspecialchars($t['name'])?></option>
                            <?php endforeach;?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Day <span class="required">*</span></label>
                        <select id="ttDay" name="day_of_week" class="form-control" required>
                            <option value="">Select Day</option>
                            <?php foreach($days as $d):?><option value="<?=$d?>"><?=$d?></option><?php endforeach;?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Start Time <span class="required">*</span></label>
                        <input type="time" id="ttStart" name="start_time" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">End Time <span class="required">*</span></label>
                        <input type="time" id="ttEnd" name="end_time" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Room / Location</label>
                    <input type="text" id="ttRoom" name="room" class="form-control" placeholder="e.g., Room 101, Lab A">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('ttModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="saveTT()" class="btn btn-primary" id="saveTTBtn"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentView='grid';

function switchView(v) {
    currentView=v;
    document.getElementById('gridView').style.display=v==='grid'?'':'none';
    document.getElementById('listView').style.display=v==='list'?'':'none';
    document.getElementById('gridViewBtn').className='btn btn-sm '+(v==='grid'?'btn-primary':'btn-secondary');
    document.getElementById('listViewBtn').className='btn btn-sm '+(v==='list'?'btn-primary':'btn-secondary');
}

async function loadSubjects(courseId, selectedId=0) {
    const sel=document.getElementById('ttSubject');
    sel.innerHTML='<option value="">Loading...</option>';
    if(!courseId){sel.innerHTML='<option value="">Select Subject</option>';return;}
    const fd=new FormData(); fd.append('action','get_subjects'); fd.append('course_id',courseId);
    
    try {
        const r = await fetch('<?= BASE_URL ?>coaching_admin/timetable.php',{method:'POST',body:fd});
        const text = await r.text();
        const d = JSON.parse(text);
        sel.innerHTML='<option value="">Select Subject</option>'+d.map(s=>`<option value="${s.id}" ${s.id==selectedId?'selected':''}>${s.name}</option>`).join('');
    } catch(e) {
        console.error('Timetable subjects error:', e);
        sel.innerHTML='<option value="">Error loading subjects</option>';
        App.toast('Failed to load subjects', 'error');
    }
}

async function editEntry(id) {
    const fd=new FormData(); fd.append('action','get'); fd.append('id',id);
    try {
        const r = await fetch('<?= BASE_URL ?>coaching_admin/timetable.php',{method:'POST',body:fd});
        const text = await r.text();
        const d = JSON.parse(text);
        document.getElementById('ttModalTitle').innerHTML='<i class="fas fa-edit"></i> Edit Class';
        document.getElementById('ttId').value=d.id||'';
        document.getElementById('ttAction').value='edit';
        document.getElementById('ttCourse').value=d.course_id||'';
        document.getElementById('ttTeacher').value=d.teacher_id||'';
        document.getElementById('ttDay').value=d.day_of_week||'';
        document.getElementById('ttStart').value=d.start_time||'';
        document.getElementById('ttEnd').value=d.end_time||'';
        document.getElementById('ttRoom').value=d.room||'';
        await loadSubjects(d.course_id, d.subject_id||0);
        App.openModal('ttModal');
    } catch(e) {
        App.toast('Failed to load entry', 'error');
    }
}

async function saveTT() {
    const btn=document.getElementById('saveTTBtn');
    btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Saving...';
    const fd=new FormData(document.getElementById('ttForm'));
    try {
        const r = await fetch('<?= BASE_URL ?>coaching_admin/timetable.php',{method:'POST',body:fd});
        const text = await r.text();
        const d = JSON.parse(text);
        btn.disabled=false; btn.innerHTML='<i class="fas fa-save"></i> Save';
        App.toast(d.message,d.success?'success':'error');
        if(d.success){App.closeModal('ttModal');setTimeout(()=>location.reload(),700);}
    } catch(e) {
        btn.disabled=false; btn.innerHTML='<i class="fas fa-save"></i> Save';
        App.toast('Save failed - check console', 'error');
    }
}

async function deleteEntry(id) {
    if(!confirm('Remove this class from timetable?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    try {
        const r = await fetch('<?= BASE_URL ?>coaching_admin/timetable.php',{method:'POST',body:fd});
        const text = await r.text();
        const d = JSON.parse(text);
        App.toast(d.message,d.success?'success':'error');
        if(d.success) setTimeout(()=>location.reload(),700);
    } catch(e) {
        App.toast('Delete failed', 'error');
    }
}
</script>
<?php endPage();?>
</xai:function_call_name="create_file">  
<parameter name="absolute_path">c:/xampp/htdocs/erecord/coaching_admin/timetable_fixed.php
