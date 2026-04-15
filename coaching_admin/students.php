<?php
define('BASEPATH', __DIR__ . '/../');
define('BASE_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');

$pdo = getPDO();
$cid = getCoachingId();
$action = $_GET['action'] ?? 'list';
$msg = '';
$error = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    
    if ($a === 'add' || $a === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $father_name = trim($_POST['father_name'] ?? '');
        $cnic = trim($_POST['cnic'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $parent_phone = trim($_POST['parent_phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $course_id = (int)($_POST['course_id'] ?? 0);
        $class_name = trim($_POST['class_name'] ?? '');
        $section = trim($_POST['section'] ?? '');
        $dob = $_POST['dob'] ?? null;
        $gender = $_POST['gender'] ?? 'male';
        $admission_date = $_POST['admission_date'] ?? date('Y-m-d');
        $blood_group = trim($_POST['blood_group'] ?? '');
        $emergency_contact = trim($_POST['emergency_contact'] ?? '');
        $status = $_POST['status'] ?? 'active';
        
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $result = uploadFile($_FILES['photo'], 'students');
            if (isset($result['success'])) $photo = $result['path'];
        }
        
        if (empty($name)) { $error = 'Student name is required.'; }
        else {
            if ($a === 'add') {
                $admission_no = generateAdmissionNo($cid);
                $student_email = $email;
                $student_pass = password_hash('student123', PASSWORD_DEFAULT);
                
                $pdo->beginTransaction();
                try {
                    // Create user account for student
                    $user_id = null;
                    if ($email) {
                        $stmt = $pdo->prepare("INSERT INTO users (coaching_id, role, name, email, password, phone, status) VALUES (?,?,?,?,?,?,'active')");
                        $stmt->execute([$cid, 'student', $name, $email, $student_pass, $phone]);
                        $user_id = $pdo->lastInsertId();
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO students (coaching_id,user_id,admission_no,name,father_name,cnic,phone,parent_phone,email,address,city,photo,course_id,class_name,section,dob,gender,admission_date,blood_group,emergency_contact,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'active')");
                    $stmt->execute([$cid,$user_id,$admission_no,$name,$father_name,$cnic,$phone,$parent_phone,$email,$address,$city,$photo,$course_id ?: null,$class_name,$section,$dob ?: null,$gender,$admission_date,$blood_group,$emergency_contact]);
                    $sid = $pdo->lastInsertId();
                    
                    // Add monthly fee if course has fee
                    if ($course_id) {
                        $course = $pdo->prepare("SELECT fee FROM courses WHERE id=? AND coaching_id=?");
                        $course->execute([$course_id, $cid]);
                        $c = $course->fetch();
                        if ($c && $c['fee'] > 0) {
                            $pdo->prepare("INSERT INTO fees (coaching_id,student_id,course_id,fee_type,month,year,amount,due_date,status) VALUES (?,?,?,'monthly',?,?,?,?,?)")
                                ->execute([$cid,$sid,$course_id,date('F'),date('Y'),$c['fee'],date('Y-m-28'),'pending']);
                        }
                    }
                    
                    $pdo->commit();
                    logActivity('Added student', "Added: $name (ADM: $admission_no)", 'students', $sid);
                    $msg = "Student '$name' added successfully! Admission No: $admission_no";
                    if ($email) $msg .= " | Login: $email / student123";
                    $action = 'list';
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Error: ' . $e->getMessage();
                }
            } else {
                $updates = "name=?,father_name=?,cnic=?,phone=?,parent_phone=?,email=?,address=?,city=?,course_id=?,class_name=?,section=?,dob=?,gender=?,admission_date=?,blood_group=?,emergency_contact=?,status=?";
                $params = [$name,$father_name,$cnic,$phone,$parent_phone,$email,$address,$city,$course_id ?: null,$class_name,$section,$dob ?: null,$gender,$admission_date,$blood_group,$emergency_contact,$status];
                if ($photo) { $updates .= ",photo=?"; $params[] = $photo; }
                $params[] = $id; $params[] = $cid;
                $pdo->prepare("UPDATE students SET $updates WHERE id=? AND coaching_id=?")->execute($params);
                logActivity('Updated student', "Updated: $name", 'students', $id);
                $msg = "Student updated successfully!";
                $action = 'list';
            }
        }
    }
    
    if ($a === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT name FROM students WHERE id=? AND coaching_id=?");
        $stmt->execute([$id, $cid]);
        $s = $stmt->fetch();
        if ($s) {
            $pdo->prepare("DELETE FROM students WHERE id=? AND coaching_id=?")->execute([$id, $cid]);
            logActivity('Deleted student', "Deleted: ".$s['name'], 'students', $id);
            jsonResponse(['success' => true, 'message' => 'Student deleted.']);
        }
        jsonResponse(['success' => false, 'message' => 'Student not found.']);
    }
}

// Fetch students
$search = $_GET['search'] ?? '';
$course_filter = $_GET['course'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where = "WHERE s.coaching_id = ?";
$params = [$cid];
if ($search) { $where .= " AND (s.name LIKE ? OR s.admission_no LIKE ? OR s.cnic LIKE ? OR s.phone LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]); }
if ($course_filter) { $where .= " AND s.course_id = ?"; $params[] = $course_filter; }
if ($status_filter) { $where .= " AND s.status = ?"; $params[] = $status_filter; }

$stmt = $pdo->prepare("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id $where ORDER BY s.created_at DESC");
$stmt->execute($params);
$students = $stmt->fetchAll();

// Courses for dropdown
$courses = $pdo->prepare("SELECT * FROM courses WHERE coaching_id=? AND status='active' ORDER BY name");
$courses->execute([$cid]);
$courses = $courses->fetchAll();

// Edit student
$edit_student = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id=? AND coaching_id=?");
    $stmt->execute([(int)$_GET['id'], $cid]);
    $edit_student = $stmt->fetch();
    if (!$edit_student) $action = 'list';
}

$student_view = null;
if ($action === 'view' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id WHERE s.id=? AND s.coaching_id=?");
    $stmt->execute([(int)$_GET['id'], $cid]);
    $student_view = $stmt->fetch();
}

startPage('Student Management', 'Manage all students');
?>

<?php if ($msg): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($action === 'view' && $student_view): ?>
<!-- Student Profile View -->
<div class="breadcrumb">
    <a href="/coaching_admin/dashboard.php"><i class="fas fa-home"></i></a>
    <span class="separator">/</span>
    <a href="/coaching_admin/students.php">Students</a>
    <span class="separator">/</span>
    <span class="current"><?= htmlspecialchars($student_view['name']) ?></span>
</div>
<div style="display:grid;grid-template-columns:300px 1fr;gap:24px;">
    <div>
        <div class="card" id="studentProfile">
            <div style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));padding:32px 24px;text-align:center;position:relative;">
                <?php if ($student_view['photo']): ?>
                <img src="/assets/uploads/<?= $student_view['photo'] ?>" style="width:90px;height:90px;border-radius:50%;object-fit:cover;border:4px solid white;margin-bottom:12px;">
                <?php else: ?>
                <div style="width:90px;height:90px;border-radius:50%;background:rgba(255,255,255,0.2);border:4px solid rgba(255,255,255,0.5);margin:0 auto 12px;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:700;color:white;">
                    <?= strtoupper(substr($student_view['name'],0,1)) ?>
                </div>
                <?php endif; ?>
                <h3 style="color:white;font-size:16px;margin-bottom:4px;"><?= htmlspecialchars($student_view['name']) ?></h3>
                <p style="color:rgba(255,255,255,0.7);font-size:12px;"><?= htmlspecialchars($student_view['admission_no']) ?></p>
                <span class="badge badge-<?= $student_view['status']==='active'?'success':'secondary' ?>" style="margin-top:8px;"><?= ucfirst($student_view['status']) ?></span>
            </div>
            <div class="card-body">
                <?php
                $fields = [
                    ['label'=>'Course','val'=>$student_view['course_name']??'N/A'],
                    ['label'=>'Class','val'=>$student_view['class_name']],
                    ['label'=>'Section','val'=>$student_view['section']],
                    ['label'=>'Father Name','val'=>$student_view['father_name']],
                    ['label'=>'CNIC','val'=>$student_view['cnic']],
                    ['label'=>'Phone','val'=>$student_view['phone']],
                    ['label'=>'Parent Phone','val'=>$student_view['parent_phone']],
                    ['label'=>'Email','val'=>$student_view['email']],
                    ['label'=>'Gender','val'=>ucfirst($student_view['gender']??'')],
                    ['label'=>'Blood Group','val'=>$student_view['blood_group']],
                    ['label'=>'DOB','val'=>$student_view['dob'] ? date('d M Y',strtotime($student_view['dob'])) : 'N/A'],
                    ['label'=>'Admission Date','val'=>date('d M Y',strtotime($student_view['admission_date']))],
                    ['label'=>'Address','val'=>$student_view['address']],
                ];
                foreach ($fields as $f): if (empty($f['val'])) continue;
                ?>
                <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #f1f5f9;font-size:13px;">
                    <span style="color:var(--text-secondary);"><?= $f['label'] ?></span>
                    <span style="font-weight:500;max-width:150px;text-align:right;"><?= htmlspecialchars($f['val']) ?></span>
                </div>
                <?php endforeach; ?>
                
                <?php if ($student_view['email']): ?>
                <div style="margin-top:20px;padding:12px;background:linear-gradient(135deg,#f0f9ff,#e0f2fe);border-radius:8px;border-left:4px solid var(--info);">
                    <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;font-weight:600;margin-bottom:8px;">
                        <i class="fas fa-lock"></i> Login Credentials
                    </div>
                    <div style="font-size:13px;margin-bottom:6px;">
                        <strong style="color:var(--text-secondary);">Email:</strong>
                        <div style="background:white;padding:6px 10px;border-radius:6px;margin-top:4px;font-family:monospace;color:var(--primary);">
                            <?= htmlspecialchars($student_view['email']) ?>
                        </div>
                    </div>
                    <div style="font-size:13px;">
                        <strong style="color:var(--text-secondary);">Default Password:</strong>
                        <div style="background:white;padding:6px 10px;border-radius:6px;margin-top:4px;font-family:monospace;color:var(--success);">
                            student123
                        </div>
                    </div>
                    <div style="font-size:10px;color:#64748b;margin-top:8px;font-style:italic;">
                        <i class="fas fa-info-circle"></i> Student can change password after first login
                    </div>
                </div>
                <?php endif; ?>
                
                <div style="margin-top:16px;display:flex;gap:8px;">
                    <a href="/coaching_admin/students.php?action=edit&id=<?= $student_view['id'] ?>" class="btn btn-primary btn-sm" style="flex:1;justify-content:center;">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <button onclick="printElement('studentProfile')" class="btn btn-secondary btn-sm" style="flex:1;justify-content:center;">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
                <a href="/coaching_admin/students.php?action=idcard&id=<?= $student_view['id'] ?>" class="btn btn-outline-primary btn-sm w-full" style="margin-top:8px;justify-content:center;width:100%;">
                    <i class="fas fa-id-card"></i> Generate ID Card
                </a>
            </div>
        </div>
    </div>
    
    <div style="display:flex;flex-direction:column;gap:20px;">
        <!-- Attendance Summary -->
        <?php
        $att_stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE student_id=? AND coaching_id=? AND date >= DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY status");
        $att_stmt->execute([$student_view['id'], $cid]);
        $att_data = [];
        foreach ($att_stmt->fetchAll() as $row) $att_data[$row['status']] = $row['count'];
        $total_att = array_sum($att_data);
        $pct = $total_att > 0 ? round(($att_data['present']??0)/$total_att*100) : 0;
        ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-clipboard-check"></i> Attendance (Last 30 Days)</div>
            </div>
            <div class="card-body" style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;text-align:center;">
                <div><div style="font-size:24px;font-weight:800;color:var(--success);"><?= $att_data['present']??0 ?></div><div style="font-size:12px;color:var(--text-secondary);">Present</div></div>
                <div><div style="font-size:24px;font-weight:800;color:var(--danger);"><?= $att_data['absent']??0 ?></div><div style="font-size:12px;color:var(--text-secondary);">Absent</div></div>
                <div><div style="font-size:24px;font-weight:800;color:var(--warning);"><?= $att_data['late']??0 ?></div><div style="font-size:12px;color:var(--text-secondary);">Late</div></div>
                <div><div style="font-size:24px;font-weight:800;color:var(--primary);"><?= $pct ?>%</div><div style="font-size:12px;color:var(--text-secondary);">Overall</div></div>
            </div>
            <?php if ($pct < 75 && $total_att > 0): ?>
            <div style="padding:10px 20px;background:#fef3c7;border-top:1px solid #fde68a;">
                <i class="fas fa-exclamation-triangle" style="color:#d97706;"></i>
                <span style="font-size:12.5px;color:#92400e;"> Low attendance warning! Below 75%</span>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Fee Summary -->
        <?php
        $fees_stmt = $pdo->prepare("SELECT * FROM fees WHERE student_id=? AND coaching_id=? ORDER BY year DESC, created_at DESC LIMIT 6");
        $fees_stmt->execute([$student_view['id'], $cid]);
        $student_fees = $fees_stmt->fetchAll();
        ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-money-bill-wave"></i> Fee History</div>
                <a href="<?= BASE_URL ?>/coaching_admin/fees.php?student=<?= $student_view['id'] ?>" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead><tr><th>Month/Year</th><th>Amount</th><th>Paid</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($student_fees as $f): ?>
                        <tr>
                            <td><?= htmlspecialchars($f['month'].' '.$f['year']) ?></td>
                            <td>PKR <?= number_format($f['amount']) ?></td>
                            <td>PKR <?= number_format($f['paid_amount']) ?></td>
                            <td><span class="badge badge-<?= ['paid'=>'success','pending'=>'warning','overdue'=>'danger','partial'=>'info'][$f['status']]??'secondary' ?>"><?= ucfirst($f['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($student_fees)): ?><tr><td colspan="4" style="text-align:center;color:var(--text-secondary);padding:20px;">No fee records</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Exam Results -->
        <?php
        $res_stmt = $pdo->prepare("SELECT r.*, e.name as exam_name, e.exam_type FROM results r JOIN exams e ON e.id=r.exam_id WHERE r.student_id=? AND r.coaching_id=? ORDER BY r.created_at DESC LIMIT 6");
        $res_stmt->execute([$student_view['id'], $cid]);
        $student_results = $res_stmt->fetchAll();
        ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-chart-bar"></i> Recent Results</div>
            </div>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead><tr><th>Exam</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($student_results as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['exam_name']) ?></td>
                            <td><?= $r['obtained_marks'] ?>/<?= $r['total_marks'] ?></td>
                            <td><?= $r['percentage'] ?>%</td>
                            <td><strong style="color:var(--primary);"><?= $r['grade'] ?></strong></td>
                            <td><span class="badge badge-<?= $r['status']==='pass'?'success':'danger' ?>"><?= ucfirst($r['status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($student_results)): ?><tr><td colspan="5" style="text-align:center;color:var(--text-secondary);padding:20px;">No results yet</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Form -->
<div class="breadcrumb">
    <a href="<?= BASE_URL ?>coaching_admin/dashboard.php"><i class="fas fa-home"></i></a>
    <span class="separator">/</span>
    <a href="<?= BASE_URL ?>coaching_admin/students.php">Students</a>
    <span class="separator">/</span>
    <span class="current"><?= $action === 'add' ? 'Add New' : 'Edit' ?> Student</span>
</div>

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="<?= $action ?>">
    <?php if ($edit_student): ?>
    <input type="hidden" name="id" value="<?= $edit_student['id'] ?>">
    <?php endif; ?>
    
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-user"></i> Personal Information</div>
            </div>
            <div class="card-body">
                <?php $s = $edit_student ?? []; ?>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Student Name <span class="required">*</span></label>
                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($s['name']??'') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Father's Name</label>
                        <input type="text" name="father_name" class="form-control" value="<?= htmlspecialchars($s['father_name']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CNIC</label>
                        <input type="text" name="cnic" class="form-control" placeholder="xxxxx-xxxxxxx-x" value="<?= htmlspecialchars($s['cnic']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="dob" class="form-control" value="<?= $s['dob']??'' ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-control">
                            <option value="male" <?= ($s['gender']??'')=='male'?'selected':'' ?>>Male</option>
                            <option value="female" <?= ($s['gender']??'')=='female'?'selected':'' ?>>Female</option>
                            <option value="other" <?= ($s['gender']??'')=='other'?'selected':'' ?>>Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Blood Group</label>
                        <select name="blood_group" class="form-control">
                            <option value="">Select</option>
                            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                            <option value="<?= $bg ?>" <?= ($s['blood_group']??'')===$bg?'selected':'' ?>><?= $bg ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($s['phone']??'') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parent Phone</label>
                        <input type="text" name="parent_phone" class="form-control" value="<?= htmlspecialchars($s['parent_phone']??'') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($s['email']??'') ?>" placeholder="student@email.com">
                    <div class="form-hint">Student login email (if provided)</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Emergency Contact</label>
                    <input type="text" name="emergency_contact" class="form-control" value="<?= htmlspecialchars($s['emergency_contact']??'') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($s['address']??'') ?></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($s['city']??'') ?>">
                </div>
            </div>
        </div>
        
        <div style="display:flex;flex-direction:column;gap:20px;">
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-graduation-cap"></i> Academic Details</div>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-control">
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($s['course_id']??0)==$c['id']?'selected':'' ?>>
                                <?= htmlspecialchars($c['name']) ?> (PKR <?= number_format($c['fee']) ?>/mo)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="form-group">
                            <label class="form-label">Class</label>
                            <input type="text" name="class_name" class="form-control" placeholder="e.g., Matric, FSc" value="<?= htmlspecialchars($s['class_name']??'') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Section</label>
                            <input type="text" name="section" class="form-control" placeholder="e.g., A, B" value="<?= htmlspecialchars($s['section']??'') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Admission Date</label>
                        <input type="date" name="admission_date" class="form-control" value="<?= $s['admission_date']??date('Y-m-d') ?>">
                    </div>
                    <?php if ($action === 'edit'): ?>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <option value="active" <?= ($s['status']??'')==='active'?'selected':'' ?>>Active</option>
                            <option value="inactive" <?= ($s['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
                            <option value="graduated" <?= ($s['status']??'')==='graduated'?'selected':'' ?>>Graduated</option>
                            <option value="dropped" <?= ($s['status']??'')==='dropped'?'selected':'' ?>>Dropped</option>
                        </select>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="card-title"><i class="fas fa-camera"></i> Student Photo</div>
                </div>
                <div class="card-body" style="text-align:center;">
                    <?php if (!empty($s['photo'])): ?>
                    <img src="/assets/uploads/<?= $s['photo'] ?>" id="photoPreview" style="max-height:120px;border-radius:12px;margin-bottom:12px;display:block;margin:0 auto 12px;">
                    <?php else: ?>
                    <div id="photoPreviewDiv" style="width:100px;height:100px;border-radius:50%;background:#f1f5f9;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;font-size:32px;color:#cbd5e1;">
                        <i class="fas fa-user"></i>
                    </div>
                    <img id="photoPreview" style="max-height:120px;border-radius:12px;margin:0 auto 12px;display:none;">
                    <?php endif; ?>
                    <input type="file" name="photo" accept="image/*" class="form-control" data-photo-preview="photoPreview">
                    <div class="form-hint" style="text-align:center;margin-top:6px;">JPG, PNG max 2MB</div>
                </div>
            </div>
        </div>
    </div>
    
    <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:4px;">
        <a href="<?= BASE_URL ?>coaching_admin/students.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-<?= $action==='add'?'user-plus':'save' ?>"></i>
            <?= $action==='add'?'Add Student':'Update Student' ?>
        </button>
    </div>
</form>

<?php else: ?>
<!-- List View -->
<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-user-graduate" style="color:var(--primary);margin-right:8px;"></i>Students</h2>
        <p><?= count($students) ?> students found</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>coaching_admin/students.php?action=add" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Add Student
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:16px 20px;">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label" style="margin-bottom:4px;">Search</label>
                <div class="search-box" style="width:100%;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" name="search" placeholder="Name, CNIC, Phone, Adm No..." class="form-control" style="width:100%;padding-left:38px;" value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div style="min-width:160px;">
                <label class="form-label" style="margin-bottom:4px;">Course</label>
                <select name="course" class="form-control">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $course_filter==$c['id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="min-width:140px;">
                <label class="form-label" style="margin-bottom:4px;">Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active" <?= $status_filter==='active'?'selected':'' ?>>Active</option>
                    <option value="inactive" <?= $status_filter==='inactive'?'selected':'' ?>>Inactive</option>
                    <option value="graduated" <?= $status_filter==='graduated'?'selected':'' ?>>Graduated</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?= BASE_URL ?>coaching_admin/students.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="custom-table" id="studentsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th class="sortable">Student</th>
                    <th>Adm. No</th>
                    <th>Course</th>
                    <th>Phone</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($students)): ?>
                <tr><td colspan="8">
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="fas fa-user-graduate"></i></div>
                        <h4>No Students Found</h4>
                        <p>Start by adding your first student.</p>
                        <a href="<?= BASE_URL ?>/coaching_admin/students.php?action=add" class="btn btn-primary">Add First Student</a>
                    </div>
                </td></tr>
                <?php else: ?>
                <?php foreach ($students as $i => $s): ?>
                <tr>
                    <td style="color:var(--text-secondary);font-size:12px;"><?= $i+1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if ($s['photo']): ?>
                            <img src="/assets/uploads/<?= $s['photo'] ?>" class="avatar avatar-sm">
                            <?php else: ?>
                            <div class="avatar avatar-sm" style="background:<?= ['#6366f1','#10b981','#f59e0b','#ef4444','#3b82f6'][crc32($s['name'])%5] ?>;">
                                <?= strtoupper(substr($s['name'],0,1)) ?>
                            </div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:600;"><?= htmlspecialchars($s['name']) ?></div>
                                <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars($s['father_name']??'') ?></div>
                            </div>
                        </div>
                    </td>
                    <td><code style="font-size:12px;background:#f1f5f9;padding:2px 6px;border-radius:4px;"><?= htmlspecialchars($s['admission_no']??'') ?></code></td>
                    <td style="font-size:13px;"><?= htmlspecialchars($s['course_name']??'N/A') ?></td>
                    <td style="font-size:13px;"><?= htmlspecialchars($s['phone']??'') ?></td>
                    <td>
                        <?php $sc = ['active'=>'success','inactive'=>'secondary','graduated'=>'info','dropped'=>'danger']; ?>
                        <span class="badge badge-<?= $sc[$s['status']]??'secondary' ?>"><?= ucfirst($s['status']) ?></span>
                    </td>
                    <td style="font-size:12px;color:var(--text-secondary);"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                    <td>
                        <div class="btn-group">
                            <a href="<?= BASE_URL ?>coaching_admin/students.php?action=view&id=<?= $s['id'] ?>" class="btn btn-sm btn-icon btn-secondary" title="View Profile">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="<?= BASE_URL ?>/coaching_admin/students.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-sm btn-icon btn-outline-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button onclick="confirmDelete('<?= BASE_URL ?>coaching_admin/students.php', '<?= $s['id'] ?>', 'Are you sure to delete this student?')" 
                                    class="btn btn-sm btn-icon btn-outline-danger" title="Delete">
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

<script>
function confirmDelete(url, id, msg) {
    if (!confirm(msg)) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    form.innerHTML = `<input name="action" value="delete"><input name="id" value="${id}">`;
    document.body.appendChild(form);
    fetch(url, {
        method: 'POST',
        body: new FormData(form)
    }).then(r => r.json()).then(d => {
        App.toast(d.message, d.success?'success':'error');
        if (d.success) setTimeout(() => location.reload(), 800);
    });
    document.body.removeChild(form);
}
</script>

<?php endif; ?>
<?php endPage(); ?>
