<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$msg=''; $error='';
$today = date('Y-m-d');
$selected_date = $_GET['date'] ?? $today;
$selected_course = (int)($_GET['course'] ?? 0);
$view = $_GET['view'] ?? 'daily';

// Handle attendance marking
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a = $_POST['action'] ?? '';
    if ($a === 'mark') {
        $date = $_POST['date'] ?? $today;
        $course_id = (int)($_POST['course_id'] ?? 0);
        $statuses = $_POST['statuses'] ?? [];
        $remarks = $_POST['remarks'] ?? [];
        $marked = 0;
        
        foreach ($statuses as $student_id => $status) {
            $student_id = (int)$student_id;
            $remark = $remarks[$student_id] ?? '';
            
            // Check if already exists
            $check = $pdo->prepare("SELECT id FROM attendance WHERE coaching_id=? AND student_id=? AND date=? AND (course_id=? OR course_id IS NULL)");
            $check->execute([$cid, $student_id, $date, $course_id]);
            $existing = $check->fetch();
            
            if ($existing) {
                $pdo->prepare("UPDATE attendance SET status=?,remarks=?,marked_by=? WHERE id=?")
                    ->execute([$status, $remark, $_SESSION['user_id'], $existing['id']]);
            } else {
                $pdo->prepare("INSERT INTO attendance (coaching_id,student_id,course_id,date,status,marked_by,remarks) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$cid, $student_id, $course_id?:null, $date, $status, $_SESSION['user_id'], $remark]);
            }
            $marked++;
        }
        logActivity('Marked attendance', "Marked $marked students for $date", 'attendance');
        jsonResponse(['success'=>true, 'message'=>"Attendance saved for $marked students!"]);
    }
}

// Get courses
$courses_stmt = $pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses_stmt->execute([$cid]);
$courses = $courses_stmt->fetchAll();

