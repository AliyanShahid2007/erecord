<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('super_admin', '/index.php');
$pdo=getPDO();

$coachings=$pdo->query("SELECT c.*, (SELECT COUNT(*) FROM students WHERE coaching_id=c.id) as students, (SELECT COUNT(*) FROM teachers WHERE coaching_id=c.id) as teachers FROM coachings c ORDER BY c.created_at DESC")->fetchAll();

startPage('Coaching Centers','All registered coaching centers');
?>
<div class="page-header">
    <div class="page-header-left"><h2><i class="fas fa-school" style="color:var(--primary);margin-right:8px;"></i>Coaching Centers</h2><p><?=count($coachings)?> total registered</p></div>
<a href="add_coaching.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Coaching</a>
</div>

<div class="card">
    <div class="card-header">
        <div></div>
        <div class="search-box"><i class="fas fa-search search-icon"></i><input type="text" placeholder="Search..." data-search="coachTable"></div>
    </div>
    <div class="table-responsive">
        <table class="custom-table" id="coachTable">
            <thead><tr><th>Coaching Center</th><th>Contact</th><th>Students</th><th>Teachers</th><th>Plan</th><th>Expires</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach($coachings as $c):
                $days_left = $c['subscription_expires'] ? (int)ceil((strtotime($c['subscription_expires']) - time()) / 86400) : null;
                $exp_class = '';
                if ($days_left !== null) {
                    if ($days_left <= 1) $exp_class = 'color:var(--danger);font-weight:800;';
                    elseif ($days_left <= 3) $exp_class = 'color:var(--danger);font-weight:700;';
                    elseif ($days_left <= 5) $exp_class = 'color:var(--warning);font-weight:700;';
                }
                ?>
                <tr>
                    <td>
                        <div style="font-weight:700;"><?=htmlspecialchars($c['name'])?></div>
                        <div style="font-size:11px;color:var(--text-secondary);"><?=htmlspecialchars($c['city']??'')?></div>
                    </td>
                    <td>
                        <div style="font-size:13px;"><?=htmlspecialchars($c['email'])?></div>
                        <div style="font-size:12px;color:var(--text-secondary);"><?=htmlspecialchars($c['phone']??'')?></div>
                    </td>
                    <td><span class="badge badge-info"><?=$c['students']?></span></td>
                    <td><span class="badge badge-primary"><?=$c['teachers']?></span></td>
                    <td><span class="badge badge-<?=['basic'=>'info','standard'=>'warning','premium'=>'success'][$c['subscription_plan']]?>"><?=strtoupper($c['subscription_plan'])?></span></td>
                    <td style="font-size:12px;">
                        <?php if($c['subscription_expires']): ?>
                        <div style="<?=$exp_class?>"><?=date('d M Y',strtotime($c['subscription_expires']))?></div>
                        <?php if($days_left !== null && $days_left <= 5 && $days_left > 0): ?>
                        <div style="font-size:11px;color:var(--danger);margin-top:2px;">
                            <i class="fas fa-exclamation-triangle"></i> <?=$days_left?> day<?=$days_left>1?'s':''?> left!
                        </div>
                        <?php elseif($days_left !== null && $days_left <= 0): ?>
                        <div style="font-size:11px;color:var(--danger);font-weight:800;margin-top:2px;">
                            <i class="fas fa-times-circle"></i> EXPIRED
                        </div>
                        <?php endif; ?>
                        <?php else: ?>
                        N/A
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?=['active'=>'success','inactive'=>'secondary','suspended'=>'danger'][$c['status']]?>"><?=ucfirst($c['status'])?></span>
                    </td>
                    <td>
                        <div class="btn-group">
                            <a href="edit_coaching.php?id=<?=$c['id']?>" class="btn btn-sm btn-icon btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                            <button onclick="toggleStatus(<?=$c['id']?>,'<?=$c['status']?>')" class="btn btn-sm btn-icon <?=$c['status']==='active'?'btn-warning':'btn-success'?>" title="<?=$c['status']==='active'?'Deactivate':'Activate'?>"><i class="fas fa-<?=$c['status']==='active'?'ban':'check'?>"></i></button>
                            <button onclick="openRenewModal(<?=$c['id']?>,'<?=htmlspecialchars(addslashes($c['name']))?>','<?=$c['subscription_plan']?>','<?=$c['subscription_expires']?>')" class="btn btn-sm btn-icon btn-success" title="Renew Subscription" style="background:linear-gradient(135deg,#10b981,#059669);border:none;color:white;">
                                <i class="fas fa-redo"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach;?>
                <?php if(empty($coachings)):?><tr><td colspan="8"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-school"></i></div><h4>No Coaching Centers</h4><a href="/super_admin/add_coaching.php" class="btn btn-primary btn-sm">Add First</a></div></td></tr><?php endif;?>
            </tbody>
        </table>
    </div>
</div>

