<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', BASE_URL . 'index.php');

// Post-login subscription expiry check (extra safety)
$pdo_check = getPDO();
$cid_check = getCoachingId();
$coaching_info = $pdo_check->prepare("SELECT subscription_expires FROM coachings WHERE id=?");
$coaching_info->execute([$cid_check]);
$coaching_info = $coaching_info->fetch();
if ($coaching_info && $coaching_info['subscription_expires'] && strtotime($coaching_info['subscription_expires']) < time()) {
    logActivity('access_denied', 'Expired subscription access attempt to dashboard');
    session_destroy();
    header('Location: ' . BASE_URL . 'index.php?expired=1');
    exit;
}

$pdo = getPDO();
$cid = getCoachingId();

// Dashboard Stats
$stats = [];
$stats['students'] = $pdo->prepare("SELECT COUNT(*) FROM students WHERE coaching_id=? AND status='active'");
$stats['students']->execute([$cid]);
$stats['students'] = $stats['students']->fetchColumn();

$stats['teachers'] = $pdo->prepare("SELECT COUNT(*) FROM teachers WHERE coaching_id=? AND status='active'");
$stats['teachers']->execute([$cid]);
$stats['teachers'] = $stats['teachers']->fetchColumn();

$stats['courses'] = $pdo->prepare("SELECT COUNT(*) FROM courses WHERE coaching_id=? AND status='active'");
$stats['courses']->execute([$cid]);
$stats['courses'] = $stats['courses']->fetchColumn();

// Fee stats this month
$fee_month = date('Y-m');
$stmt = $pdo->prepare("SELECT SUM(amount) as total, SUM(paid_amount) as collected FROM fees WHERE coaching_id=? AND DATE_FORMAT(created_at,'%Y-%m')=?");
$stmt->execute([$cid, $fee_month]);
$fee_stats = $stmt->fetch();

// Attendance today
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE coaching_id=? AND date=? AND status='present'");
$stmt->execute([$cid, $today]);
$present_today = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE coaching_id=? AND date=?");
$stmt->execute([$cid, $today]);
$total_marked = $stmt->fetchColumn();

// Recent students
$stmt = $pdo->prepare("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.coaching_id=? ORDER BY s.created_at DESC LIMIT 6");
$stmt->execute([$cid]);
$recent_students = $stmt->fetchAll();

// Fee pending alert
$stmt = $pdo->prepare("SELECT COUNT(*) FROM fees WHERE coaching_id=? AND status IN('pending','overdue')");
$stmt->execute([$cid]);
$pending_fees = $stmt->fetchColumn();

// Monthly attendance trend
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(date,'%b') as month,
           SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present,
           COUNT(*) as total
    FROM attendance WHERE coaching_id=? AND date >= DATE_SUB(NOW(),INTERVAL 6 MONTH)
    GROUP BY YEAR(date), MONTH(date) ORDER BY date
");
$stmt->execute([$cid]);
$att_trend = $stmt->fetchAll();

// Fee collection trend  
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(created_at,'%b') as month, SUM(paid_amount) as collected
    FROM fees WHERE coaching_id=? AND created_at >= DATE_SUB(NOW(),INTERVAL 6 MONTH)
    GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY created_at
");
$stmt->execute([$cid]);
$fee_trend = $stmt->fetchAll();

