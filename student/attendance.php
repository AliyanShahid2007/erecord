<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

// Get student ID
$stmt=$pdo->prepare("SELECT s.id,s.course_id FROM students s WHERE s.coaching_id=? AND s.email=?");
$stmt->execute([$cid,$_SESSION['email']??'']);
$info=$stmt->fetch();
if (!$info) { header("Location: /student/dashboard.php"); exit; }
$sid=$info['id'];

$month=(int)($_GET['month']??date('m'));
$year=(int)($_GET['year']??date('Y'));
$month_start=date("$year-$month-01");
$month_end=date("$year-$month-t");

// Get monthly attendance
$stmt=$pdo->prepare("SELECT date,status,remarks FROM attendance WHERE student_id=? AND coaching_id=? AND date BETWEEN ? AND ? ORDER BY date");
$stmt->execute([$sid,$cid,$month_start,$month_end]);
$att_records=$stmt->fetchAll(PDO::FETCH_ASSOC);

// Index by date
$att_by_date=[];
foreach($att_records as $r) $att_by_date[$r['date']]=$r;

// Stats
$present=count(array_filter($att_records,fn($r)=>$r['status']==='present'));
$absent=count(array_filter($att_records,fn($r)=>$r['status']==='absent'));
$late=count(array_filter($att_records,fn($r)=>$r['status']==='late'));
$total=count($att_records);
$pct=$total>0?round($present/$total*100):0;

// Overall attendance
$overall=$pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present FROM attendance WHERE student_id=? AND coaching_id=?");
$overall->execute([$sid,$cid]); $overall=$overall->fetch();
$overall_pct=$overall['total']>0?round($overall['present']/$overall['total']*100):0;

startPage('My Attendance','View attendance calendar');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/student/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">Attendance</span>
</div>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:16px;margin-bottom:20px;">
    <div class="stat-card success animate"><div class="stat-icon success"><i class="fas fa-check"></i></div><div class="stat-value"><?=$present?></div><div class="stat-label">Present</div></div>
    <div class="stat-card danger animate"><div class="stat-icon danger"><i class="fas fa-times"></i></div><div class="stat-value"><?=$absent?></div><div class="stat-label">Absent</div></div>
    <div class="stat-card warning animate"><div class="stat-icon warning"><i class="fas fa-clock"></i></div><div class="stat-value"><?=$late?></div><div class="stat-label">Late</div></div>
    <div class="stat-card <?=$pct>=75?'primary':'danger'?> animate">
        <div class="stat-icon <?=$pct>=75?'primary':'danger'?>"><i class="fas fa-percent"></i></div>
        <div class="stat-value"><?=$pct?>%</div>
        <div class="stat-label">This Month</div>
    </div>
    <div class="stat-card <?=$overall_pct>=75?'info':'warning'?> animate">
        <div class="stat-icon <?=$overall_pct>=75?'info':'warning'?>"><i class="fas fa-calendar-check"></i></div>
        <div class="stat-value"><?=$overall_pct?>%</div>
        <div class="stat-label">Overall</div>
    </div>
</div>

<?php if($pct<75&&$total>0):?>
<div class="alert" style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 18px;margin-bottom:20px;">
    <i class="fas fa-exclamation-triangle" style="color:#dc2626;margin-right:8px;"></i>
    <strong style="color:#991b1b;">Low Attendance Warning!</strong>
    <span style="color:#b91c1c;font-size:13px;"> Your attendance (<?=$pct?>%) is below the required 75%. Please attend classes regularly.</span>
</div>
<?php endif;?>

<!-- Month Selector -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:end;">
            <div>
                <label class="form-label">Month</label>
                <select name="month" class="form-control" onchange="this.form.submit()">
                    <?php for($m=1;$m<=12;$m++):?>
                    <option value="<?=$m?>" <?=$month==$m?'selected':''?>><?=date('F',mktime(0,0,0,$m,1))?></option>
                    <?php endfor;?>
                </select>
            </div>
            <div>
                <label class="form-label">Year</label>
                <select name="year" class="form-control" onchange="this.form.submit()">
                    <?php for($y=date('Y');$y>=date('Y')-2;$y--):?>
                    <option value="<?=$y?>" <?=$year==$y?'selected':''?>><?=$y?></option>
                    <?php endfor;?>
                </select>
            </div>
        </form>
    </div>
</div>

