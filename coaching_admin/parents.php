<?php
define('BASEPATH', __DIR__ . '/../');
define('BASEPATH_URL', '/erecord/');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
requireRole('coaching_admin', '/index.php');
$pdo = getPDO(); $cid = getCoachingId();
$msg=''; $error='';
$action = $_GET['action'] ?? 'list';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';

    if ($a === 'add' || $a === 'edit') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $cnic     = trim($_POST['cnic'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        $occupation = trim($_POST['occupation'] ?? '');
        $relation = $_POST['relation'] ?? 'father';
        $status   = $_POST['status'] ?? 'active';
        $student_ids = $_POST['student_ids'] ?? [];

        if (!$name) {
            jsonResponse(['success' => false, 'message' => 'Parent name is required.']);
        }

        if ($a === 'add') {
            // Create user account if email provided
            $user_id = null;
            if ($email) {
                // Check if user exists
                $ucheck = $pdo->prepare("SELECT id FROM users WHERE email=?");
                $ucheck->execute([$email]);
                $existing_user = $ucheck->fetch();
                if ($existing_user) {
                    $user_id = $existing_user['id'];
                } else {
                    $pass_hash = password_hash('password123', PASSWORD_DEFAULT);
                    $pdo->prepare("INSERT INTO users (coaching_id, role, name, email, password, status) VALUES (?,?,?,?,?,'active')")
                        ->execute([$cid, 'parent', $name, $email, $pass_hash]);
                    $user_id = $pdo->lastInsertId();
                }
            }

            $pdo->prepare("INSERT INTO parents (coaching_id, user_id, name, email, phone, cnic, address, occupation, relation, status) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$cid, $user_id, $name, $email, $phone, $cnic, $address, $occupation, $relation, $status]);
            $parent_id = $pdo->lastInsertId();

            // Link students
            foreach ((array)$student_ids as $sid) {
                $sid = (int)$sid;
                if ($sid) {
                    $pdo->prepare("INSERT IGNORE INTO student_parents (student_id, parent_id) VALUES (?,?)")
                        ->execute([$sid, $parent_id]);
                    $pdo->prepare("UPDATE students SET parent_id=?, parent_email=? WHERE id=? AND coaching_id=?")
                        ->execute([$parent_id, $email, $sid, $cid]);
                }
            }

            logActivity('Added parent', "Added parent: $name", 'parents');
            $cred_msg = $email ? " | Login: $email / password123" : "";
            jsonResponse(['success' => true, 'message' => "Parent '$name' added!$cred_msg"]);

        } else {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE parents SET name=?,email=?,phone=?,cnic=?,address=?,occupation=?,relation=?,status=? WHERE id=? AND coaching_id=?")
                ->execute([$name, $email, $phone, $cnic, $address, $occupation, $relation, $status, $id, $cid]);

            // Re-link students
            $pdo->prepare("DELETE FROM student_parents WHERE parent_id=?")->execute([$id]);
            foreach ((array)$student_ids as $sid) {
                $sid = (int)$sid;
                if ($sid) {
                    $pdo->prepare("INSERT IGNORE INTO student_parents (student_id, parent_id) VALUES (?,?)")
                        ->execute([$sid, $id]);
                    $pdo->prepare("UPDATE students SET parent_id=?, parent_email=? WHERE id=? AND coaching_id=?")
                        ->execute([$id, $email, $sid, $cid]);
                }
            }

            logActivity('Updated parent', "Updated parent: $name", 'parents', $id);
            jsonResponse(['success' => true, 'message' => 'Parent updated successfully!']);
        }
    }

    if ($a === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        // Unlink students
        $pdo->prepare("DELETE FROM student_parents WHERE parent_id=?")->execute([$id]);
        $pdo->prepare("UPDATE students SET parent_id=NULL WHERE parent_id=? AND coaching_id=?")->execute([$id, $cid]);
        $pdo->prepare("DELETE FROM parents WHERE id=? AND coaching_id=?")->execute([$id, $cid]);
        jsonResponse(['success' => true, 'message' => 'Parent deleted.']);
    }

    if ($a === 'get') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT p.*, GROUP_CONCAT(sp.student_id) as student_ids_str FROM parents p LEFT JOIN student_parents sp ON sp.parent_id=p.id WHERE p.id=? AND p.coaching_id=? GROUP BY p.id");
        $stmt->execute([$id, $cid]);
        $parent = $stmt->fetch();
        if ($parent) {
            $parent['student_ids'] = $parent['student_ids_str'] ? explode(',', $parent['student_ids_str']) : [];
        }
        jsonResponse($parent ?: []);
    }
}

