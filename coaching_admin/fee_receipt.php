<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
requireRole(['coaching_admin','student'], '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare("SELECT f.*,s.name as student_name,s.admission_no,s.phone as student_phone,s.address as student_address,s.father_name,c.name as course_name,co.name as coaching_name,co.phone as coaching_phone,co.address as coaching_address,co.logo FROM fees f JOIN students s ON s.id=f.student_id LEFT JOIN courses c ON c.id=f.course_id LEFT JOIN coachings co ON co.id=f.coaching_id WHERE f.id=? AND f.coaching_id=?");
$stmt->execute([$id,$cid]);
$fee=$stmt->fetch();

if (!$fee) { echo '<h2 style="text-align:center;padding:40px;">Fee record not found.</h2>'; exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Receipt - <?=htmlspecialchars($fee['receipt_no']??'RCP')?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing:border-box; margin:0; padding:0; }
        body { font-family:'Inter',Arial,sans-serif; background:#f1f5f9; padding:20px; }
        .receipt-wrapper { max-width:580px; margin:0 auto; }
        .no-print { margin-bottom:16px; display:flex; gap:10px; }
        .btn { padding:8px 20px; border:none; border-radius:8px; cursor:pointer; font-size:13px; font-weight:600; display:inline-flex; align-items:center; gap:6px; }
        .btn-primary { background:#6366f1; color:white; }
        .btn-secondary { background:#64748b; color:white; }
        
        .receipt { background:white; border-radius:16px; overflow:hidden; box-shadow:0 10px 40px rgba(0,0,0,0.1); }
        
        .receipt-header { background:linear-gradient(135deg,#1e293b 0%,#334155 100%); color:white; padding:28px 32px; }
        .logo-row { display:flex; align-items:center; gap:14px; margin-bottom:16px; }
        .logo-icon { width:48px; height:48px; background:#6366f1; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:22px; }
        .center-name { font-size:20px; font-weight:800; }
        .center-sub { font-size:12px; color:rgba(255,255,255,0.6); margin-top:2px; }
        .receipt-meta { display:flex; justify-content:space-between; align-items:flex-end; }
        .receipt-title { font-size:14px; color:rgba(255,255,255,0.7); text-transform:uppercase; letter-spacing:0.1em; }
        .receipt-no { font-size:22px; font-weight:800; }
        .receipt-date { font-size:12px; color:rgba(255,255,255,0.5); margin-top:2px; }
        
        .status-bar { padding:10px 32px; text-align:center; font-weight:700; font-size:14px; text-transform:uppercase; letter-spacing:0.05em; }
        .status-paid { background:#d1fae5; color:#065f46; }
        .status-pending { background:#fef3c7; color:#92400e; }
        .status-partial { background:#dbeafe; color:#1e40af; }
        .status-overdue { background:#fee2e2; color:#991b1b; }
        
        .receipt-body { padding:24px 32px; }
        
        .info-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:24px; padding-bottom:24px; border-bottom:2px dashed #e2e8f0; }
        .info-block h4 { font-size:10px; color:#94a3b8; text-transform:uppercase; letter-spacing:0.08em; margin-bottom:6px; }
        .info-block .val { font-size:14px; font-weight:600; color:#1e293b; }
        .info-block .sub { font-size:12px; color:#64748b; margin-top:2px; }
        
        .fee-table { width:100%; border-collapse:collapse; margin-bottom:24px; }
        .fee-table th { background:#f8fafc; font-size:11px; text-transform:uppercase; letter-spacing:0.05em; color:#64748b; padding:10px 14px; text-align:left; border-bottom:1px solid #e2e8f0; }
        .fee-table td { padding:10px 14px; border-bottom:1px solid #f1f5f9; font-size:13px; }
        .fee-table .total-row td { font-weight:700; font-size:14px; background:#f8fafc; padding:12px 14px; }
        .fee-table .paid-row td { color:#065f46; font-weight:700; }
        .fee-table .balance-row td { color:#dc2626; font-weight:700; font-size:15px; }
        
        .payment-info { background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:14px; margin-bottom:24px; }
        .payment-info h4 { font-size:12px; color:#065f46; font-weight:700; margin-bottom:8px; }
        .payment-info p { font-size:13px; color:#166534; }
        
        .receipt-footer { padding:20px 32px; background:#f8fafc; border-top:1px solid #e2e8f0; text-align:center; }
        .receipt-footer p { font-size:12px; color:#94a3b8; }
        .receipt-footer .thank-you { font-size:16px; font-weight:700; color:#1e293b; margin-bottom:4px; }
        
        .watermark { font-size:80px; font-weight:900; color:rgba(16,185,129,0.05); position:absolute; top:50%; left:50%; transform:translate(-50%,-50%) rotate(-30deg); pointer-events:none; white-space:nowrap; text-transform:uppercase; }
        
        @media print {
            body { background:white; padding:0; }
            .no-print { display:none!important; }
            .receipt { box-shadow:none; }
        }
    </style>
</head>
<body>
<div class="receipt-wrapper">
    <div class="no-print">
        <button class="btn btn-primary" onclick="window.print()">🖨️ Print Receipt</button>
        <button class="btn btn-secondary" onclick="window.close()">✕ Close</button>
    </div>
    
    <div class="receipt" style="position:relative;overflow:hidden;">
        <?php if($fee['status']==='paid'):?>
        <div class="watermark">PAID</div>
        <?php endif;?>
        
        <!-- Header -->
        <div class="receipt-header">
            <div class="logo-row">
                <div class="logo-icon">🎓</div>
                <div>
                    <div class="center-name"><?=htmlspecialchars($fee['coaching_name']??'E Record System')?></div>
                    <?php if($fee['coaching_address']):?>
                    <div class="center-sub"><i>📍</i> <?=htmlspecialchars($fee['coaching_address'])?></div>
                    <?php endif;?>
                    <?php if($fee['coaching_phone']):?>
                    <div class="center-sub"><i>📞</i> <?=htmlspecialchars($fee['coaching_phone'])?></div>
                    <?php endif;?>
                </div>
            </div>
            <div class="receipt-meta">
                <div>
                    <div class="receipt-title">Fee Receipt</div>
                    <div class="receipt-no"><?=htmlspecialchars($fee['receipt_no']??'RCP-'.$fee['id'])?></div>
                </div>
                <div style="text-align:right;">
                    <div class="receipt-date">Issue Date</div>
                    <div style="font-weight:700;font-size:14px;"><?=date('d M Y')?></div>
                    <?php if($fee['paid_date']):?>
                    <div class="receipt-date">Paid On: <?=date('d M Y',strtotime($fee['paid_date']))?></div>
                    <?php endif;?>
                </div>
            </div>
        </div>
        
        <!-- Status Bar -->
        <div class="status-bar status-<?=$fee['status']?>">
            <?php
            $icons=['paid'=>'✅','pending'=>'⏳','partial'=>'🔄','overdue'=>'❌'];
            echo ($icons[$fee['status']]??'•').' '.strtoupper($fee['status']);
            ?>
        </div>
        
        <!-- Body -->
        <div class="receipt-body">
            <!-- Student & Payment Info -->
            <div class="info-grid">
                <div class="info-block">
                    <h4>👤 Student Information</h4>
                    <div class="val"><?=htmlspecialchars($fee['student_name'])?></div>
                    <div class="sub">Adm. No: <?=htmlspecialchars($fee['admission_no']??'N/A')?></div>
                    <?php if($fee['father_name']):?>
                    <div class="sub">F/N: <?=htmlspecialchars($fee['father_name'])?></div>
                    <?php endif;?>
                    <?php if($fee['student_phone']):?>
                    <div class="sub">📞 <?=htmlspecialchars($fee['student_phone'])?></div>
                    <?php endif;?>
                </div>
                <div class="info-block">
                    <h4>📚 Course & Period</h4>
                    <div class="val"><?=htmlspecialchars($fee['course_name']??'N/A')?></div>
                    <div class="sub"><?=htmlspecialchars($fee['month'].' '.$fee['year'])?></div>
                    <div class="sub">Type: <?=ucwords(str_replace('_',' ',$fee['fee_type']??'monthly'))?></div>
                    <?php if($fee['due_date']):?>
                    <div class="sub" style="color:<?=strtotime($fee['due_date'])<time()&&$fee['status']!=='paid'?'#dc2626':'inherit'?>;">Due: <?=date('d M Y',strtotime($fee['due_date']))?></div>
                    <?php endif;?>
                </div>
            </div>
            
            <!-- Fee Breakdown -->
            <table class="fee-table">
                <thead>
                    <tr><th>Description</th><th style="text-align:right;">Amount</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Monthly Tuition Fee — <?=htmlspecialchars($fee['month'].' '.$fee['year'])?></td>
                        <td style="text-align:right;font-weight:600;">PKR <?=number_format($fee['amount'],2)?></td>
                    </tr>
                    <?php $late_fee=(float)($fee['late_fee']??0); if($late_fee>0):?>
                    <tr>
                        <td style="color:#dc2626;"><i>⚠️</i> Late Fee (After 10th of Month)</td>
                        <td style="text-align:right;color:#dc2626;font-weight:600;">+ PKR <?=number_format($late_fee,2)?></td>
                    </tr>
                    <?php endif;?>
                    <?php if($fee['discount']>0):?>
                    <tr>
                        <td style="color:#10b981;">Discount Applied</td>
                        <td style="text-align:right;color:#10b981;font-weight:600;">- PKR <?=number_format($fee['discount'],2)?></td>
                    </tr>
                    <?php endif;?>
                    <tr class="total-row">
                        <td>Net Payable Amount</td>
                        <td style="text-align:right;">PKR <?=number_format($fee['amount']+$late_fee-$fee['discount'],2)?></td>
                    </tr>
                    <?php $net_amount=$fee['amount']+$late_fee-$fee['discount']; if($fee['paid_amount']>0):?>
                    <tr class="paid-row">
                        <td>✅ Amount Paid</td>
                        <td style="text-align:right;">PKR <?=number_format($fee['paid_amount'],2)?></td>
                    </tr>
                    <?php $balance=max(0,$net_amount-$fee['paid_amount']);
                    if($balance>0):?>
                    <tr class="balance-row">
                        <td>⚠️ Remaining Balance</td>
                        <td style="text-align:right;">PKR <?=number_format($balance,2)?></td>
                    </tr>
                    <?php endif;?>
                    <?php endif;?>
                </tbody>
            </table>
            
            <!-- Payment Method -->
            <?php if($fee['payment_method']&&$fee['paid_amount']>0):?>
            <div class="payment-info">
                <h4>💳 Payment Details</h4>
                <p>Method: <?=ucwords(str_replace('_',' ',$fee['payment_method']))?> &nbsp;|&nbsp; 
                   Paid: PKR <?=number_format($fee['paid_amount'],2)?> &nbsp;|&nbsp;
                   Date: <?=$fee['paid_date']?date('d M Y',strtotime($fee['paid_date'])):'N/A'?></p>
            </div>
            <?php endif;?>
        </div>
        
        <!-- Footer -->
        <div class="receipt-footer">
            <div class="thank-you">Thank You! 🙏</div>
            <p>This is a computer-generated receipt. No signature required.</p>
            <p style="margin-top:4px;">Generated on <?=date('d M Y, h:i A')?> &mdash; E Record System</p>
        </div>
    </div>
</div>
</body>
</html>
