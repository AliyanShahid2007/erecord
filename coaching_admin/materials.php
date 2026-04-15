<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';

    if ($a === 'add') {
        $title       = trim($_POST['title'] ?? '');
        $desc        = trim($_POST['description'] ?? '');
        $course_id   = (int)($_POST['course_id'] ?? 0);
        $teacher_id  = (int)($_POST['teacher_id'] ?? 0);
        $mat_type    = trim($_POST['material_type'] ?? 'document');

        if (!$title) {
            jsonResponse(['success' => false, 'message' => 'Title is required.']);
        }

        $file_path = null; $file_type = null; $file_size = 0;
        if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $r = uploadFile($_FILES['file'], 'materials');
            if (isset($r['error'])) {
                jsonResponse(['success' => false, 'message' => $r['error']]);
            }
            $file_path  = $r['path'];
            $file_type  = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            $file_size  = $_FILES['file']['size'];
        } elseif (!empty($_FILES['file']['error']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE   => 'File exceeds server limit (20MB max)',
                UPLOAD_ERR_FORM_SIZE  => 'File exceeds form limit',
                UPLOAD_ERR_PARTIAL    => 'File only partially uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'No temp directory',
                UPLOAD_ERR_CANT_WRITE => 'Cannot write file to disk',
            ];
            jsonResponse(['success' => false, 'message' => $upload_errors[$_FILES['file']['error']] ?? 'Upload error']);
        }

        try {
            $pdo->prepare("INSERT INTO study_materials (coaching_id,course_id,teacher_id,uploaded_by,title,description,file_path,file_type,file_size,material_type,status) VALUES (?,?,?,?,?,?,?,?,?,'document','active')")
                ->execute([$cid, $course_id ?: null, $teacher_id ?: null, $_SESSION['user_id'], $title, $desc, $file_path, $file_type, $file_size]);
            logActivity('Uploaded material', "Uploaded: $title", 'materials');
            jsonResponse(['success' => true, 'message' => "Material '$title' uploaded successfully!"]);
        } catch (Exception $e) {
            jsonResponse(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
        }
    }

    if ($a === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT file_path FROM study_materials WHERE id=? AND coaching_id=?");
        $stmt->execute([$id, $cid]);
        $m = $stmt->fetch();
        if ($m && $m['file_path']) {
            $fp = UPLOAD_PATH . $m['file_path'];
            if (file_exists($fp)) @unlink($fp);
        }
        $pdo->prepare("DELETE FROM study_materials WHERE id=? AND coaching_id=?")->execute([$id, $cid]);
        jsonResponse(['success' => true, 'message' => 'Material deleted.']);
    }
}

$materials = $pdo->prepare("SELECT m.*,c.name as course_name,t.name as teacher_name FROM study_materials m
    LEFT JOIN courses c ON c.id=m.course_id
    LEFT JOIN teachers t ON t.id=m.teacher_id
    WHERE m.coaching_id=? ORDER BY m.created_at DESC");
$materials->execute([$cid]); $materials = $materials->fetchAll();

$courses  = $pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]); $courses = $courses->fetchAll();
$teachers = $pdo->prepare("SELECT * FROM teachers WHERE coaching_id=? AND status='active' ORDER BY name");
$teachers->execute([$cid]); $teachers = $teachers->fetchAll();

startPage('Study Materials', 'Upload and manage learning resources');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-folder-open" style="color:var(--primary);margin-right:8px;"></i>Study Materials</h2>
        <p><?= count($materials) ?> resources available</p>
    </div>
    <button onclick="App.openModal('uploadModal')" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Material</button>
</div>

<!-- Materials Grid -->
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;">
<?php if (empty($materials)): ?>
    <div class="card" style="grid-column:1/-1;">
        <div class="empty-state">
            <div class="empty-state-icon"><i class="fas fa-folder-open"></i></div>
            <h4>No Materials Yet</h4>
            <p>Upload study materials for your students.</p>
            <button onclick="App.openModal('uploadModal')" class="btn btn-primary btn-sm">Upload First Material</button>
        </div>
    </div>
