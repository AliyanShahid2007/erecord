<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('super_admin', BASE_URL . 'index.php');

$pdo = getPDO();

// Stats
$total_coachings = $pdo->query("SELECT COUNT(*) FROM coachings")->fetchColumn();
$active_coachings = $pdo->query("SELECT COUNT(*) FROM coachings WHERE status='active'")->fetchColumn();
$total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$total_teachers = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();

// Recent coachings
$recent_coachings = $pdo->query("SELECT * FROM coachings ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Monthly signups - last 6 months
$monthly_data = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(*) as count 
    FROM coachings 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY created_at
")->fetchAll();

startPage('Super Admin Dashboard', 'System Overview & Management');
?>

<div class="breadcrumb">
    <i class="fas fa-home"></i>
    <span class="separator">/</span>
    <span class="current">Dashboard</span>
</div>

<!-- Stats Row -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:28px;">
    <div class="stat-card primary animate">
        <div class="stat-icon primary"><i class="fas fa-school"></i></div>
        <div class="stat-value" data-counter="<?= $total_coachings ?>"><?= $total_coachings ?></div>
        <div class="stat-label">Total Coaching Centers</div>
        <div class="stat-change up"><i class="fas fa-arrow-up"></i> All registered</div>
    </div>
    <div class="stat-card success animate">
        <div class="stat-icon success"><i class="fas fa-check-circle"></i></div>
        <div class="stat-value" data-counter="<?= $active_coachings ?>"><?= $active_coachings ?></div>
        <div class="stat-label">Active Coaching Centers</div>
        <div class="stat-change up"><i class="fas fa-arrow-up"></i> Currently active</div>
    </div>
    <div class="stat-card info animate">
        <div class="stat-icon info"><i class="fas fa-user-graduate"></i></div>
        <div class="stat-value" data-counter="<?= $total_students ?>"><?= $total_students ?></div>
        <div class="stat-label">Total Students</div>
        <div class="stat-change up"><i class="fas fa-arrow-up"></i> Across all centers</div>
    </div>
    <div class="stat-card warning animate">
        <div class="stat-icon warning"><i class="fas fa-chalkboard-teacher"></i></div>
        <div class="stat-value" data-counter="<?= $total_teachers ?>"><?= $total_teachers ?></div>
        <div class="stat-label">Total Teachers</div>
        <div class="stat-change up"><i class="fas fa-arrow-up"></i> Across all centers</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px;">
    <!-- Chart -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-chart-line"></i> Coaching Registrations (Last 6 Months)</div>
            <a href="/super_admin/coachings.php" class="btn btn-outline-primary btn-sm">View All</a>
        </div>
        <div class="card-body">
            <canvas id="registrationChart" height="120"></canvas>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="card animate">
        <div class="card-header">
            <div class="card-title"><i class="fas fa-pie-chart"></i> Status Overview</div>
        </div>
        <div class="card-body">
            <canvas id="statusChart" height="200"></canvas>
            <div style="margin-top:16px;">
                <?php
                $statuses = $pdo->query("SELECT status, COUNT(*) as count FROM coachings GROUP BY status")->fetchAll();
                $colors = ['active' => '#10b981', 'inactive' => '#94a3b8', 'suspended' => '#ef4444'];
                foreach ($statuses as $s):
                ?>
                <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f1f5f9;">
                    <span style="display:flex;align-items:center;gap:8px;font-size:13px;">
                        <span style="width:10px;height:10px;border-radius:50%;background:<?= $colors[$s['status']] ?? '#6366f1' ?>"></span>
                        <?= ucfirst($s['status']) ?>
                    </span>
                    <strong><?= $s['count'] ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Coaching Centers Table -->
<div class="card animate">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-school"></i> Coaching Centers</div>
        <div style="display:flex;gap:10px;align-items:center;">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" placeholder="Search coachings..." data-search="coachingsTable">
            </div>
            <a href="<?= BASE_URL ?>/super_admin/add_coaching.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add New
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table" id="coachingsTable">
            <thead>
                <tr>
                    <th>Coaching Center</th>
                    <th>Contact</th>
                    <th>Plan</th>
                    <th>Status</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_coachings)): ?>
                <tr><td colspan="6">
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="fas fa-school"></i></div>
                        <h4>No Coaching Centers Yet</h4>
                        <p>Start by adding your first coaching center.</p>
                        <a href="/super_admin/add_coaching.php" class="btn btn-primary btn-sm">Add Coaching Center</a>
                    </div>
                </td></tr>
                <?php else: ?>
                <?php foreach ($recent_coachings as $c): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="avatar avatar-md" style="background:var(--primary);border-radius:10px;">
                                <i class="fas fa-school" style="font-size:18px;"></i>
                            </div>
                            <div>
                                <div style="font-weight:600;"><?= htmlspecialchars($c['name']) ?></div>
                                <div style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($c['city'] ?? '') ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:13px;"><?= htmlspecialchars($c['email']) ?></div>
                        <div style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($c['phone'] ?? '') ?></div>
                    </td>
                    <td>
                        <?php
                        $planColors = ['basic' => 'info', 'standard' => 'warning', 'premium' => 'success'];
                        $plan = $c['subscription_plan'];
                        ?>
                        <span class="badge badge-<?= $planColors[$plan] ?? 'secondary' ?>">
                            <?= strtoupper($plan) ?>
                        </span>
                    </td>
                    <td>
                        <?php $statusColors = ['active' => 'success', 'inactive' => 'secondary', 'suspended' => 'danger']; ?>
                        <span class="badge badge-<?= $statusColors[$c['status']] ?>">
                            <?= ucfirst($c['status']) ?>
                        </span>
                    </td>
                    <td style="font-size:13px;color:var(--text-secondary);">
                        <?= date('d M Y', strtotime($c['created_at'])) ?>
                    </td>
                    <td>
                        <div class="btn-group">
