<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$stmt=$pdo->prepare("SELECT s.id,s.name,s.admission_no,c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND s.email=?");
$stmt->execute([$cid,$_SESSION['email']??'']);
$student=$stmt->fetch();
if (!$student) { header("Location: /student/dashboard.php"); exit; }
$sid=$student['id'];

// Get all results grouped by exam
$stmt=$pdo->prepare("SELECT r.*,e.name as exam_name,e.exam_type,e.start_date,e.total_marks as exam_total,e.pass_marks,e.instructions,c.name as course_name FROM results r JOIN exams e ON e.id=r.exam_id LEFT JOIN courses c ON c.id=e.course_id WHERE r.student_id=? AND r.coaching_id=? ORDER BY e.start_date DESC");
$stmt->execute([$sid,$cid]);
$results=$stmt->fetchAll();

// Stats
$total_exams=count($results);
$passed=count(array_filter($results,fn($r)=>$r['status']==='pass'));
$avg=$total_exams>0?round(array_sum(array_column($results,'percentage'))/$total_exams,1):0;
$best=$total_exams>0?max(array_column($results,'percentage')):0;

// View specific result card
$print_id=(int)($_GET['print']??0);
$print_result=null;
if ($print_id) {
    foreach($results as $r) { if ($r['exam_id']==$print_id) { $print_result=$r; break; } }
}

