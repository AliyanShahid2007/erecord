<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('student', '/index.php');
$pdo=getPDO(); $cid=getCoachingId(); $uid=$_SESSION['user_id'];
$stmt=$pdo->prepare("SELECT * FROM students WHERE user_id=? AND coaching_id=?"); $stmt->execute([$uid,$cid]); $student=$stmt->fetch();
if (!$student){echo '<div class="page-content"><div class="alert alert-danger">Not found</div></div>';exit;}

$materials=$pdo->prepare("SELECT m.*,c.name as course_name FROM study_materials m LEFT JOIN courses c ON c.id=m.course_id WHERE m.coaching_id=? AND m.status='active' AND (m.course_id=? OR m.course_id IS NULL) ORDER BY m.created_at DESC");
$materials->execute([$cid,$student['course_id']]); $materials=$materials->fetchAll();

startPage('Study Materials','Download learning resources');
?>
<div class="page-header"><div class="page-header-left"><h2><i class="fas fa-folder-open" style="color:var(--primary);margin-right:8px;"></i>Study Materials</h2></div></div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;">
    <?php foreach($materials as $m):
    $icons=['pdf'=>'fas fa-file-pdf','doc'=>'fas fa-file-word','docx'=>'fas fa-file-word','ppt'=>'fas fa-file-powerpoint','pptx'=>'fas fa-file-powerpoint','xls'=>'fas fa-file-excel','xlsx'=>'fas fa-file-excel','zip'=>'fas fa-file-archive','mp4'=>'fas fa-video'];
    $icon=$icons[$m['file_type']??'']??'fas fa-file';
    $colors=['pdf'=>'#ef4444','doc'=>'#3b82f6','docx'=>'#3b82f6','ppt'=>'#f59e0b','pptx'=>'#f59e0b','xls'=>'#10b981','xlsx'=>'#10b981','zip'=>'#8b5cf6','mp4'=>'#6366f1'];
    $color=$colors[$m['file_type']??'']??'#6366f1';
    ?>
    <div class="card hover-lift">
        <div style="padding:20px;">
            <div style="display:flex;align-items:flex-start;gap:12px;margin-bottom:12px;">
                <div style="width:44px;height:44px;background:<?=$color?>15;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="<?=$icon?>" style="color:<?=$color?>;font-size:20px;"></i>
                </div>
                <div>
                    <div style="font-weight:600;font-size:14px;"><?=htmlspecialchars($m['title'])?></div>
                    <div style="font-size:12px;color:var(--text-secondary);"><?=htmlspecialchars($m['course_name']??'General')?></div>
                </div>
            </div>
            <?php if($m['description']):?><p style="font-size:12.5px;color:var(--text-secondary);margin-bottom:10px;"><?=htmlspecialchars(substr($m['description'],0,80))?></p><?php endif;?>
            <div style="font-size:11px;color:var(--text-secondary);"><?=round(($m['file_size']??0)/1024,1)?> KB • <?=$m['downloads']?> downloads</div>
        </div>
        <div class="card-footer">
            <a href="<?= BASE_URL ?>assets/uploads/<?=htmlspecialchars($m['file_path'])?>" download onclick="incrementDownload(<?=$m['id']?>)" class="btn btn-primary btn-sm w-full" style="width:100%;justify-content:center;"><i class="fas fa-download"></i> Download</a>
        </div>
    </div>
    <?php endforeach;?>
    <?php if(empty($materials)):?>
    <div class="card" style="grid-column:1/-1;"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-folder-open"></i></div><h4>No Materials Available</h4><p>Your teacher hasn't uploaded any materials yet.</p></div></div>
    <?php endif;?>
</div>
<script>
const BASE_URL = '<?= BASE_URL ?>';
function incrementDownload(id) {
    fetch(BASE_URL + 'api/download_material.php?id='+id);
}
</script>
<?php endPage();?>
