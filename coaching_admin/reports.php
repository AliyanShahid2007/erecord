<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$month=(int)($_GET['month']??date('m'));
$year=(int)($_GET['year']??date('Y'));
$course_filter=(int)($_GET['course']??0);

// ---- Attendance Overview ----
$att_where="WHERE a.coaching_id=? AND MONTH(a.date)=? AND YEAR(a.date)=?";
$att_params=[$cid,$month,$year];
if ($course_filter) { $att_where.=" AND s.course_id=?"; $att_params[]=$course_filter; }

$stmt=$pdo->prepare("SELECT 
    COUNT(*) as total_records,
    SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END) as present,
    SUM(CASE WHEN a.status='absent' THEN 1 ELSE 0 END) as absent,
    SUM(CASE WHEN a.status='late' THEN 1 ELSE 0 END) as late
    FROM attendance a JOIN students s ON s.id=a.student_id $att_where");
$stmt->execute($att_params); $att_overview=$stmt->fetch();

// ---- Fee Report ----
$fee_stmt=$pdo->prepare("SELECT 
    SUM(amount) as total_billed, SUM(paid_amount) as total_paid,
    SUM(CASE WHEN status='paid' THEN 1 ELSE 0 END) as paid_count,
    SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status='overdue' THEN 1 ELSE 0 END) as overdue_count,
    SUM(CASE WHEN status='partial' THEN 1 ELSE 0 END) as partial_count
    FROM fees WHERE coaching_id=? AND year=?".($month?" AND month=?":''));
$fee_params=[$cid,$year]; if($month) $fee_params[]=date('F',$month>0?mktime(0,0,0,$month,1):time());
$fee_stmt->execute($fee_params); $fee_overview=$fee_stmt->fetch();

