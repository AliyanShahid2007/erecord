<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('teacher', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$uid = $_SESSION['user_id'];

// Get teacher
$stmt=$pdo->prepare("SELECT t.id FROM teachers t WHERE t.coaching_id=? AND t.email=?");
$stmt->execute([$cid,$_SESSION['email']??'']); $teacher=$stmt->fetch();
$tid=$teacher?$teacher['id']:0;

$today=date('Y-m-d');
$selected_date=$_GET['date']??$today;
$selected_course=(int)($_GET['course']??0);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='mark') {
        $date=$_POST['date']??$today;
        $course_id=(int)($_POST['course_id']??0);
        $statuses=$_POST['statuses']??[];
        $remarks=$_POST['remarks']??[];
        $marked=0;
        foreach ($statuses as $student_id => $status) {
            $student_id=(int)$student_id;
            $remark=$remarks[$student_id]??'';
            $check=$pdo->prepare("SELECT id FROM attendance WHERE coaching_id=? AND student_id=? AND date=?");
            $check->execute([$cid,$student_id,$date]);
            $existing=$check->fetch();
            if ($existing) {
                $pdo->prepare("UPDATE attendance SET status=?,remarks=?,marked_by=? WHERE id=?")->execute([$status,$remark,$uid,$existing['id']]);
            } else {
                $pdo->prepare("INSERT INTO attendance (coaching_id,student_id,course_id,date,status,marked_by,remarks) VALUES (?,?,?,?,?,?,?)")->execute([$cid,$student_id,$course_id?:null,$date,$status,$uid,$remark]);
            }
            $marked++;
        }
        logActivity('Marked attendance',"Marked $marked students for $date",'attendance');
        jsonResponse(['success'=>true,'message'=>"Attendance saved for $marked students!"]);
    }
}

// Get my courses
$courses_stmt=$pdo->prepare("SELECT DISTINCT c.* FROM courses c LEFT JOIN timetable t ON t.course_id=c.id AND t.teacher_id=? LEFT JOIN subjects s ON s.course_id=c.id AND s.teacher_id=? WHERE c.coaching_id=? AND (t.teacher_id=? OR s.teacher_id=?) AND c.status='active' ORDER BY c.name");
$courses_stmt->execute([$tid,$tid,$cid,$tid,$tid]); $courses=$courses_stmt->fetchAll();

// If teacher has no assigned courses, show all
if (empty($courses)) {
    $courses_all=$pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
    $courses_all->execute([$cid]); $courses=$courses_all->fetchAll();
}

$students=[];
if ($selected_course) {
    $stmt=$pdo->prepare("SELECT s.id,s.name,s.admission_no,s.photo,a.status as att_status,a.remarks as att_remarks FROM students s LEFT JOIN attendance a ON a.student_id=s.id AND a.date=? AND a.coaching_id=? WHERE s.coaching_id=? AND s.course_id=? AND s.status='active' ORDER BY s.name");
    $stmt->execute([$selected_date,$cid,$cid,$selected_course]); $students=$stmt->fetchAll();
}

$present_c=count(array_filter($students,fn($s)=>$s['att_status']==='present'));
$absent_c=count(array_filter($students,fn($s)=>$s['att_status']==='absent'));
$total_c=count($students);

startPage('Mark Attendance','Record student attendance');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i>Mark Attendance</h2>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div>
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?=$selected_date?>" max="<?=$today?>">
            </div>
            <div style="min-width:200px;">
                <label class="form-label">Course/Class <span class="required">*</span></label>
                <select name="course" class="form-control">
                    <option value="">Select Course</option>
                    <?php foreach($courses as $c):?>
                    <option value="<?=$c['id']?>" <?=$selected_course==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-users"></i> Load Students</button>
        </form>
    </div>
</div>

