<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('teacher', BASE_URL . 'index.php');
$pdo = getPDO(); $cid = getCoachingId();
$uid = $_SESSION['user_id'];

// Get teacher record from teachers table via user_id
try {
    $teacher_rec = $pdo->prepare("SELECT id FROM teachers WHERE user_id=? AND coaching_id=?");
    $teacher_rec->execute([$uid, $cid]);
    $teacher_rec = $teacher_rec->fetch();
    $tid = $teacher_rec ? $teacher_rec['id'] : 0;
    if (!$tid) {
        if (isAjaxRequest()) {
            jsonResponse(['success'=>false,'message'=>'Teacher record not found. Contact admin.'], 403);
        }
        die('Teacher profile missing.');
    }
} catch (Exception $e) {
    if (isAjaxRequest()) {
        jsonResponse(['success'=>false,'message'=>'Database error loading teacher data.'], 500);
    }
    throw $e;
}

// ─── POST Handlers ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Early exit if not AJAX - for FormData multipart (no X-Requested-With)
    if (!isset($_POST['action']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode(['success'=>false, 'message'=>'Missing action parameter']);
        exit;
    }

    $a = $_POST['action'] ?? '';

    // ADD assignment
    if ($a === 'add') {
        try {
            $title       = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $course_id   = (int)($_POST['course_id'] ?? 0);
            $due_date    = $_POST['due_date'] ?? null;
            $max_marks   = (int)($_POST['max_marks'] ?? 100);

            if (!$title || !$course_id) {
                jsonResponse(['success'=>false,'message'=>'Title and course are required.']);
            }

            $file_path = null;
            if (!empty($_FILES['file']['name'])) {
                $up = uploadFile($_FILES['file'], 'assignments');
                if (isset($up['error'])) {
                    jsonResponse(['success'=>false,'message'=>$up['error']]);
                }
                $file_path = $up['path'];
            }

            $stmt = $pdo->prepare("INSERT INTO assignments (coaching_id,course_id,teacher_id,title,description,file_path,due_date,max_marks,total_marks,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,'active',?)");
            $stmt->execute([$cid,$course_id,$tid,$title,$description,$file_path,$due_date?:null,$max_marks,$max_marks,$uid]);
            
            logActivity('Created assignment', $title, 'assignments');
            jsonResponse(['success'=>true,'message'=>'Assignment created successfully!']);
        } catch (Exception $e) {
            error_log("Assignment create error: " . $e->getMessage());
            jsonResponse(['success'=>false,'message'=>'Database error: ' . $e->getMessage()], 500);
        }
    }

    // EDIT assignment
    if ($a === 'edit') {
        $id          = (int)($_POST['id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $course_id   = (int)($_POST['course_id'] ?? 0);
        $due_date    = $_POST['due_date'] ?? null;
        $max_marks   = (int)($_POST['max_marks'] ?? 100);

        if (!$id || !$title) jsonResponse(['success'=>false,'message'=>'Missing fields.']);

        // Verify teacher owns this or it's in their course
        $check = $pdo->prepare("SELECT id FROM assignments WHERE id=? AND coaching_id=?");
        $check->execute([$id,$cid]); if (!$check->fetch()) jsonResponse(['success'=>false,'message'=>'Not found.']);

        $pdo->prepare("UPDATE assignments SET title=?,description=?,course_id=?,due_date=?,max_marks=?,total_marks=? WHERE id=? AND coaching_id=?")
            ->execute([$title,$description,$course_id,$due_date?:null,$max_marks,$max_marks,$id,$cid]);
        jsonResponse(['success'=>true,'message'=>'Assignment updated!']);
    }

    // DELETE assignment
    if ($a === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $check = $pdo->prepare("SELECT id FROM assignments WHERE id=? AND coaching_id=?");
        $check->execute([$id,$cid]); if (!$check->fetch()) jsonResponse(['success'=>false,'message'=>'Not found.']);
        $pdo->prepare("DELETE FROM assignment_submissions WHERE assignment_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM assignments WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
        jsonResponse(['success'=>true,'message'=>'Assignment deleted!']);
    }

    // GRADE submission
    if ($a === 'grade') {
        $sub_id   = (int)($_POST['submission_id'] ?? 0);
        $marks    = (float)($_POST['marks'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');
        $pdo->prepare("UPDATE assignment_submissions SET marks_obtained=?,obtained_marks=?,feedback=?,status='graded',graded_at=NOW(),graded_by=? WHERE id=?")
            ->execute([$marks,$marks,$feedback,$uid,$sub_id]);
        jsonResponse(['success'=>true,'message'=>'Assignment graded!']);
    }

    // FETCH single assignment for edit
    if ($a === 'fetch') {
        $id = (int)($_POST['id'] ?? 0);
        $r = $pdo->prepare("SELECT * FROM assignments WHERE id=? AND coaching_id=?");
        $r->execute([$id,$cid]); $r=$r->fetch();
        if ($r) jsonResponse(['success'=>true,'data'=>$r]);
        jsonResponse(['success'=>false,'message'=>'Not found.']);
    }
}

// ─── GET: My courses for this teacher ────────────────────────────────────────
$courses = $pdo->prepare("SELECT DISTINCT c.id, c.name FROM courses c WHERE c.coaching_id=? AND c.status='active' ORDER BY c.name");
$courses->execute([$cid]); $courses = $courses->fetchAll();

// ─── My assignments (teacher's own + in my courses) ──────────────────────────
$assignments = [];
if (!empty($courses)) {
    $course_ids = array_column($courses,'id');
    $pl = implode(',', array_fill(0, count($course_ids), '?'));
    $stmt = $pdo->prepare("
        SELECT a.*,
            c.name as course_name,
            (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id) as sub_count,
            (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id AND s.status='graded') as graded_count,
            (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id AND s.status='submitted') as pending_count
        FROM assignments a
        LEFT JOIN courses c ON c.id=a.course_id
        WHERE a.coaching_id=? AND (a.teacher_id=? OR a.course_id IN($pl))
        ORDER BY a.created_at DESC
    ");
    $stmt->execute(array_merge([$cid,$tid], $course_ids));
    $assignments = $stmt->fetchAll();
}

// ─── View Submissions ─────────────────────────────────────────────────────────
$view_assign = null; $submissions = [];
if (isset($_GET['view'])) {
    $aid = (int)$_GET['view'];
    $va  = $pdo->prepare("SELECT a.*,c.name as course_name FROM assignments a LEFT JOIN courses c ON c.id=a.course_id WHERE a.id=? AND a.coaching_id=?");
    $va->execute([$aid,$cid]); $view_assign = $va->fetch();
    if ($view_assign) {
        $ss = $pdo->prepare("SELECT s.*,st.name as student_name,st.admission_no FROM assignment_submissions s JOIN students st ON st.id=s.student_id WHERE s.assignment_id=? ORDER BY s.submission_date DESC");
        $ss->execute([$aid]); $submissions = $ss->fetchAll();
    }
}

startPage('Assignments','Create, manage and grade assignments');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-tasks" style="color:var(--primary);margin-right:8px;"></i>Assignments</h2>
        <p><?= count($assignments) ?> total assignments</p>
    </div>
    <?php if (!$view_assign): ?>
    <button onclick="App.openModal('addAssignModal')" class="btn btn-primary">
        <i class="fas fa-plus"></i> Create Assignment
    </button>
    <?php endif; ?>
</div>

<?php if ($view_assign): ?>
<!-- ── Submissions View ── -->
<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/teacher/assignments.php"><i class="fas fa-arrow-left"></i> Back to Assignments</a>
    <span class="separator">/</span>
    <span class="current"><?= htmlspecialchars($view_assign['title']) ?></span>
</div>

<div class="card" style="margin-bottom:16px;">
    <div class="card-body" style="padding:14px 20px;">
        <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:center;">
            <div><div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Assignment</div><div style="font-weight:700;font-size:15px;"><?= htmlspecialchars($view_assign['title']) ?></div></div>
            <div><div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Course</div><div><?= htmlspecialchars($view_assign['course_name']??'N/A') ?></div></div>
            <div><div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Max Marks</div><div style="font-weight:700;color:var(--primary);"><?= $view_assign['max_marks'] ?></div></div>
            <div><div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Due Date</div><div style="color:var(--danger);"><?= $view_assign['due_date'] ? date('d M Y',strtotime($view_assign['due_date'])) : 'No deadline' ?></div></div>
            <div><div style="font-size:10px;color:var(--text-secondary);text-transform:uppercase;">Submissions</div><div style="font-weight:700;"><?= count($submissions) ?></div></div>
        </div>
    </div>
</div>

<?php if (empty($submissions)): ?>
<div class="card"><div class="empty-state"><div class="empty-state-icon"><i class="fas fa-inbox"></i></div><h4>No submissions yet</h4><p>Students haven't submitted this assignment yet.</p></div></div>
<?php else: ?>
<div class="card">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-inbox"></i> Student Submissions (<?= count($submissions) ?>)</div>
        <div style="font-size:12px;color:var(--text-secondary);"><?= count(array_filter($submissions,fn($s)=>$s['status']==='graded')) ?> graded · <?= count(array_filter($submissions,fn($s)=>$s['status']==='submitted')) ?> pending</div>
    </div>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr><th>#</th><th>Student</th><th>Submitted On</th><th>File / Notes</th><th>Marks</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($submissions as $i=>$s): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td>
                        <div style="font-weight:600;"><?= htmlspecialchars($s['student_name']) ?></div>
                        <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars($s['admission_no']??'') ?></div>
                    </td>
                    <td style="font-size:12.5px;color:var(--text-secondary);"><?= $s['submission_date'] ? date('d M Y, h:i A',strtotime($s['submission_date'])) : date('d M Y',strtotime($s['created_at'])) ?></td>
                    <td>
                        <?php if ($s['file_path']): ?>
                        <a href="/assets/uploads/<?= htmlspecialchars($s['file_path']) ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-download"></i> File</a>
                        <?php endif; ?>
                        <?php if ($s['notes']): ?>
                        <div style="font-size:11px;color:var(--text-secondary);margin-top:3px;" title="<?= htmlspecialchars($s['notes']) ?>"><?= htmlspecialchars(substr($s['notes'],0,50)) ?>...</div>
                        <?php endif; ?>
                        <?php if (!$s['file_path'] && !$s['notes']): ?><span style="color:var(--text-secondary);font-size:12px;">—</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($s['status']==='graded'): ?>
                        <span style="font-weight:700;color:var(--primary);"><?= $s['marks_obtained'] ?? $s['obtained_marks'] ?>/<?= $view_assign['max_marks'] ?></span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><span class="badge badge-<?= $s['status']==='graded'?'success':'warning' ?>"><?= ucfirst($s['status']) ?></span></td>
                    <td>
                        <button onclick="openGrade(<?= $s['id'] ?>,<?= $view_assign['max_marks'] ?>,<?= (float)($s['marks_obtained']??$s['obtained_marks']??0) ?>,'<?= addslashes(htmlspecialchars($s['feedback']??'')) ?>')"
                            class="btn btn-sm btn-primary">
                            <i class="fas fa-star"></i> <?= $s['status']==='graded' ? 'Re-Grade' : 'Grade' ?>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php else: ?>
<!-- ── Assignment List ── -->
<?php if (empty($assignments)): ?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-tasks"></i></div>
    <h4>No Assignments Yet</h4>
    <p>Click "Create Assignment" to create your first assignment.</p>
    <button onclick="App.openModal('addAssignModal')" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Create First Assignment</button>
</div></div>
<?php else: ?>

<!-- Summary Stats -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px;margin-bottom:20px;">
    <?php
    $total_subs   = array_sum(array_column($assignments,'sub_count'));
    $total_graded = array_sum(array_column($assignments,'graded_count'));
    $total_pend   = array_sum(array_column($assignments,'pending_count'));
    ?>
    <div class="stat-card primary animate"><div class="stat-icon primary"><i class="fas fa-tasks"></i></div><div class="stat-value"><?= count($assignments) ?></div><div class="stat-label">Assignments</div></div>
    <div class="stat-card info animate"><div class="stat-icon info"><i class="fas fa-inbox"></i></div><div class="stat-value"><?= $total_subs ?></div><div class="stat-label">Submissions</div></div>
    <div class="stat-card success animate"><div class="stat-icon success"><i class="fas fa-check-double"></i></div><div class="stat-value"><?= $total_graded ?></div><div class="stat-label">Graded</div></div>
    <div class="stat-card warning animate"><div class="stat-icon warning"><i class="fas fa-clock"></i></div><div class="stat-value"><?= $total_pend ?></div><div class="stat-label">Pending Review</div></div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:18px;">
<?php foreach ($assignments as $a): $overdue = $a['due_date'] && strtotime($a['due_date']) < time(); ?>
<div class="card hover-lift animate">
    <div style="padding:16px 18px;border-bottom:1px solid var(--border);">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
            <div style="flex:1;">
                <div style="font-weight:700;font-size:14.5px;margin-bottom:4px;"><?= htmlspecialchars($a['title']) ?></div>
                <div style="font-size:12px;color:var(--text-secondary);">
                    📚 <?= htmlspecialchars($a['course_name']??'') ?>
                    <?php if ($a['due_date']): ?>
                    · <span style="color:<?=$overdue?'var(--danger)':'var(--text-secondary)'?>"><?= date('d M Y',strtotime($a['due_date'])) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0;">
                <button onclick="fetchEdit(<?=$a['id']?>)" class="btn btn-sm btn-icon btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></button>
                <button onclick="deleteAssign(<?=$a['id']?>)" class="btn btn-sm btn-icon btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
            </div>
        </div>
        <?php if ($a['description']): ?>
        <p style="font-size:12.5px;color:var(--text-secondary);margin-top:8px;line-height:1.5;"><?= htmlspecialchars(substr($a['description'],0,100)) ?><?= strlen($a['description'])>100?'...':'' ?></p>
        <?php endif; ?>
    </div>
    <div style="padding:10px 18px;">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);text-align:center;gap:6px;">
            <div><div style="font-size:18px;font-weight:700;color:var(--primary);"><?=$a['sub_count']?></div><div style="font-size:10px;color:var(--text-secondary);">SUBMITTED</div></div>
            <div><div style="font-size:18px;font-weight:700;color:var(--success);"><?=$a['graded_count']?></div><div style="font-size:10px;color:var(--text-secondary);">GRADED</div></div>
            <div><div style="font-size:18px;font-weight:700;color:<?=$a['pending_count']>0?'var(--warning)':'var(--success)'?>;"><?=$a['pending_count']?></div><div style="font-size:10px;color:var(--text-secondary);">PENDING</div></div>
        </div>
    </div>
    <div class="card-footer" style="justify-content:space-between;align-items:center;">
        <span style="font-size:12px;color:var(--text-secondary);"><i class="fas fa-star"></i> <?=$a['max_marks']?> marks</span>
        <a href="?view=<?=$a['id']?>" class="btn btn-sm btn-primary">
            <i class="fas fa-inbox"></i> Submissions
            <?php if ($a['pending_count']>0): ?><span class="nav-badge"><?=$a['pending_count']?></span><?php endif; ?>
        </a>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- ── Add Assignment Modal ── -->
<div class="modal-overlay" id="addAssignModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-plus"></i> Create Assignment</div>
            <button class="modal-close" onclick="App.closeModal('addAssignModal')">&times;</button>
        </div>
        <form id="addAssignForm" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Assignment Title <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Chapter 5 Exercise" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Course <span class="required">*</span></label>
                        <select name="course_id" class="form-control" required>
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Marks</label>
                        <input type="number" name="max_marks" class="form-control" value="100" min="1" max="500">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Attachment (optional)</label>
                        <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.png,.zip">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description / Instructions</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Describe what students need to do..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('addAssignModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="submitAdd()" class="btn btn-primary" id="addBtn"><i class="fas fa-plus"></i> Create Assignment</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Edit Assignment Modal ── -->
<div class="modal-overlay" id="editAssignModal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title"><i class="fas fa-edit"></i> Edit Assignment</div>
            <button class="modal-close" onclick="App.closeModal('editAssignModal')">&times;</button>
        </div>
        <form id="editAssignForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editId">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Title <span class="required">*</span></label>
                    <input type="text" name="title" id="editTitle" class="form-control" required>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group">
                        <label class="form-label">Course</label>
                        <select name="course_id" id="editCourse" class="form-control">
                            <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" id="editDue" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Max Marks</label>
                        <input type="number" name="max_marks" id="editMarks" class="form-control" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="editDesc" class="form-control" rows="3"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('editAssignModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="submitEdit()" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Grade Modal ── -->
<div class="modal-overlay" id="gradeModal">
    <div class="modal-box modal-sm">
        <div class="modal-header"><div class="modal-title"><i class="fas fa-star"></i> Grade Submission</div><button class="modal-close" onclick="App.closeModal('gradeModal')">&times;</button></div>
        <form id="gradeForm">
            <input type="hidden" name="action" value="grade">
            <input type="hidden" id="gradeSubId" name="submission_id">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Marks Obtained (Max: <span id="gradeMax"></span>)</label>
                    <input type="number" id="gradeMarks" name="marks" class="form-control" required min="0" step="0.5">
                </div>
                <div class="form-group">
                    <label class="form-label">Feedback for Student</label>
                    <textarea id="gradeFeedback" name="feedback" class="form-control" rows="3" placeholder="Write feedback..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('gradeModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="submitGrade()" class="btn btn-primary"><i class="fas fa-check"></i> Save Grade</button>
            </div>
        </form>
    </div>
</div>

<script>
// ── Add ──────────────────────────────────────────────────────────────────────
async function submitAdd() {
    const btn = document.getElementById('addBtn');
    btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Creating...';
    const fd = new FormData(document.getElementById('addAssignForm'));
    try {
        const response = await fetch(window.location.href, {method:'POST',body:fd});
        const responseText = await response.text();
        let d;
        try {
            d = JSON.parse(responseText);
        } catch(e) {
            console.error('JSON Parse failed. Raw response:', responseText);
            App.toast('Server error - invalid JSON. Check console.', 'error');
            return;
        }
        App.toast(d.message || 'Unknown response', d.success ? 'success' : 'error');
        if (d.success) { 
            App.closeModal('addAssignModal'); 
            setTimeout(()=>location.reload(), 800); 
        }
    } catch(fetchError) {
        App.toast('Network error: ' + fetchError.message, 'error');
    } finally {
        btn.disabled = false; 
        btn.innerHTML = '<i class="fas fa-plus"></i> Create Assignment';
    }
}

// ── Edit ─────────────────────────────────────────────────────────────────────
async function fetchEdit(id) {
    const fd = new FormData(); fd.append('action','fetch'); fd.append('id',id);
    const response = await fetch(window.location.href, {method:'POST',body:fd});
    let d;
    try {
        d = await response.json();
    } catch(e) {
        App.toast('Server error loading assignment.', 'error');
        return;
    }
    if (!d.success) { App.toast('Failed to load assignment','error'); return; }
    const a = d.data;
    document.getElementById('editId').value      = a.id;
    document.getElementById('editTitle').value   = a.title;
    document.getElementById('editDesc').value    = a.description || '';
    document.getElementById('editDue').value     = a.due_date || '';
    document.getElementById('editMarks').value   = a.max_marks;
    document.getElementById('editCourse').value  = a.course_id;
    App.openModal('editAssignModal');
}
async function submitEdit() {
    const fd = new FormData(document.getElementById('editAssignForm'));
    const response = await fetch(window.location.href, {method:'POST',body:fd});
    let d;
    try {
        d = await response.json();
    } catch(e) {
        App.toast('Server error updating.', 'error');
        return;
    }
    App.toast(d.message, d.success ? 'success' : 'error');
    if (d.success) { App.closeModal('editAssignModal'); setTimeout(()=>location.reload(), 700); }
}

// ── Delete ───────────────────────────────────────────────────────────────────
async function deleteAssign(id) {
    if (!confirm('Delete this assignment and ALL its submissions?')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
    const response = await fetch(window.location.href, {method:'POST',body:fd});
    let d;
    try {
        d = await response.json();
    } catch(e) {
        App.toast('Delete failed.', 'error');
        return;
    }
    App.toast(d.message, d.success ? 'success' : 'error');
    if (d.success) setTimeout(()=>location.reload(), 700);
}

// ── Grade ────────────────────────────────────────────────────────────────────
function openGrade(subId, max, current, feedback) {
    document.getElementById('gradeSubId').value  = subId;
    document.getElementById('gradeMax').textContent = max;
    document.getElementById('gradeMarks').value  = current || '';
    document.getElementById('gradeMarks').max    = max;
    document.getElementById('gradeFeedback').value = feedback || '';
    App.openModal('gradeModal');
}
async function submitGrade() {
    const fd = new FormData(document.getElementById('gradeForm'));
    const response = await fetch(window.location.href, {method:'POST',body:fd});
    let d;
    try {
        d = await response.json();
    } catch(e) {
        App.toast('Grade submit error.', 'error');
        return;
    }
    App.toast(d.message, d.success ? 'success' : 'error');
    if (d.success) { App.closeModal('gradeModal'); setTimeout(()=>location.reload(), 700); }
}
</script>
<?php endPage(); ?>