<!-- Calendar -->
<div class="card animate">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-calendar-alt"></i> <?=date('F Y',strtotime($month_start))?> Attendance Calendar</div>
        <div style="display:flex;gap:10px;font-size:12px;">
            <span style="display:flex;align-items:center;gap:4px;"><span style="width:12px;height:12px;background:#d1fae5;border-radius:3px;display:inline-block;border:1px solid #10b981;"></span> Present</span>
            <span style="display:flex;align-items:center;gap:4px;"><span style="width:12px;height:12px;background:#fee2e2;border-radius:3px;display:inline-block;border:1px solid #ef4444;"></span> Absent</span>
            <span style="display:flex;align-items:center;gap:4px;"><span style="width:12px;height:12px;background:#fef3c7;border-radius:3px;display:inline-block;border:1px solid #f59e0b;"></span> Late</span>
        </div>
    </div>
    <div class="card-body" style="padding:20px;">
        <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:6px;">
            <?php foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d):?>
            <div style="text-align:center;font-size:12px;font-weight:700;color:var(--text-secondary);padding:8px 0;"><?=$d?></div>
            <?php endforeach;?>
            
            <?php
            $first_day=date('w',strtotime($month_start));
            // Empty cells before first day
            for($i=0;$i<$first_day;$i++) echo '<div></div>';
            
            $days_in_month=date('t',strtotime($month_start));
            for($d=1;$d<=$days_in_month;$d++):
                $date_str=sprintf("$year-%02d-%02d",$month,$d);
                $att=$att_by_date[$date_str]??null;
                $is_today=$date_str===date('Y-m-d');
                $is_future=strtotime($date_str)>time();
                $day_of_week=date('N',strtotime($date_str)); // 7=Sunday
                $is_weekend=$day_of_week>=6;
                
                $bg='white'; $border='#e2e8f0'; $color='var(--text-primary)';
                if ($att) {
                    if ($att['status']==='present') { $bg='#d1fae5'; $border='#10b981'; $color='#065f46'; }
                    elseif ($att['status']==='absent') { $bg='#fee2e2'; $border='#ef4444'; $color='#991b1b'; }
                    elseif ($att['status']==='late') { $bg='#fef3c7'; $border='#f59e0b'; $color='#92400e'; }
                    elseif ($att['status']==='leave') { $bg='#ede9fe'; $border='#8b5cf6'; $color='#5b21b6'; }
                } elseif ($is_weekend) { $bg='#f8fafc'; $color='#94a3b8'; }
                elseif ($is_future) { $bg='#f8fafc'; $color='#94a3b8'; }
            ?>
            <div style="aspect-ratio:1;border:1.5px solid <?=$border?>;border-radius:8px;background:<?=$bg?>;display:flex;flex-direction:column;align-items:center;justify-content:center;position:relative;<?=$is_today?'box-shadow:0 0 0 2px var(--primary);':''?>" 
                 title="<?=$date_str.($att?' - '.ucfirst($att['status']):'')?>">
                <div style="font-size:13px;font-weight:<?=$is_today?'800':'600'?>;color:<?=$color?>;"><?=$d?></div>
                <?php if($att):?>
                <div style="font-size:9px;color:<?=$color?>;font-weight:600;text-transform:uppercase;"><?=substr($att['status'],0,3)?></div>
                <?php elseif($is_today):?>
                <div style="width:5px;height:5px;background:var(--primary);border-radius:50%;margin-top:2px;"></div>
                <?php endif;?>
            </div>
            <?php endfor;?>
        </div>
    </div>
</div>

<!-- Detailed Table -->
<?php if(!empty($att_records)):?>
<div class="card animate" style="margin-top:20px;">
    <div class="card-header"><div class="card-title"><i class="fas fa-list"></i> Attendance Details</div></div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead><tr><th>#</th><th>Date</th><th>Day</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
                <?php $i=0; foreach($att_records as $r):$i++;?>
                <tr>
                    <td><?=$i?></td>
                    <td style="font-weight:600;"><?=date('d M Y',strtotime($r['date']))?></td>
                    <td style="color:var(--text-secondary);"><?=date('l',strtotime($r['date']))?></td>
                    <td>
                        <span class="badge badge-<?=$r['status']==='present'?'success':($r['status']==='absent'?'danger':($r['status']==='late'?'warning':'info'))?>"><?=ucfirst($r['status'])?></span>
                    </td>
                    <td style="font-size:12.5px;color:var(--text-secondary);"><?=$r['remarks']?htmlspecialchars($r['remarks']):'—'?></td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php endif;?>

<?php endPage();?>
