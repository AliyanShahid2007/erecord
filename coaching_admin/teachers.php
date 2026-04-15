<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');

$pdo = getPDO();
$cid = getCoachingId();
$action = $_GET['action'] ?? 'list';
$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $cnic = trim($_POST['cnic'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $join_date = $_POST['join_date'] ?? date('Y-m-d');
    $salary = (float)($_POST['salary'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $course_ids = $_POST['course_ids'] ?? [];
    $password = $_POST['password'] ?? 'teacher123';
    $id = (int)($_POST['id'] ?? 0);

    if ($a === 'add') {
        if (empty($name)) { $error = 'Teacher name is required.'; }
        else {
            try {
                $photo = null;
                if (!empty($_FILES['photo']['name'])) {
                    $r = uploadFile($_FILES['photo'], 'teachers');
                    if (isset($r['success'])) $photo = $r['path'];
                }
                
                $pdo->beginTransaction();
                $emp_id = 'EMP-' . date('Y') . '-' . str_pad($pdo->query("SELECT COUNT(*)+1 FROM teachers WHERE coaching_id=$cid")->fetchColumn(), 3, '0', STR_PAD_LEFT);
                
                $user_id = null;
                if ($email) {
                    $stmt = $pdo->prepare("INSERT INTO users (coaching_id,role,name,email,password,phone,status) VALUES (?,'teacher',?,?,?,?,'active')");
                    $stmt->execute([$cid,$name,$email,password_hash($password,PASSWORD_DEFAULT),$phone]);
                    $user_id = $pdo->lastInsertId();
                }
                
                $stmt = $pdo->prepare("INSERT INTO teachers (coaching_id,user_id,employee_id,name,email,phone,cnic,qualification,specialization,address,photo,join_date,salary,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,'active')");
                $stmt->execute([$cid,$user_id,$emp_id,$name,$email,$phone,$cnic,$qualification,$specialization,$address,$photo,$join_date,$salary]);
                $tid = $pdo->lastInsertId();
                
                foreach ($course_ids as $cid2) {
                    $pdo->prepare("INSERT IGNORE INTO teacher_courses (coaching_id,teacher_id,course_id) VALUES (?,?,?)")->execute([$cid,$tid,$cid2]);
                }
                
                $pdo->commit();
                logActivity('Added teacher', "Added: $name", 'teachers', $tid);
                $msg = "Teacher '$name' added! Employee ID: $emp_id";
                if ($email) $msg .= " | Login: $email / $password";
                $action = 'list';
            } catch (Exception $e) { $pdo->rollBack(); $error = $e->getMessage(); }
        }
    } elseif ($a === 'edit') {
        $photo_update = '';
        $params = [$name,$email,$phone,$cnic,$qualification,$specialization,$address,$join_date,$salary,$status];
        if (!empty($_FILES['photo']['name'])) {
            $r = uploadFile($_FILES['photo'], 'teachers');
            if (isset($r['success'])) { $photo_update = ',photo=?'; $params[] = $r['path']; }
        }
        $params[] = $id; $params[] = $cid;
        $pdo->prepare("UPDATE teachers SET name=?,email=?,phone=?,cnic=?,qualification=?,specialization=?,address=?,join_date=?,salary=?,status=?$photo_update WHERE id=? AND coaching_id=?")->execute($params);
        // Update course assignments
        $pdo->prepare("DELETE FROM teacher_courses WHERE teacher_id=? AND coaching_id=?")->execute([$id,$cid]);
        foreach ($course_ids as $cid2) {
            $pdo->prepare("INSERT IGNORE INTO teacher_courses (coaching_id,teacher_id,course_id) VALUES (?,?,?)")->execute([$cid,$id,$cid2]);
        }
        logActivity('Updated teacher', "Updated: $name", 'teachers', $id);
        $msg = 'Teacher updated.';
        $action = 'list';
    } elseif ($a === 'delete') {
        $stmt = $pdo->prepare("SELECT name FROM teachers WHERE id=? AND coaching_id=?");
        $stmt->execute([$id,$cid]);
        $t = $stmt->fetch();
        if ($t) {
            $pdo->prepare("DELETE FROM teachers WHERE id=? AND coaching_id=?")->execute([$id,$cid]);
            jsonResponse(['success'=>true,'message'=>'Teacher deleted.']);
        }
        jsonResponse(['success'=>false,'message'=>'Not found.']);
    }
}

$teachers_stmt = $pdo->prepare("SELECT t.*, GROUP_CONCAT(c.name SEPARATOR ', ') as courses FROM teachers t LEFT JOIN teacher_courses tc ON tc.teacher_id=t.id AND tc.coaching_id=t.coaching_id LEFT JOIN courses c ON c.id=tc.course_id WHERE t.coaching_id=? GROUP BY t.id ORDER BY t.created_at DESC");
$teachers_stmt->execute([$cid]);
$teachers = $teachers_stmt->fetchAll();

$courses = $pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]);
$courses = $courses->fetchAll();

$edit_teacher = null;
$edit_teacher_courses = [];
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM teachers WHERE id=? AND coaching_id=?");
    $stmt->execute([(int)$_GET['id'], $cid]);
    $edit_teacher = $stmt->fetch();
    $stmt2 = $pdo->prepare("SELECT course_id FROM teacher_courses WHERE teacher_id=? AND coaching_id=?");
    $stmt2->execute([(int)$_GET['id'], $cid]);
    $edit_teacher_courses = array_column($stmt2->fetchAll(), 'course_id');
}

