<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$stmt=$pdo->prepare("SELECT s.*,c.name as course_name,co.name as coaching_name,co.phone as coaching_phone,co.address as coaching_address,co.logo as coaching_logo FROM students s LEFT JOIN courses c ON c.id=s.course_id JOIN coachings co ON co.id=s.coaching_id WHERE s.coaching_id=? AND s.email=?");
$stmt->execute([$cid,$_SESSION['email']??'']);
$student=$stmt->fetch();

if (!$student) { echo '<h2 style="padding:40px;text-align:center;">Student record not found.</h2>'; exit; }

// Attendance %
$att=$pdo->prepare("SELECT COUNT(*) as total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) as present FROM attendance WHERE student_id=? AND coaching_id=?");
$att->execute([$student['id'],$cid]); $att=$att->fetch();
$att_pct=$att['total']>0?round($att['present']/$att['total']*100):0;

// Results average
$res=$pdo->prepare("SELECT AVG(percentage) as avg_pct, COUNT(*) as total FROM results WHERE student_id=? AND coaching_id=?");
$res->execute([$student['id'],$cid]); $res=$res->fetch();

startPage('My ID Card', htmlspecialchars($student['name'] ?? 'Student'));
?>

<style>
.id-card-container {
    max-width: 360px;
    margin: 0 auto;
    background: #f8fafc;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 25px 70px rgba(0,0,0,0.15);
}

.id-card {
    width: 100%;
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(0,0,0,0.1);
}

.card-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #1e3a5f 100%);
    padding: 24px 20px;
    position: relative;
    overflow: hidden;
    color: white;
}

.card-header::before {
    content: '';
    position: absolute;
    top: -25px;
    right: -25px;
    width: 140px;
    height: 140px;
    border-radius: 50%;
    background: rgba(99,102,241,0.12);
}

.card-header::after {
    content: '';
    position: absolute;
    bottom: -35px;
    left: -15px;
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: rgba(16,185,129,0.08);
}

.institution-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    position: relative;
    z-index: 2;
}

.logo-placeholder {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: white;
    flex-shrink: 0;
}

.inst-name {
    font-size: 14px;
    font-weight: 800;
    line-height: 1.3;
}

.inst-sub {
    font-size: 11px;
    opacity: 0.9;
}