// View single parent
$parent_view = null;
if ($action === 'view') {
    $pid = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM parents WHERE id=? AND coaching_id=?");
    $stmt->execute([$pid, $cid]);
    $parent_view = $stmt->fetch();
}

// Get parents list with student counts
$search = trim($_GET['search'] ?? '');
$where = "WHERE p.coaching_id=?"; $params = [$cid];
if ($search) { $where .= " AND (p.name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); }

$stmt = $pdo->prepare("SELECT p.*, COUNT(DISTINCT sp.student_id) as child_count,
    GROUP_CONCAT(s.name SEPARATOR ', ') as children_names
    FROM parents p
    LEFT JOIN student_parents sp ON sp.parent_id=p.id
    LEFT JOIN students s ON s.id=sp.student_id
    $where GROUP BY p.id ORDER BY p.created_at DESC");
$stmt->execute($params);
$parents = $stmt->fetchAll();

// Get students for dropdown
$students_stmt = $pdo->prepare("SELECT id, name, admission_no FROM students WHERE coaching_id=? AND status='active' ORDER BY name");
$students_stmt->execute([$cid]);
$all_students = $students_stmt->fetchAll();

// Get linked students for a parent (for view)
$parent_children = [];
if ($parent_view) {
    $cs = $pdo->prepare("SELECT s.*, c.name as course_name FROM students s LEFT JOIN courses c ON c.id=s.course_id LEFT JOIN student_parents sp ON sp.student_id=s.id WHERE sp.parent_id=? AND s.coaching_id=?");
    $cs->execute([$parent_view['id'], $cid]);
    $parent_children = $cs->fetchAll();
}

startPage('Parents', 'Manage parent accounts and link to students');
?>

<div class="page-header">
    <div class="page-header-left">
        <h2><i class="fas fa-users" style="color:var(--primary);margin-right:8px;"></i>Parents</h2>
        <p><?= count($parents) ?> parents registered</p>
    </div>
    <button onclick="openAddModal()" class="btn btn-primary"><i class="fas fa-plus"></i> Add Parent</button>
</div>

<?php if ($action === 'view' && $parent_view): ?>
<!-- Parent Profile View -->
<div class="breadcrumb" style="margin-bottom:16px;">
    <a href="<?= BASE_URL ?>coaching_admin/parents.php"><i class="fas fa-users"></i> Parents</a>
    <span class="separator">/</span>
    <span class="current"><?= htmlspecialchars($parent_view['name']) ?></span>
</div>

<div style="display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start;" class="parent-profile-grid">
    <!-- Left: Profile card -->
    <div class="card animate">
        <div style="padding:28px;text-align:center;border-bottom:1px solid var(--border);">
            <div style="width:80px;height:80px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:700;color:white;margin:0 auto 16px;">
                <?= strtoupper(substr($parent_view['name'], 0, 1)) ?>
            </div>
            <h3 style="font-size:18px;font-weight:700;margin-bottom:4px;"><?= htmlspecialchars($parent_view['name']) ?></h3>
            <div style="font-size:13px;color:var(--text-secondary);margin-bottom:12px;">
                <?= ucfirst($parent_view['relation'] ?? 'Guardian') ?>
            </div>
            <span class="badge badge-<?= $parent_view['status'] === 'active' ? 'success' : 'secondary' ?>">
                <?= ucfirst($parent_view['status']) ?>
            </span>
        </div>
        <div style="padding:20px;">
            <?php
            $fields = [
                ['label' => 'Email', 'icon' => 'fas fa-envelope', 'value' => $parent_view['email'] ?? '—'],
                ['label' => 'Phone', 'icon' => 'fas fa-phone', 'value' => $parent_view['phone'] ?? '—'],
                ['label' => 'CNIC', 'icon' => 'fas fa-id-card', 'value' => $parent_view['cnic'] ?? '—'],
                ['label' => 'Occupation', 'icon' => 'fas fa-briefcase', 'value' => $parent_view['occupation'] ?? '—'],
                ['label' => 'Address', 'icon' => 'fas fa-map-marker-alt', 'value' => $parent_view['address'] ?? '—'],
            ];
            foreach ($fields as $f): ?>
            <div style="display:flex;align-items:flex-start;gap:10px;padding:8px 0;border-bottom:1px solid #f1f5f9;">
                <i class="<?= $f['icon'] ?>" style="color:var(--primary);width:16px;margin-top:3px;flex-shrink:0;font-size:13px;"></i>
                <div>
                    <div style="font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:0.05em;"><?= $f['label'] ?></div>
                    <div style="font-size:13.5px;font-weight:500;"><?= htmlspecialchars($f['value']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if ($parent_view['email']): ?>
            <div style="margin-top:16px;padding:12px;background:#f0f9ff;border-radius:8px;border:1px solid #bae6fd;">
                <div style="font-size:11px;font-weight:700;color:#0369a1;text-transform:uppercase;margin-bottom:6px;"><i class="fas fa-key"></i> Login Credentials</div>
                <div style="font-size:12.5px;"><strong>Email:</strong> <?= htmlspecialchars($parent_view['email']) ?></div>
                <div style="font-size:12.5px;"><strong>Password:</strong> password123</div>
            </div>
            <?php endif; ?>

            <div style="display:flex;gap:8px;margin-top:16px;">
                <button onclick="editParent(<?= $parent_view['id'] ?>)" class="btn btn-primary btn-sm" style="flex:1;justify-content:center;">
                    <i class="fas fa-edit"></i> Edit
                </button>
                <a href="<?= BASE_URL ?>coaching_admin/parents.php" class="btn btn-secondary btn-sm" style="flex:1;justify-content:center;">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
        </div>
    </div>

    <!-- Right: Children -->
    <div>
        <div class="card animate">
            <div class="card-header">
                <div class="card-title"><i class="fas fa-user-graduate"></i> Linked Children (<?= count($parent_children) ?>)</div>
            </div>
            <?php if (empty($parent_children)): ?>
            <div class="card-body">
                <div class="empty-state" style="padding:30px;">
                    <div class="empty-state-icon" style="font-size:30px;"><i class="fas fa-user-graduate"></i></div>
                    <h4>No Children Linked</h4>
                    <p>Edit this parent to link their children.</p>
                </div>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead><tr><th>Student</th><th>Admission No</th><th>Course</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($parent_children as $child): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($child['name']) ?></td>
                            <td><code><?= htmlspecialchars($child['admission_no']) ?></code></td>
                            <td><?= htmlspecialchars($child['course_name'] ?? '—') ?></td>
                            <td><span class="badge badge-<?= $child['status'] === 'active' ? 'success' : 'secondary' ?>"><?= ucfirst($child['status']) ?></span></td>
                            <td>
                                <a href="<?= BASE_URL ?>coaching_admin/students.php?action=view&id=<?= $child['id'] ?>" class="btn btn-xs btn-secondary" style="padding:4px 8px;font-size:11px;">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Parents List -->

<!-- Search -->
<div class="card" style="margin-bottom:20px;">
    <div class="card-body" style="padding:14px 20px;">
        <form method="GET" style="display:flex;gap:12px;align-items:center;">
            <div class="search-box" style="flex:1;max-width:360px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search parents..." class="form-control" style="padding-left:36px;">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
            <?php if ($search): ?><a href="<?= BASE_URL ?>coaching_admin/parents.php" class="btn btn-secondary btn-sm">Clear</a><?php endif; ?>
        </form>
    </div>
</div>

<?php if (empty($parents)): ?>
<div class="card"><div class="empty-state">
    <div class="empty-state-icon"><i class="fas fa-users"></i></div>
    <h4>No Parents Registered</h4>
    <p>Add parents to link them with students and provide parent portal access.</p>
    <button onclick="openAddModal()" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Add First Parent</button>
</div></div>
<?php else: ?>

<div class="card animate">
    <div class="card-header">
        <div class="card-title"><i class="fas fa-users"></i> All Parents</div>
        <div style="font-size:13px;color:var(--text-secondary);"><?= count($parents) ?> total</div>
    </div>
    <div class="table-responsive">
        <table class="custom-table" id="parentsTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Parent</th>
                    <th>Contact</th>
                    <th>Relation</th>
                    <th>Children</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($parents as $i => $p): ?>
                <tr id="parent-row-<?= $p['id'] ?>">
                    <td><?= $i + 1 ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:38px;height:38px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:15px;flex-shrink:0;">
                                <?= strtoupper(substr($p['name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-weight:600;font-size:14px;"><?= htmlspecialchars($p['name']) ?></div>
                                <div style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($p['email'] ?? '—') ?></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?php if ($p['phone']): ?>
                        <div style="font-size:13px;"><i class="fas fa-phone" style="color:var(--success);font-size:11px;"></i> <?= htmlspecialchars($p['phone']) ?></div>
                        <?php endif; ?>
                        <?php if ($p['cnic']): ?>
                        <div style="font-size:12px;color:var(--text-secondary);"><?= htmlspecialchars($p['cnic']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php $rel_colors = ['father' => 'var(--info)', 'mother' => 'var(--danger)', 'guardian' => 'var(--warning)']; ?>
                        <span style="font-size:12px;font-weight:600;color:<?= $rel_colors[$p['relation'] ?? 'guardian'] ?? 'var(--primary)' ?>;">
                            <?= ucfirst($p['relation'] ?? 'Guardian') ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($p['child_count'] > 0): ?>
                        <span style="font-size:13px;font-weight:600;color:var(--primary);">
                            <i class="fas fa-user-graduate"></i> <?= $p['child_count'] ?>
                        </span>
                        <?php if ($p['children_names']): ?>
                        <div style="font-size:11px;color:var(--text-secondary);"><?= htmlspecialchars(substr($p['children_names'], 0, 40)) ?></div>
                        <?php endif; ?>
                        <?php else: ?>
                        <span style="color:var(--text-secondary);font-size:12px;">Not linked</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge badge-<?= $p['status'] === 'active' ? 'success' : 'secondary' ?>">
                            <?= ucfirst($p['status']) ?>
                        </span>
                    </td>
                    <td>
                        <div class="btn-group">
                            <a href="<?= BASE_URL ?>coaching_admin/parents.php?action=view&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary btn-icon" title="View"><i class="fas fa-eye"></i></a>
                            <button onclick="editParent(<?= $p['id'] ?>)" class="btn btn-sm btn-secondary btn-icon" title="Edit"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteParent(<?= $p['id'] ?>)" class="btn btn-sm btn-outline-danger btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="parentModal">
    <div class="modal-box" style="max-width:600px;">
        <div class="modal-header">
            <div class="modal-title" id="parentModalTitle"><i class="fas fa-user-plus"></i> Add Parent</div>
            <button class="modal-close" onclick="App.closeModal('parentModal')">&times;</button>
        </div>
        <form id="parentForm">
            <input type="hidden" id="pId" name="id" value="0">
            <input type="hidden" id="pAction" name="action" value="add">
            <div class="modal-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Full Name <span class="required">*</span></label>
                        <input type="text" id="pName" name="name" class="form-control" required placeholder="Parent full name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email (for login)</label>
                        <input type="email" id="pEmail" name="email" class="form-control" placeholder="parent@email.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="text" id="pPhone" name="phone" class="form-control" placeholder="03XX-XXXXXXX">
                    </div>
                    <div class="form-group">
                        <label class="form-label">CNIC</label>
                        <input type="text" id="pCnic" name="cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Relation</label>
                        <select id="pRelation" name="relation" class="form-control">
                            <option value="father">Father</option>
                            <option value="mother">Mother</option>
                            <option value="guardian">Guardian</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Occupation</label>
                        <input type="text" id="pOccupation" name="occupation" class="form-control" placeholder="e.g., Business">
                    </div>
                    <div class="form-group" id="pStatusGroup" style="display:none;">
                        <label class="form-label">Status</label>
                        <select id="pStatus" name="status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Address</label>
                        <textarea id="pAddress" name="address" class="form-control" rows="2" placeholder="Home address"></textarea>
                    </div>
                    <div class="form-group" style="grid-column:1/-1;">
                        <label class="form-label">Link Children</label>
                        <div style="border:1px solid var(--border);border-radius:8px;padding:10px;max-height:160px;overflow-y:auto;" id="studentCheckboxes">
                            <?php foreach ($all_students as $s): ?>
                            <label style="display:flex;align-items:center;gap:8px;padding:5px;cursor:pointer;">
                                <input type="checkbox" name="student_ids[]" value="<?= $s['id'] ?>" class="student-check" style="width:16px;height:16px;">
                                <span style="font-size:13px;"><?= htmlspecialchars($s['name']) ?></span>
                                <span style="font-size:11px;color:var(--text-secondary);">(<?= htmlspecialchars($s['admission_no']) ?>)</span>
                            </label>
                            <?php endforeach; ?>
                            <?php if (empty($all_students)): ?>
                            <div style="color:var(--text-secondary);font-size:13px;text-align:center;padding:10px;">No active students available</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group" id="addPasswordInfo" style="grid-column:1/-1;">
                        <div style="padding:10px 14px;background:#f0fdf4;border-radius:8px;border:1px solid #bbf7d0;font-size:13px;color:#166534;">
                            <i class="fas fa-info-circle"></i> Default login password will be: <strong>password123</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="App.closeModal('parentModal')" class="btn btn-secondary">Cancel</button>
                <button type="button" onclick="saveParent()" class="btn btn-primary" id="saveParentBtn">
                    <i class="fas fa-save"></i> Save Parent
                </button>
            </div>
        </form>
    </div>
</div>

<style>
@media (max-width: 768px) {
    .parent-profile-grid { grid-template-columns: 1fr !important; }
}
</style>

<script>
function openAddModal() {
    document.getElementById('parentModalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Add Parent';
    document.getElementById('parentForm').reset();
    document.getElementById('pId').value = '0';
    document.getElementById('pAction').value = 'add';
    document.getElementById('pStatusGroup').style.display = 'none';
    document.getElementById('addPasswordInfo').style.display = '';
    // Uncheck all
    document.querySelectorAll('.student-check').forEach(cb => cb.checked = false);
    App.openModal('parentModal');
}

async function editParent(id) {
    const fd = new FormData(); 
    fd.append('action','get'); 
    fd.append('id', id);
    const d = await (await fetch('<?= BASE_URL ?>coaching_admin/parents.php', {method:'POST', body:fd})).json();
    if (!d.id) { App.toast('Could not load parent data', 'error'); return; }

    document.getElementById('parentModalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Parent';
    document.getElementById('pId').value = d.id;
    document.getElementById('pAction').value = 'edit';
    document.getElementById('pName').value = d.name || '';
    document.getElementById('pEmail').value = d.email || '';
    document.getElementById('pPhone').value = d.phone || '';
    document.getElementById('pCnic').value = d.cnic || '';
    document.getElementById('pRelation').value = d.relation || 'father';
    document.getElementById('pOccupation').value = d.occupation || '';
    document.getElementById('pAddress').value = d.address || '';
    document.getElementById('pStatus').value = d.status || 'active';
    document.getElementById('pStatusGroup').style.display = '';
    document.getElementById('addPasswordInfo').style.display = 'none';

    // Check linked students
    const linked = d.student_ids || [];
    document.querySelectorAll('.student-check').forEach(cb => {
        cb.checked = linked.includes(cb.value) || linked.includes(parseInt(cb.value));
    });

    App.openModal('parentModal');
}

async function saveParent() {
    const btn = document.getElementById('saveParentBtn');
    btn.disabled = true; btn.innerHTML = '<span class="spinner"></span> Saving...';
    const fd = new FormData(document.getElementById('parentForm'));
    const d = await (await fetch('<?= BASE_URL ?>coaching_admin/parents.php', {method:'POST', body:fd})).json();
    btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Save Parent';
    App.toast(d.message, d.success ? 'success' : 'error');
    if (d.success) {
        App.closeModal('parentModal');
        setTimeout(() => location.reload(), 800);
    }
}

function deleteParent(id) {
    if (!confirm('Delete this parent? This will unlink them from all students.')) return;
    const fd = new FormData(); fd.append('action','delete'); fd.append('id', id);
    fetch('<?= BASE_URL ?>coaching_admin/parents.php', {method:'POST', body:fd}).then(r => r.json()).then(d => {
        App.toast(d.message, d.success ? 'success' : 'error');
        if (d.success) {
            document.getElementById('parent-row-' + id)?.remove();
        }
    });
}
</script>
<?php endPage(); ?>