<?php else: foreach ($materials as $m):
    $icons  = ['pdf'=>'fas fa-file-pdf','doc'=>'fas fa-file-word','docx'=>'fas fa-file-word','ppt'=>'fas fa-file-powerpoint','pptx'=>'fas fa-file-powerpoint','xls'=>'fas fa-file-excel','xlsx'=>'fas fa-file-excel','zip'=>'fas fa-file-archive','mp4'=>'fas fa-video','mp3'=>'fas fa-music','jpg'=>'fas fa-image','jpeg'=>'fas fa-image','png'=>'fas fa-image'];
    $colors = ['pdf'=>'#ef4444','doc'=>'#3b82f6','docx'=>'#3b82f6','ppt'=>'#f59e0b','pptx'=>'#f59e0b','xls'=>'#10b981','xlsx'=>'#10b981','zip'=>'#8b5cf6','mp4'=>'#6366f1','mp3'=>'#ec4899','jpg'=>'#14b8a6','jpeg'=>'#14b8a6','png'=>'#14b8a6'];
    $ft     = $m['file_type'] ?? '';
    $icon   = $icons[$ft]  ?? 'fas fa-file';
    $color  = $colors[$ft] ?? '#6366f1';
    $sizeKB = $m['file_size'] > 0 ? round($m['file_size'] / 1024, 1) . ' KB' : '—';
?>
    <div class="card hover-lift animate" id="mat-<?= $m['id'] ?>">
        <div style="padding:20px;">
            <div style="display:flex;align-items:flex-start;gap:14px;margin-bottom:14px;">
                <div style="width:48px;height:48px;background:<?= $color ?>15;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="<?= $icon ?>" style="color:<?= $color ?>;font-size:22px;"></i>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-weight:700;font-size:14px;margin-bottom:3px;word-break:break-word;"><?= htmlspecialchars($m['title']) ?></div>
                    <div style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($m['course_name'] ?? 'General') ?></div>
                </div>
            </div>
            <?php if ($m['description']): ?>
            <div style="font-size:12.5px;color:var(--text-secondary);margin-bottom:10px;line-height:1.5;">
                <?= htmlspecialchars(substr($m['description'], 0, 90)) ?><?= strlen($m['description']) > 90 ? '...' : '' ?>
            </div>
            <?php endif; ?>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;color:var(--text-secondary);">
                <span><i class="fas fa-download"></i> <?= $m['downloads'] ?? 0 ?> downloads</span>
                <span><?= $sizeKB ?></span>
            </div>
        </div>
        <div class="card-footer" style="display:flex;gap:8px;justify-content:space-between;">
            <?php if ($m['file_path']): ?>
            <a href="<?= BASE_URL ?>/assets/uploads/<?= htmlspecialchars($m['file_path']) ?>" download class="btn btn-sm btn-outline-primary">
                <i class="fas fa-download"></i> Download
            </a>
            <?php else: ?>
            <span class="btn btn-sm btn-secondary" style="cursor:default;opacity:0.5;">No File</span>
            <?php endif; ?>
            <button onclick="deleteMaterial(<?= $m['id'] ?>)" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    </div>
<?php endforeach; endif; ?>
</div>

