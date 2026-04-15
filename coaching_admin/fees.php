<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$msg=''; $error='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    
    if ($a==='add') {
        $student_id=(int)($_POST['student_id']??0);
        $course_id=(int)($_POST['course_id']??0);
        $month=$_POST['month']??date('F');
        $year=(int)($_POST['year']??date('Y'));
        $amount=(float)($_POST['amount']??0);
        $discount=(float)($_POST['discount']??0);
        $due_date=$_POST['due_date']??null;
        $fee_type=$_POST['fee_type']??'monthly';
        
        if (!$student_id||!$amount) { $error='Student and amount required.'; }
        else {
            // Check if fee already exists
            $check = $pdo->prepare("SELECT id FROM fees WHERE coaching_id=? AND student_id=? AND month=? AND year=?");
            $check->execute([$cid,$student_id,$month,$year]);
            if ($check->fetch()) {
                $error = "Fee already exists for this student for $month $year.";
            } else {
                $receipt='RCP-'.strtoupper(substr(uniqid(),0,8));
                $pdo->prepare("INSERT INTO fees (coaching_id,student_id,course_id,fee_type,month,year,amount,discount,due_date,status,receipt_no) VALUES (?,?,?,?,?,?,?,?,?,'pending',?)")
                    ->execute([$cid,$student_id,$course_id?:null,$fee_type,$month,$year,$amount,$discount,$due_date,$receipt]);
                logActivity('Added fee','Added fee for student'.$student_id,'fees');
                $msg="Fee entry added. Receipt: $receipt";
            }
        }
    } elseif ($a==='pay') {
        $id=(int)($_POST['id']??0);
        $paid=(float)($_POST['paid_amount']??0);
        $method=$_POST['payment_method']??'cash';
        $stmt=$pdo->prepare("SELECT * FROM fees WHERE id=? AND coaching_id=?");
        $stmt->execute([$id,$cid]); $fee=$stmt->fetch();
        if ($fee) {
            if ($fee['status'] === 'paid') {
                jsonResponse(['success'=>false,'message'=>'Fee already fully paid.']);
                return;
            }
            $total_paid=$fee['paid_amount']+$paid;
            // Include late_fee in net amount calculation
            $late_fee = (float)($fee['late_fee']??0);
            $net_amount=$fee['amount'] + $late_fee - $fee['discount'];
            $status='partial';
            if ($total_paid>=$net_amount) $status='paid';
            $pdo->prepare("UPDATE fees SET paid_amount=?,payment_method=?,paid_date=?,payment_date=?,status=?,collected_by=? WHERE id=?")
                ->execute([$total_paid,$method,date('Y-m-d'),date('Y-m-d'),$status,$_SESSION['user_id'],$id]);
            logActivity('Recorded payment', "Paid PKR $paid for fee $id", 'fees', $id);
            jsonResponse(['success'=>true,'message'=>"Payment recorded (PKR $paid). Status: ".ucfirst($status)]);
        }
        jsonResponse(['success'=>false,'message'=>'Fee record not found.']);
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM fees WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        jsonResponse(['success'=>true,'message'=>'Fee record deleted.']);
    } elseif ($a==='generate_monthly') {
        $month=$_POST['month']??date('F');
        $year=(int)($_POST['year']??date('Y'));
        $generated=0;
        $students=$pdo->prepare("SELECT s.*, c.fee as course_fee FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? AND s.status='active' AND s.course_id IS NOT NULL");
        $students->execute([$cid]);
        foreach ($students->fetchAll() as $s) {
            if (!$s['course_fee']) continue;
            $exists=$pdo->prepare("SELECT id FROM fees WHERE coaching_id=? AND student_id=? AND month=? AND year=?");
            $exists->execute([$cid,$s['id'],$month,$year]);
            if (!$exists->fetch()) {
                $receipt='RCP-'.strtoupper(substr(uniqid(),0,8));
                $due=date('Y-m-28',strtotime("$year-".date('m',strtotime($month)))); 
                $pdo->prepare("INSERT INTO fees (coaching_id,student_id,course_id,fee_type,month,year,amount,due_date,status,receipt_no) VALUES (?,?,?,'monthly',?,?,?,?,'pending',?)")
                    ->execute([$cid,$s['id'],$s['course_id'],$month,$year,$s['course_fee'],$due,$receipt]);
                $generated++;
            }
        }
        jsonResponse(['success'=>true,'message'=>"Generated $generated fee entries for $month $year"]);
    }
}