.id-label {
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 8px;
    padding: 4px 12px;
    margin-left: 12px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.photo-section {
    padding: 24px 20px;
    background: white;
    display: flex;
    gap: 18px;
    align-items: flex-start;
    border-bottom: 1px solid #f1f5f9;
}

.student-photo {
    width: 90px;
    height: 90px;
    border-radius: 16px;
    object-fit: cover;
    border: 4px solid #f1f5f9;
    flex-shrink: 0;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.student-photo-placeholder {
    width: 90px;
    height: 90px;
    border-radius: 16px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 34px;
    font-weight: 900;
    color: white;
    flex-shrink: 0;
}

.student-name {
    font-size: 18px;
    font-weight: 800;
    color: #1e293b;
    margin-bottom: 4px;
    line-height: 1.2;
}

.student-details {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 6px;
}

.admission-no {
    font-size: 13px;
    font-weight: 700;
    color: #6366f1;
    margin-bottom: 8px;
}

.course-badge {
    background: #eff6ff;
    color: #1e40af;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.details-section {
    padding: 0 20px 20px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.detail-card {
    background: #f8fafc;
    border-radius: 12px;
    padding: 12px;
    border: 1px solid #f1f5f9;
}

.detail-label {
    font-size: 10px;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    margin-bottom: 2px;
    font-weight: 600;
}

.detail-value {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
}

.stats-section {
    padding: 0 20px 20px;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
}

.stat-card {
    text-align: center;
    background: #f8fafc;
    border-radius: 12px;
    padding: 12px 8px;
    border: 1px solid #f1f5f9;
}

.stat-number {
    font-size: 18px;
    font-weight: 800;
    margin-bottom: 2px;
}

.stat-label {
    font-size: 10px;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    font-weight: 600;
}

.card-footer {
    background: linear-gradient(135deg, #0f172a, #1e293b);
    padding: 16px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: white;
}

.validity-text {
    font-size: 11px;
    opacity: 0.9;
}

.validity-date {
    font-weight: 700;
    font-size: 12px;
    margin-bottom: 2px;
}

.qr-placeholder {
    width: 48px;
    height: 48px;
    background: rgba(255,255,255,0.1);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.no-print {
    display: flex;
    gap: 12px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}

.print-tip {
    background: white;
    padding: 16px;
    border-radius: 12px;
    border-left: 4px solid var(--primary);
    margin-top: 24px;
    text-align: center;
}

@media print {
    .no-print { display: none !important; }
    .id-card-container { box-shadow: none !important; }
    .sidebar, .topbar, .sidebar-overlay { display: none !important; }
    .page-content { padding: 0 !important; }
    .main-wrapper { padding: 0 !important; }
}
</style>

<div class="no-print">
    <button class="btn btn-primary" onclick="window.print()" style="padding: 12px 24px; font-weight: 600;">
        <i class="fas fa-print"></i> Print ID Card
    </button>
    <a href="<?= BASE_URL ?>student/dashboard.php" class="btn btn-secondary" style="padding: 12px 24px; font-weight: 600;">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
</div>

<div class="id-card-container">
    <div class="id-card">
        <div class="card-header">
            <div class="institution-row">
                <div class="logo-placeholder">
                    <?php if($student['coaching_logo']): ?>
                        <img src="<?= BASE_URL ?>super_admin/assets/uploads/logos/<?= htmlspecialchars($student['coaching_logo']) ?>" style="width:100%;height:100%;border-radius: inherit; object-fit: contain;">
                    <?php else: ?>
                        🎓
                    <?php endif; ?>
                </div>
                <div>
                    <div class="inst-name"><?= htmlspecialchars($student['coaching_name'] ?? 'E Record System') ?></div>
                    <?php if($student['coaching_address']): ?>
                        <div class="inst-sub"><?= htmlspecialchars(substr($student['coaching_address'], 0, 50)) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <span class="id-label">Student Identity Card</span>
        </div>
        
        <div class="photo-section">
            <?php if($student['photo']): ?>
                <img src="<?= BASE_URL ?>assets/uploads/<?= htmlspecialchars($student['photo']) ?>" class="student-photo" alt="Student Photo">
            <?php else: ?>
                <div class="student-photo-placeholder">
                    <?= strtoupper(substr($student['name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div class="student-info">
                <div class="student-name"><?= htmlspecialchars($student['name']) ?></div>
                <div class="student-details">S/o <?php if($student['father_name']): ?><?php echo htmlspecialchars($student['father_name']); ?><?php else: ?>N/A<?php endif; ?></div>
                <div class="admission-no">ID: <?php echo htmlspecialchars($student['admission_no'] ?? 'ADM-###'); ?></div>
                <span class="course-badge"><?php echo htmlspecialchars($student['course_name'] ?? 'General'); ?></span>
            </div>
        </div>
        
        <div class="details-section">
            <div class="detail-card">
                <div class="detail-label">CNIC / B-Form</div>
                <div class="detail-value"><?php echo $student['cnic'] ? htmlspecialchars($student['cnic']) : 'N/A'; ?></div>
            </div>
            <div class="detail-card">
                <div class="detail-label">Phone</div>
                <div class="detail-value"><?php echo $student['phone'] ? htmlspecialchars($student['phone']) : 'N/A'; ?></div>
            </div>
            <div class="detail-card">
                <div class="detail-label">Join Date</div>
                <div class="detail-value"><?php echo $student['admission_date'] ? date('d M Y', strtotime($student['admission_date'])) : 'N/A'; ?></div>
            </div>
            <div class="detail-card">
                <div class="detail-label">Status</div>
                <div class="detail-value" style="color: <?php echo $student['status'] === 'active' ? '#10b981' : '#ef4444'; ?>;"><?php echo ucfirst($student['status'] ?? 'Active'); ?></div>
            </div>
        </div>
        
        <div class="stats-section">
            <div class="stat-card">
                <div class="stat-number" style="color: <?php echo $att_pct >= 75 ? '#10b981' : '#ef4444'; ?>;"><?php echo $att_pct; ?>%</div>
                <div class="stat-label">Attendance</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #6366f1;"><?php echo $res['total'] ?? 0; ?></div>
                <div class="stat-label">Exams</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #f59e0b;"><?php echo $res['avg_pct'] ? round($res['avg_pct'],1) . '%' : '-'; ?></div>
                <div class="stat-label">Avg Score</div>
            </div>
        </div>
        
        <div class="card-footer">
            <div class="validity-text">
                <div class="validity-date">Valid Until: <?php echo date('d M Y', strtotime('+1 year')); ?></div>
                <?php if($student['coaching_phone']): ?>
                    <div><?php echo htmlspecialchars($student['coaching_phone']); ?></div>
                <?php endif; ?>
            </div>
            <div class="qr-placeholder">QR</div>
        </div>
    </div>
</div>

<div class="print-tip no-print">
    <p style="font-size: 13px; color: var(--text-secondary); margin: 0;">
        💡 <strong>Pro Tip:</strong> Use browser Print → Save as PDF. Set margins <strong>None/Minimum</strong> for perfect ID card.
    </p>
</div>

<?php endPage(); ?>
