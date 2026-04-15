<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$stmt=$pdo->prepare("SELECT s.id,s.name,s.admission_no FROM students s WHERE s.coaching_id=? AND s.email=?");
$stmt->execute([$cid,$_SESSION['email']??'']);
$student=$stmt->fetch();
if (!$student) { header("Location: /student/dashboard.php"); exit; }
$sid=$student['id'];

// Get fees
$year=(int)($_GET['year']??date('Y'));
$stmt=$pdo->prepare("SELECT f.*,c.name as course_name FROM fees f LEFT JOIN courses c ON c.id=f.course_id WHERE f.student_id=? AND f.coaching_id=? AND f.year=? ORDER BY FIELD(f.month,'January','February','March','April','May','June','July','August','September','October','November','December')");
$stmt->execute([$sid,$cid,$year]);
$fees=$stmt->fetchAll();

// Stats
$total_billed=array_sum(array_column($fees,'amount'));
$total_paid=array_sum(array_column($fees,'paid_amount'));
$total_discount=array_sum(array_column($fees,'discount'));
$pending=count(array_filter($fees,fn($f)=>$f['status']==='pending'||$f['status']==='overdue'));
$balance=($total_billed-$total_discount)-$total_paid;

startPage('Fee Status','View and track fee payments');
?>

<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/student/dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
    <span class="separator">/</span><span class="current">Fee Status</span>
</div>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:24px;">
    <div class="stat-card primary animate"><div class="stat-icon primary"><i class="fas fa-money-bill"></i></div><div class="stat-value">PKR <?=number_format($total_billed)?></div><div class="stat-label">Total Billed (<?=$year?>)</div></div>
    <div class="stat-card success animate"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-value">PKR <?=number_format($total_paid)?></div><div class="stat-label">Paid Amount</div></div>
    <div class="stat-card <?=$balance>0?'danger':'success'?> animate"><div class="stat-icon <?=$balance>0?'danger':'success'?>"><i class="fas fa-<?=$balance>0?'exclamation-circle':'check'?>"></i></div><div class="stat-value">PKR <?=number_format($balance)?></div><div class="stat-label">Balance Due</div></div>
    <div class="stat-card <?=$pending>0?'warning':'success'?> animate"><div class="stat-icon <?=$pending>0?'warning':'success'?>"><i class="fas fa-clock"></i></div><div class="stat-value"><?=$pending?></div><div class="stat-label">Pending Entries</div></div>
</div>

<?php if($balance>0):?>
<div class="alert" style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 18px;margin-bottom:20px;">
    <i class="fas fa-exclamation-triangle" style="color:#dc2626;margin-right:8px;"></i>
    <strong style="color:#991b1b;">Fee Due!</strong>
    <span style="color:#b91c1c;font-size:13px;"> You have an outstanding balance of <strong>PKR <?=number_format($balance)?></strong>. Please contact the admin to clear your dues.</span>
</div>
<?php elseif(!empty($fees)):?>
<div class="alert" style="background:#d1fae5;border:1px solid #a7f3d0;border-radius:12px;padding:14px 18px;margin-bottom:20px;">
    <i class="fas fa-check-circle" style="color:#10b981;margin-right:8px;"></i>
    <strong style="color:#065f46;">All fees cleared!</strong>
    <span style="color:#047857;font-size:13px;"> Great! You have no pending fee dues for <?=$year?>.</span>
</div>
<?php endif;?>

<!-- Year Selector -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:12px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:end;">
            <div>
                <label class="form-label">Year</label>
                <select name="year" class="form-control" onchange="this.form.submit()">
                    <?php for($y=date('Y');$y>=date('Y')-3;$y--):?>
                    <option value="<?=$y?>" <?=$year==$y?'selected':''?>><?=$y?></option>
                    <?php endfor;?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if(empty($fees)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-money-bill"></i></div><h4>No fee records for <?=$year?></h4></div></div>
<?php else:?>
<div class="card animate">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-money-bill-wave"></i> Fee Records - <?=$year?></div>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr><th>Month</th><th>Course</th><th>Amount</th><th>Discount</th><th>Net</th><th>Paid</th><th>Balance</th><th>Due Date</th><th>Status</th><th>Receipt</th></tr>
            </thead>
            <tbody>
                <?php foreach($fees as $f):
                $net=$f['amount']-$f['discount'];
                $bal=$net-$f['paid_amount'];
                $stat_colors=['paid'=>'success','pending'=>'warning','partial'=>'info','overdue'=>'danger'];
                ?>
                <tr>
                    <td style="font-weight:600;"><?=htmlspecialchars($f['month'].' '.$f['year'])?></td>
                    <td style="font-size:13px;"><?=htmlspecialchars($f['course_name']??'N/A')?></td>
                    <td>PKR <?=number_format($f['amount'])?></td>
                    <td><?=$f['discount']>0?'<span style="color:var(--success);">- PKR '.number_format($f['discount']).'</span>':'—'?></td>
                    <td style="font-weight:600;">PKR <?=number_format($net)?></td>
                    <td style="color:var(--success);font-weight:600;">PKR <?=number_format($f['paid_amount'])?></td>
                    <td style="color:<?=$bal>0?'var(--danger)':'var(--success)'?>;font-weight:600;"><?=$bal>0?'PKR '.number_format($bal):'✅ Paid'?></td>
                    <td style="font-size:12px;color:var(--text-secondary);"><?=$f['due_date']?date('d M Y',strtotime($f['due_date'])):'N/A'?></td>
                    <td><span class="badge badge-<?=$stat_colors[$f['status']]??'secondary'?>"><?=ucfirst($f['status'])?></span></td>
                    <td>
                        <a href="<?= BASE_URL ?>/coaching_admin/fee_receipt.php?id=<?=$f['id']?>" target="_blank" class="btn btn-sm btn-outline-primary btn-icon" title="View Receipt">
                            <i class="fas fa-receipt"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php endif;?>

<?php endPage();?>