// Top performing students
$stmt = $pdo->prepare("
    SELECT s.name, AVG(r.percentage) as avg_pct, COUNT(r.id) as exams
    FROM results r JOIN students s ON s.id=r.student_id
    WHERE r.coaching_id=?
    GROUP BY r.student_id ORDER BY avg_pct DESC LIMIT 5
");
$stmt->execute([$cid]);
$top_students = $stmt->fetchAll();

// Notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE coaching_id=? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$cid]);
$notifications = $stmt->fetchAll();

// Subscription expiry check
$coaching_info = $pdo->prepare("SELECT subscription_expires, subscription_plan FROM coachings WHERE id=?");
$coaching_info->execute([$cid]);
$coaching_info = $coaching_info->fetch();
$sub_days_left = null;
$sub_alert = null;
if ($coaching_info && $coaching_info['subscription_expires']) {
    $sub_days_left = (int)ceil((strtotime($coaching_info['subscription_expires']) - time()) / 86400);
    if ($sub_days_left <= 5) {
        if ($sub_days_left <= 0) $sub_alert = ['level'=>'danger', 'msg'=>'⚠️ Your E Record subscription has <strong>EXPIRED</strong>! Please contact support immediately to renew.'];
        elseif ($sub_days_left === 1) $sub_alert = ['level'=>'danger', 'msg'=>'🚨 Your subscription expires <strong>TOMORROW</strong>! Contact support to renew now.'];
        else $sub_alert = ['level'=>'warning', 'msg'=>"⚠️ Your subscription expires in <strong>{$sub_days_left} days</strong> (on " . date('d M Y', strtotime($coaching_info['subscription_expires'])) . "). Please renew soon."];
    }
}

// System notifications for this coaching
// $sys_notifs = $pdo->prepare("SELECT * FROM system_notifications WHERE coaching_id=? AND is_read=0 ORDER BY created_at DESC LIMIT 3");
$sys_notifs = []; // Temporary disable until table imported

startPage('Dashboard', 'Welcome back, ' . ($_SESSION['name'] ?? 'Admin'));
?>

<div class="breadcrumb">
    <i class="fas fa-home"></i>
    <span class="separator">/</span>
    <span class="current">Dashboard</span>
</div>

<!-- Subscription Expiry Alert -->
<?php if ($sub_alert): ?>
<div class="alert alert-<?= $sub_alert['level'] ?> animate" style="margin-bottom:20px;display:flex;align-items:center;gap:12px;justify-content:space-between;flex-wrap:wrap;">
    <div><?= $sub_alert['msg'] ?></div>
    <div style="font-size:12px;color:inherit;opacity:0.8;">Please contact E Record support for renewal.</div>
</div>
<?php endif; ?>

<!-- System Notifications (subscription alerts) -->
<?php if (!empty($sys_notifs)): foreach($sys_notifs as $sn): ?>
<div class="alert alert-<?= strpos($sn['title'],'URGENT') !== false ? 'danger' : (strpos($sn['title'],'Renew') !== false || strpos($sn['type'],'renewed') !== false ? 'success' : 'warning') ?> animate" style="margin-bottom:12px;font-size:13px;">
    <i class="fas fa-<?= $sn['type']==='subscription_renewed'?'check-circle':($sub_days_left<=1?'exclamation-circle':'bell') ?>"></i>
    <strong><?= htmlspecialchars($sn['title']) ?></strong> &mdash; <?= nl2br(htmlspecialchars(substr($sn['message'],0,160))) ?>
    <button onclick="markSysRead(<?=$sn['id']?>)" style="float:right;background:none;border:none;cursor:pointer;font-size:16px;color:inherit;opacity:0.7;" title="Dismiss">×</button>
</div>
<?php endforeach; endif; ?>

<!-- Main Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:24px;">
    <div class="stat-card primary animate">
        <div class="stat-icon primary"><i class="fas fa-user-graduate"></i></div>
        <div class="stat-value" data-counter="<?= $stats['students'] ?>"><?= $stats['students'] ?></div>
        <div class="stat-label">Active Students</div>
        <div class="stat-change up"><i class="fas fa-arrow-up"></i> This session</div>
    </div>
    <div class="stat-card success animate">
        <div class="stat-icon success"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-value" data-counter="<?= $stats['teachers'] ?>"><?= $stats['teachers'] ?></div>
        <div class="stat-label">Active Teachers</div>
        <div class="stat-change up"><i class="fas fa-circle"></i> All active</div>
    </div>
    <div class="stat-card info animate">
        <div class="stat-icon info"><i class="fas fa-book"></i></div>
        <div class="stat-value" data-counter="<?= $stats['courses'] ?>"><?= $stats['courses'] ?></div>
        <div class="stat-label">Active Courses</div>
        <div class="stat-change up"><i class="fas fa-circle"></i> Running</div>
    </div>
    <div class="stat-card warning animate">
        <div class="stat-icon warning"><i class="fas fa-money-bill-wave"></i></div>
        <div class="stat-value">PKR <?= number_format($fee_stats['collected'] ?? 0) ?></div>
        <div class="stat-label">Fee Collected (This Month)</div>
        <div class="stat-change <?= ($pending_fees > 0) ? 'down' : 'up' ?>">
            <i class="fas fa-<?= ($pending_fees > 0) ? 'exclamation-triangle' : 'check' ?>"></i>
            <?= $pending_fees ?> pending dues
        </div>
    </div>
    <div class="stat-card danger animate">
        <div class="stat-icon danger"><i class="fas fa-clipboard-check"></i></div>
        <div class="stat-value"><?= $present_today ?>/<?= $stats['students'] ?></div>
        <div class="stat-label">Today's Attendance</div>
        <div class="stat-change <?= ($total_marked > 0 && $present_today/$stats['students'] > 0.7) ? 'up' : 'down' ?>">
            <i class="fas fa-arrow-<?= ($total_marked > 0) ? 'up' : 'right' ?>"></i>
            <?= $stats['students'] > 0 ? round(($present_today / max($stats['students'], 1)) * 100) : 0 ?>% present
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:24px;">
<a href="students.php?action=add" class="btn btn-primary">
        <i class="fas fa-user-plus"></i> Add Student
    </a>
    <a href="attendance.php" class="btn btn-success">
        <i class="fas fa-clipboard-check"></i> Mark Attendance
    </a>
    <a href="fees.php?action=add" class="btn btn-warning" style="color:white;">
        <i class="fas fa-plus"></i> Add Fee Entry
    </a>
    <a href="exams.php?action=add" class="btn btn-info" style="color:white;">
        <i class="fas fa-file-alt"></i> Create Exam
    </a>
    <a href="notifications.php" class="btn btn-secondary">
        <i class="fas fa-bell"></i> Send Notification
    </a>
</div>

<div style="display:grid;grid-template-columns:3fr 2fr;gap:24px;margin-bottom:24px;">
    <!-- Attendance Chart -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-area"></i> Attendance Trend (6 Months)</div>
            <a href="attendance.php" class="btn btn-outline-primary btn-sm">View Details</a>
        </div>
        <div class="card-body">
            <canvas id="attChart" height="100"></canvas>
        </div>
    </div>
    
    <!-- Fee Collection Chart -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-bar"></i> Fee Collection</div>
            <a href="fees.php" class="btn btn-outline-primary btn-sm">View All</a>
        </div>
        <div class="card-body">
            <canvas id="feeChart" height="150"></canvas>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px;">
    <!-- Recent Students -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-users"></i> Recent Admissions</div>
            <a href="students.php" class="btn btn-outline-primary btn-sm">View All</a>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Course</th>
                        <th>Status</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_students)): ?>
                    <tr><td colspan="4" class="text-center" style="padding:30px;color:var(--text-secondary);">No students yet</td></tr>
                    <?php else: ?>
                    <?php foreach ($recent_students as $s): ?>
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <div class="avatar avatar-sm" style="background:<?= ['#6366f1','#10b981','#f59e0b','#ef4444','#3b82f6'][crc32($s['name'])%5] ?>;">
                                    <?= strtoupper(substr($s['name'],0,1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight:600;font-size:13.5px;"><?= htmlspecialchars($s['name']) ?></div>
                                    <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars($s['admission_no'] ?? '') ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span style="font-size:12.5px;"><?= htmlspecialchars($s['course_name'] ?? 'N/A') ?></span></td>
                        <td><span class="badge badge-<?= $s['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($s['status']) ?></span></td>
                        <td style="font-size:12px;color:var(--text-secondary);"><?= date('d M', strtotime($s['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Top Students & Notifications -->
    <div style="display:flex;flex-direction:column;gap:24px;">
        <div class="card animate">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-trophy"></i> Top Performers</div>
            </div>
            <div class="card-body" style="padding:12px 16px;">
                <?php if (empty($top_students)): ?>
                <div class="empty-state" style="padding:24px 10px;">
                    <div style="font-size:28px;color:#cbd5e1;margin-bottom:8px;">🏆</div>
                    <div style="font-size:13px;color:var(--text-secondary);">No exam results yet</div>
                </div>
                <?php else: ?>
                <?php foreach ($top_students as $i => $s): ?>
                <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                    <div style="width:24px;height:24px;border-radius:50%;background:<?= ['#f59e0b','#94a3b8','#cd7c5e','#6366f1','#10b981'][$i] ?>;color:white;font-size:11px;font-weight:700;display:flex;align-items:center;justify-content:center;">
                        <?= $i + 1 ?>
                    </div>
                    <div style="flex:1;">
                        <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($s['name']) ?></div>
                        <div style="font-size:11px;color:var(--text-secondary);"><?= $s['exams'] ?> exams taken</div>
                    </div>
                    <div style="font-size:14px;font-weight:700;color:var(--success);"><?= round($s['avg_pct'], 1) ?>%</div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card animate">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-bell"></i> Recent Alerts</div>
                <a href="notifications.php" class="btn btn-sm btn-secondary">All</a>
            </div>
            <div style="padding:8px 0;">
                <?php if ($pending_fees > 0): ?>
                <div class="notification-item unread">
                    <div style="width:32px;height:32px;background:#fef3c7;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-money-bill-wave" style="color:#d97706;font-size:13px;"></i>
                    </div>
                    <div>
                        <div style="font-size:13px;font-weight:600;"><?= $pending_fees ?> Fee(s) Pending</div>
                        <div style="font-size:11px;color:var(--text-secondary);">Action required</div>
                    </div>
                </div>
                <?php endif; ?>
                <?php foreach ($notifications as $n): ?>
                <div class="notification-item">
                    <div style="width:32px;height:32px;background:var(--primary-light);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-bell" style="color:var(--primary);font-size:13px;"></i>
                    </div>
                    <div>
                        <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($n['title']) ?></div>
                        <div style="font-size:11px;color:var(--text-secondary);"><?= timeAgo($n['created_at']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($notifications) && $pending_fees === 0): ?>
                <div class="empty-state" style="padding:24px 10px;">
                    <div style="font-size:13px;color:var(--text-secondary);">No notifications</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const attData = <?= json_encode($att_trend) ?>;
const feeData = <?= json_encode($fee_trend) ?>;

// Attendance Chart
if (typeof Chart !== 'undefined') {
    new Chart(document.getElementById('attChart').getContext('2d'), {
        type: 'line',
        data: {
            labels: attData.map(d => d.month) || [],
            datasets: [
                {
                    label: 'Present',
                    data: attData.map(d => d.present),
                    borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,0.08)',
                    borderWidth: 2.5, fill: true, tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
        }
    });
}

// Fee Chart
if (typeof Chart !== 'undefined' && document.getElementById('feeChart')) {
    new Chart(document.getElementById('feeChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: feeData.map(d => d.month) || [],
            datasets: [{
                label: 'Collected',
                data: feeData.map(d => d.collected),
                backgroundColor: 'rgba(99,102,241,0.8)',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { color: '#f1f5f9' } }, x: { grid: { display: false } } }
        }
    });
}
</script>


<script>
async function markSysRead(id) {
    try {
        const fd = new FormData();
        fd.append('id', id);
        await fetch('/api/mark_sys_notif_read.php', {method:'POST', body:fd});
    } catch(e){}
    document.querySelectorAll('.alert').forEach(a => {
        const btn = a.querySelector('button[onclick]');
        if (btn && btn.getAttribute('onclick') === `markSysRead(${id})`) {
            a.style.transition = 'opacity 0.3s';
            a.style.opacity = '0';
            setTimeout(() => a.remove(), 300);
        }
    });
}
</script>

<?php endPage(); ?>

