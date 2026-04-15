<?php
// Layout helper - creates consistent sidebar nav
if (!defined('BASE_URL')) define('BASE_URL', '/erecord/');

function getSidebarLinks($role) {
    $links = [];

    if ($role === 'super_admin') {
        $links = [
            ['group' => 'OVERVIEW'],
            ['href' => BASE_URL . 'super_admin/dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
            ['href' => BASE_URL . 'super_admin/profile.php', 'icon' => 'fas fa-user-circle', 'label' => 'My Profile'],
            ['group' => 'MANAGEMENT'],
            ['href' => BASE_URL . 'super_admin/coachings.php', 'icon' => 'fas fa-school', 'label' => 'Coaching Centers'],
            ['href' => BASE_URL . 'super_admin/add_coaching.php', 'icon' => 'fas fa-plus-circle', 'label' => 'Add Coaching'],
            ['group' => 'SYSTEM'],
            ['href' => BASE_URL . 'super_admin/activity_logs.php', 'icon' => 'fas fa-history', 'label' => 'Activity Logs'],
            ['href' => BASE_URL . 'super_admin/settings.php', 'icon' => 'fas fa-cog', 'label' => 'Settings'],
        ];
    } elseif ($role === 'coaching_admin') {
        $links = [
            ['group' => 'OVERVIEW'],
            ['href' => BASE_URL . 'coaching_admin/dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
            ['href' => BASE_URL . 'coaching_admin/profile.php', 'icon' => 'fas fa-user-circle', 'label' => 'My Profile'],
            ['group' => 'ACADEMICS'],
            ['href' => BASE_URL . 'coaching_admin/students.php', 'icon' => 'fas fa-user-graduate', 'label' => 'Students'],
            ['href' => BASE_URL . 'coaching_admin/teachers.php', 'icon' => 'fas fa-chalkboard-teacher', 'label' => 'Teachers'],
            ['href' => BASE_URL . 'coaching_admin/parents.php', 'icon' => 'fas fa-users', 'label' => 'Parents'],
            ['href' => BASE_URL . 'coaching_admin/courses.php', 'icon' => 'fas fa-book', 'label' => 'Courses'],
            ['href' => BASE_URL . 'coaching_admin/subjects.php', 'icon' => 'fas fa-list-alt', 'label' => 'Subjects'],
            ['group' => 'DAILY OPS'],
            ['href' => BASE_URL . 'coaching_admin/attendance.php', 'icon' => 'fas fa-clipboard-check', 'label' => 'Attendance'],
            ['href' => BASE_URL . 'coaching_admin/fees.php', 'icon' => 'fas fa-money-bill-wave', 'label' => 'Fee Management'],
            ['group' => 'EXAMS'],
            ['href' => BASE_URL . 'coaching_admin/exams.php', 'icon' => 'fas fa-file-alt', 'label' => 'Exams'],
            ['href' => BASE_URL . 'coaching_admin/results.php', 'icon' => 'fas fa-chart-bar', 'label' => 'Results'],
            ['group' => 'CONTENT'],
            ['href' => BASE_URL . 'coaching_admin/assignments.php', 'icon' => 'fas fa-tasks', 'label' => 'Assignments'],
            ['href' => BASE_URL . 'coaching_admin/materials.php', 'icon' => 'fas fa-folder-open', 'label' => 'Study Materials'],
            ['href' => BASE_URL . 'coaching_admin/timetable.php', 'icon' => 'fas fa-calendar-alt', 'label' => 'Timetable'],
            ['group' => 'COMMUNICATION'],
            ['href' => BASE_URL . 'coaching_admin/notifications.php', 'icon' => 'fas fa-bell', 'label' => 'Notifications'],
            ['group' => 'SYSTEM'],
            ['href' => BASE_URL . 'coaching_admin/reports.php', 'icon' => 'fas fa-chart-line', 'label' => 'Reports'],
            ['href' => BASE_URL . 'coaching_admin/activity_logs.php', 'icon' => 'fas fa-history', 'label' => 'Activity Logs'],
            ['href' => BASE_URL . 'coaching_admin/settings.php', 'icon' => 'fas fa-cog', 'label' => 'Settings'],
        ];
    } elseif ($role === 'teacher') {
        $links = [
            ['group' => 'OVERVIEW'],
            ['href' => BASE_URL . 'teacher/dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
            ['href' => BASE_URL . 'teacher/profile.php', 'icon' => 'fas fa-user-circle', 'label' => 'My Profile'],
            ['group' => 'CLASS MANAGEMENT'],
            ['href' => BASE_URL . 'teacher/students.php', 'icon' => 'fas fa-users', 'label' => 'My Students'],
            ['href' => BASE_URL . 'teacher/attendance.php', 'icon' => 'fas fa-clipboard-check', 'label' => 'Attendance'],
            ['href' => BASE_URL . 'teacher/results.php', 'icon' => 'fas fa-chart-bar', 'label' => 'Enter Results'],
            ['group' => 'CONTENT'],
            ['href' => BASE_URL . 'teacher/assignments.php', 'icon' => 'fas fa-tasks', 'label' => 'Assignments'],
            ['href' => BASE_URL . 'teacher/materials.php', 'icon' => 'fas fa-folder-open', 'label' => 'Study Materials'],
            ['href' => BASE_URL . 'teacher/timetable.php', 'icon' => 'fas fa-calendar-alt', 'label' => 'Timetable'],
        ];
    } elseif ($role === 'student') {
        $links = [
            ['group' => 'MY PANEL'],
            ['href' => BASE_URL . 'student/dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
            ['href' => BASE_URL . 'student/profile.php', 'icon' => 'fas fa-user-circle', 'label' => 'My Profile'],
            ['href' => BASE_URL . 'student/attendance.php', 'icon' => 'fas fa-clipboard-check', 'label' => 'Attendance'],
            ['href' => BASE_URL . 'student/results.php', 'icon' => 'fas fa-chart-bar', 'label' => 'My Results'],
            ['href' => BASE_URL . 'student/fees.php', 'icon' => 'fas fa-money-bill-wave', 'label' => 'Fee Status'],
            ['href' => BASE_URL . 'student/assignments.php', 'icon' => 'fas fa-tasks', 'label' => 'Assignments'],
            ['href' => BASE_URL . 'student/materials.php', 'icon' => 'fas fa-folder-open', 'label' => 'Study Materials'],
            ['href' => BASE_URL . 'student/timetable.php', 'icon' => 'fas fa-calendar-alt', 'label' => 'Timetable'],
            ['href' => BASE_URL . 'student/idcard.php', 'icon' => 'fas fa-id-card', 'label' => 'My ID Card'],
        ];
    } elseif ($role === 'parent') {
        $links = [
            ['group' => 'MY PANEL'],
            ['href' => BASE_URL . 'parent/dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'],
            ['href' => BASE_URL . 'parent/profile.php', 'icon' => 'fas fa-user-circle', 'label' => 'My Profile'],
            ['group' => 'MY CHILDREN'],
            ['href' => BASE_URL . 'parent/students.php', 'icon' => 'fas fa-user-graduate', 'label' => 'My Children'],
            ['href' => BASE_URL . 'parent/attendance.php', 'icon' => 'fas fa-clipboard-check', 'label' => 'Attendance'],
            ['href' => BASE_URL . 'parent/results.php', 'icon' => 'fas fa-chart-bar', 'label' => 'Results'],
            ['href' => BASE_URL . 'parent/fees.php', 'icon' => 'fas fa-money-bill-wave', 'label' => 'Fee Status'],
            ['href' => BASE_URL . 'parent/assignments.php', 'icon' => 'fas fa-tasks', 'label' => 'Assignments'],
            ['href' => BASE_URL . 'parent/timetable.php', 'icon' => 'fas fa-calendar-alt', 'label' => 'Timetable'],
            ['group' => 'COMMUNICATION'],
            ['href' => BASE_URL . 'parent/notifications.php', 'icon' => 'fas fa-bell', 'label' => 'Notifications'],
        ];
    }
    
    return $links;
}

function renderSidebar($role, $coaching_name = null) {
    $links = getSidebarLinks($role);
    $name = $_SESSION['name'] ?? 'User';
    $photo = $_SESSION['photo'] ?? null;
    $initials = strtoupper(substr($name, 0, 1) . (strpos($name, ' ') !== false ? substr($name, strpos($name, ' ')+1, 1) : ''));
    
    echo '<aside class="sidebar" id="sidebar">';
    echo '<a href="' . BASE_URL . 'index.php" class="sidebar-brand">';
    echo '<div class="brand-icon"><i class="fas fa-graduation-cap"></i></div>';
    echo '<div class="brand-text"><span class="brand-name">E Record System</span><span class="brand-tagline">Coaching Management</span></div>';
    echo '</a>'; 
    
    echo '<div class="sidebar-section">';
    if ($coaching_name) {
        echo '<div style="padding:10px 16px;margin:8px;background:rgba(255,255,255,0.06);border-radius:8px;">';
        echo '<div style="font-size:10px;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:0.08em;margin-bottom:3px;">Current Center</div>';
        echo '<div style="font-size:12.5px;color:#e2e8f0;font-weight:600;">🏫 '.htmlspecialchars($coaching_name).'</div>';
        echo '</div>';
    }
    echo '<nav class="sidebar-nav">';
    
    foreach ($links as $link) {
        if (isset($link['group'])) {
            echo '<div class="sidebar-section-title">'.$link['group'].'</div>';
        } else {
            $active = (strpos($_SERVER['REQUEST_URI'], basename($link['href'])) !== false) ? ' active' : '';
            echo '<a href="'.$link['href'].'" class="'.$active.'">';
            echo '<span class="nav-icon"><i class="'.$link['icon'].'"></i></span>';
            echo $link['label'];
            if (isset($link['badge'])) echo '<span class="nav-badge">'.$link['badge'].'</span>';
            echo '</a>';
        }
    }
    
    echo '</nav></div>';
    
    echo '<div class="sidebar-footer">';
    echo '<div class="sidebar-user">';
    if ($photo) {
        echo '<img src="' . BASE_URL . 'assets/uploads/'.$photo.'" class="avatar" style="width:36px;height:36px;">';
    } else {
        echo '<div class="user-avatar" style="width:36px;height:36px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;color:white;font-size:14px;font-weight:600;">'.$initials.'</div>'; 
    }
    echo '<div class="sidebar-user-info">';
    echo '<div class="user-name">'.htmlspecialchars($name).'</div>';
    echo '<div class="user-role">'.ucwords(str_replace('_', ' ', $role)).'</div>';
    echo '</div>';
    echo '<a href="' . BASE_URL . 'logout.php" title="Logout" style="color:rgba(255,255,255,0.35);margin-left:auto;font-size:16px;"><i class="fas fa-sign-out-alt"></i></a>'; 
    echo '</div>';
    echo '</div>';
    echo '</aside>';
}

function getProfileSettingsLinks($role) {
    $links = [
        'profile' => '#',
        'settings' => '#',
    ]; 
    switch ($role) {
        case 'super_admin':
            $links['profile']  = BASE_URL . 'super_admin/profile.php';
            $links['settings'] = BASE_URL . 'super_admin/settings.php';
            break;
        case 'coaching_admin':
            $links['profile']  = BASE_URL . 'coaching_admin/profile.php';
            $links['settings'] = BASE_URL . 'coaching_admin/settings.php';
            break;
        case 'teacher':
            $links['profile']  = BASE_URL . 'teacher/profile.php';
            $links['settings'] = BASE_URL . 'teacher/profile.php';
            break;
        case 'student':
            $links['profile']  = BASE_URL . 'student/profile.php';
            $links['settings'] = BASE_URL . 'student/profile.php';
            break;
        case 'parent':
            $links['profile']  = BASE_URL . 'parent/profile.php';
            $links['settings'] = BASE_URL . 'parent/profile.php';
            break;
    }
    return $links;
}

function renderTopbar($title, $subtitle = '') {
    $name = $_SESSION['name'] ?? 'User';
    $role = $_SESSION['role'] ?? 'guest';
    $initials = strtoupper(substr($name, 0, 1) . (strpos($name, ' ') !== false ? substr($name, strpos($name, ' ')+1, 1) : ''));
    $psLinks = getProfileSettingsLinks($role);
    
    echo '<div class="topbar">';
    echo '<div class="topbar-left">';
    echo '<button class="topbar-btn" id="sidebarToggle" style="display:none;"><i class="fas fa-bars"></i></button>';
    echo '<div>';
    echo '<div class="topbar-title">'.htmlspecialchars($title).'</div>';
    if ($subtitle) echo '<div class="topbar-subtitle">'.htmlspecialchars($subtitle).'</div>';
    echo '</div>';
    echo '</div>';
    
    echo '<div class="topbar-right">';
    echo '<button class="topbar-btn" title="Search"><i class="fas fa-search"></i></button>';
    echo '<button class="topbar-btn" title="Notifications"><i class="fas fa-bell"></i><span class="badge">3</span></button>';
    echo '<div class="topbar-divider"></div>';
    echo '<div class="dropdown">';
    echo '<div class="topbar-user" data-dropdown="userDropdown">';
    echo '<div class="topbar-user-avatar">'.$initials.'</div>';
    echo '<span style="font-size:13.5px;font-weight:600;">'.htmlspecialchars($name).'</span>';
    echo '<i class="fas fa-chevron-down" style="font-size:10px;color:#94a3b8;"></i>';
    echo '</div>';
    echo '<div class="dropdown-menu" id="userDropdown">';
    echo '<a class="dropdown-item" href="'.$psLinks['profile'].'"><i class="fas fa-user"></i> My Profile</a>';
    echo '<a class="dropdown-item" href="'.$psLinks['settings'].'"><i class="fas fa-cog"></i> Settings</a>';
    echo '<div class="dropdown-divider"></div>';
    echo '<a class="dropdown-item danger" href="' . BASE_URL . 'logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>';
    echo '</div></div>';
    echo '</div>';
    echo '</div>';
}

function startPage($title, $subtitle = '') {
    $role = $_SESSION['role'] ?? 'guest';
    $coaching_name = $_SESSION['coaching_name'] ?? null;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - E Record System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <?php renderSidebar($role, $coaching_name); ?>
    <div class="main-wrapper">
        <?php renderTopbar($title, $subtitle); ?>
        <div class="page-content">
    <?php
}

function endPage() {
    ?>
        </div><!-- /page-content -->
    </div><!-- /main-wrapper -->
    
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script src="<?= BASE_URL ?>assets/js/app.js"></script>
    <?php
}
?>

