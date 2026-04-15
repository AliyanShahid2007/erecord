<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', BASE_URL . 'index.php');
$pdo = getPDO(); $cid = getCoachingId();
$uid = $_SESSION['user_id'];

// Get student record
$stmt = $pdo->prepare("SELECT s.*,c.name as course_name,c.fee as course_fee,co.name as coaching_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN coachings co ON co.id=s.coaching_id WHERE s.coaching_id=? AND s.email=?");
$stmt->execute([$cid,$_SESSION['email']??'']);
$student = $stmt->fetch();

if (!$student) {
    echo '<div style="padding:40px;text-align:center;"><h2>Student profile not found.</h2><p>Please contact your administrator.</p><a href="/logout.php">Logout</a></div>';
    exit;
}

$sid = $student['id'];

// Store in session for reuse
$_SESSION['student_id'] = $sid;

// This month attendance
$today = date('Y-m-d');
$month_start = date('Y-m-01');
$month_end = date('Y-m-t');

$att_stmt = $pdo->prepare("SELECT 
    SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) as absent,
    SUM(CASE WHEN status='late' THEN 1 ELSE 0 END) as late,
    COUNT(*) as total
    FROM attendance WHERE student_id=? AND coaching_id=? AND date BETWEEN ? AND ?");
$att_stmt->execute([$sid,$cid,$month_start,$month_end]);
$att = $att_stmt->fetch();
$att_pct = ($att['total']>0) ? round($att['present']/$att['total']*100) : 0;

// Fee Status
$fee_stmt = $pdo->prepare("SELECT SUM(amount) as total, SUM(paid_amount) as paid, SUM(CASE WHEN status='pending' OR status='overdue' THEN amount-discount-paid_amount ELSE 0 END) as balance, COUNT(CASE WHEN status IN('pending','overdue') THEN 1 END) as pending_count FROM fees WHERE student_id=? AND coaching_id=? AND year=?");
$fee_stmt->execute([$sid,$cid,date('Y')]);
$fee = $fee_stmt->fetch();

// Latest Exam Results
$results_stmt = $pdo->prepare("SELECT r.*,e.name as exam_name,e.exam_type,e.start_date FROM results r JOIN exams e ON e.id=r.exam_id WHERE r.student_id=? AND r.coaching_id=? ORDER BY e.start_date DESC LIMIT 5");
$results_stmt->execute([$sid,$cid]);
$results = $results_stmt->fetchAll();