if ($print_result) {
    // Print result card
    ?><!DOCTYPE html><html><head><meta charset="UTF-8"><title>Result Card</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body{font-family:'Inter',Arial,sans-serif;margin:0;padding:20px;background:#f1f5f9;}
        .card{max-width:500px;margin:0 auto;background:white;border-radius:16px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.1);}
        .header{background:linear-gradient(135deg,#1e293b,#334155);color:white;padding:24px;text-align:center;}
        .header h1{font-size:20px;margin:0;}.header p{font-size:12px;opacity:0.7;margin:4px 0 0;}
        .body{padding:24px;}
        .student-info{background:#f8fafc;border-radius:10px;padding:14px;margin-bottom:20px;}
        .row{display:flex;justify-content:space-between;margin-bottom:8px;font-size:13px;}
        .lbl{color:#64748b;}.val{font-weight:600;}
        .grade-circle{width:80px;height:80px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:900;margin:0 auto 16px;}
        .pass{background:#d1fae5;color:#065f46;}.fail{background:#fee2e2;color:#991b1b;}
        .score-bar{background:#f1f5f9;border-radius:8px;height:12px;overflow:hidden;margin:8px 0;}
        .score-fill{height:100%;border-radius:8px;}
        .footer{background:#f8fafc;padding:14px;text-align:center;font-size:11px;color:#94a3b8;}
        .no-print{margin-bottom:16px;display:flex;gap:8px;}
        .btn{padding:8px 16px;border:none;border-radius:6px;cursor:pointer;font-size:13px;}
        .btn-primary{background:#6366f1;color:white;}.btn-secondary{background:#64748b;color:white;}
        @media print{.no-print{display:none!important;}body{background:white;}}
    </style></head><body>
    <div class="no-print">
        <button class="btn btn-primary" onclick="window.print()">🖨️ Print</button>
        <button class="btn btn-secondary" onclick="window.location='/student/results.php'">← Back</button>
    </div>
    <div class="card">
        <div class="header">
            <h1>📋 Result Card</h1>
            <p><?=htmlspecialchars($_SESSION['coaching_name']??'E Record System')?></p>
        </div>
        <div class="body">
            <div class="grade-circle <?=$print_result['status']==='pass'?'pass':'fail'?>">
                <?=$print_result['grade']?>
            </div>
            <div class="student-info">
                <div class="row"><span class="lbl">Student Name</span><span class="val"><?=htmlspecialchars($student['name'])?></span></div>
                <div class="row"><span class="lbl">Adm. No.</span><span class="val"><?=htmlspecialchars($student['admission_no']??'N/A')?></span></div>
                <div class="row"><span class="lbl">Course</span><span class="val"><?=htmlspecialchars($student['course_name']??'N/A')?></span></div>
            </div>
            <div class="student-info">
                <div class="row"><span class="lbl">Exam</span><span class="val"><?=htmlspecialchars($print_result['exam_name'])?></span></div>
                <div class="row"><span class="lbl">Type</span><span class="val"><?=ucwords(str_replace('_',' ',$print_result['exam_type']))?></span></div>
                <div class="row"><span class="lbl">Date</span><span class="val"><?=$print_result['start_date']?date('d M Y',strtotime($print_result['start_date'])):'N/A'?></span></div>
                <div class="row"><span class="lbl">Marks Obtained</span><span class="val" style="color:#6366f1;"><?=$print_result['obtained_marks']?> / <?=$print_result['total_marks']?></span></div>
                <div class="row"><span class="lbl">Percentage</span><span class="val" style="font-size:18px;color:<?=$print_result['status']==='pass'?'#065f46':'#991b1b'?>;"><?=$print_result['percentage']?>%</span></div>
            </div>
            <div style="margin-top:12px;">
                <div style="font-size:12px;color:#64748b;margin-bottom:4px;">Score Progress</div>
                <div class="score-bar"><div class="score-fill" style="width:<?=$print_result['percentage']?>%;background:<?=$print_result['status']==='pass'?'#10b981':'#ef4444'?>;"></div></div>
            </div>
            <div style="text-align:center;margin-top:16px;padding:12px;background:<?=$print_result['status']==='pass'?'#d1fae5':'#fee2e2'?>;border-radius:10px;">
                <div style="font-size:20px;font-weight:800;color:<?=$print_result['status']==='pass'?'#065f46':'#991b1b'?>;"><?=$print_result['status']==='pass'?'✅ PASS':'❌ FAIL'?></div>
                <div style="font-size:12px;color:<?=$print_result['status']==='pass'?'#047857':'#b91c1c'?>;margin-top:2px;">Pass Marks: <?=$print_result['pass_marks']?></div>
            </div>
        </div>
        <div class="footer">Generated on <?=date('d M Y, h:i A')?> &mdash; E Record System</div>
    </div>
    </body></html>
    <?php exit;
}

startPage('My Results','View exam results and performance');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/student/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">My Results</span>
</div>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:24px;">
    <div class="stat-card primary animate"><div class="stat-icon primary"><i class="fas fa-file-alt"></i></div><div class="stat-value"><?=$total_exams?></div><div class="stat-label">Total Exams</div></div>
    <div class="stat-card success animate"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-value"><?=$passed?></div><div class="stat-label">Passed</div></div>
    <div class="stat-card danger animate"><div class="stat-icon danger"><i class="fas fa-times-circle"></i></div><div class="stat-value"><?=$total_exams-$passed?></div><div class="stat-label">Failed</div></div>
    <div class="stat-card info animate"><div class="stat-icon info"><i class="fas fa-percent"></i></div><div class="stat-value"><?=$avg?>%</div><div class="stat-label">Average Score</div></div>
    <div class="stat-card warning animate"><div class="stat-icon warning"><i class="fas fa-star"></i></div><div class="stat-value"><?=$best?>%</div><div class="stat-label">Best Score</div></div>
</div>

<?php if(!empty($results)):?>
<!-- Performance Chart -->
<div class="card animate" style="margin-bottom:20px;">
    <div class="card-header"><div class="card-title"><i class="fas fa-chart-line"></i> Performance Trend</div></div>
    <div class="card-body"><canvas id="perfChart" height="80"></canvas></div>
</div>
<?php endif;?>

<!-- Results List -->
<?php if(empty($results)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-chart-bar"></i></div><h4>No exam results yet</h4><p>Your results will appear here after exams are graded.</p></div></div>
<?php else:?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px;">
    <?php foreach($results as $r):
    $type_colors=['class_test'=>'info','monthly'=>'primary','midterm'=>'warning','final'=>'danger','mock'=>'secondary'];
    ?>
    <div class="card hover-lift animate">
        <div style="padding:18px 20px;border-bottom:1px solid var(--border);">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div>
                    <div style="font-weight:700;font-size:14.5px;margin-bottom:4px;"><?=htmlspecialchars($r['exam_name'])?></div>
                    <span class="badge badge-<?=$type_colors[$r['exam_type']]??'secondary'?>"><?=ucwords(str_replace('_',' ',$r['exam_type']))?></span>
                    <?php if($r['start_date']):?>
                    <span style="font-size:11.5px;color:var(--text-secondary);margin-left:6px;"><i class="fas fa-calendar"></i> <?=date('d M Y',strtotime($r['start_date']))?></span>
                    <?php endif;?>
                </div>
                <div style="text-align:center;">
                    <div style="width:50px;height:50px;border-radius:50%;background:<?=$r['status']==='pass'?'#d1fae5':'#fee2e2'?>;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:900;color:<?=$r['status']==='pass'?'#065f46':'#991b1b'?>;"><?=$r['grade']?></div>
                </div>
            </div>
        </div>
        <div style="padding:16px 20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <div>
                    <span style="font-size:22px;font-weight:800;color:<?=$r['status']==='pass'?'var(--success)':'var(--danger)'?>;"><?=$r['percentage']?>%</span>
                    <span style="font-size:13px;color:var(--text-secondary);margin-left:6px;">(<?=$r['obtained_marks']?>/<?=$r['total_marks']?>)</span>
                </div>
                <span class="badge badge-<?=$r['status']==='pass'?'success':'danger'?>"><?=ucfirst($r['status'])?></span>
            </div>
            <div class="progress" style="height:8px;">
                <div class="progress-bar <?=$r['status']==='pass'?'success':'danger'?>" style="width:<?=$r['percentage']?>%"></div>
            </div>
            <div style="font-size:12px;color:var(--text-secondary);margin-top:6px;">Pass marks: <?=$r['pass_marks']?></div>
        </div>
        <div class="card-footer" style="display:flex;justify-content:flex-end;">
            <a href="?print=<?=$r['exam_id']?>" target="_blank" class="btn btn-sm btn-secondary"><i class="fas fa-print"></i> Print Result Card</a>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

<script>
<?php if(!empty($results)): $rev=array_reverse($results);?>
const perfLabels = <?=json_encode(array_map(fn($r)=>mb_substr($r['exam_name'],0,20),array_slice($rev,0,10)))?>;
const perfScores = <?=json_encode(array_map(fn($r)=>(float)$r['percentage'],array_slice($rev,0,10)))?>;

new Chart(document.getElementById('perfChart'),{
    type:'line',
    data:{labels:perfLabels,datasets:[{label:'My Score',data:perfScores,borderColor:'#6366f1',backgroundColor:'rgba(99,102,241,0.1)',borderWidth:2.5,fill:true,tension:0.4,pointRadius:5,pointBackgroundColor:'#6366f1'}]},
    options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,max:100,ticks:{callback:v=>v+'%'}}}}
});
<?php endif;?>
</script>
<?php endPage();?>