// ---- Exam Performance ----
$exam_stmt=$pdo->prepare("SELECT e.name, e.exam_type,
    COUNT(r.id) as students,
    AVG(r.percentage) as avg_pct,
    MAX(r.percentage) as max_pct,
    MIN(r.percentage) as min_pct,
    SUM(CASE WHEN r.status='pass' THEN 1 ELSE 0 END) as pass_count
    FROM exams e LEFT JOIN results r ON r.exam_id=e.id AND r.coaching_id=e.coaching_id
    WHERE e.coaching_id=? AND YEAR(e.created_at)=?
    GROUP BY e.id ORDER BY e.created_at DESC LIMIT 10");
$exam_stmt->execute([$cid,$year]); $exam_perf=$exam_stmt->fetchAll();

// ---- Low Attendance Students (<75%) ----
$low_att_stmt=$pdo->prepare("SELECT s.name, s.admission_no, c.name as course_name,
    SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END) as present,
    COUNT(a.id) as total,
    ROUND(SUM(CASE WHEN a.status='present' THEN 1 ELSE 0 END)/NULLIF(COUNT(a.id),0)*100,1) as pct
    FROM students s 
    LEFT JOIN attendance a ON a.student_id=s.id AND a.coaching_id=s.coaching_id AND MONTH(a.date)=? AND YEAR(a.date)=?
    LEFT JOIN courses c ON c.id=s.course_id
    WHERE s.coaching_id=? AND s.status='active'
    GROUP BY s.id
    HAVING total>0 AND pct<75 ORDER BY pct ASC LIMIT 15");
$low_att_stmt->execute([$month,$year,$cid]); $low_att=$low_att_stmt->fetchAll();

// ---- Top Performers ----
$top_stmt=$pdo->prepare("SELECT s.name,s.admission_no,c.name as course_name,
    AVG(r.percentage) as avg_pct, COUNT(r.id) as exams
    FROM results r JOIN students s ON s.id=r.student_id LEFT JOIN courses c ON c.id=s.course_id
    WHERE r.coaching_id=? AND YEAR(r.created_at)=?
    GROUP BY r.student_id ORDER BY avg_pct DESC LIMIT 10");
$top_stmt->execute([$cid,$year]); $top_students=$top_stmt->fetchAll();

// ---- Fee Defaulters ----
$defaulters=$pdo->prepare("SELECT s.name,s.admission_no,s.phone,c.name as course_name,
    COUNT(f.id) as unpaid_count,SUM(f.amount-f.discount-f.paid_amount) as balance
    FROM fees f JOIN students s ON s.id=f.student_id LEFT JOIN courses c ON c.id=s.course_id
    WHERE f.coaching_id=? AND f.status IN('pending','overdue','partial')
    GROUP BY f.student_id HAVING balance>0 ORDER BY balance DESC LIMIT 15");
$defaulters->execute([$cid]); $defaulters=$defaulters->fetchAll();

// ---- Monthly trends ----
$monthly_fee=$pdo->prepare("SELECT DATE_FORMAT(created_at,'%b') as month,MONTH(created_at) as m,SUM(amount) as billed,SUM(paid_amount) as collected FROM fees WHERE coaching_id=? AND year=? GROUP BY MONTH(created_at) ORDER BY MONTH(created_at)");
$monthly_fee->execute([$cid,$year]); $monthly_fee=$monthly_fee->fetchAll();

$monthly_att=$pdo->prepare("SELECT DATE_FORMAT(date,'%b') as month,MONTH(date) as m,COUNT(*) as total,SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present FROM attendance WHERE coaching_id=? AND YEAR(date)=? GROUP BY MONTH(date) ORDER BY MONTH(date)");
$monthly_att->execute([$cid,$year]); $monthly_att=$monthly_att->fetchAll();

$courses=$pdo->prepare("SELECT id,name FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses=$courses->fetchAll();

startPage('Reports & Analytics','Comprehensive performance analytics');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-chart-line" style="color:var(--primary);margin-right:8px;"></i>Reports & Analytics</h2>
        <p><?=date('F Y',mktime(0,0,0,$month,1,$year))?> Report</p>
    </div>
    <button onclick="window.print()" class="btn btn-secondary"><i class="fas fa-print"></i> Print Report</button>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div>
                <label class="form-label">Month</label>
                <select name="month" class="form-control">
                    <?php for($m=1;$m<=12;$m++):?>
                    <option value="<?=$m?>" <?=$month==$m?'selected':''?>><?=date('F',mktime(0,0,0,$m,1))?></option>
                    <?php endfor;?>
                </select>
            </div>
            <div>
                <label class="form-label">Year</label>
                <select name="year" class="form-control">
                    <?php for($y=date('Y');$y>=date('Y')-3;$y--):?>
                    <option value="<?=$y?>" <?=$year==$y?'selected':''?>><?=$y?></option>
                    <?php endfor;?>
                </select>
            </div>
            <div>
                <label class="form-label">Course</label>
                <select name="course" class="form-control">
                    <option value="">All Courses</option>
                    <?php foreach($courses as $c):?>
                    <option value="<?=$c['id']?>" <?=$course_filter==$c['id']?'selected':''?>><?=htmlspecialchars($c['name'])?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Generate Report</button>
        </form>
    </div>
</div>

<!-- Summary Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:24px;">
    <?php
    $att_rate=$att_overview['total_records']>0?round($att_overview['present']/$att_overview['total_records']*100):0;
    $fee_rate=$fee_overview['total_billed']>0?round($fee_overview['total_paid']/$fee_overview['total_billed']*100):0;
    ?>
    <div class="stat-card success"><div class="stat-icon success"><i class="fas fa-clipboard-check"></i></div><div class="stat-value"><?=$att_rate?>%</div><div class="stat-label">Attendance Rate</div><div class="stat-change up"><?=$att_overview['present']?> present / <?=$att_overview['total_records']?> total</div></div>
    <div class="stat-card primary"><div class="stat-icon primary"><i class="fas fa-money-bill"></i></div><div class="stat-value"><?=$fee_rate?>%</div><div class="stat-label">Fee Collection Rate</div><div class="stat-change <?=$fee_rate>=80?'up':'down'?>">PKR <?=number_format($fee_overview['total_paid']??0)?> collected</div></div>
    <div class="stat-card warning"><div class="stat-icon warning"><i class="fas fa-exclamation-triangle"></i></div><div class="stat-value"><?=count($low_att)?></div><div class="stat-label">Low Attendance Students</div><div class="stat-change down">Below 75% threshold</div></div>
    <div class="stat-card danger"><div class="stat-icon danger"><i class="fas fa-clock"></i></div><div class="stat-value"><?=($fee_overview['pending_count']??0)+($fee_overview['overdue_count']??0)?></div><div class="stat-label">Fee Defaulters</div><div class="stat-change down">Pending + Overdue</div></div>
</div>

<!-- Charts Row -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-area"></i> Monthly Attendance (<?=$year?>)</div></div>
        <div class="card-body"><canvas id="attChart" height="120"></canvas></div>
    </div>
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Fee Collection (<?=$year?>)</div></div>
        <div class="card-body"><canvas id="feeChart" height="120"></canvas></div>
    </div>
</div>

<!-- Attendance Summary and Fee Summary -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-clipboard-list"></i> Attendance Summary - <?=date('F',mktime(0,0,0,$month,1))?></div></div>
        <div style="padding:16px 20px;">
            <?php foreach(['present'=>'success','absent'=>'danger','late'=>'warning'] as $type=>$color):
            $count=$att_overview[$type]??0;
            $total=$att_overview['total_records']??1;
            $pct=$total>0?round($count/$total*100):0;
            ?>
            <div style="margin-bottom:14px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:5px;">
                    <span style="font-size:13px;font-weight:600;color:var(--<?=$color?>);"><?=ucfirst($type)?></span>
                    <span style="font-size:13px;font-weight:700;"><?=$count?> <span style="color:var(--text-secondary);font-weight:400;">(<?=$pct?>%)</span></span>
                </div>
                <div class="progress"><div class="progress-bar <?=$color?>" style="width:<?=$pct?>%"></div></div>
            </div>
            <?php endforeach;?>
        </div>
    </div>
    
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-money-bill-wave"></i> Fee Summary - <?=$year?></div></div>
        <div style="padding:16px 20px;">
            <?php
            $total_b=$fee_overview['total_billed']??0;
            $total_p=$fee_overview['total_paid']??0;
            $pending=$total_b-$total_p;
            ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                <div style="background:var(--primary-light);border-radius:10px;padding:14px;text-align:center;">
                    <div style="font-size:18px;font-weight:800;color:var(--primary);">PKR <?=number_format($total_b)?></div>
                    <div style="font-size:11px;color:var(--text-secondary);">Total Billed</div>
                </div>
                <div style="background:#d1fae5;border-radius:10px;padding:14px;text-align:center;">
                    <div style="font-size:18px;font-weight:800;color:var(--success);">PKR <?=number_format($total_p)?></div>
                    <div style="font-size:11px;color:var(--text-secondary);">Collected</div>
                </div>
            </div>
            <div style="margin-bottom:8px;">
                <div style="display:flex;justify-content:space-between;margin-bottom:4px;font-size:12px;">
                    <span>Collection Progress</span>
                    <span style="font-weight:700;"><?=$fee_rate?>%</span>
                </div>
                <div class="progress"><div class="progress-bar <?=$fee_rate>=80?'success':($fee_rate>=50?'warning':'danger')?>" style="width:<?=$fee_rate?>%"></div></div>
            </div>
            <div style="font-size:13px;color:var(--danger);font-weight:600;">⚠️ Pending: PKR <?=number_format($pending)?></div>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-top:12px;text-align:center;">
                <?php foreach(['paid'=>'success','pending'=>'warning','partial'=>'info','overdue'=>'danger'] as $s=>$c):?>
                <div style="background:var(--<?=$c?>-light,#f8fafc);border-radius:8px;padding:8px 4px;">
                    <div style="font-size:16px;font-weight:700;color:var(--<?=$c?>);"><?=$fee_overview[$s.'_count']??0?></div>
                    <div style="font-size:10px;color:var(--text-secondary);"><?=ucfirst($s)?></div>
                </div>
                <?php endforeach;?>
            </div>
        </div>
    </div>
</div>

<!-- Exam Performance -->
<?php if(!empty($exam_perf)):?>
<div class="card animate" style="margin-bottom:20px;">
    <div class="card-header"><div class="card-title"><i class="fas fa-file-alt"></i> Exam Performance (<?=$year?>)</div></div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>Exam</th><th>Type</th><th>Students</th><th>Avg %</th><th>Highest</th><th>Lowest</th><th>Pass Rate</th></tr></thead>
            <tbody>
                <?php foreach($exam_perf as $e):
                $pass_r=$e['students']>0?round($e['pass_count']/$e['students']*100):0;
                ?>
                <tr>
                    <td style="font-weight:600;"><?=htmlspecialchars($e['name'])?></td>
                    <td><span class="badge badge-info"><?=ucwords(str_replace('_',' ',$e['exam_type']))?></span></td>
                    <td><?=$e['students']?></td>
                    <td style="font-weight:700;color:var(--primary);"><?=$e['avg_pct']?round($e['avg_pct'],1).'%':'N/A'?></td>
                    <td style="color:var(--success);font-weight:600;"><?=$e['max_pct']?round($e['max_pct'],1).'%':'—'?></td>
                    <td style="color:var(--danger);"><?=$e['min_pct']?round($e['min_pct'],1).'%':'—'?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress" style="width:60px;"><div class="progress-bar <?=$pass_r>=70?'success':'danger'?>" style="width:<?=$pass_r?>%"></div></div>
                            <span style="font-weight:700;"><?=$pass_r?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php endif;?>

<!-- Two column: Top performers & Low attendance -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
    <!-- Top Performers -->
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-trophy"></i> Top Performers (<?=$year?>)</div></div>
        <div style="padding:8px 0;">
            <?php if(empty($top_students)):?>
            <div class="empty-state" style="padding:30px;"><div style="font-size:13px;color:var(--text-secondary);">No exam data</div></div>
            <?php else: foreach($top_students as $i=>$s):
            $medals=['🥇','🥈','🥉'];
            ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px 18px;border-bottom:1px solid #f1f5f9;">
                <span style="font-size:20px;"><?=$medals[$i]??'#'.($i+1)?></span>
                <div style="flex:1;">
                    <div style="font-size:13.5px;font-weight:600;"><?=htmlspecialchars($s['name'])?></div>
                    <div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($s['course_name']??'')?> &bull; <?=$s['exams']?> exams</div>
                </div>
                <div style="font-size:16px;font-weight:800;color:var(--success);"><?=round($s['avg_pct'],1)?>%</div>
            </div>
            <?php endforeach; endif;?>
        </div>
    </div>
    
    <!-- Low Attendance -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-exclamation-triangle" style="color:var(--danger);"></i> Low Attendance Students</div>
        </div>
        <?php if(empty($low_att)):?>
        <div class="empty-state" style="padding:30px;"><div class="empty-state-icon"><i class="fas fa-check-circle" style="color:var(--success);"></i></div><h4 style="color:var(--success);">All students above 75%!</h4></div>
        <?php else:?>
        <div class="table-responsive">
            <table class="custom-table">
                <thead><tr><th>Student</th><th>Course</th><th>%</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach($low_att as $s):?>
                    <tr>
                        <td><div style="font-weight:600;font-size:13px;"><?=htmlspecialchars($s['name'])?></div><div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($s['admission_no']??'')?></div></td>
                        <td style="font-size:12.5px;"><?=htmlspecialchars($s['course_name']??'N/A')?></td>
                        <td style="font-weight:700;color:<?=$s['pct']<50?'var(--danger)':'var(--warning)'?>;"><?=$s['pct']?>%</td>
                        <td><span class="badge badge-danger"><i class="fas fa-exclamation"></i> Low</span></td>
                    </tr>
                    <?php endforeach;?>
                </tbody>
            </table>
        </div>
        <?php endif;?>
    </div>
</div>

<!-- Fee Defaulters -->
<?php if(!empty($defaulters)):?>
<div class="card animate" style="margin-bottom:20px;">
    <div class="card-header"><div class="card-title"><i class="fas fa-exclamation-circle" style="color:var(--danger);"></i> Fee Defaulters</div><a href="/coaching_admin/fees.php?status=pending" class="btn btn-sm btn-outline-danger">View All</a></div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>#</th><th>Student</th><th>Course</th><th>Phone</th><th>Unpaid Entries</th><th>Total Balance</th></tr></thead>
            <tbody>
                <?php foreach($defaulters as $i=>$d):?>
                <tr>
                    <td><?=$i+1?></td>
                    <td><div style="font-weight:600;"><?=htmlspecialchars($d['name'])?></div><div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($d['admission_no']??'')?></div></td>
                    <td><?=htmlspecialchars($d['course_name']??'N/A')?></td>
                    <td style="font-size:12.5px;"><?=htmlspecialchars($d['phone']??'N/A')?></td>
                    <td style="text-align:center;"><span class="badge badge-danger"><?=$d['unpaid_count']?></span></td>
                    <td style="font-weight:700;color:var(--danger);">PKR <?=number_format($d['balance'])?></td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php endif;?>

<script>
const attData = <?=json_encode($monthly_att)?>;
const feeData = <?=json_encode($monthly_fee)?>;

if (typeof Chart !== 'undefined') {
    new Chart(document.getElementById('attChart'),{
        type:'line',
        data:{
            labels:attData.map(d=>d.month),
            datasets:[{label:'Attendance %',data:attData.map(d=>d.total>0?Math.round(d.present/d.total*100):0),borderColor:'#10b981',backgroundColor:'rgba(16,185,129,0.1)',borderWidth:2.5,fill:true,tension:0.4}]
        },
        options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,max:100,ticks:{callback:v=>v+'%'}}}}
    });
} else {
    document.getElementById('attChart').parentNode.innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-secondary);">Charts unavailable</div>';
}

if (typeof Chart !== 'undefined') {
    new Chart(document.getElementById('feeChart'),{
        type:'bar',
        data:{
            labels:feeData.map(d=>d.month),
            datasets:[
                {label:'Billed',data:feeData.map(d=>d.billed),backgroundColor:'rgba(99,102,241,0.3)',borderRadius:4},
                {label:'Collected',data:feeData.map(d=>d.collected),backgroundColor:'rgba(16,185,129,0.8)',borderRadius:4}
            ]
        },
        options:{responsive:true,plugins:{legend:{position:'top'}},scales:{y:{beginAtZero:true}}}
    });
} else {
    document.getElementById('feeChart').parentNode.innerHTML = '<div style="padding:20px;text-align:center;color:var(--text-secondary);">Charts unavailable</div>';
}
</script>

<style>
@media print {
    .sidebar, .topbar, .breadcrumb, form, .page-header .btn { display:none!important; }
    .main-wrapper { margin-left:0!important; }
    .card { break-inside:avoid; }
}
</style>
<?php endPage();?>
