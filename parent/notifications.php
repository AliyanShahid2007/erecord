<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('parent', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

$notifs = $pdo->prepare("SELECT * FROM notifications WHERE coaching_id=? AND (target_audience='all' OR target_audience='parent') ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$cid]); $notifs = $notifs->fetchAll();

startPage('Notifications', 'Updates from coaching center');
?>
<div class="page-header">
    <div class="page-header-left"><h2><i class="fas fa-bell" style="color:var(--primary);margin-right:8px;"></i>Notifications</h2>
    <p><?= count($notifs) ?> notification<?= count($notifs)!=1?'s':'' ?></p></div>
</div>

<?php if(empty($notifs)):?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-bell-slash"></i></div>
    <h4>No Notifications</h4><p>You're all caught up! No new notifications.</p>
</div></div>
<?php else:?>
<div class="card animate">
    <div class="card-body" style="padding:0;">
    <?php
    $colors=['info'=>'#3b82f6','warning'=>'#f59e0b','alert'=>'#ef4444','success'=>'#10b981','general'=>'#6366f1'];
    $icons=['info'=>'fas fa-info-circle','warning'=>'fas fa-exclamation-triangle','alert'=>'fas fa-bell','success'=>'fas fa-check-circle','general'=>'fas fa-bell'];
    foreach($notifs as $n):
        $nt=$n['type']??'general';
    ?>
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;gap:14px;align-items:flex-start;">
        <div style="width:40px;height:40px;border-radius:50%;background:<?=$colors[$nt]??'#6366f1'?>15;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="<?=$icons[$nt]??'fas fa-bell'?>" style="color:<?=$colors[$nt]??'#6366f1'?>;font-size:16px;"></i>
        </div>
        <div style="flex:1;">
            <div style="font-weight:600;font-size:14px;margin-bottom:3px;"><?=htmlspecialchars($n['title'])?></div>
            <div style="font-size:13px;color:var(--text-secondary);line-height:1.5;margin-bottom:6px;"><?=htmlspecialchars($n['message'])?></div>
            <div style="display:flex;gap:12px;font-size:11.5px;color:var(--text-secondary);">
                <span><i class="fas fa-clock"></i> <?=date('d M Y, h:i A',strtotime($n['created_at']))?></span>
                <span class="badge badge-<?=['info'=>'info','warning'=>'warning','alert'=>'danger','success'=>'success','general'=>'secondary'][$nt]??'secondary'?>" style="font-size:10px;"><?=ucfirst($nt)?></span>
            </div>
        </div>
    </div>
    <?php endforeach;?>
    </div>
</div>
<?php endif;?>
<?php endPage();?>