<a href="<?= BASE_URL ?>super_admin/edit_coaching.php?id=<?= $c['id'] ?>" class="btn btn-outline-primary btn-sm btn-icon" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button onclick="toggleCoachingStatus(<?= $c['id'] ?>, '<?= $c['status'] ?>')" 
                                    class="btn btn-sm btn-icon <?= $c['status'] === 'active' ? 'btn-warning' : 'btn-success' ?>" 
                                    title="<?= $c['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                <i class="fas fa-<?= $c['status'] === 'active' ? 'ban' : 'check' ?>"></i>
                            </button>
                            <button onclick="confirmDelete('<?= BASE_URL ?>api/delete_coaching.php?id=<?= $c['id'] ?>')" 
                                    class="btn btn-outline-danger btn-sm btn-icon" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Registration Chart
const ctx1 = document.getElementById('registrationChart').getContext('2d');
const monthData = <?= json_encode($monthly_data) ?>;
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: monthData.length ? monthData.map(d => d.month) : ['Jan','Feb','Mar','Apr','May','Jun'],
        datasets: [{
            label: 'New Registrations',
            data: monthData.length ? monthData.map(d => d.count) : [0,0,0,0,0,0],
            borderColor: '#6366f1',
            backgroundColor: 'rgba(99,102,241,0.08)',
            borderWidth: 2.5,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#6366f1',
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false } }
        }
    }
});

// Status Chart
const ctx2 = document.getElementById('statusChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Active', 'Inactive', 'Suspended'],
        datasets: [{
            data: [<?= $active_coachings ?>, <?= $total_coachings - $active_coachings ?>, 0],
            backgroundColor: ['#10b981','#94a3b8','#ef4444'],
            borderWidth: 0,
            hoverOffset: 4
        }]
    },
    options: {
        responsive: true,
        cutout: '70%',
        plugins: { legend: { display: false } }
    }
});

function toggleCoachingStatus(id, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    if (confirm(`Are you sure you want to ${newStatus === 'active' ? 'activate' : 'deactivate'} this coaching?`)) {
fetch('<?= BASE_URL ?>api/toggle_coaching.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({id, status: newStatus})
        }).then(r => r.json()).then(data => {
            if (typeof App !== 'undefined' && App.toast) App.toast(data.message, data.success ? 'success' : 'error');
            else alert(data.message);
            if (data.success) setTimeout(() => location.reload(), 800);
        });
    }
}
</script>

<?php endPage(); ?>