<!-- Renew Subscription Modal -->
<div class="modal-overlay" id="renewModal">
    <div class="modal-box modal-sm">
        <div class="modal-header" style="background:linear-gradient(135deg,#10b981,#059669);color:white;">
            <div class="modal-title"><i class="fas fa-redo"></i> Renew Subscription</div>
            <button class="modal-close" onclick="App.closeModal('renewModal')" style="color:white;">&times;</button>
        </div>
        <div class="modal-body">
            <div id="renewCoachingName" style="font-size:15px;font-weight:700;margin-bottom:16px;color:var(--text-primary);"></div>
            <div class="form-group">
                <label class="form-label">Subscription Plan</label>
                <select id="renewPlan" class="form-control">
                    <option value="basic">Basic</option>
                    <option value="standard">Standard</option>
                    <option value="premium">Premium</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Renewal Duration</label>
                <select id="renewDuration" class="form-control" onchange="calcExpiry()">
                    <option value="1m">1 Month</option>
                    <option value="3m">3 Months</option>
                    <option value="6m">6 Months</option>
                    <option value="1y" selected>1 Year</option>
                    <option value="2y">2 Years</option>
                    <option value="custom">Custom Date</option>
                </select>
            </div>
            <div class="form-group" id="customDateGroup" style="display:none;">
                <label class="form-label">Custom Expiry Date</label>
                <input type="date" id="customExpiry" class="form-control">
            </div>
            <div id="newExpiryPreview" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px;font-size:13px;color:#065f46;margin-top:12px;">
                <i class="fas fa-calendar-check"></i> New expiry will be calculated after selection
            </div>
        </div>
        <div class="modal-footer">
            <button onclick="App.closeModal('renewModal')" class="btn btn-secondary">Cancel</button>
            <button onclick="confirmRenew()" class="btn btn-success" style="background:linear-gradient(135deg,#10b981,#059669);border:none;">
                <i class="fas fa-redo"></i> Renew Now
            </button>
        </div>
    </div>
</div>

<script>
let currentRenewId = null;
let currentExpiry = null;

async function toggleStatus(id, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
    if (!confirm(`${newStatus==='active'?'Activate':'Deactivate'} this coaching?`)) return;
    const fd = new FormData(); fd.append('id',id); fd.append('status',newStatus);
    const r = await fetch('<?= BASE_URL ?>api/toggle_coaching.php',{method:'POST',body:fd});
    const d = await r.json();
    if (typeof App !== 'undefined' && App.toast) App.toast(d.message,d.success?'success':'error');
    else console.log(d.message);
    if(d.success) setTimeout(()=>location.reload(),800);
}

function openRenewModal(id, name, plan, expires) {
    currentRenewId = id;
    currentExpiry = expires || null;
    document.getElementById('renewCoachingName').innerHTML = '🏫 <strong>' + name + '</strong>';
    document.getElementById('renewPlan').value = plan || 'standard';
    document.getElementById('renewDuration').value = '1y';
    document.getElementById('customDateGroup').style.display = 'none';
    calcExpiry();
    App.openModal('renewModal');
}

function calcExpiry() {
    const duration = document.getElementById('renewDuration').value;
    const customGroup = document.getElementById('customDateGroup');
    const preview = document.getElementById('newExpiryPreview');
    
    if (duration === 'custom') {
        customGroup.style.display = 'block';
        const cd = document.getElementById('customExpiry').value;
        if (cd) {
            preview.innerHTML = '<i class="fas fa-calendar-check"></i> New expiry: <strong>' + formatDate(cd) + '</strong>';
        } else {
            preview.innerHTML = '<i class="fas fa-calendar"></i> Please select a custom expiry date';
        }
        return;
    }
    customGroup.style.display = 'none';
    
    // Calculate from today or current expiry (whichever is later)
    const base = currentExpiry && new Date(currentExpiry) > new Date() ? new Date(currentExpiry) : new Date();
    let newDate = new Date(base);
    
    if (duration === '1m') newDate.setMonth(newDate.getMonth() + 1);
    else if (duration === '3m') newDate.setMonth(newDate.getMonth() + 3);
    else if (duration === '6m') newDate.setMonth(newDate.getMonth() + 6);
    else if (duration === '1y') newDate.setFullYear(newDate.getFullYear() + 1);
    else if (duration === '2y') newDate.setFullYear(newDate.getFullYear() + 2);
    
    const dateStr = newDate.toISOString().split('T')[0];
    preview.innerHTML = '<i class="fas fa-calendar-check"></i> New expiry: <strong>' + formatDate(dateStr) + '</strong>';
}

function formatDate(d) {
    if (!d) return 'N/A';
    const dt = new Date(d);
    return dt.toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'});
}

document.getElementById('renewDuration').addEventListener('change', calcExpiry);
document.getElementById('customExpiry').addEventListener('change', calcExpiry);

async function confirmRenew() {
    const duration = document.getElementById('renewDuration').value;
    const plan = document.getElementById('renewPlan').value;
    let expiryDate;
    
    if (duration === 'custom') {
        expiryDate = document.getElementById('customExpiry').value;
        if (!expiryDate) { App.toast('Please select a custom expiry date', 'error'); return; }
    } else {
        const base = currentExpiry && new Date(currentExpiry) > new Date() ? new Date(currentExpiry) : new Date();
        let newDate = new Date(base);
        if (duration === '1m') newDate.setMonth(newDate.getMonth() + 1);
        else if (duration === '3m') newDate.setMonth(newDate.getMonth() + 3);
        else if (duration === '6m') newDate.setMonth(newDate.getMonth() + 6);
        else if (duration === '1y') newDate.setFullYear(newDate.getFullYear() + 1);
        else if (duration === '2y') newDate.setFullYear(newDate.getFullYear() + 2);
        expiryDate = newDate.toISOString().split('T')[0];
    }
    
    const fd = new FormData();
    fd.append('id', currentRenewId);
    fd.append('plan', plan);
    fd.append('expiry_date', expiryDate);
    
    const r = await fetch('<?= BASE_URL ?>api/renew_subscription.php', {method:'POST', body:fd});
    const d = await r.json();
    if (typeof App !== 'undefined' && App.toast) App.toast(d.message, d.success ? 'success' : 'error');
    else console.log(d.message);
    if (d.success) {
        if (typeof App !== 'undefined') App.closeModal('renewModal');
        setTimeout(() => location.reload(), 1000);
    }
}
</script>
<?php endPage();?>