// Filters
$student_filter=(int)($_GET['student']??0);
$status_filter=$_GET['status']??'';
$month_filter=$_GET['month']??'';
$year_filter=(int)($_GET['year']??date('Y'));

$where="WHERE f.coaching_id=?";
$params=[$cid];
if ($student_filter) {$where.=" AND f.student_id=?"; $params[]=$student_filter;}
if ($status_filter) {$where.=" AND f.status=?"; $params[]=$status_filter;}
if ($month_filter) {$where.=" AND f.month=?"; $params[]=$month_filter;}
if ($year_filter) {$where.=" AND f.year=?"; $params[]=$year_filter;}

$fees_stmt=$pdo->prepare("SELECT f.*, s.name as student_name, s.admission_no, c.name as course_name FROM fees f JOIN students s ON s.id=f.student_id LEFT JOIN courses c ON c.id=f.course_id $where ORDER BY f.created_at DESC");
$fees_stmt->execute($params); $fees=$fees_stmt->fetchAll();

// Summary stats
$total_amt=$pdo->prepare("SELECT SUM(amount) FROM fees WHERE coaching_id=? AND year=?"); $total_amt->execute([$cid,$year_filter]); $total_amt=$total_amt->fetchColumn()??0;
$total_collected=$pdo->prepare("SELECT SUM(paid_amount) FROM fees WHERE coaching_id=? AND year=?"); $total_collected->execute([$cid,$year_filter]); $total_collected=$total_collected->fetchColumn()??0;
$pending_count=$pdo->prepare("SELECT COUNT(*) FROM fees WHERE coaching_id=? AND status IN('pending','overdue')"); $pending_count->execute([$cid]); $pending_count=$pending_count->fetchColumn();

$students_list=$pdo->prepare("SELECT s.id,s.name,s.admission_no FROM students s WHERE s.coaching_id=? AND s.status='active' ORDER BY s.name");
$students_list->execute([$cid]); $students_list=$students_list->fetchAll();
$courses_list=$pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses_list->execute([$cid]); $courses_list=$courses_list->fetchAll();

startPage('Fee Management','Manage student fee collection');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-money-bill-wave" style="color:var(--primary);margin-right:8px;"></i>Fee Management</h2>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button onclick="App.openModal('generateFeesModal')" class="btn btn-success">
            <i class="fas fa-magic"></i> Generate Monthly Fees
        </button>
        <button onclick="App.openModal('addFeeModal')" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Fee Entry
        </button>
    </div>
</div>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:20px;">
    <div class="stat-card primary"><div class="stat-icon primary"><i class="fas fa-money-bill"></i></div><div class="stat-value">PKR <?=number_format($total_amt)?></div><div class="stat-label">Total Billed (<?=$year_filter?>)</div></div>
    <div class="stat-card success"><div class="stat-icon success"><i class="fas fa-check-circle"></i></div><div class="stat-value">PKR <?=number_format($total_collected)?></div><div class="stat-label">Collected</div></div>
    <div class="stat-card danger"><div class="stat-icon danger"><i class="fas fa-exclamation-circle"></i></div><div class="stat-value">PKR <?=number_format($total_amt-$total_collected)?></div><div class="stat-label">Pending Amount</div></div>
    <div class="stat-card warning"><div class="stat-icon warning"><i class="fas fa-clock"></i></div><div class="stat-value"><?=$pending_count?></div><div class="stat-label">Pending Fee Entries</div></div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end;">
            <div>
                <label class="form-label">Student</label>
                <select name="student" class="form-control">
                    <option value="">All Students</option>
                    <?php foreach($students_list as $s):?>
                    <option value="<?=$s['id']?>" <?=$student_filter==$s['id']?'selected':''?>><?=htmlspecialchars($s['name'])?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div>
                <label class="form-label">Month</label>
                <select name="month" class="form-control">
                    <option value="">All Months</option>
                    <?php foreach(['January','February','March','April','May','June','July','August','September','October','November','December'] as $m):?>
                    <option value="<?=$m?>" <?=$month_filter===$m?'selected':''?>><?=$m?></option>
                    <?php endforeach;?>
                </select>
            </div>
            <div>
                <label class="form-label">Year</label>
                <select name="year" class="form-control">
                    <?php for($y=date('Y');$y>=date('Y')-3;$y--):?>
                    <option value="<?=$y?>" <?=$year_filter==$y?'selected':''?>><?=$y?></option>
                    <?php endfor;?>
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <option value="">All</option>
                    <option value="paid" <?=$status_filter==='paid'?'selected':''?>>Paid</option>
                    <option value="pending" <?=$status_filter==='pending'?'selected':''?>>Pending</option>
                    <option value="partial" <?=$status_filter==='partial'?'selected':''?>>Partial</option>
                    <option value="overdue" <?=$status_filter==='overdue'?'selected':''?>>Overdue</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= BASE_URL ?>coaching_admin/fees.php" class="btn btn-secondary">Reset</a>
        </form>
    </div>
