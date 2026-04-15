<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='send') {
        $title=trim($_POST['title']??'');
        $message=trim($_POST['message']??'');
        $type=$_POST['type']??'general';
        $target=$_POST['target']??'all';
        $target_id=(int)($_POST['target_id']??0);
        
        if (!$title||!$message) jsonResponse(['success'=>false,'message'=>'Title and message required.']);
        
        $pdo->prepare("INSERT INTO notifications (coaching_id,title,message,type,target_audience,target_id,created_by) VALUES (?,?,?,?,?,?,?)")
            ->execute([$cid,$title,$message,$type,$target,$target_id?:null,$_SESSION['user_id']]);
        logActivity('Sent notification',"Sent: $title",'notifications');
        jsonResponse(['success'=>true,'message'=>'Notification sent successfully!']);
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("DELETE FROM notifications WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        jsonResponse(['success'=>true,'message'=>'Notification deleted.']);
    } elseif ($a==='mark_read') {
        $id=(int)($_POST['id']??0);
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        jsonResponse(['success'=>true]);
    }
}

// Get notifications with filters
$type_f=$_GET['type']??'';
$where="WHERE n.coaching_id=?"; $params=[$cid];
if ($type_f) {$where.=" AND n.type=?"; $params[]=$type_f;}

$stmt=$pdo->prepare("SELECT n.* FROM notifications n $where ORDER BY n.created_at DESC");
$stmt->execute($params); $notifications=$stmt->fetchAll();

