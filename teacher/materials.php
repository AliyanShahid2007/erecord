<?php
require_once __DIR__ . '/../includes/auth.php';
requireRole('teacher');

$pdo = getPDO();
$cid = getCoachingId();
$uid = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE user_id=? AND coaching_id=?");
$stmt->execute([$uid, $cid]);
$teacher = $stmt->fetch();
$tid = $teacher ? $teacher['id'] : 0;

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $a=$_POST['action']??'';
    if ($a==='upload') {
        $title=trim($_POST['title']??'');
        $description=trim($_POST['description']??'');
        $course_id=(int)($_POST['course_id']??0);
        $type=$_POST['material_type']??'document';
        
        if (!$title||empty($_FILES['file']['name'])) {
            jsonResponse(['success'=>false,'message'=>'Title and file required.']);
        }
        
        $upload=uploadFile($_FILES['file'],'materials');
        if (isset($upload['error'])) jsonResponse(['success'=>false,'message'=>$upload['error']]);
        
        $pdo->prepare("INSERT INTO study_materials (coaching_id,course_id,teacher_id,uploaded_by,title,description,file_path,material_type,file_size) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$cid,$course_id?:null,$tid,$uid,$title,$description,$upload['path'],$type,$_FILES['file']['size']]);
        logActivity('Uploaded material',"Uploaded: $title",'materials');
        jsonResponse(['success'=>true,'message'=>"'$title' uploaded successfully!"]);
    } elseif ($a==='delete') {
        $id=(int)($_POST['id']??0);
        $mat=$pdo->prepare("SELECT file_path FROM study_materials WHERE id=? AND coaching_id=? AND (uploaded_by=? OR teacher_id=?)");
        $mat->execute([$id,$cid,$uid,$tid]); $mat=$mat->fetch();
        if ($mat) {
            @unlink(UPLOAD_PATH.'/'.$mat['file_path']);
            $pdo->prepare("DELETE FROM study_materials WHERE id=?")->execute([$id]);
            jsonResponse(['success'=>true,'message'=>'Material deleted.']);
        }
        jsonResponse(['success'=>false,'message'=>'Not found or no permission.']);
    }
}

$pdo = getPDO(); $cid = getCoachingId();
$courses=$pdo->prepare("SELECT id,name FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses=$courses->fetchAll();

require_once __DIR__ . '/../includes/layout.php';

$stmt=$pdo->prepare("SELECT m.*,c.name as course_name FROM study_materials m LEFT JOIN courses c ON c.id=m.course_id WHERE m.coaching_id=? AND (m.uploaded_by=? OR m.teacher_id=?) ORDER BY m.created_at DESC");
$stmt->execute([$cid,$uid,$tid]); $materials=$stmt->fetchAll();

startPage('Study Materials','Upload and manage study materials');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-folder-open" style="color:var(--primary);margin-right:8px;"></i>Study Materials</h2>
        <p><?=count($materials)?> materials uploaded</p>
    </div>
    <button onclick="App.openModal('uploadModal')" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Material</button>
</div>

<?php if(empty($materials)):?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-folder-open"></i></div>
    <h4>No materials uploaded yet</h4>
    <button onclick="App.openModal('uploadModal')" class="btn btn-primary btn-sm">Upload First Material</button>
</div></div>
<?php else:?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;">
    <?php 
    $type_icons=['document'=>'fa-file-word','pdf'=>'fa-file-pdf','video'=>'fa-file-video','image'=>'fa-file-image','other'=>'fa-file'];
    $type_colors=['document'=>'#3b82f6','pdf'=>'#ef4444','video'=>'#8b5cf6','image'=>'#10b981','other'=>'#64748b'];
    foreach($materials as $m):
    $icon=$type_icons[$m['material_type']]??'fa-file';
    $color=$type_colors[$m['material_type']]??'#64748b';
    $ext=strtolower(pathinfo($m['file_path'],PATHINFO_EXTENSION));
    $size=$m['file_size']?round($m['file_size']/1024,0).' KB':'Unknown';
    ?>
    <div class="card hover-lift animate" id="mat-<?=$m['id']?>">
        <div style="padding:18px 20px;display:flex;gap:14px;align-items:flex-start;border-bottom:1px solid var(--border);">
            <div style="width:44px;height:44px;background:<?=$color?>20;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fas <?=$icon?>" style="font-size:18px;color:<?=$color?>;"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-weight:700;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?=htmlspecialchars($m['title'])?></div>
                <?php if($m['course_name']):?><div style="font-size:12px;color:var(--text-secondary);">📚 <?=htmlspecialchars($m['course_name'])?></div><?php endif;?>
                <?php if($m['description']):?><div style="font-size:12px;color:var(--text-secondary);margin-top:2px;"><?=htmlspecialchars(substr($m['description'],0,60))?></div><?php endif;?>
            </div>
        </div>
        <div class="card-footer" style="justify-content:space-between;align-items:center;">
            <div style="font-size:11.5px;color:var(--text-secondary);">
                <span><?=$size?></span> &bull; <span><?=date('d M Y',strtotime($m['created_at']))?></span>
            </div>
            <div style="display:flex;gap:6px;">
                <a href="<?= BASE_URL ?>assets/uploads/<?=htmlspecialchars($m['file_path'])?>" target="_blank" class="btn btn-sm btn-outline-primary btn-icon" title="Download"><i class="fas fa-download"></i></a>
                <button onclick="deleteMat(<?=$m['id']?>)" class="btn btn-sm btn-outline-danger btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
            </div>
        </div>
    </div>
    <?php endforeach;?>
</div>
<?php endif;?>

<div class="modal-overlay" id="uploadModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-upload"></i> Upload Study Material</div>
            <button class="modal-close" onclick="App.closeModal('uploadModal')">&times;</button>
        </div>
        <form id="uploadForm" enctype="multipart/form-data">
            <input type="hidden" name="action" value="upload">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Title <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g., Chapter 5 Notes">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-control">
                            <option value="">All Courses</option>
                            <?php foreach($courses as $c):?>
                            <option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option>
                            <?php endforeach;?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Type</label>
                        <select name="material_type" class="form-control">
                            <option value="document">Document</option>
                            <option value="pdf">PDF</option>
                            <option value="video">Video</option>
                            <option value="image">Image</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">File <span class="required">*</span></label>
                    <input type="file" name="file" class="form-control" required>
                    <div style="font-size:11px;color:var(--text-secondary);margin-top:4px;">PDF, Word, Images, Videos, ZIP (max 10MB)</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Optional description..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('uploadModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="uploadMat()" class="btn btn-primary" id="uploadBtn"><i class="fas fa-upload"></i> Upload</button>
            </div>
        </form>
    </div>
</div>

<script>
async function uploadMat() {
    const btn=document.getElementById('uploadBtn');
    btn.disabled=true; btn.innerHTML='<span class="spinner"></span> Uploading...';
    const fd=new FormData(document.getElementById('uploadForm'));
    const d=await(await fetch('/teacher/materials.php',{method:'POST',body:fd})).json();
    btn.disabled=false; btn.innerHTML='<i class="fas fa-upload"></i> Upload';
    App.toast(d.message,d.success?'success':'error');
    if(d.success){App.closeModal('uploadModal');setTimeout(()=>location.reload(),800);}
}
function deleteMat(id) {
    if(!confirm('Delete this material?')) return;
    const fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
    fetch('/teacher/materials.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{
        App.toast(d.message,d.success?'success':'error');
        if(d.success) document.getElementById('mat-'+id)?.remove();
    });
}
</script>
<?php endPage();?>