</div>

<?php if($msg):?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($msg)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif;?>

<div class="card">
    <div class="table-responsive">
        <table class="custom-table" id="feesTable">
            <thead>
                <tr><th>Student</th><th>Course</th><th>Month/Year</th><th>Amount</th><th>Late Fee</th><th>Discount</th><th>Paid</th><th>Balance</th><th>Due Date</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if(empty($fees)):?>
                <tr><td colspan="11"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-money-bill"></i></div><h4>No fee records</h4><p>Generate monthly fees or add entries manually.</p></div></td></tr>
                <?php else: foreach($fees as $f):
                $late_fee = (float)($f['late_fee']??0);
                $net=$f['amount'] + $late_fee - $f['discount'];
                $balance=max(0, $net-$f['paid_amount']);
                $stat_colors=['paid'=>'success','pending'=>'warning','partial'=>'info','overdue'=>'danger'];
                ?>
                <tr>
                    <td>
                        <div style="font-weight:600;"><?=htmlspecialchars($f['student_name'])?></div>
                        <div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($f['admission_no']??'')?></div>
                    </td>
                    <td style="font-size:13px;"><?=htmlspecialchars($f['course_name']??'N/A')?></td>
                    <td style="font-size:13px;"><?=htmlspecialchars($f['month'].' '.$f['year'])?></td>
                    <td style="font-weight:600;">PKR <?=number_format($f['amount'])?></td>
                    <td>
                        <?php if($late_fee > 0): ?>
                        <span style="color:var(--danger);font-weight:700;font-size:13px;">
                            <i class="fas fa-exclamation-circle"></i> PKR <?=number_format($late_fee)?>
                        </span>
                        <div style="font-size:10px;color:var(--danger);">Late Fee</div>
                        <?php else: ?>
                        <span style="color:var(--text-secondary);font-size:12px;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="color:var(--success);"><?=$f['discount']>0?'- PKR '.number_format($f['discount']):'-'?></td>
                    <td style="color:var(--success);font-weight:600;">PKR <?=number_format($f['paid_amount'])?></td>
                    <td style="color:<?=$balance>0?'var(--danger)':'var(--success)'?>;font-weight:600;"><?=$balance>0?'PKR '.number_format($balance):'<i class="fas fa-check"></i> Paid'?></td>
                    <td style="font-size:12px;"><?=$f['due_date']?date('d M Y',strtotime($f['due_date'])):'N/A'?></td>
                    <td><span class="badge badge-<?=$stat_colors[$f['status']]??'secondary'?>"><?=ucfirst($f['status'])?></span></td>
                    <td>
                        <div class="btn-group">
                            <?php if($f['status']!=='paid'):?>
                            <button onclick="openPayModal(<?=$f['id']?>,<?=$balance?>,<?=$net?>)" class="btn btn-sm btn-success btn-icon" title="Record Payment">
                                <i class="fas fa-dollar-sign"></i>
                            </button>
                            <?php endif;?>
                            <button onclick="printReceipt(<?=$f['id']?>)" class="btn btn-sm btn-secondary btn-icon" title="Print Receipt">
                                <i class="fas fa-print"></i>
                            </button>
                            <button onclick="deleteFee(<?=$f['id']?>)" class="btn btn-sm btn-outline-danger btn-icon" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif;?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Fee Modal -->
<div class="modal-overlay" id="addFeeModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-plus"></i> Add Fee Entry</div>
            <button class="modal-close" onclick="App.closeModal('addFeeModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Student <span class="required">*</span></label>
                    <select name="student_id" class="form-control" required>
                        <option value="">Select Student</option>
                        <?php foreach($students_list as $s):?>
                        <option value="<?=$s['id']?>"><?=htmlspecialchars($s['name'])?> (<?=$s['admission_no']?>)</option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Month</label>
                        <select name="month" class="form-control">
                            <?php foreach(['January','February','March','April','May','June','July','August','September','October','November','December'] as $m):?>
                            <option value="<?=$m?>" <?=date('F')===$m?'selected':''?>><?=$m?></option>
                            <?php endforeach;?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Year</label>
                        <input type="number" name="year" class="form-control" value="<?=date('Y')?>" min="2020">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Amount (PKR) <span class="required">*</span></label>
                        <input type="number" name="amount" class="form-control" required min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Discount (PKR)</label>
                        <input type="number" name="discount" class="form-control" value="0" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Due Date</label>
                    <input type="date" name="due_date" class="form-control" value="<?=date('Y-m-28')?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('addFeeModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Fee Entry</button>
            </div>
        </form>
    </div>