// Get courses and students for targeting
$courses=$pdo->prepare("SELECT id,name FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses=$courses->fetchAll();

$students=$pdo->prepare("SELECT id,name,admission_no FROM students WHERE coaching_id=? AND status='active' ORDER BY name");
$students->execute([$cid]); $students=$students->fetchAll();

// Stats
$stats=[
    'total'=>count($notifications),
    'unread'=>count(array_filter($notifications,fn($n)=>!$n['is_read'])),
    'fee'=>count(array_filter($notifications,fn($n)=>$n['type']==='fee_due')),
    'exam'=>count(array_filter($notifications,fn($n)=>$n['type']==='exam')),
];

$type_icons=['general'=>'fa-bell','fee_due'=>'fa-money-bill-wave','exam'=>'fa-file-alt','attendance'=>'fa-clipboard-check','result'=>'fa-chart-bar','assignment'=>'fa-tasks'];
$type_colors=['general'=>'primary','fee_due'=>'warning','exam'=>'info','attendance'=>'success','result'=>'danger','assignment'=>'secondary'];

startPage('Notifications','Send and manage notifications');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-bell" style="color:var(--primary);margin-right:8px;"></i>Notifications</h2>
        <p>Send alerts and manage communications</p>
    </div>
    <button onclick="App.openModal('sendModal')" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Notification</button>
</div>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:20px;">
    <div class="stat-card primary"><div class="stat-icon primary"><i class="fas fa-bell"></i></div><div class="stat-value"><?=$stats['total']?></div><div class="stat-label">Total Sent</div></div>
    <div class="stat-card warning"><div class="stat-icon warning"><i class="fas fa-circle"></i></div><div class="stat-value"><?=$stats['unread']?></div><div class="stat-label">Unread</div></div>
    <div class="stat-card danger"><div class="stat-icon danger"><i class="fas fa-money-bill"></i></div><div class="stat-value"><?=$stats['fee']?></div><div class="stat-label">Fee Alerts</div></div>
    <div class="stat-card info"><div class="stat-icon info"><i class="fas fa-file-alt"></i></div><div class="stat-value"><?=$stats['exam']?></div><div class="stat-label">Exam Notices</div></div>
</div>

<!-- Quick Notification Templates -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-header"><div class="card-title"><i class="fas fa-bolt"></i> Quick Templates</div></div>
    <div class="card-body" style="padding:14px 20px;">
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button onclick="useTemplate('fee_due','Fee Due Reminder','Your fee for this month is due. Please pay before the due date to avoid late charges.')" class="btn btn-warning btn-sm"><i class="fas fa-money-bill"></i> Fee Reminder</button>
            <button onclick="useTemplate('exam','Exam Schedule','Exams are scheduled. Please check your timetable and prepare accordingly.')" class="btn btn-info btn-sm" style="color:white;"><i class="fas fa-file-alt"></i> Exam Notice</button>
            <button onclick="useTemplate('attendance','Attendance Warning','Your attendance is below the required 75%. Please attend classes regularly.')" class="btn btn-danger btn-sm"><i class="fas fa-clipboard-check"></i> Attendance Warning</button>
            <button onclick="useTemplate('result','Results Published','Exam results have been published. Login to view your results.')" class="btn btn-success btn-sm"><i class="fas fa-chart-bar"></i> Results Published</button>
            <button onclick="useTemplate('general','Holiday Notice','Classes are suspended on the upcoming holiday. Stay safe!')" class="btn btn-secondary btn-sm"><i class="fas fa-calendar"></i> Holiday Notice</button>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:12px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:end;">
            <div>
                <label class="form-label">Filter by Type</label>
                <select name="type" class="form-control" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="general" <?=$type_f==='general'?'selected':''?>>General</option>
                    <option value="fee_due" <?=$type_f==='fee_due'?'selected':''?>>Fee Due</option>
                    <option value="exam" <?=$type_f==='exam'?'selected':''?>>Exam</option>
                    <option value="attendance" <?=$type_f==='attendance'?'selected':''?>>Attendance</option>
                    <option value="result" <?=$type_f==='result'?'selected':''?>>Results</option>
                    <option value="assignment" <?=$type_f==='assignment'?'selected':''?>>Assignment</option>
                </select>
            </div>
            <?php if($type_f):?><a href="/coaching_admin/notifications.php" class="btn btn-secondary">Clear</a><?php endif;?>
        </form>
    </div>
</div>

<!-- Notifications List -->
<?php if(empty($notifications)):?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-bell-slash"></i></div>
    <h4>No notifications yet</h4>
    <p>Send your first notification to students and teachers.</p>
    <button onclick="App.openModal('sendModal')" class="btn btn-primary btn-sm">Send First Notification</button>
</div></div>
<?php else:?>
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-list"></i> Sent Notifications (<?=count($notifications)?>)</div>
    </div>
    <?php foreach($notifications as $n):
    $icon=$type_icons[$n['type']]??'fa-bell';
    $color=$type_colors[$n['type']]??'primary';
    ?>
    <div class="notification-item <?=!$n['is_read']?'unread':''?>" id="notif-<?=$n['id']?>" style="border-bottom:1px solid var(--border);padding:14px 20px;display:flex;gap:14px;align-items:flex-start;">
        <div style="width:40px;height:40px;background:var(--<?=$color?>);opacity:1;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas <?=$icon?>" style="color:white;font-size:15px;"></i>
        </div>
        <div style="flex:1;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                <div>
                    <div style="font-weight:700;font-size:14px;"><?=htmlspecialchars($n['title'])?></div>
                    <div style="font-size:13px;color:var(--text-secondary);margin-top:3px;line-height:1.5;"><?=htmlspecialchars($n['message'])?></div>
                    <div style="display:flex;gap:10px;margin-top:8px;flex-wrap:wrap;">
                        <span class="badge badge-<?=$color?>"><?=ucwords(str_replace('_',' ',$n['type']))?></span>
                        <span style="font-size:11px;color:var(--text-secondary);">
                            <i class="fas fa-users"></i> <?=ucwords(str_replace('_',' ',$n['target_audience']??'all'))?>
                        </span>
                        <span style="font-size:11px;color:var(--text-secondary);">
                            <i class="fas fa-clock"></i> <?=timeAgo($n['created_at'])?>
                        </span>
                    </div>
                </div>
                <button onclick="deleteNotif(<?=$n['id']?>)" class="btn btn-sm btn-outline-danger btn-icon" style="flex-shrink:0;"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

<!-- Send Notification Modal -->
<div class="modal-overlay" id="sendModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-paper-plane"></i> Send Notification</div>
            <button class="modal-close" onclick="App.closeModal('sendModal')">&times;</button>
        </div>
        <form id="sendForm">
            <input type="hidden" name="action" value="send">
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Notification Type</label>
                        <select id="notifType" name="type" class="form-control">
                            <option value="general">General</option>
                            <option value="fee_due">Fee Due</option>
                            <option value="exam">Exam</option>
                            <option value="attendance">Attendance Warning</option>
                            <option value="result">Results</option>
                            <option value="assignment">Assignment</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Audience</label>
                        <select id="targetAudience" name="target" class="form-control" onchange="toggleTarget()">
                            <option value="all">All Students & Teachers</option>
                            <option value="all_students">All Students</option>
                            <option value="all_teachers">All Teachers</option>
                            <option value="course">Specific Course</option>
                            <option value="student">Specific Student</option>
                        </select>
                    </div>
                </div>
                <div id="targetSelect" style="display:none;" class="form-group">
                    <label class="form-label" id="targetLabel">Select Target</label>
                    <select id="targetId" name="target_id" class="form-control">
                        <option value="">Select...</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Title <span class="required">*</span></label>
                    <input type="text" id="notifTitle" name="title" class="form-control" required placeholder="Notification title...">
                </div>
                <div class="form-group">
                    <label class="form-label">Message <span class="required">*</span></label>
                    <textarea id="notifMessage" name="message" class="form-control" rows="4" required placeholder="Write your message here..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('sendModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="sendNotification()" class="btn btn-primary" id="sendBtn"><i class="fas fa-paper-plane"></i> Send</button>
            </div>
        </form>
    </div>
</div>

<script>
const courses_data = <?=json_encode($courses)?>;
const students_data = <?=json_encode($students)?>;

function toggleTarget() {
    const v = document.getElementById('targetAudience').value;
    const div = document.getElementById('targetSelect');
    const sel = document.getElementById('targetId');
    const lbl = document.getElementById('targetLabel');
    
    if (v==='course'||v==='student') {
        div.style.display='block';
        const data = v==='course'?courses_data:students_data;
        lbl.textContent = v==='course'?'Select Course':'Select Student';
        sel.innerHTML='<option value="">Select...</option>'+data.map(i=>`<option value="${i.id}">${i.name}${i.admission_no?' ('+i.admission_no+')':''}</option>`).join('');
    } else {
        div.style.display='none';
        sel.value='';
    }
}

function useTemplate(type, title, message) {
    document.getElementById('notifType').value = type;
    document.getElementById('notifTitle').value = title;
    document.getElementById('notifMessage').value = message;
    App.openModal('sendModal');
}

async function sendNotification() {
    const btn = document.getElementById('sendBtn');
    btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Sending...';
    const fd = new FormData(document.getElementById('sendForm'));
    try {
        const r = await fetch('<?= BASE_URL ?>coaching_admin/notifications.php',{method:'POST',body:fd});
        const text = await r.text();
        const d = JSON.parse(text);
        btn.disabled=false; btn.innerHTML='<i class="fas fa-paper-plane"></i> Send';
        App.toast(d.message, d.success?'success':'error');
        if(d.success) { App.closeModal('sendModal'); setTimeout(()=>location.reload(),800); }
    } catch(e) {
        btn.disabled=false; btn.innerHTML='<i class="fas fa-paper-plane"></i> Send';
        App.toast('Send failed', 'error');
    }
}

async function deleteNotif(id) {
    if(!confirm('Delete this notification?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    try {
        const r = await fetch('<?= BASE_URL ?>coaching_admin/notifications.php',{method:'POST',body:fd});
        const text = await r.text();
        const d = JSON.parse(text);
        App.toast(d.message,d.success?'success':'error');
        if(d.success) document.getElementById('notif-'+id)?.remove();
    } catch(e) {
        App.toast('Delete failed', 'error');
    }
}
</script>
<?php endPage();?>