<!-- Upload Modal -->
<div class="modal-overlay" id="uploadModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-upload"></i> Upload Study Material</div>
            <button class="modal-close" onclick="App.closeModal('uploadModal')">&times;</button>
        </div>
        <form id="uploadForm" enctype="multipart/form-data">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Title <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g., Chapter 1 Notes">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-control">
                            <option value="">General / All</option>
                            <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teacher</label>
                        <select name="teacher_id" class="form-control">
                            <option value="">Select Teacher</option>
                            <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Brief description..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">File <span style="color:var(--text-secondary);font-weight:400;">(optional)</span></label>
                    <input type="file" name="file" id="materialFile" class="form-control"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.mp4,.mp3,.jpg,.jpeg,.png">
                    <div class="form-hint">
                        <i class="fas fa-info-circle"></i> PDF, Word, Excel, PPT, Video, Image, ZIP — max 20MB
                    </div>
                    <div id="fileInfo" style="display:none;margin-top:8px;padding:8px 12px;background:#f0fdf4;border-radius:6px;font-size:12.5px;color:#166534;">
                        <i class="fas fa-check-circle"></i> <span id="fileName"></span>
                    </div>
                </div>
                <!-- Upload progress bar -->
                <div id="uploadProgress" style="display:none;margin-top:8px;">
                    <div style="background:#f1f5f9;border-radius:8px;overflow:hidden;height:8px;">
                        <div id="progressBar" style="height:100%;background:var(--primary);width:0%;transition:width 0.3s;"></div>
                    </div>
                    <div id="progressText" style="font-size:12px;color:var(--text-secondary);margin-top:4px;text-align:center;">Uploading...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('uploadModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="uploadMaterial()" class="btn btn-primary" id="uploadBtn">
                    <i class="fas fa-upload"></i> Upload Material
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// File selection preview
document.getElementById('materialFile')?.addEventListener('change', function() {
    const file = this.files[0];
    if (file) {
        document.getElementById('fileInfo').style.display = 'block';
        document.getElementById('fileName').textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
    } else {
        document.getElementById('fileInfo').style.display = 'none';
    }
});

// Robust AJAX helper function
async function safeAjax(url, options = {}) {
    try {
        const response = await fetch(url, options);
        const text = await response.text();
        
        // Check if it's JSON
        if (!response.ok) {
            return { success: false, message: `Server error: ${response.status} ${response.statusText}`, responseText: text };
        }
        
        try {
            const data = JSON.parse(text);
            return data;
        } catch (e) {
            // Not JSON - likely HTML error page
            console.error('AJAX Response (HTML):', text.substring(0, 500));
            return { 
                success: false, 
                message: 'Server returned invalid response. Check console for details. Please refresh and try again.',
                responseText: text,
                isHtmlError: true
            };
        }
    } catch (error) {
        return { success: false, message: 'Network error: ' + error.message };
    }
}

async function uploadMaterial() {
    const btn = document.getElementById('uploadBtn');
    const title = document.querySelector('[name="title"]').value.trim();
    if (!title) { App.toast('Title is required', 'error'); return; }

    const fd = new FormData(document.getElementById('uploadForm'));
    fd.append('action', 'add');

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span> Uploading...';

    // Show progress
    const progressEl = document.getElementById('uploadProgress');
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    progressEl.style.display = 'block';

    // Use XHR for upload progress
    const xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= BASE_URL ?>coaching_admin/materials.php');

    xhr.upload.onprogress = function(e) {
        if (e.lengthComputable) {
            const pct = Math.round((e.loaded / e.total) * 100);
            progressBar.style.width = pct + '%';
            progressText.textContent = `Uploading... ${pct}%`;
        }
    };

    xhr.onload = function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-upload"></i> Upload Material';
        progressEl.style.display = 'none';
        
        // Parse XHR response safely (same logic as safeAjax)
        let d;
        try {
            d = JSON.parse(xhr.responseText);
        } catch (e) {
            console.error('Upload Response (HTML):', xhr.responseText.substring(0, 500));
            d = { 
                success: false, 
                message: 'Server returned invalid response. Check console for details.',
                isHtmlError: true
            };
        }
        
        if (d.success) {
            App.toast(d.message, 'success');
            App.closeModal('uploadModal');
            document.getElementById('uploadForm').reset();
            document.getElementById('fileInfo').style.display = 'none';
            setTimeout(() => location.reload(), 900);
        } else {
            App.toast(d.message || 'Upload failed', 'error');
        }

    };

    xhr.onerror = function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-upload"></i> Upload Material';
        progressEl.style.display = 'none';
        App.toast('Network error. Please try again.', 'error');
    };

    xhr.send(fd);
}

async function deleteMaterial(id) {
    if (!confirm('Delete this material? This cannot be undone.')) return;
    
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    
    const result = await safeAjax('<?= BASE_URL ?>coaching_admin/materials.php', {
        method: 'POST',
        body: fd
    });
    
    App.toast(result.message || (result.success ? 'Success' : 'Error'), result.success ? 'success' : 'error');
    if (result.success) {
        document.getElementById('mat-' + id)?.remove();
    }
}

</script>
<?php endPage(); ?>