</div>

<!-- Generate Monthly Fees Modal -->
<div class="modal-overlay" id="generateFeesModal">
    <div class="modal-box modal-sm">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-magic"></i> Generate Monthly Fees</div>
            <button class="modal-close" onclick="App.closeModal('generateFeesModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="alert alert-info"><i class="fas fa-info-circle"></i> This will generate fee entries for all active students with assigned courses.</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div class="form-group">
                    <label class="form-label">Month</label>
                    <select id="genMonth" class="form-control">
                        <?php foreach(['January','February','March','April','May','June','July','August','September','October','November','December'] as $m):?>
                        <option value="<?=$m?>" <?=date('F')===$m?'selected':''?>><?=$m?></option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Year</label>
                    <input type="number" id="genYear" class="form-control" value="<?=date('Y')?>">
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button onclick="App.closeModal('generateFeesModal')" class="btn btn-secondary">Cancel</button>
            <button onclick="generateFees()" class="btn btn-success"><i class="fas fa-magic"></i> Generate</button>
        </div>
    </div>
</div>

<!-- Pay Modal -->
<div class="modal-overlay" id="payModal">
    <div class="modal-box modal-sm">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-dollar-sign"></i> Record Payment</div>
            <button class="modal-close" onclick="App.closeModal('payModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="payInfo" style="background:#f0fdf4;padding:12px;border-radius:8px;margin-bottom:16px;font-size:13.5px;"></div>
            <form id="payForm">
                <input type="hidden" id="payFeeId" name="id">
                <input type="hidden" name="action" value="pay">
                <div class="form-group">
                    <label class="form-label">Amount Paying (PKR)</label>
                    <input type="number" id="payAmount" name="paid_amount" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-control">
                        <option value="cash">Cash</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="easypaisa">EasyPaisa</option>
                        <option value="jazzcash">JazzCash</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button onclick="App.closeModal('payModal')" class="btn btn-secondary">Cancel</button>
            <button onclick="recordPayment()" class="btn btn-success"><i class="fas fa-check"></i> Record Payment</button>
        </div>
    </div>
</div>

<script>
function openPayModal(id, balance, total) {
    document.getElementById('payFeeId').value = id;
    document.getElementById('payAmount').value = balance;
    document.getElementById('payAmount').max = balance;
    document.getElementById('payInfo').innerHTML = `<strong>Balance Due: PKR ${balance.toLocaleString()}</strong><br>Total: PKR ${total.toLocaleString()}`;
    App.openModal('payModal');
}

async function recordPayment() {
    const fd = new FormData(document.getElementById('payForm'));
    const r = await fetch('<?= BASE_URL ?>coaching_admin/fees.php', {method:'POST',body:fd});
    const d = await r.json();
    App.toast(d.message, d.success?'success':'error');
    if (d.success) { App.closeModal('payModal'); setTimeout(()=>location.reload(),800); }
}

async function generateFees() {
    const fd = new FormData();
    fd.append('action','generate_monthly');
    fd.append('month', document.getElementById('genMonth').value);
    fd.append('year', document.getElementById('genYear').value);
    const r = await fetch('<?= BASE_URL ?>coaching_admin/fees.php', {method:'POST',body:fd});
    const d = await r.json();
    App.toast(d.message, d.success?'success':'error');
    if (d.success) { App.closeModal('generateFeesModal'); setTimeout(()=>location.reload(),1000); }
}

function deleteFee(id) {
    if (!confirm('Delete this fee record?')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('<?= BASE_URL ?>coaching_admin/fees.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{
        App.toast(d.message,d.success?'success':'error');
        if(d.success) setTimeout(()=>location.reload(),800);
    });
}

function printReceipt(id) {
    window.open('<?= BASE_URL ?>coaching_admin/fee_receipt.php?id='+id, '_blank', 'width=600,height=800');
}
</script>

<?php endPage();?>