startPage('Teacher Management', 'Manage your teaching staff');
?>

<?php if ($msg): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="breadcrumb">
    <a href="<?= BASE_URL ?>/coaching_admin/dashboard.php"><i class="fas fa-home"></i></a>
    <span class="separator">/</span>
    <a href="<?= BASE_URL ?>/coaching_admin/teachers.php">Teachers</a>
    <span class="separator">/</span>
    <span class="current"><?= $action==='add'?'Add':'Edit' ?> Teacher</span>
</div>

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="<?= $action ?>">
    <?php if ($edit_teacher): ?><input type="hidden" name="id" value="<?= $edit_teacher['id'] ?>"><?php endif; ?>
    
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fas fa-user-tie"></i> Teacher Information</div></div>
            <div class="card-body">
                <?php $t = $edit_teacher ?? []; ?>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Full Name <span class="required">*</span></label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($t['name']??'') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($t['email']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($t['phone']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CNIC</label>
                        <input type="text" name="cnic" class="form-control" value="<?= htmlspecialchars($t['cnic']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Qualification</label>
                        <input type="text" name="qualification" class="form-control" placeholder="e.g., MSc Physics" value="<?= htmlspecialchars($t['qualification']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Specialization</label>
                        <input type="text" name="specialization" class="form-control" placeholder="e.g., Mathematics" value="<?= htmlspecialchars($t['specialization']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Join Date</label>
                        <input type="date" name="join_date" class="form-control" value="<?= $t['join_date']??date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Monthly Salary (PKR)</label>
                        <input type="number" name="salary" class="form-control" value="<?= $t['salary']??0 ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($t['address']??'') ?></textarea>
                </div>
                <?php if ($action === 'add'): ?>
                <div class="form-group">
                    <label class="form-label">Login Password</label>
                    <input type="text" name="password" class="form-control" placeholder="Leave blank for default: teacher123" value="teacher123">
                </div>
                <?php endif; ?>
                <?php if ($action === 'edit'): ?>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="active" <?= ($t['status']??'')==='active'?'selected':'' ?>>Active</option>
                        <option value="inactive" <?= ($t['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
                    </select>
                </div>
                <?php if (!empty($t['email'])): ?>
                <div style="padding:12px;background:linear-gradient(135deg,#f0f9ff,#e0f2fe);border-radius:8px;border-left:4px solid var(--info);">
                    <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;font-weight:600;margin-bottom:8px;">
                        <i class="fas fa-lock"></i> Login Credentials
                    </div>
                    <div style="font-size:13px;margin-bottom:6px;">
                        <strong style="color:var(--text-secondary);">Email:</strong>
                        <div style="background:white;padding:6px 10px;border-radius:6px;margin-top:4px;font-family:monospace;color:var(--primary);">
                            <?= htmlspecialchars($t['email']) ?>
                        </div>
                    </div>
                    <div style="font-size:13px;">
                        <strong style="color:var(--text-secondary);">Default Password:</strong>
                        <div style="background:white;padding:6px 10px;border-radius:6px;margin-top:4px;font-family:monospace;color:var(--success);">
                            teacher123
                        </div>
                    </div>
                    <div style="font-size:10px;color:#64748b;margin-top:8px;font-style:italic;">
                        <i class="fas fa-info-circle"></i> Teacher can change password after login
                    </div>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="display:flex;flex-direction:column;gap:20px;">
            <div class="card">
                <div class="card-header"><div class="card-title"><i class="fas fa-camera"></i> Photo</div></div>
                <div class="card-body" style="text-align:center;">
                    <?php if (!empty($t['photo'])): ?>
                    <img src="/assets/uploads/<?= $t['photo'] ?>" id="photoPreview" style="width:100px;height:100px;border-radius:50%;object-fit:cover;margin:0 auto 12px;display:block;">
                    <?php else: ?>
                    <img id="photoPreview" style="width:100px;height:100px;border-radius:50%;object-fit:cover;margin:0 auto 12px;display:none;">
                    <div style="width:100px;height:100px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:32px;color:#cbd5e1;" id="photoPlaceholder">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <?php endif; ?>
                    <input type="file" name="photo" accept="image/*" class="form-control" data-photo-preview="photoPreview">
                </div>
            </div>
            
            <div class="card">
                <div class="card-header"><div class="card-title"><i class="fas fa-book"></i> Assign Courses</div></div>
                <div class="card-body">
                    <?php if (empty($courses)): ?>
                    <div class="alert alert-info"><i class="fas fa-info-circle"></i> No courses available. <a href="/coaching_admin/courses.php?action=add">Add courses first.</a></div>
                    <?php else: ?>
                    <?php foreach ($courses as $c): ?>
                    <label style="display:flex;align-items:center;gap:10px;padding:8px 12px;border:1.5px solid var(--border);border-radius:8px;cursor:pointer;margin-bottom:8px;transition:all 0.2s;">
                        <input type="checkbox" name="course_ids[]" value="<?= $c['id'] ?>" 
                               <?= in_array($c['id'], $edit_teacher_courses)?'checked':'' ?>
                               style="accent-color:var(--primary);">
                        <span style="font-size:13.5px;"><?= htmlspecialchars($c['name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:4px;">
        <a href="<?= BASE_URL ?>/coaching_admin/teachers.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
        <button type="submit" class="btn btn-primary"><i class="fas fa-<?= $action==='add'?'user-plus':'save' ?>"></i> <?= $action==='add'?'Add Teacher':'Save Changes' ?></button>
    </div>
</form>

<?php else: ?>
<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-chalkboard-teacher" style="color:var(--primary);margin-right:8px;"></i>Teachers</h2>
        <p><?= count($teachers) ?> teaching staff members</p>
    </div>
    <a href="<?= BASE_URL ?>/coaching_admin/teachers.php?action=add" class="btn btn-primary">
        <i class="fas fa-user-plus"></i> Add Teacher
    </a>
</div>

<div class="card">
    <div class="card-header">
        <div class="card-title"></div>
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input type="text" placeholder="Search teachers..." data-search="teachersTable">
        </div>
    </div>
    <div class="table-responsive">
        <table class="custom-table" id="teachersTable">
            <thead>
                <tr><th>Teacher</th><th>Employee ID</th><th>Qualification</th><th>Courses</th><th>Phone</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (empty($teachers)): ?>
                <tr><td colspan="7"><div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-chalkboard-teacher"></i></div>
                    <h4>No Teachers Yet</h4>
                    <a href="<?= BASE_URL ?>/coaching_admin/teachers.php?action=add" class="btn btn-primary btn-sm">Add First Teacher</a>
                </div></td></tr>
                <?php else: ?>
                <?php foreach ($teachers as $t): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if ($t['photo']): ?>
                            <img src="<?= BASE_URL ?>/assets/uploads/<?= $t['photo'] ?>" class="avatar avatar-sm">
                            <?php else: ?>
                            <div class="avatar avatar-sm" style="background:var(--primary);"><?= strtoupper(substr($t['name'],0,1)) ?></div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:600;"><?= htmlspecialchars($t['name']) ?></div>
                                <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars($t['email']??'') ?></div>
                            </div>
                        </div>
                    </td>
                    <td><code style="font-size:12px;background:#f1f5f9;padding:2px 6px;border-radius:4px;"><?= htmlspecialchars($t['employee_id']??'') ?></code></td>
                    <td style="font-size:13px;"><?= htmlspecialchars($t['qualification']??'N/A') ?></td>
                    <td style="font-size:12px;max-width:180px;"><?= htmlspecialchars($t['courses']??'No courses') ?></td>
                    <td><?= htmlspecialchars($t['phone']??'') ?></td>
                    <td><span class="badge badge-<?= $t['status']==='active'?'success':'secondary' ?>"><?= ucfirst($t['status']) ?></span></td>
                    <td>
                        <div class="btn-group">
                            <a href="<?= BASE_URL ?>/coaching_admin/teachers.php?action=edit&id=<?= $t['id'] ?>" class="btn btn-sm btn-icon btn-outline-primary"><i class="fas fa-edit"></i></a>
                            <button onclick="deleteTeacher(<?= $t['id'] ?>)" class="btn btn-sm btn-icon btn-outline-danger"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function deleteTeacher(id) {
    if (!confirm('Delete this teacher?')) return;
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    fetch('<?= BASE_URL ?>/coaching_admin/teachers.php', {method:'POST',body:fd})
        .then(r=>r.json()).then(d => {
            App.toast(d.message, d.success?'success':'error');
            if (d.success) setTimeout(()=>location.reload(),800);
        });
}
</script>
<?php endif; ?>
<?php endPage(); ?>