<?php if(!$selected_course):?>
<div class="alert alert-info"><i class="fas fa-info-circle"></i> Please select a course/class to mark attendance.</div>
<?php elseif(empty($students)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-users"></i></div><h4>No students in this course</h4></div></div>
<?php else:?>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:20px;">
    <div class="stat-card success"><div class="stat-icon success"><i class="fas fa-check"></i></div><div class="stat-value"><?=$present_c?></div><div class="stat-label">Present</div></div>
    <div class="stat-card danger"><div class="stat-icon danger"><i class="fas fa-times"></i></div><div class="stat-value"><?=$absent_c?></div><div class="stat-label">Absent</div></div>
    <div class="stat-card info"><div class="stat-icon info"><i class="fas fa-users"></i></div><div class="stat-value"><?=$total_c?></div><div class="stat-label">Total</div></div>
    <div class="stat-card primary"><div class="stat-icon primary"><i class="fas fa-percent"></i></div><div class="stat-value"><?=$total_c>0?round($present_c/$total_c*100):0?>%</div><div class="stat-label">Rate</div></div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-clipboard-check"></i> Attendance — <?=date('d M Y',strtotime($selected_date))?></div>
        <div style="display:flex;gap:8px;">
            <button onclick="markAll('present')" class="btn btn-success btn-sm"><i class="fas fa-check"></i> All Present</button>
            <button onclick="markAll('absent')" class="btn btn-danger btn-sm"><i class="fas fa-times"></i> All Absent</button>
            <button onclick="saveAttendance()" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>#</th><th>Student</th><th>Status</th><th>Remark</th></tr></thead>
            <tbody>
                <?php foreach($students as $i=>$s):
                $status=$s['att_status']??'present';
                ?>
                <tr>
                    <td><?=$i+1?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if($s['photo']):?><img src="/assets/uploads/<?=$s['photo']?>" class="avatar avatar-sm"><?php else:?><div class="avatar avatar-sm" style="background:var(--primary);"><?=strtoupper(substr($s['name'],0,1))?></div><?php endif;?>
                            <div><div style="font-weight:600;"><?=htmlspecialchars($s['name'])?></div><div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($s['admission_no']??'')?></div></div>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <?php foreach(['present'=>'#10b981','absent'=>'#ef4444','late'=>'#f59e0b','leave'=>'#6366f1'] as $st=>$color):?>
                            <label style="cursor:pointer;display:flex;align-items:center;gap:4px;padding:5px 10px;border:1.5px solid <?=$status===$st?$color:'#e2e8f0'?>;border-radius:6px;background:<?=$status===$st?$color.'15':'white'?>;font-size:12px;font-weight:500;color:<?=$status===$st?$color:'#64748b'?>;">
                                <input type="radio" name="status_<?=$s['id']?>" value="<?=$st?>" class="att-radio" data-student="<?=$s['id']?>" <?=$status===$st?'checked':''?> style="display:none;">
                                <?=ucfirst($st)?>
                            </label>
                            <?php endforeach;?>
                        </div>
                    </td>
                    <td><input type="text" id="remark-<?=$s['id']?>" class="form-control" style="padding:6px 10px;font-size:12px;" placeholder="Remark" value="<?=htmlspecialchars($s['att_remarks']??'')?>"></td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
    <div class="card-footer" style="display:flex;justify-content:flex-end;">
        <button onclick="saveAttendance()" class="btn btn-primary"><i class="fas fa-save"></i> Save Attendance</button>
    </div>
</div>
<?php endif;?>

<script>
document.querySelectorAll('.att-radio').forEach(radio=>{
    radio.addEventListener('change',function(){
        const sid=this.dataset.student;
        const colors={'present':'#10b981','absent':'#ef4444','late':'#f59e0b','leave':'#6366f1'};
        document.querySelectorAll(`[name="status_${sid}"]`).forEach(r=>{
            const isActive=r.value===this.value;
            r.closest('label').style.borderColor=isActive?colors[r.value]:'#e2e8f0';
            r.closest('label').style.background=isActive?colors[r.value]+'15':'white';
            r.closest('label').style.color=isActive?colors[r.value]:'#64748b';
        });
    });
});

function markAll(status){
    document.querySelectorAll('.att-radio').forEach(r=>{
        if(r.value===status){r.checked=true;r.dispatchEvent(new Event('change'));}
    });
}

async function saveAttendance(){
    const fd=new FormData();
    fd.append('action','mark');
    fd.append('date','<?=$selected_date?>');
    fd.append('course_id','<?=$selected_course?>');
    document.querySelectorAll('.att-radio:checked').forEach(r=>fd.append(`statuses[${r.dataset.student}]`,r.value));
    document.querySelectorAll('[id^="remark-"]').forEach(i=>{if(i.value)fd.append(`remarks[${i.id.replace('remark-','')}]`,i.value);});
    const btn=document.querySelector('[onclick="saveAttendance()"]');
    if(btn){btn.disabled=true;btn.innerHTML='<span class="spinner"></span> Saving...';}
    const d=await(await fetch('<?= BASE_URL ?>teacher/attendance.php',{method:'POST',body:fd})).json();
    App.toast(d.message,d.success?'success':'error');
    if(btn){btn.disabled=false;btn.innerHTML='<i class="fas fa-save"></i> Save Attendance';}
}

// Init styles
document.querySelectorAll('.att-radio:checked').forEach(r=>{
    const colors={'present':'#10b981','absent':'#ef4444','late':'#f59e0b','leave':'#6366f1'};
    r.closest('label').style.borderColor=colors[r.value];
    r.closest('label').style.background=colors[r.value]+'15';
    r.closest('label').style.color=colors[r.value];
});
</script>
<?php endPage();?>