// Get students for attendance
$students = [];
if ($selected_course || $view === 'daily') {
    $where = "WHERE s.coaching_id=? AND s.status='active'";
    $params = [$cid];
    if ($selected_course) { $where .= " AND s.course_id=?"; $params[] = $selected_course; }
    
    $stmt = $pdo->prepare("SELECT s.id, s.name, s.photo, s.admission_no, c.name as course_name,
        a.status as att_status, a.remarks as att_remarks
        FROM students s LEFT JOIN courses c ON c.id=s.course_id
        LEFT JOIN attendance a ON a.student_id=s.id AND a.date=? AND a.coaching_id=?
        $where ORDER BY s.name");
    
    $final_params = array_merge([$selected_date, $cid], $params);
    $stmt->execute($final_params);
    $students = $stmt->fetchAll();
}

// Monthly report data
$monthly_data = [];
if ($view === 'monthly' && $selected_course) {
    $month_start = date('Y-m-01', strtotime($selected_date));
    $month_end = date('Y-m-t', strtotime($selected_date));
    
    $stmt = $pdo->prepare("
        SELECT s.id, s.name, s.admission_no,
               SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END) as present,
               SUM(CASE WHEN a.status='absent' THEN 1 ELSE 0 END) as absent,
               SUM(CASE WHEN a.status='late' THEN 1 ELSE 0 END) as late,
               COUNT(a.id) as total_days
        FROM students s
        LEFT JOIN attendance a ON a.student_id=s.id AND a.coaching_id=s.coaching_id AND a.date BETWEEN ? AND ?
        WHERE s.coaching_id=? AND s.status='active' AND s.course_id=?
        GROUP BY s.id ORDER BY s.name
    ");
    $stmt->execute([$month_start, $month_end, $cid, $selected_course]);
    $monthly_data = $stmt->fetchAll();
}

startPage('Attendance System', 'Track daily student attendance');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i>Attendance</h2>
        <p>Mark and manage student attendance</p>
    </div>
    <div style="display:flex;gap:10px;">
        <a href="?view=daily" class="btn <?=$view==='daily'?'btn-primary':'btn-secondary'?>"><i class="fas fa-calendar-day"></i> Daily</a>
        <a href="?view=monthly" class="btn <?=$view==='monthly'?'btn-primary':'btn-secondary'?>"><i class="fas fa-calendar-alt"></i> Monthly Report</a>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <input type="hidden" name="view" value="<?=$view?>">
            <div>
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?=$selected_date?>" max="<?=$today?>">
            </div>
            <div style="min-width:200px;">
                <label class="form-label">Course</label>
                <select name="course" class="form-control">
                    <option value="">All Courses</option>
                    <?php foreach($courses as $c):?>
                    <option value="<?=$c['id']?>" <?=$selected_course==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
        </form>
    </div>
</div>

<?php if ($view === 'daily'): ?>
<!-- Daily Attendance -->
<?php if (empty($students)): ?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-users"></i></div>
    <h4>No students found</h4>
    <p>Select a date and optionally filter by course, then mark attendance.</p>
</div></div>
<?php else: ?>

<!-- Stats bar -->
<?php
$present_count = count(array_filter($students, fn($s) => $s['att_status']==='present'));
$absent_count = count(array_filter($students, fn($s) => $s['att_status']==='absent'));
$late_count = count(array_filter($students, fn($s) => $s['att_status']==='late'));
$total = count($students);
?>
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:20px;">
    <div class="stat-card success"><div class="stat-icon success"><i class="fas fa-check"></i></div><div class="stat-value"><?=$present_count?></div><div class="stat-label">Present</div></div>
    <div class="stat-card danger"><div class="stat-icon danger"><i class="fas fa-times"></i></div><div class="stat-value"><?=$absent_count?></div><div class="stat-label">Absent</div></div>
    <div class="stat-card warning"><div class="stat-icon warning"><i class="fas fa-clock"></i></div><div class="stat-value"><?=$late_count?></div><div class="stat-label">Late</div></div>
    <div class="stat-card primary"><div class="stat-icon primary"><i class="fas fa-percent"></i></div><div class="stat-value"><?=$total>0?round($present_count/$total*100):0?>%</div><div class="stat-label">Attendance Rate</div></div>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-clipboard-check"></i> Mark Attendance - <?=date('d M Y', strtotime($selected_date))?></div>
        <div style="display:flex;gap:8px;">
            <button onclick="markAll('present')" class="btn btn-success btn-sm"><i class="fas fa-check"></i> All Present</button>
            <button onclick="markAll('absent')" class="btn btn-danger btn-sm"><i class="fas fa-times"></i> All Absent</button>
            <button onclick="saveAttendance()" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Save Attendance</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table" id="attTable">
            <thead>
                <tr>
                    <th style="width:40px;">#</th>
                    <th>Student</th>
                    <th>Admission No.</th>
                    <th>Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($students as $i => $s):
                $status = $s['att_status'] ?? 'present';
                ?>
                <tr id="row-<?=$s['id']?>">
                    <td><?=$i+1?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if($s['photo']):?>
                            <img src="/assets/uploads/<?=$s['photo']?>" class="avatar avatar-sm">
                            <?php else:?>
                            <div class="avatar avatar-sm" style="background:var(--primary);"><?=strtoupper(substr($s['name'],0,1))?></div>
                            <?php endif;?>
                            <span style="font-weight:600;"><?=htmlspecialchars($s['name'])?></span>
                        </div>
                    </td>
                    <td><code style="font-size:12px;"><?=htmlspecialchars($s['admission_no']??'')?></code></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <?php foreach(['present','absent','late','leave'] as $st):
                            $colors = ['present'=>'#10b981','absent'=>'#ef4444','late'=>'#f59e0b','leave'=>'#6366f1'];
                            ?>
                            <label style="cursor:pointer;display:flex;align-items:center;gap:4px;padding:5px 10px;border:1.5px solid <?=$status===$st?$colors[$st]:'#e2e8f0'?>;border-radius:6px;background:<?=$status===$st?$colors[$st].'15':'white'?>;font-size:12px;font-weight:500;color:<?=$status===$st?$colors[$st]:'#64748b'?>;">
                                <input type="radio" name="status_<?=$s['id']?>" value="<?=$st?>" class="att-radio" data-student="<?=$s['id']?>" 
                                       <?=$status===$st?'checked':''?> style="display:none;">
                                <?=ucfirst($st)?>
                            </label>
                            <?php endforeach;?>
                        </div>
                    </td>
                    <td>
                        <input type="text" id="remark-<?=$s['id']?>" class="form-control" style="padding:6px 10px;font-size:12px;" 
                               placeholder="Optional remark" value="<?=htmlspecialchars($s['att_remarks']??'')?>">
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
    <div class="card-footer" style="display:flex;justify-content:flex-end;gap:10px;">
        <button onclick="saveAttendance()" class="btn btn-primary"><i class="fas fa-save"></i> Save All Attendance</button>
    </div>
</div>
<?php endif;?>

<?php elseif ($view === 'monthly'): ?>
<!-- Monthly Report -->
<?php if (!$selected_course): ?>
<div class="alert alert-info"><i class="fas fa-info-circle"></i> Please select a course to view the monthly attendance report.</div>
<?php elseif (empty($monthly_data)): ?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-calendar"></i></div><h4>No attendance data for this period.</h4></div></div>
<?php else: ?>
<div class="card" id="monthlyReport">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-calendar-alt"></i> Monthly Attendance Report - <?=date('F Y', strtotime($selected_date))?></div>
        <button onclick="printElement('monthlyReport')" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print</button>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>#</th><th>Student</th><th>Adm. No</th>
                    <th style="color:var(--success);">Present</th>
                    <th style="color:var(--danger);">Absent</th>
                    <th style="color:var(--warning);">Late</th>
                    <th>Total Days</th>
                    <th>Percentage</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($monthly_data as $i => $m):
                $pct = $m['total_days'] > 0 ? round($m['present']/$m['total_days']*100) : 0;
                ?>
                <tr>
                    <td><?=$i+1?></td>
                    <td style="font-weight:600;"><?=htmlspecialchars($m['name'])?></td>
                    <td><code style="font-size:11px;"><?=htmlspecialchars($m['admission_no']??'')?></code></td>
                    <td><span style="color:var(--success);font-weight:700;"><?=$m['present']?></span></td>
                    <td><span style="color:var(--danger);font-weight:700;"><?=$m['absent']?></span></td>
                    <td><span style="color:var(--warning);font-weight:700;"><?=$m['late']?></span></td>
                    <td><?=$m['total_days']?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress" style="width:80px;"><div class="progress-bar <?=$pct>=75?'success':($pct>=50?'warning':'danger')?>" style="width:<?=$pct?>%"></div></div>
                            <span style="font-weight:600;font-size:13px;"><?=$pct?>%</span>
                        </div>
                    </td>
                    <td>
                        <?php if($pct < 75):?>
                        <span class="badge badge-danger"><i class="fas fa-exclamation-triangle"></i> Low</span>
                        <?php else:?>
                        <span class="badge badge-success"><i class="fas fa-check"></i> Good</span>
                        <?php endif;?>
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php endif;?>
<?php endif;?>

<script>
function markAll(status) {
    document.querySelectorAll('.att-radio').forEach(r => {
        if (r.value === status) r.checked = true;
        r.closest('label').style.borderColor = status===r.value ? ({'present':'#10b981','absent':'#ef4444','late':'#f59e0b','leave':'#6366f1'}[r.value]) : '#e2e8f0';
        r.closest('label').style.background = '';
    });
    // Update all rows styling
    refreshAttStyles();
}

document.querySelectorAll('.att-radio').forEach(radio => {
    radio.addEventListener('change', function() {
        const sid = this.dataset.student;
        document.querySelectorAll(`[name="status_${sid}"]`).forEach(r => {
            const colors = {'present':'#10b981','absent':'#ef4444','late':'#f59e0b','leave':'#6366f1'};
            const isActive = r.value === this.value;
            r.closest('label').style.borderColor = isActive ? colors[r.value] : '#e2e8f0';
            r.closest('label').style.background = isActive ? colors[r.value]+'15' : 'white';
            r.closest('label').style.color = isActive ? colors[r.value] : '#64748b';
        });
    });
});

function refreshAttStyles() {
    document.querySelectorAll('.att-radio:checked').forEach(r => {
        const colors = {'present':'#10b981','absent':'#ef4444','late':'#f59e0b','leave':'#6366f1'};
        r.closest('label').style.borderColor = colors[r.value];
        r.closest('label').style.background = colors[r.value]+'15';
        r.closest('label').style.color = colors[r.value];
    });
}

async function saveAttendance() {
    const fd = new FormData();
    fd.append('action','mark');
    fd.append('date','<?=$selected_date?>');
    fd.append('course_id','<?=$selected_course?>');
    
    document.querySelectorAll('.att-radio:checked').forEach(r => {
        fd.append(`statuses[${r.dataset.student}]`, r.value);
    });
    
    document.querySelectorAll('[id^="remark-"]').forEach(input => {
        const sid = input.id.replace('remark-','');
        if(input.value) fd.append(`remarks[${sid}]`, input.value);
    });
    
    const btn = document.querySelector('[onclick="saveAttendance()"]');
    if(btn) { btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Saving...'; }
    
    try {
        const resp = await fetch('<?= BASE_URL ?>coaching_admin/attendance.php',{method:'POST',body:fd});
        const data = await resp.json();
        App.toast(data.message, data.success?'success':'error');
    } finally {
        if(btn) { btn.disabled=false; btn.innerHTML='<i class="fas fa-save"></i> Save All Attendance'; }
    }
}

refreshAttStyles();
</script>
<?php endPage();?>
