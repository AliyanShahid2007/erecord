<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$msg=''; $error='';
$action=$_GET['action']??'list';

// Get all exams with result counts
$exams_stmt=$pdo->prepare("SELECT e.*, c.name as course_name, 
    (SELECT COUNT(*) FROM results r WHERE r.exam_id=e.id AND r.coaching_id=e.coaching_id) as result_count,
    (SELECT COUNT(*) FROM results r WHERE r.exam_id=e.id AND r.status='pass') as pass_count,
    (SELECT AVG(r.percentage) FROM results r WHERE r.exam_id=e.id AND r.coaching_id=e.coaching_id) as avg_pct
    FROM exams e LEFT JOIN courses c ON c.id=e.course_id 
    WHERE e.coaching_id=? ORDER BY e.created_at DESC");
$exams_stmt->execute([$cid]); $exams=$exams_stmt->fetchAll();

// Specific exam result view
$selected_exam=null; $result_data=[];
if (($action==='view'||$action==='print') && isset($_GET['exam_id'])) {
    $eid=(int)$_GET['exam_id'];
    $stmt=$pdo->prepare("SELECT e.*,c.name as course_name FROM exams e LEFT JOIN courses c ON c.id=e.course_id WHERE e.id=? AND e.coaching_id=?");
    $stmt->execute([$eid,$cid]); $selected_exam=$stmt->fetch();
    if ($selected_exam) {
        $stmt2=$pdo->prepare("SELECT s.name,s.admission_no,s.photo,c.name as course_name,r.obtained_marks,r.total_marks,r.percentage,r.grade,r.status,r.created_at FROM results r JOIN students s ON s.id=r.student_id LEFT JOIN courses c ON c.id=s.course_id WHERE r.exam_id=? AND r.coaching_id=? ORDER BY r.percentage DESC");
        $stmt2->execute([$eid,$cid]); $result_data=$stmt2->fetchAll();
    }
}

// Student individual results
$student_results=[]; $selected_student=null;
if ($action==='student' && isset($_GET['student_id'])) {
    $sid=(int)$_GET['student_id'];
    $sstmt=$pdo->prepare("SELECT s.*,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.id=? AND s.coaching_id=?");
    $sstmt->execute([$sid,$cid]); $selected_student=$sstmt->fetch();
    if ($selected_student) {
        $rsstmt=$pdo->prepare("SELECT r.*,e.name as exam_name,e.exam_type,e.start_date FROM results r JOIN exams e ON e.id=r.exam_id WHERE r.student_id=? AND r.coaching_id=? ORDER BY e.start_date DESC");
        $rsstmt->execute([$sid,$cid]); $student_results=$rsstmt->fetchAll();
    }
}

if ($action==='print' && $selected_exam) {
    // Print mode
    ?><!DOCTYPE html><html><head><meta charset="UTF-8"><title>Result Sheet - <?=htmlspecialchars($selected_exam['name'])?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body{font-family:'Arial',sans-serif;margin:0;padding:20px;color:#000;}
        .header{text-align:center;border-bottom:3px double #333;padding-bottom:16px;margin-bottom:20px;}
        .header h1{font-size:22px;margin:0;}.header h2{font-size:16px;margin:4px 0;color:#444;}
        .meta{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:16px;padding:10px;background:#f5f5f5;border-radius:4px;}
        .meta div{text-align:center;}.meta .val{font-size:20px;font-weight:700;}.meta .lbl{font-size:11px;color:#666;}
        table{width:100%;border-collapse:collapse;margin-top:10px;}
        th{background:#1e293b;color:white;padding:8px 10px;text-align:left;font-size:12px;}
        td{padding:7px 10px;border-bottom:1px solid #e5e7eb;font-size:12px;}
        tr:nth-child(even){background:#f9fafb;}
        .badge{display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:600;}
        .pass{background:#d1fae5;color:#065f46;}.fail{background:#fee2e2;color:#991b1b;}
        .rank-1{background:#fef3c7;}.rank-2{background:#f1f5f9;}.rank-3{background:#fdf2e9;}
        .footer{margin-top:30px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;}
        .sig-line{border-top:1px solid #999;margin-top:40px;padding-top:6px;text-align:center;font-size:12px;}
        @media print{.no-print{display:none!important;} body{padding:10px;}}
    </style></head><body>
    <div class="no-print" style="margin-bottom:20px;">
        <button onclick="window.print()" style="padding:8px 20px;background:#1e293b;color:white;border:none;border-radius:6px;cursor:pointer;font-size:14px;">
            <i class="fas fa-print"></i> Print Result Sheet
        </button>
        <button onclick="window.close()" style="padding:8px 20px;background:#64748b;color:white;border:none;border-radius:6px;cursor:pointer;margin-left:10px;">Close</button>
    </div>
    <div class="header">
        <h1><?=htmlspecialchars($_SESSION['coaching_name']??'E Record System')?></h1>
        <h2>RESULT SHEET</h2>
        <div style="font-size:14px;"><?=htmlspecialchars($selected_exam['name'])?> &nbsp;|&nbsp; Course: <?=htmlspecialchars($selected_exam['course_name']??'All Courses')?></div>
        <div style="font-size:12px;color:#555;margin-top:4px;">
            Date: <?=$selected_exam['start_date']?date('d M Y',strtotime($selected_exam['start_date'])):'N/A'?> &nbsp;|&nbsp; 
            Total Marks: <?=$selected_exam['total_marks']?> &nbsp;|&nbsp; Pass Marks: <?=$selected_exam['pass_marks']?>
        </div>
    </div>
    <?php if(!empty($result_data)):
    $pass_c=count(array_filter($result_data,fn($r)=>$r['status']==='pass'));
    $avg=count($result_data)>0?round(array_sum(array_column($result_data,'percentage'))/count($result_data),1):0;
    ?>
    <div class="meta">
        <div><div class="val"><?=count($result_data)?></div><div class="lbl">Total Students</div></div>
        <div><div class="val" style="color:#065f46;"><?=$pass_c?></div><div class="lbl">Passed</div></div>
        <div><div class="val" style="color:#991b1b;"><?=count($result_data)-$pass_c?></div><div class="lbl">Failed</div></div>
        <div><div class="val" style="color:#1d4ed8;"><?=$avg?>%</div><div class="lbl">Class Average</div></div>
    </div>
    <table>
        <thead><tr><th>Rank</th><th>Student Name</th><th>Adm. No.</th><th>Obtained</th><th>Total</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($result_data as $i=>$r):?>
        <tr class="<?=$i===0?'rank-1':($i===1?'rank-2':($i===2?'rank-3':''))?>">
            <td style="font-weight:700;text-align:center;"><?=$i+1?></td>
            <td style="font-weight:600;"><?=htmlspecialchars($r['name'])?></td>
            <td><code style="font-size:11px;"><?=htmlspecialchars($r['admission_no']??'')?></code></td>
            <td style="font-weight:700;text-align:center;"><?=$r['obtained_marks']?></td>
            <td style="text-align:center;"><?=$r['total_marks']?></td>
            <td style="text-align:center;font-weight:700;"><?=$r['percentage']?>%</td>
            <td style="text-align:center;font-size:16px;font-weight:800;"><?=$r['grade']?></td>
            <td><span class="badge <?=$r['status']==='pass'?'pass':'fail'?>"><?=ucfirst($r['status'])?></span></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <?php endif;?>
    <div class="footer">
        <div><div class="sig-line">Prepared By</div></div>
        <div><div class="sig-line">Checked By</div></div>
        <div><div class="sig-line">Principal / Director</div></div>
    </div>
    <p style="text-align:center;font-size:10px;color:#999;margin-top:30px;">Printed on <?=date('d M Y, h:i A')?> &mdash; E Record System</p>
    </body></html>
    <?php exit; }

startPage('Results Management','View and analyze exam results');
?>

<?php if ($action==='view' && $selected_exam): ?>
<div class="breadcrumb">
    <a href="/coaching_admin/results.php"><i class="fas fa-chart-bar"></i> Results</a>
    <span class="separator">/</span><span class="current"><?=htmlspecialchars($selected_exam['name'])?></span>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-body" style="padding:16px 20px;">
        <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div style="display:flex;gap:24px;flex-wrap:wrap;">
                <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Exam</span><div style="font-weight:700;font-size:15px;"><?=htmlspecialchars($selected_exam['name'])?></div></div>
                <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Course</span><div><?=htmlspecialchars($selected_exam['course_name']??'All Courses')?></div></div>
                <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Type</span><div><span class="badge badge-primary"><?=ucwords(str_replace('_',' ',$selected_exam['exam_type']))?></span></div></div>
                <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Total Marks</span><div style="font-weight:700;color:var(--primary);"><?=$selected_exam['total_marks']?></div></div>
                <div><span style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;">Pass Marks</span><div style="font-weight:700;color:var(--success);"><?=$selected_exam['pass_marks']?></div></div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <a href="?action=print&exam_id=<?=$selected_exam['id']?>" target="_blank" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print Sheet</a>
                <a href="/coaching_admin/exams.php?action=results&exam_id=<?=$selected_exam['id']?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Edit Results</a>
            </div>
        </div>
    </div>
</div>

<?php if(!empty($result_data)):
$pass_c=count(array_filter($result_data,fn($r)=>$r['status']==='pass'));
$fail_c=count($result_data)-$pass_c;
$avg=count($result_data)>0?round(array_sum(array_column($result_data,'percentage'))/count($result_data),1):0;
$highest=max(array_column($result_data,'percentage'));
?>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:20px;">
    <div class="stat-card primary"><div class="stat-icon primary"><i class="fas fa-users"></i></div><div class="stat-value"><?=count($result_data)?></div><div class="stat-label">Total Students</div></div>
    <div class="stat-card success"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-value"><?=$pass_c?></div><div class="stat-label">Passed</div></div>
    <div class="stat-card danger"><div class="stat-icon danger"><i class="fas fa-times-circle"></i></div><div class="stat-value"><?=$fail_c?></div><div class="stat-label">Failed</div></div>
    <div class="stat-card info"><div class="stat-icon info"><i class="fas fa-percent"></i></div><div class="stat-value"><?=$avg?>%</div><div class="stat-label">Class Average</div></div>
    <div class="stat-card warning"><div class="stat-icon warning"><i class="fas fa-star"></i></div><div class="stat-value"><?=$highest?>%</div><div class="stat-label">Highest Score</div></div>
</div>

<!-- Grade Distribution Chart -->
<?php
$grades=['A+'=>0,'A'=>0,'B'=>0,'C'=>0,'D'=>0,'F'=>0];
foreach($result_data as $r) { if(isset($grades[$r['grade']])) $grades[$r['grade']]++; }
?>
<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-bottom:20px;">
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-bar"></i> Score Distribution</div></div>
        <div class="card-body"><canvas id="scoreChart" height="120"></canvas></div>
    </div>
    <div class="card animate">
        <div class="card-header"><div class="card-title"><i class="fas fa-chart-pie"></i> Grade Distribution</div></div>
        <div class="card-body"><canvas id="gradeChart"></canvas></div>
    </div>
</div>

<div class="card" id="resultTable">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-list-ol"></i> Result Sheet - <?=htmlspecialchars($selected_exam['name'])?></div>
        <div style="display:flex;gap:8px;">
            <input type="text" id="searchResult" class="form-control" style="width:200px;padding:7px 12px;" placeholder="Search student...">
            <a href="?action=print&exam_id=<?=$selected_exam['id']?>" target="_blank" class="btn btn-secondary btn-sm"><i class="fas fa-print"></i> Print</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table" id="resTable">
            <thead><tr><th>Rank</th><th>Student</th><th>Obtained</th><th>Total</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach($result_data as $i=>$r):
                $rank_icons=['🥇','🥈','🥉'];
                ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:6px;">
                            <span style="font-size:18px;"><?=$rank_icons[$i]??''?></span>
                            <span style="font-weight:700;color:var(--text-secondary);"><?=$i+1?></span>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div class="avatar avatar-sm" style="background:<?=['#6366f1','#10b981','#f59e0b','#ef4444','#3b82f6'][($i)%5]?>;">
                                <?=strtoupper(substr($r['name'],0,1))?>
                            </div>
                            <div>
                                <div style="font-weight:600;"><?=htmlspecialchars($r['name'])?></div>
                                <div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($r['admission_no']??'')?></div>
                            </div>
                        </div>
                    </td>
                    <td style="font-weight:700;font-size:16px;color:var(--primary);"><?=$r['obtained_marks']?></td>
                    <td style="color:var(--text-secondary);"><?=$r['total_marks']?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress" style="width:80px;">
                                <div class="progress-bar <?=$r['status']==='pass'?'success':'danger'?>" style="width:<?=$r['percentage']?>%"></div>
                            </div>
                            <span style="font-weight:700;"><?=$r['percentage']?>%</span>
                        </div>
                    </td>
                    <td><span style="font-size:20px;font-weight:900;color:<?=$r['grade']==='A+'||$r['grade']==='A'?'var(--success)':($r['grade']==='F'?'var(--danger)':'var(--primary)')?>;"><?=$r['grade']?></span></td>
                    <td><span class="badge badge-<?=$r['status']==='pass'?'success':'danger'?>"><?=ucfirst($r['status'])?></span></td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<script>
const scoreData = <?=json_encode(array_column($result_data,'percentage'))?>;
const scoreLabels = <?=json_encode(array_column($result_data,'name'))?>;
const gradeData = <?=json_encode(array_values($grades))?>;
const gradeLabels = <?=json_encode(array_keys($grades))?>;

new Chart(document.getElementById('scoreChart'),{
    type:'bar',
    data:{
        labels:scoreLabels,
        datasets:[{label:'Percentage',data:scoreData,backgroundColor:scoreData.map(p=>p>=<?=$selected_exam['pass_marks']/$selected_exam['total_marks']*100?>?'rgba(16,185,129,0.7)':'rgba(239,68,68,0.7)'),borderRadius:4}]
    },
    options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,max:100}}}
});

new Chart(document.getElementById('gradeChart'),{
    type:'doughnut',
    data:{labels:gradeLabels,datasets:[{data:gradeData,backgroundColor:['#10b981','#6366f1','#3b82f6','#f59e0b','#f97316','#ef4444']}]},
    options:{responsive:true}
});

document.getElementById('searchResult').addEventListener('input',function(){
    const q=this.value.toLowerCase();
    document.querySelectorAll('#resTable tbody tr').forEach(r=>{
        r.style.display=r.textContent.toLowerCase().includes(q)?'':'none';
    });
});
</script>
<?php else:?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-chart-bar"></i></div><h4>No results entered yet</h4><a href="<?= BASE_URL ?>/coaching_admin/exams.php?action=results&exam_id=<?=$selected_exam['id']?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Enter Results</a></div></div>
<?php endif;?>

<?php elseif ($action==='student' && $selected_student): ?>
<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/coaching_admin/results.php">Results</a>
    <span class="separator">/</span><span class="current"><?=htmlspecialchars($selected_student['name'])?></span>
</div>
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:20px;">
        <div style="display:flex;align-items:center;gap:16px;">
            <div class="avatar" style="width:56px;height:56px;font-size:22px;background:var(--primary);"><?=strtoupper(substr($selected_student['name'],0,1))?></div>
            <div>
                <div style="font-size:18px;font-weight:700;"><?=htmlspecialchars($selected_student['name'])?></div>
                <div style="color:var(--text-secondary);font-size:13px;"><?=htmlspecialchars($selected_student['course_name']??'N/A')?> &bull; <?=htmlspecialchars($selected_student['admission_no']??'')?></div>
            </div>
            <?php if(!empty($student_results)):
            $total_avg=round(array_sum(array_column($student_results,'percentage'))/count($student_results),1);
            ?>
            <div style="margin-left:auto;text-align:center;padding:12px 20px;background:var(--primary-light);border-radius:10px;">
                <div style="font-size:24px;font-weight:800;color:var(--primary);"><?=$total_avg?>%</div>
                <div style="font-size:12px;color:var(--text-secondary);">Overall Average</div>
            </div>
            <?php endif;?>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-header"><div class="card-title"><i class="fas fa-history"></i> Exam History</div></div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>Exam</th><th>Type</th><th>Date</th><th>Obtained</th><th>Total</th><th>%</th><th>Grade</th><th>Status</th></tr></thead>
            <tbody>
                <?php if(empty($student_results)):?>
                <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-secondary);">No results found</td></tr>
                <?php else: foreach($student_results as $r):?>
                <tr>
                    <td style="font-weight:600;"><?=htmlspecialchars($r['exam_name'])?></td>
                    <td><span class="badge badge-info"><?=ucwords(str_replace('_',' ',$r['exam_type']))?></span></td>
                    <td style="font-size:12px;color:var(--text-secondary);"><?=$r['start_date']?date('d M Y',strtotime($r['start_date'])):'N/A'?></td>
                    <td style="font-weight:700;"><?=$r['obtained_marks']?></td>
                    <td><?=$r['total_marks']?></td>
                    <td style="font-weight:700;color:<?=$r['status']==='pass'?'var(--success)':'var(--danger)'?>"><?=$r['percentage']?>%</td>
                    <td style="font-size:18px;font-weight:900;"><?=$r['grade']?></td>
                    <td><span class="badge badge-<?=$r['status']==='pass'?'success':'danger'?>"><?=ucfirst($r['status'])?></span></td>
                </tr>
                <?php endforeach; endif;?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<!-- Results Overview -->
<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-chart-bar" style="color:var(--primary);margin-right:8px;"></i>Results Management</h2>
        <p>View exam results and generate result sheets</p>
    </div>
    <a href="/coaching_admin/exams.php?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Create New Exam</a>
</div>

<?php if(empty($exams)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-file-alt"></i></div><h4>No exams created yet</h4><a href="/coaching_admin/exams.php?action=add" class="btn btn-primary btn-sm">Create First Exam</a></div></div>
<?php else:?>

<!-- Search by student -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:center;">
            <input type="hidden" name="action" value="student">
            <?php
            $all_students=$pdo->prepare("SELECT id,name,admission_no FROM students WHERE coaching_id=? AND status='active' ORDER BY name");
            $all_students->execute([$cid]); $all_students=$all_students->fetchAll();
            ?>
            <select name="student_id" class="form-control" style="max-width:300px;">
                <option value="">Select student for individual results...</option>
                <?php foreach($all_students as $s):?>
                <option value="<?=$s['id']?>"><?=htmlspecialchars($s['name'])?> (<?=htmlspecialchars($s['admission_no']??'')?>)</option>
                <?php endforeach;?>
            </select>
            <button type="submit" class="btn btn-outline-primary"><i class="fas fa-search"></i> View Student Results</button>
        </form>
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
    <?php foreach($exams as $e):
    $type_colors=['class_test'=>'info','monthly'=>'primary','midterm'=>'warning','final'=>'danger','mock'=>'secondary'];
    $stat_colors=['scheduled'=>'info','ongoing'=>'warning','completed'=>'success','cancelled'=>'secondary'];
    $pass_rate=$e['result_count']>0?round(($e['pass_count']/$e['result_count'])*100):0;
    ?>
    <div class="card hover-lift animate">
        <div style="padding:18px 20px;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                <div>
                    <div style="font-weight:700;font-size:14.5px;"><?=htmlspecialchars($e['name'])?></div>
                    <div style="font-size:12px;color:var(--text-secondary);margin-top:2px;"><?=htmlspecialchars($e['course_name']??'All Courses')?></div>
                </div>
                <span class="badge badge-<?=$stat_colors[$e['status']]??'secondary'?>"><?=ucfirst($e['status'])?></span>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <span class="badge badge-<?=$type_colors[$e['exam_type']]??'secondary'?>"><?=ucwords(str_replace('_',' ',$e['exam_type']))?></span>
            </div>
        </div>
        <div style="padding:14px 20px;">
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;text-align:center;margin-bottom:12px;">
                <div>
                    <div style="font-size:18px;font-weight:700;color:var(--primary);"><?=$e['result_count']?></div>
                    <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Results</div>
                </div>
                <div>
                    <div style="font-size:18px;font-weight:700;color:var(--success);"><?=$pass_rate?>%</div>
                    <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Pass Rate</div>
                </div>
                <div>
                    <div style="font-size:18px;font-weight:700;color:var(--warning);"><?=$e['avg_pct']?round($e['avg_pct'],1).'%':'N/A'?></div>
                    <div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Avg Score</div>
                </div>
            </div>
            <?php if($e['result_count']>0):?>
            <div class="progress" style="height:6px;margin-bottom:4px;">
                <div class="progress-bar success" style="width:<?=$pass_rate?>%"></div>
            </div>
            <div style="font-size:11px;color:var(--text-secondary);text-align:right;"><?=$pass_rate?>% pass rate</div>
            <?php endif;?>
        </div>
        <div class="card-footer" style="display:flex;gap:8px;justify-content:flex-end;">
            <?php if($e['status']!=='cancelled'):?>
            <a href="<?= BASE_URL ?>/coaching_admin/exams.php?action=results&exam_id=<?=$e['id']?>" class="btn btn-sm btn-success"><i class="fas fa-edit"></i> Enter</a>
            <?php if($e['result_count']>0):?>
            <a href="?action=view&exam_id=<?=$e['id']?>" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> View</a>
            <a href="?action=print&exam_id=<?=$e['id']?>" target="_blank" class="btn btn-sm btn-secondary"><i class="fas fa-print"></i> Print</a>
            <?php endif;?>
            <?php endif;?>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>
<?php endif;?>

<?php endPage();?>