// Pending Assignments
$assign_stmt = $pdo->prepare("SELECT a.id,a.title,a.due_date,COALESCE(a.max_marks,a.total_marks,100) as max_marks,c.name as course_name,
    (SELECT id FROM assignment_submissions WHERE assignment_id=a.id AND student_id=?) as submitted
    FROM assignments a LEFT JOIN courses c ON c.id=a.course_id
    WHERE a.coaching_id=? AND a.course_id=? AND a.status='active' AND (a.due_date>=? OR a.due_date IS NULL)
    ORDER BY a.due_date ASC LIMIT 5");
$assign_stmt->execute([$sid,$cid,$student['course_id']??0,$today]);
$assignments = $assign_stmt->fetchAll();

// Upcoming Timetable today
$today_day = date('l');
$tt_stmt = $pdo->prepare("SELECT t.*,sub.name as subject_name,te.name as teacher_name FROM timetable t LEFT JOIN subjects sub ON sub.id=t.subject_id LEFT JOIN teachers te ON te.id=t.teacher_id WHERE t.coaching_id=? AND t.course_id=? AND t.day_of_week=? ORDER BY t.start_time");
$tt_stmt->execute([$cid,$student['course_id']??0,$today_day]);
$today_classes = $tt_stmt->fetchAll();

// Recent Notifications
$notif_stmt = $pdo->prepare("SELECT * FROM notifications WHERE coaching_id=? ORDER BY created_at DESC LIMIT 5");
$notif_stmt->execute([$cid]);
$notifications = $notif_stmt->fetchAll();

// Overall performance chart
$perf_stmt = $pdo->prepare("SELECT e.name,r.percentage,e.start_date FROM results r JOIN exams e ON e.id=r.exam_id WHERE r.student_id=? AND r.coaching_id=? ORDER BY e.start_date ASC LIMIT 10");
$perf_stmt->execute([$sid,$cid]);
$perf_data = $perf_stmt->fetchAll();

startPage('My Dashboard','Welcome back, '.$student['name']);
?>

<div class="breadcrumb">
    <i class="fas fa-home"></i><span class="separator">/</span><span class="current">Dashboard</span>
</div>

<!-- Student Welcome Card -->
<div class="card animate" style="background:linear-gradient(135deg,#1e293b 0%,#334155 100%);color:white;margin-bottom:24px;">
    <div style="padding:24px;">
        <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
            <div style="width:70px;height:70px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;flex-shrink:0;border:3px solid rgba(255,255,255,0.2);">
                <?php if($student['photo']):?>
                <img src="/assets/uploads/<?=htmlspecialchars($student['photo'])?>" style="width:70px;height:70px;border-radius:50%;object-fit:cover;">
                <?php else:echo strtoupper(substr($student['name'],0,1));endif;?>
            </div>
            <div style="flex:1;">
                <div style="font-size:22px;font-weight:800;"><?=htmlspecialchars($student['name'])?></div>
                <div style="color:rgba(255,255,255,0.7);margin-top:4px;font-size:13.5px;">
                    <span>📚 <?=htmlspecialchars($student['course_name']??'N/A')?></span>
                    &nbsp;&bull;&nbsp;
                    <span>🆔 <?=htmlspecialchars($student['admission_no']??'N/A')?></span>
                    &nbsp;&bull;&nbsp;
                    <span>🏫 <?=htmlspecialchars($student['coaching_name']??'')?></span>
                </div>
            </div>
            <div style="display:flex;gap:12px;">
                <a href="<?= BASE_URL ?>/student/profile.php" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:white;border:1px solid rgba(255,255,255,0.3);"><i class="fas fa-user"></i> Profile</a>
                <a href="<?= BASE_URL ?>/student/idcard.php" class="btn btn-sm" style="background:var(--primary);color:white;"><i class="fas fa-id-card"></i> ID Card</a>
            </div>
        </div>
    </div>
</div>

<!-- Stats Grid -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:24px;">
    <div class="stat-card <?=$att_pct>=75?'success':($att_pct>=50?'warning':'danger')?> animate">
        <div class="stat-icon <?=$att_pct>=75?'success':($att_pct>=50?'warning':'danger')?>"><i class="fas fa-clipboard-check"></i></div>
        <div class="stat-value"><?=$att_pct?>%</div>
        <div class="stat-label">This Month Attendance</div>
        <div class="stat-change <?=$att_pct>=75?'up':'down'?>">
            <i class="fas fa-<?=$att_pct>=75?'check':'exclamation-triangle'?>"></i>
            <?=$att['present']?> present / <?=$att['total']?> days
        </div>
    </div>
    
    <div class="stat-card <?=$fee['balance']>0?'danger':'success'?> animate">
        <div class="stat-icon <?=$fee['balance']>0?'danger':'success'?>"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-value">PKR <?=number_format($fee['balance']??0)?></div>
        <div class="stat-label">Fee Balance Due</div>
        <div class="stat-change <?=$fee['balance']>0?'down':'up'?>">
            <i class="fas fa-<?=$fee['balance']>0?'exclamation-circle':'check-circle'?>"></i>
            <?=$fee['balance']>0?$fee['pending_count'].' pending':'All paid!'?>
        </div>
    </div>
    
    <?php
    $avg_result = !empty($results) ? round(array_sum(array_column($results,'percentage'))/count($results),1) : 0;
    ?>
    <div class="stat-card info animate">
        <div class="stat-icon info"><i class="fas fa-chart-bar"></i></div>
        <div class="stat-value"><?=$avg_result?>%</div>
        <div class="stat-label">Avg Exam Score</div>
        <div class="stat-change up"><i class="fas fa-graduation-cap"></i> <?=count($results)?> exams</div>
    </div>
    
    <div class="stat-card warning animate">
        <div class="stat-icon warning"><i class="fas fa-tasks"></i></div>
        <div class="stat-value"><?=count(array_filter($assignments,fn($a)=>!$a['submitted']))?></div>
        <div class="stat-label">Pending Assignments</div>
        <div class="stat-change <?=count(array_filter($assignments,fn($a)=>!$a['submitted']))>0?'down':'up'?>">
            <i class="fas fa-<?=count(array_filter($assignments,fn($a)=>!$a['submitted']))>0?'clock':'check'?>"></i>
            <?=count($assignments)?> total assigned
        </div>
    </div>
</div>

<!-- Attendance Warning -->
<?php if($att_pct<75&&$att['total']>0):?>
<div class="alert" style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 18px;margin-bottom:20px;display:flex;align-items:center;gap:12px;">
    <i class="fas fa-exclamation-triangle" style="color:#dc2626;font-size:18px;"></i>
    <div>
        <strong style="color:#991b1b;">⚠️ Low Attendance Warning!</strong>
        <div style="font-size:13px;color:#b91c1c;margin-top:2px;">Your attendance is <strong><?=$att_pct?>%</strong> this month. Minimum required is <strong>75%</strong>. Please attend classes regularly.</div>
    </div>
</div>
<?php endif;?>

<!-- Fee Alert -->
<?php if($fee['balance']>0):?>
<div class="alert" style="background:#fef3c7;border:1px solid #fcd34d;border-radius:12px;padding:14px 18px;margin-bottom:20px;display:flex;align-items:center;gap:12px;">
    <i class="fas fa-money-bill-wave" style="color:#d97706;font-size:18px;"></i>
    <div>
        <strong style="color:#92400e;">📢 Fee Due Reminder</strong>
        <div style="font-size:13px;color:#78350f;margin-top:2px;">You have <strong>PKR <?=number_format($fee['balance'])?></strong> in unpaid fees. Please clear your dues to avoid any issues.</div>
    </div>
    <a href="/student/fees.php" class="btn btn-sm" style="background:#d97706;color:white;margin-left:auto;flex-shrink:0;"><i class="fas fa-arrow-right"></i> View</a>
</div>
<?php endif;?>

<div style="display:grid;grid-template-columns:3fr 2fr;gap:20px;margin-bottom:20px;">
    <!-- Performance Chart -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-line"></i> My Performance</div>
            <a href="/student/results.php" class="btn btn-sm btn-outline-primary">All Results</a>
        </div>
        <?php if(!empty($perf_data)):?>
        <div class="card-body"><canvas id="perfChart" height="120"></canvas></div>
        <?php else:?>
        <div class="empty-state" style="padding:40px;"><div class="empty-state-icon"><i class="fas fa-chart-bar"></i></div><h4>No exam results yet</h4></div>
        <?php endif;?>
    </div>
    
    <!-- Today's Classes -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-calendar-day"></i> Today's Classes</div>
            <span style="font-size:12px;color:var(--text-secondary);"><?=$today_day?></span>
        </div>
        <div style="padding:8px 0;">
            <?php if(empty($today_classes)):?>
            <div class="empty-state" style="padding:30px;"><i class="fas fa-calendar-check" style="font-size:28px;color:#cbd5e1;margin-bottom:8px;display:block;"></i><div style="font-size:13px;color:var(--text-secondary);">No classes today</div></div>
            <?php else: foreach($today_classes as $cls):?>
            <div style="padding:10px 18px;border-bottom:1px solid #f1f5f9;display:flex;gap:12px;align-items:center;">
                <div style="text-align:center;min-width:52px;background:var(--primary-light);border-radius:8px;padding:6px 4px;">
                    <div style="font-size:12px;font-weight:700;color:var(--primary);"><?=date('h:i',strtotime($cls['start_time']))?></div>
                    <div style="font-size:10px;color:var(--text-secondary);"><?=date('A',strtotime($cls['start_time']))?></div>
                </div>
                <div>
                    <div style="font-weight:600;font-size:13.5px;"><?=htmlspecialchars($cls['subject_name']??'Class')?></div>
                    <?php if($cls['teacher_name']):?><div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($cls['teacher_name'])?></div><?php endif;?>
                    <?php if($cls['room']):?><div style="font-size:11px;color:var(--text-secondary);"><i class="fas fa-door-open"></i> <?=htmlspecialchars($cls['room'])?></div><?php endif;?>
                </div>
                <div style="margin-left:auto;font-size:11px;color:var(--text-secondary);"><?=date('h:i A',strtotime($cls['end_time']))?></div>
            </div>
            <?php endforeach; endif;?>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
    <!-- Latest Results -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-bar"></i> Latest Results</div>
            <a href="/student/results.php" class="btn btn-sm btn-outline-primary">All</a>
        </div>
        <div style="padding:8px 0;">
            <?php if(empty($results)):?>
            <div class="empty-state" style="padding:30px;"><div style="font-size:13px;color:var(--text-secondary);">No results yet</div></div>
            <?php else: foreach($results as $r):?>
            <div style="padding:10px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:12px;">
                <div style="width:40px;height:40px;border-radius:10px;background:<?=$r['status']==='pass'?'var(--success)':'var(--danger)'?>;color:white;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;flex-shrink:0;"><?=$r['grade']?></div>
                <div style="flex:1;">
                    <div style="font-weight:600;font-size:13.5px;"><?=htmlspecialchars($r['exam_name'])?></div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?=$r['start_date']?date('d M Y',strtotime($r['start_date'])):'Recent'?></div>
                </div>
                <div style="text-align:right;">
                    <div style="font-weight:700;font-size:14px;color:<?=$r['status']==='pass'?'var(--success)':'var(--danger)'?>"><?=$r['percentage']?>%</div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?=$r['obtained_marks']?>/<?=$r['total_marks']?></div>
                </div>
            </div>
            <?php endforeach; endif;?>
        </div>
    </div>
    
    <!-- Pending Assignments -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-tasks"></i> Assignments</div>
            <a href="/student/assignments.php" class="btn btn-sm btn-outline-primary">All</a>
        </div>
        <div style="padding:8px 0;">
            <?php if(empty($assignments)):?>
            <div class="empty-state" style="padding:30px;"><div style="font-size:13px;color:var(--text-secondary);">No active assignments</div></div>
            <?php else: foreach($assignments as $a):
            $due=$a['due_date']?strtotime($a['due_date']):null;
            $overdue=$due&&$due<time();
            $daysLeft=$due?ceil(($due-time())/86400):null;
            ?>
            <div style="padding:10px 18px;border-bottom:1px solid #f1f5f9;display:flex;align-items:center;gap:10px;">
                <div style="width:8px;height:8px;border-radius:50%;background:<?=$a['submitted']?'var(--success)':($overdue?'var(--danger)':'var(--warning)')?>;flex-shrink:0;"></div>
                <div style="flex:1;">
                    <div style="font-weight:600;font-size:13.5px;"><?=htmlspecialchars($a['title'])?></div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($a['course_name']??'')?></div>
                </div>
                <div style="text-align:right;">
                    <?php if($a['submitted']):?>
                    <span class="badge badge-success" style="font-size:10px;">Submitted</span>
                    <?php elseif($overdue):?>
                    <span class="badge badge-danger" style="font-size:10px;">Overdue</span>
                    <?php elseif($daysLeft!==null&&$daysLeft<=3):?>
                    <span class="badge badge-warning" style="font-size:10px;"><?=$daysLeft===0?'Due Today':'Due '.$daysLeft.'d'?></span>
                    <?php elseif($a['due_date']):?>
                    <span style="font-size:11px;color:var(--text-secondary);"><?=date('d M',strtotime($a['due_date']))?></span>
                    <?php endif;?>
                </div>
            </div>
            <?php endforeach; endif;?>
        </div>
    </div>
</div>

<!-- Notifications -->
<?php if(!empty($notifications)):?>
<div class="card animate">
    <div class="card-header"><div class="card-title"><i class="fas fa-bell"></i> Notifications</div></div>
    <?php foreach($notifications as $n):?>
    <div style="padding:12px 20px;border-bottom:1px solid #f1f5f9;display:flex;gap:12px;">
        <div style="width:36px;height:36px;border-radius:9px;background:var(--primary-light);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas fa-bell" style="color:var(--primary);font-size:13px;"></i>
        </div>
        <div>
            <div style="font-weight:600;font-size:13.5px;"><?=htmlspecialchars($n['title'])?></div>
            <div style="font-size:12.5px;color:var(--text-secondary);margin-top:2px;"><?=htmlspecialchars($n['message'])?></div>
            <div style="font-size:11px;color:var(--text-secondary);margin-top:4px;"><?=timeAgo($n['created_at'])?></div>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

<script>
<?php if(!empty($perf_data)):?>
const perfLabels = <?=json_encode(array_column($perf_data,'name'))?>;
const perfData = <?=json_encode(array_map(fn($r)=>$r['percentage'],$perf_data))?>;

new Chart(document.getElementById('perfChart'),{
    type:'line',
    data:{
        labels:perfLabels,
        datasets:[{
            label:'My Score %',
            data:perfData,
            borderColor:'#6366f1',
            backgroundColor:'rgba(99,102,241,0.1)',
            borderWidth:2.5,
            fill:true,
            tension:0.4,
            pointRadius:5,
            pointBackgroundColor:'#6366f1'
        }]
    },
    options:{
        responsive:true,
        plugins:{legend:{display:false}},
        scales:{y:{beginAtZero:true,max:100,ticks:{callback:v=>v+'%'}}}
    }
});
<?php endif;?>
</script>

<?php endPage();?>
