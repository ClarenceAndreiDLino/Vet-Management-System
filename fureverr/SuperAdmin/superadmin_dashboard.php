<?php
// =====================================================
// SESSION MANAGEMENT
// This section handles user authentication and redirection
// =====================================================
// Start the session to access user information
session_start();

// Require login
if (!isset($_SESSION['display_name'])) {
    header('Location: ../Register/index.php');
    exit();
}

$displayName = $_SESSION['display_name'];
$role = $_SESSION['role'] ?? 'User';

// Enforce allowed roles and seed SuperAdmin
// Also migrate legacy 'Admin' role to 'User' to avoid conflicts
try {
    require_once '../Register/config.php';
    $dbInit = getDatabaseConnection();
    if ($dbInit && !$dbInit->connect_error) {
        // Seed SuperAdmin
        $seedEmail = 'superadmin@furevercare.com';
        $seedRole = 'SuperAdmin';
        $seedName = 'SuperAdmin';
        $seedPasswordHash = password_hash('Pa$$word1', PASSWORD_BCRYPT);
        $rs = $dbInit->prepare('SELECT UserID, Role FROM user WHERE Email = ? LIMIT 1');
        if ($rs) {
            $rs->bind_param('s', $seedEmail);
            $rs->execute();
            $res = $rs->get_result();
            if ($row = $res->fetch_assoc()) {
                if ($row['Role'] !== $seedRole) {
                    $upd = $dbInit->prepare('UPDATE user SET Role=? WHERE UserID=?');
                    $rid = (int)$row['UserID'];
                    $upd->bind_param('si', $seedRole, $rid);
                    $upd->execute();
                    $upd->close();
                }
            } else {
                $ins = $dbInit->prepare('INSERT INTO user (Name, Email, Password, Role) VALUES (?,?,?,?)');
                $ins->bind_param('ssss', $seedName, $seedEmail, $seedPasswordHash, $seedRole);
                @$ins->execute();
                $ins->close();
            }
            $rs->close();
        }
        // Migrate any legacy Admin role to User and update schema
        @$dbInit->query("UPDATE user SET Role='User' WHERE Role='Admin'");
        // Update the ENUM to remove Admin role
        @$dbInit->query("ALTER TABLE user MODIFY COLUMN Role ENUM('SuperAdmin','Doctor','User') DEFAULT 'User'");
        $dbInit->close();
    }
} catch (Throwable $e) { /* ignore seeding errors on dashboard render */ }
$page = $_GET['page'] ?? '';

// Redirect non-SuperAdmin users
if ($role !== 'SuperAdmin') {
    header('Location: ../Register/dashboard.php');
    exit();
}

// Keep SuperAdmin users on this dashboard

// Define the page title
$page_title = 'SuperAdmin Dashboard - Furever Care';

// ==========================================
// Users management (SuperAdmin only)
// ==========================================
$canManageUsers = ($role === 'SuperAdmin');
$isSuper = ($role === 'SuperAdmin');

// Handle CRUD only when users page is active and user has permission
if ($canManageUsers && $page === 'users') {
    $db = getDatabaseConnection();
    if (!$db || $db->connect_error) { die('DB connection failed'); }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        if ($action === 'bulk_delete' && $isSuper) {
            $idsCsv = $_POST['ids'] ?? '';
            $ids = array_filter(array_map('intval', explode(',', $idsCsv)));
            if (!empty($ids)) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $types = str_repeat('i', count($ids));
                $stmt = $db->prepare("DELETE FROM user WHERE UserID IN ($in)");
                $stmt->bind_param($types, ...$ids);
                $stmt->execute();
                $stmt->close();
            }
            header('Location: superadmin_dashboard.php?page=users'); exit();
        }
        if ($action === 'delete' && $isSuper) {
            $id = (int)($_POST['UserID'] ?? 0);
            if ($id > 0) { $stmt = $db->prepare('DELETE FROM user WHERE UserID = ?'); $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close(); }
            header('Location: superadmin_dashboard.php?page=users'); exit();
        }
        if ($action === 'update') {
            $id = (int)($_POST['UserID'] ?? 0);
            $name = trim($_POST['Name'] ?? '');
            $email = trim($_POST['Email'] ?? '');
            $uRole = $_POST['Role'] ?? 'User';
            $newPassword = $_POST['Password'] ?? '';
            if ($id > 0 && $name !== '' && $email !== '' && in_array($uRole, ['SuperAdmin','Doctor','User'])) {
                // Prevent duplicate emails on update (exclude current user)
                $du = $db->prepare('SELECT 1 FROM user WHERE Email = ? AND UserID <> ? LIMIT 1');
                if ($du) {
                    $du->bind_param('si', $email, $id);
                    $du->execute();
                    $du->store_result();
                    if ($du->num_rows > 0) { $_SESSION['users_error'] = 'Email already exists.'; $du->close(); header('Location: superadmin_dashboard.php?page=users'); exit(); }
                    $du->close();
                }
                if ($newPassword !== '') {
                    $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                    $stmt = $db->prepare('UPDATE user SET Name=?, Email=?, Role=?, Password=? WHERE UserID=?');
                    $stmt->bind_param('ssssi', $name, $email, $uRole, $hash, $id);
                } else {
                    $stmt = $db->prepare('UPDATE user SET Name=?, Email=?, Role=? WHERE UserID=?');
                    $stmt->bind_param('sssi', $name, $email, $uRole, $id);
                }
                $stmt->execute();
                $stmt->close();
            }
            header('Location: superadmin_dashboard.php?page=users'); exit();
        }
        if ($action === 'create' && $isSuper) {
            $name = trim($_POST['Name'] ?? '');
            $email = trim($_POST['Email'] ?? '');
            $uRole = $_POST['Role'] ?? 'User';
            $password = $_POST['Password'] ?? '';
            if ($name !== '' && $email !== '' && $password !== '' && in_array($uRole, ['SuperAdmin','Doctor','User'])) {
                // Prevent duplicate emails on create
                $du = $db->prepare('SELECT 1 FROM user WHERE Email = ? LIMIT 1');
                if ($du) {
                    $du->bind_param('s', $email);
                    $du->execute();
                    $du->store_result();
                    if ($du->num_rows > 0) { $_SESSION['users_error'] = 'Email already exists.'; $du->close(); header('Location: superadmin_dashboard.php?page=users'); exit(); }
                    $du->close();
                }
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare('INSERT INTO user (Name, Email, Password, Role) VALUES (?,?,?,?)');
                $stmt->bind_param('ssss', $name, $email, $hash, $uRole);
                @$stmt->execute();
                $stmt->close();
            }
            header('Location: superadmin_dashboard.php?page=users'); exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../styles.css">
    <style>
    /* =====================================================
    CSS VARIABLES
    These variables help maintain consistent styling across the dashboard
    ===================================================== */
        /* =====================================================
        CSS VARIABLES
        These variables help maintain consistent styling across the dashboard
        ===================================================== */
        :root {
            --primary-color: #2e5f3e; /* Green primary */
            --primary-dark: #1f4d32; /* Darker green */
            --primary-light: #e6f3ec; /* Light green background */
            --secondary-color: #10B981; /* Accent success green */
            --secondary-light: #D1FAE5; /* Light green */
            --secondary-dark: #059669; /* Dark green */
            --danger-color: #EF4444; /* Red for errors/delete */
            --danger-light: #FEE2E2; /* Light red */
            --warning-color: #F59E0B; /* Amber for warnings */
            --warning-light: #FEF3C7; /* Light amber */
            --accent-color: #F59E0B; /* Amber for accents */
            --accent-light: #FEF3C7; /* Light amber for backgrounds */
            --text-primary: #111827; /* Dark gray for main text */
            --text-secondary: #4B5563; /* Medium gray for secondary text */
            --text-muted: #9CA3AF; /* Light gray for muted text */
            --bg-primary: #FFFFFF; /* White for cards and sections */
            --bg-secondary: #F9FAFB; /* Light background for main layout */
            --border-color: #E5E7EB; /* Border color */
            --border-radius-sm: 6px; /* Small border radius */
            --border-radius-md: 8px; /* Medium border radius */
            --border-radius-lg: 12px; /* Large border radius */
            --border-radius-xl: 24px; /* Extra large border radius */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 12px 48px rgba(0, 0, 0, 0.16);
            --transition-fast: 0.15s ease-in-out;
            --transition-normal: 0.25s ease-in-out;
            --transition-slow: 0.35s ease-in-out;
            /* Aliases for backward compatibility */
            --danger: var(--danger-color);
            --warning: var(--warning-color);
            --success: var(--secondary-color);
            --success-light: var(--secondary-light);
        }

        /* =====================================================
        BASE STYLES
        Basic styles that apply to the entire page
        ===================================================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-secondary);
            color: var(--text-primary);
            line-height: 1.6;
        }

        /* =====================================================
        LAYOUT STYLES
        Define the overall structure of the dashboard
        ===================================================== */
        /* Dashboard container that holds sidebar and main content */
        .layout { display: grid; grid-template-columns: 240px 1fr; gap: 16px; padding: 16px; }
        /* Sidebar - navigation menu on the left */
        .sidebar { background: var(--bg-primary); border-radius: var(--border-radius-lg); border: 1px solid var(--border-color); padding: 12px; }

        /* Main content area */
        .content { background: var(--bg-primary); border-radius: var(--border-radius-lg); border: 1px solid var(--border-color); padding: 18px; }
        .side-title { font-weight: 700; color: var(--text-primary); margin-bottom: 10px; }
        .side-link { display: block; padding: 10px 12px; color: var(--text-primary); text-decoration: none; border-radius: 10px; transition: background-color var(--transition-fast); }
        .side-link:hover { background: #eef5f0; }
        
        /* Dashboard Sidebar Links */
        .dash-sidebar { background: var(--bg-primary); border-radius: var(--border-radius-lg); border: 1px solid var(--border-color); padding: 20px; }
        .dash-side-title { font-weight: 700; color: var(--text-primary); margin-bottom: 16px; font-size: 1.2rem; }
        .dash-link {
            display: block;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            border-radius: var(--border-radius-md);
            transition: all var(--transition-normal);
            margin-bottom: 6px;
            font-weight: 500;
            position: relative;
        }
        
        .dash-link:hover {
            background: var(--bg-secondary);
            transform: translateX(2px);
        }
        
        /* Active Navigation Link Styling */
        .dash-link.active {
            background: var(--secondary-light);
            color: var(--secondary-color);
            font-weight: 600;
            box-shadow: var(--shadow-sm);
            border-left: 4px solid var(--secondary-color);
        }
        
        .dash-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 4px;
            background: var(--secondary-color);
            border-radius: 0 var(--border-radius-sm) var(--border-radius-sm) 0;
        }
        
        .dash-link.active:hover {
            background: rgba(16, 185, 129, 0.2);
            transform: translateX(2px);
        }
        /* =====================================================
        HEADER STYLES
        Styling for the welcome section at the top of the dashboard
        ===================================================== */
        .welcome-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            padding: 32px;
            border-radius: var(--border-radius-xl);
            background: var(--primary-gradient, linear-gradient(135deg, var(--primary-color), var(--primary-dark)));
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.7s ease-out;
        }
        
        /* Modern background accent */
        .welcome-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, rgba(255,255,255,0) 70%);
            transform: translate(50%, -50%);
            opacity: 0.7;
        }
        
        /* Solid border effect */
        .welcome-header::after {
            content: '';
            position: absolute;
            inset: 0;
            border: 2px solid var(--primary-light);
            border-radius: var(--border-radius-xl);
            opacity: 0.8;
            z-index: 0;
        }
        
        .welcome-header h1 {
            margin: 0;
            font-size: 2.2rem;
            font-weight: 700;
            color: white;
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .welcome-subtitle {
            color: rgba(255, 255, 255, 0.9);
            margin-top: 8px;
            font-size: 1rem;
            position: relative;
            z-index: 1;
        }
        
        .welcome-header .btn-primary {
            font-size: 1rem;
            padding: 12px 24px;
            background: white;
            color: var(--primary-color);
            box-shadow: var(--shadow-md);
            position: relative;
            z-index: 1;
            transition: all var(--transition-normal);
            border-radius: var(--border-radius-md);
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .welcome-header .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            background: rgba(255, 255, 255, 0.95);
        }
        
        /* Button hover scale effect */
        .welcome-header .btn-primary:active {
            transform: translateY(0);
        }
        
        /* =====================================================
        STATISTICS SECTION
        Styling for the statistics cards
        ===================================================== */
        /* Grid layout for stat cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
        }
        
        /* =====================================================
        STAT CARD STYLES
        Styling for individual statistics cards
        ===================================================== */
        .stat-card {
            background: var(--bg-primary);
            border-radius: var(--border-radius-xl);
            padding: 28px;
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-normal);
            z-index: 1;
            animation: fadeIn 0.5s ease-out;
        }
        
        /* Animation delays for stat cards */
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        
        /* Modern card background pattern */
        .stat-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--primary-gradient, linear-gradient(90deg, var(--primary-color), var(--secondary-color)));
            transition: width var(--transition-normal);
            z-index: -1;
        }
        
        .stat-card:hover::after {
            width: 100%;
        }
        
        /* Hover effects for stat cards */
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary-light);
            background: rgba(255, 255, 255, 0.95);
        }
        
        /* Accent bar on hover */
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 0;
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
            opacity: 0;
            transition: height var(--transition-normal), opacity var(--transition-normal);
        }
        
        .stat-card:hover::before {
            height: 100%;
            opacity: 1;
        }
        
        /* Stat icon styling */
        .stat-icon {
            font-size: 1.75rem;
            padding: 16px;
            border-radius: var(--border-radius-lg);
            background: var(--bg-secondary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-normal);
            border: 1px solid transparent;
        }
        
        .stat-card:hover .stat-icon {
            transform: scale(1.05);
            box-shadow: var(--shadow-md);
        }
        
        /* Stat icon variants - Using Doctor Dashboard color scheme */
        .stat-icon.appointment {
            background: linear-gradient(135deg, var(--primary-light), #EEF2FF);
            color: var(--primary-color);
        }
        
        .stat-icon.patient {
            background: linear-gradient(135deg, var(--secondary-light), #D1FAE5);
            color: var(--secondary-color);
        }
        
        .stat-icon.invoice {
            background: linear-gradient(135deg, var(--accent-light), #FEF3C7);
            color: var(--accent-color);
        }
        
        /* Stat title styling */
        .stat-title {
            font-size: 1.125rem;
            color: var(--text-primary);
            font-weight: 600;
            text-transform: capitalize;
            letter-spacing: 0.5px;
            margin-top: 16px;
            margin-bottom: 8px;
        }
        
        /* Stat value styling */
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 8px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        /* Stat value hover effect */
        .stat-card:hover .stat-value {
            transform: translateY(-2px);
        }
        
        /* Stat change styling */
        .stat-change {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: var(--border-radius-sm);
            border: 1px solid transparent;
        }
        
        /* Positive change styling */
        .stat-change.positive {
            background: rgba(16, 185, 129, 0.1); /* --secondary-color with opacity */
            color: var(--secondary-color);
        }
        
        /* Negative change styling */
        .stat-change.negative {
            background: rgba(239, 68, 68, 0.1); /* --danger-color with opacity */
            color: var(--danger-color);
        }
        
        /* Stat change hover effect */
        .stat-card:hover .stat-change {
            transform: scale(1.05);
        }
        
        /* Stats change hover effect */
        .stat-change:hover {
            border-color: var(--primary-light);
        }
        
        /* Stats change positive hover effect */
        .stat-change.positive:hover {
            background: rgba(16, 185, 129, 0.2); /* --secondary-color with more opacity */
        }
        
        /* Stats change negative hover effect */
        .stat-change.negative:hover {
            background: rgba(239, 68, 68, 0.2); /* --danger-color with more opacity */
        }
        
        /* Badge styles - Using Doctor Dashboard color scheme */
        .badge { display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; }
        .badge.admin { background: var(--warning-light); color: var(--warning-color); }
        .badge.doctor { background: var(--secondary-light); color: var(--secondary-color); }
        .badge.user { background: var(--primary-light); color: var(--primary-color); }
        
        .toolbar { display:flex; gap:8px; justify-content:flex-end; }
        
        /* =====================================================
        BUTTON STYLES
        Styling for buttons used throughout the dashboard
        ===================================================== */
        /* Enhanced button styles */
        .btn { padding: 12px 20px; border-radius: var(--border-radius-md); font-weight: 600; text-decoration: none; display: inline-block; transition: all var(--transition-normal); border: none; cursor: pointer; }
        .btn-primary { background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: white; box-shadow: var(--shadow-md); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(79, 70, 229, 0.3); } /* Using --primary-color opacity */
        .btn-outline { background: transparent; color: var(--primary-color); border: 2px solid var(--primary-color); }
        .btn-outline:hover { background: var(--primary-color); color: white; }
        .btn-sm { padding: 8px 16px; font-size: 13px; }
        .btn-pill { border-radius: 25px; }
        .btn-auto { width: auto; }
        
        /* Action buttons - Using Doctor Dashboard color scheme */
        .btn-view { background: var(--primary-light); color: var(--primary-color); border: 1px solid #EEF2FF; }
        .btn-view:hover { background: var(--primary-color); color: white; }
        .btn-edit { background: var(--secondary-light); color: var(--secondary-color); border: 1px solid #D1FAE5; }
        .btn-edit:hover { background: var(--secondary-color); color: white; }
        .btn-delete { background: var(--danger-light); color: var(--danger-color); border: 1px solid #FEE2E2; }
        .btn-delete:hover { background: var(--danger-color); color: white; }
        
        /* Card improvements */
        .card { padding: 20px; min-height: 140px; display: flex; flex-direction: column; justify-content: space-between; }
        .card h3 { margin: 0 0 8px 0; font-size: 18px; color: var(--text-primary); }
        .card p { margin: 0 0 16px 0; color: var(--text-secondary); font-size: 14px; line-height: 1.4; }
        
        @media (max-width: 800px){ .layout{ grid-template-columns: 1fr; } }
        
        /* Animations for section appearance */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes gradientBorder {
            0% {
                background-position: 0% 0%;
            }
            100% {
                background-position: 200% 0%;
            }
        }
        
        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }
        
        /* Hover states for interactive elements */
        button,
        a,
        .btn,
        .section-link,
        .stat-card,
        .appointment-item,
        .patient-item {
            transition: all var(--transition-normal);
        }
        
        button:hover,
        a:hover,
        .btn:hover,
        .section-link:hover {
            transform: translateY(-2px);
        }
        
        /* Accessibility: Reduced motion */
        @media (prefers-reduced-motion: reduce) {
            * { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important; scroll-behavior: auto !important; }
        }
        
        /* Table styling */
        .table-wrap {
            background: var(--bg-primary);
            border-radius: var(--border-radius-xl);
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            animation: fadeIn 0.6s ease-out;
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid var(--border-color);
            background: var(--bg-secondary);
        }
        
        .table-header h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        
        .table th {
            background: var(--bg-secondary);
            padding: 16px 24px;
            text-align: left;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .table td {
            padding: 16px 24px;
            border-bottom: 1px solid var(--border-color);
            color: var(--text-primary);
        }
        
        .table tbody tr {
            transition: all var(--transition-normal);
        }
        
        .table tbody tr:hover {
            background: var(--bg-secondary);
            transform: translateX(4px);
        }
        
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Status badges - Using Doctor Dashboard color scheme */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: var(--border-radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-badge.active {
            background: rgba(16, 185, 129, 0.1); /* --secondary-color with opacity */
            color: var(--secondary-color);
        }
        
        .status-badge.pending {
            background: rgba(245, 158, 11, 0.1); /* --warning-color with opacity */
            color: var(--warning-color);
        }
        
        .status-badge.completed {
            background: rgba(79, 70, 229, 0.1); /* --primary-color with opacity */
            color: var(--primary-color);
        }
        
        /* Action buttons in table */
        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .action-buttons .btn {
            padding: 6px 12px;
            font-size: 0.75rem;
            border-radius: var(--border-radius-md);
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            transition: all var(--transition-normal);
        }
        
        .btn-view {
            background: var(--primary-light);
            color: var(--primary-color);
            border: 1px solid var(--primary-light);
        }
        
        .btn-view:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-edit {
            background: var(--secondary-light);
            color: var(--secondary-color);
            border: 1px solid var(--secondary-light);
        }
        
        .btn-edit:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-1px);
        }
        
        .btn-delete {
            background: var(--danger-light);
            color: var(--danger-color);
            border: 1px solid var(--danger-light);
        }
        
        .btn-delete:hover {
            background: var(--danger-color);
            color: white;
            transform: translateY(-1px);
        }
        
        /* =====================================================
        RESPONSIVE DESIGN
        Styles that adjust the layout for different screen sizes
        ===================================================== */
        /* Responsive table */
        @media (max-width: 768px) {
            .table-wrap {
                overflow-x: auto;
            }
            
            .table {
                min-width: 640px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    
    <!-- =====================================================
    MAIN DASHBOARD LAYOUT
    Contains sidebar navigation and main content area
    ===================================================== -->
    <div class="container dash-shell" style="max-width: 1600px; width: 95vw;">
        <div class="dash-topbar">
            <a href="../Register/landing.html" class="dash-brand"><img src="../images/furever-logo-new.svg" alt="Furever Care logo" style="height:28px; width:auto;" /></a>
            <div class="toolbar">
                <span class="badge <?php echo strtolower($role); ?>"><?php echo htmlspecialchars($role); ?></span>
                <a class="btn btn-auto btn-outline btn-pill" href="../Register/logout.php">Logout</a>
            </div>
        </div>

        <div class="dash-grid">
            <!-- =====================================================
            SIDEBAR NAVIGATION
            Contains links to different sections of the dashboard
            ===================================================== -->
            <aside class="dash-sidebar">
                <!-- Sidebar title -->
                <div class="dash-side-title">SuperAdmin Dashboard</div>
                <!-- Navigation links (SuperAdmin) -->
                <a class="dash-link<?php echo ($page==='') ? ' active' : ''; ?>" href="superadmin_dashboard.php">Dashboard</a>
                <a class="dash-link<?php echo ($page==='users') ? ' active' : ''; ?>" href="superadmin_dashboard.php?page=users">Users</a>
                
                <a class="dash-link" href="../Register/logout.php">Logout</a>
                
                <!-- User profile information -->
                <div class="side-profile">
                    <div class="avatar"><?php echo strtoupper(substr($displayName,0,1)); ?></div>
                    <div class="name"><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="role"><?php echo htmlspecialchars($role); ?></div>
                </div>
            </aside>

            <!-- =====================================================
            MAIN CONTENT AREA
            Contains the main dashboard sections and information
            ===================================================== -->
            <main class="dash-content">
                <!-- Welcome section with user information -->
                <div class="welcome-header">
                    <div>
                        <h1>Welcome, <?php echo htmlspecialchars($displayName); ?>!</h1>
                        <p class="welcome-subtitle">Manage users and system access with ease</p>
                    </div>
                </div>
                <?php if ($canManageUsers && $page === 'users'): ?>
                <!-- USERS MANAGEMENT (in-dashboard) -->
                <div class="dash-heading"><div style="font-size:18px; font-weight:800; color:#1f3626;">All Users</div></div>
                <?php if (!empty($_SESSION['users_error'])): ?>
                <div class="content" style="margin:8px 0; border:1px solid var(--danger-light); background:var(--danger-light); color:var(--danger-color); padding:10px; border-radius:8px;">
                    <?php echo htmlspecialchars($_SESSION['users_error']); unset($_SESSION['users_error']); ?>
                </div>
                <?php endif; ?>
                <?php if ($isSuper): ?>
                <div style="margin-bottom:12px; display:flex; gap:8px; align-items:center;">
                    <form method="POST" style="margin:0;">
                        <input type="hidden" name="action" value="create" />
                        <button type="button" class="btn btn-primary btn-sm" id="btnOpenCreate">+ Create User</button>
                    </form>
                    <button type="button" class="btn btn-delete btn-sm" id="btnBulkDelete">Delete Selected</button>
                </div>
                <?php endif; ?>
                <?php
                $users = [];
                if ($canManageUsers) {
                    $db2 = getDatabaseConnection();
                    if ($db2 && !$db2->connect_error) {
                        $rs = $db2->query('SELECT UserID, Name, Email, Role FROM user ORDER BY UserID ASC');
                        if ($rs) { while ($r = $rs->fetch_assoc()) { $users[] = $r; } $rs->close(); }
                        $db2->close();
                    }
                }
                ?>
                <div class="table-wrap" style="overflow-x:auto;">
                    <table class="table" style="min-width:860px;">
                        <thead>
                            <tr>
                                <?php if ($isSuper): ?>
                                <th style="width:38px;"><input type="checkbox" id="checkAll"></th>
                                <?php endif; ?>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th style="width:220px; text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr data-user='{"UserID":<?php echo (int)$u['UserID']; ?>,"Name":"<?php echo htmlspecialchars($u['Name']); ?>","Email":"<?php echo htmlspecialchars($u['Email']); ?>","Role":"<?php echo htmlspecialchars($u['Role']); ?>"}'>
                                <?php if ($isSuper): ?>
                                <td><input type="checkbox" class="rowCheck" value="<?php echo (int)$u['UserID']; ?>"></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($u['Name']); ?></td>
                                <td><?php echo htmlspecialchars($u['Email']); ?></td>
                                <td><?php echo htmlspecialchars($u['Role']); ?></td>
                                <td class="action-buttons" style="justify-content:flex-end; gap:6px;">
                                    <button class="btn btn-sm btn-view js-view">View</button>
                                    <button class="btn btn-sm btn-edit js-edit">Edit</button>
                                    <?php if ($isSuper): ?><button class="btn btn-sm btn-delete js-delete">Delete</button><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Modals -->
                <div id="modal" class="modal-content" style="display:none; position:fixed; inset:0; z-index:2000; align-items:flex-start; justify-content:center; padding:24px; background:transparent;">
                    <div id="modalBody"></div>
                </div>
                <div id="modalBackdrop" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.35); z-index:1990;"></div>
                <script>
                (function(){
                    const isSuper = <?php echo $isSuper ? 'true' : 'false'; ?>;
                    function openModal(html){
                        const modal = document.getElementById('modal');
                        document.getElementById('modalBody').innerHTML = html;
                        modal.style.display = 'flex';
                        document.getElementById('modalBackdrop').style.display = 'block';
                    }
                    function closeModal(){ document.getElementById('modal').style.display='none'; document.getElementById('modalBackdrop').style.display='none'; }
                    document.getElementById('modalBackdrop').addEventListener('click', closeModal);

                    // View
                    document.querySelectorAll('.js-view').forEach(btn=>{
                        btn.addEventListener('click', function(){
                            const data = JSON.parse(this.closest('tr').getAttribute('data-user'));
                            openModal(`<div class="content"><h3 class="section-title" style="-webkit-text-fill-color:initial; background:unset;">User Details</h3><p><strong>Name:</strong> ${data.Name}</p><p><strong>Email:</strong> ${data.Email}</p><p><strong>Role:</strong> ${data.Role}</p><div style="text-align:right; margin-top:12px;"><button class="btn btn-primary btn-sm" id="closeModal">Close</button></div></div>`);
                            document.getElementById('closeModal').addEventListener('click', closeModal);
                        });
                    });
                    // Create
                    const createBtn = document.getElementById('btnOpenCreate');
                    if (createBtn){
                        createBtn.addEventListener('click', function(){ openModal(getForm({UserID:'',Name:'',Email:'',Role:'User'}, 'create')); bindForm(); });
                    }
                    // Edit
                    document.querySelectorAll('.js-edit').forEach(btn=>{
                        btn.addEventListener('click', function(){ const data = JSON.parse(this.closest('tr').getAttribute('data-user')); openModal(getForm(data, 'update')); bindForm(); });
                    });
                    // Delete
                    if (isSuper){
                        document.querySelectorAll('.js-delete').forEach(btn=>{
                            btn.addEventListener('click', function(){ const data = JSON.parse(this.closest('tr').getAttribute('data-user')); openModal(`<div class=\"content\"><h3 class=\"section-title\" style=\"-webkit-text-fill-color:initial; background:unset;\">Delete User</h3><p>Are you sure you want to delete <strong>${data.Name}</strong>?</p><form method=\"POST\"><input type=\"hidden\" name=\"action\" value=\"delete\"/><input type=\"hidden\" name=\"UserID\" value=\"${data.UserID}\"/><div style=\"display:flex; justify-content:flex-end; gap:8px; margin-top:12px;\"><button type=\"button\" class=\"btn btn-view btn-sm\" id=\"cancelDel\">Cancel</button><button type=\"submit\" class=\"btn btn-delete btn-sm\">Delete</button></div></form></div>`); document.getElementById('cancelDel').addEventListener('click', closeModal); });
                        });
                        const checkAll = document.getElementById('checkAll');
                        const rowChecks = document.querySelectorAll('.rowCheck');
                        if (checkAll) {
                            checkAll.addEventListener('change', function(){ rowChecks.forEach(ch=> ch.checked = checkAll.checked); });
                        }
                        const bulkDeleteBtn = document.getElementById('btnBulkDelete');
                        if (bulkDeleteBtn){
                            bulkDeleteBtn.addEventListener('click', function(){
                                const ids = Array.from(document.querySelectorAll('.rowCheck:checked')).map(c=>c.value).join(',');
                                if (!ids) { alert('Select at least one user to delete.'); return; }
                                openModal(`<div class=\"content\"><h3 class=\"section-title\" style=\"-webkit-text-fill-color:initial; background:unset;\">Delete Users</h3><p>Do you wish to delete the selected user(s)? This action cannot be undone.</p><form method=\"POST\"><input type=\"hidden\" name=\"action\" value=\"bulk_delete\"/><input type=\"hidden\" name=\"ids\" value=\"${ids}\"/><div style=\"display:flex; justify-content:flex-end; gap:8px; margin-top:12px;\"><button type=\"button\" class=\"btn btn-view btn-sm\" id=\"cancelBulk\">Cancel</button><button type=\"submit\" class=\"btn btn-delete btn-sm\">Delete Selected</button></div></form></div>`);
                                document.getElementById('cancelBulk').addEventListener('click', closeModal);
                            });
                        }
                    }
                    function getForm(data, action){ return `<div class=\"content\"><h3 class=\"section-title\" style=\"-webkit-text-fill-color:initial; background:unset;\">${action==='create'?'Create':'Edit'} User</h3><form method=\"POST\"><input type=\"hidden\" name=\"action\" value=\"${action}\" />${action==='update'?`<input type=\"hidden\" name=\"UserID\" value=\"${data.UserID}\" />`:''}<div class=\"form-group\"><label class=\"form-label\">Name</label><input class=\"form-input\" name=\"Name\" value=\"${data.Name||''}\" required /></div><div class=\"form-group\"><label class=\"form-label\">Email</label><input class=\"form-input\" type=\"email\" name=\"Email\" value=\"${data.Email||''}\" required /></div><div class=\"form-group\"><label class=\"form-label\">Role</label><select class=\"form-input\" name=\"Role\">${['SuperAdmin','Doctor','User'].map(r=>`<option ${data.Role===r?'selected':''}>${r}</option>`).join('')}</select></div><div class=\"form-group\"><label class=\"form-label\">${action==='create'?'Password':'New Password (optional)'} </label><input class=\"form-input\" type=\"password\" name=\"Password\" ${action==='create'?'required':''} /></div><div style=\"display:flex; justify-content:flex-end; gap:8px;\"><button type=\"button\" class=\"btn btn-view btn-sm\" id=\"cancelForm\">Cancel</button><button type=\"submit\" class=\"btn btn-primary btn-sm\">Save</button></div></form></div>`; }
                    function bindForm(){ const cancel = document.getElementById('cancelForm'); if (cancel) cancel.addEventListener('click', closeModal); }
                })();
                </script>
                <?php else: ?>
                <!-- =====================================================
                STATISTICS GRID
                SuperAdmin statistics cards
                ===================================================== -->
                <?php
                $totalUsers = 0;
$dbCount = getDatabaseConnection();
                if ($dbCount && !$dbCount->connect_error) {
                    $rsCnt = $dbCount->query('SELECT COUNT(*) AS c FROM user');
                    if ($rsCnt) { $row = $rsCnt->fetch_assoc(); $totalUsers = (int)$row['c']; $rsCnt->close(); }
                    $dbCount->close();
                }
                ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon patient">👥</div>
                        <h3 class="stat-title">Total Users</h3>
                        <p>Registered in the system</p>
                        <div class="stat-value"><?php echo $totalUsers; ?></div>
                        <a class="btn btn-primary" href="superadmin_dashboard.php?page=users">View All</a>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon invoice">💬</div>
                        <h3 class="stat-title">Quote</h3>
                        <p>"Great care is a series of small, consistent acts."</p>
                    </div>
                </div>

                <?php
                $recentUsers = [];
                $db3 = getDatabaseConnection();
                if ($db3 && !$db3->connect_error) {
                    $rs3 = $db3->query('SELECT UserID, Name, Email, Role FROM user ORDER BY UserID DESC LIMIT 3');
                    if ($rs3) { while ($r = $rs3->fetch_assoc()) { $recentUsers[] = $r; } $rs3->close(); }
                    $db3->close();
                }
                ?>
                <div style="height:24px"></div>
                <div class="table-wrap">
                    <div class="table-header">
                        <h3>Recent Users</h3>
                        <a class="btn btn-primary" href="superadmin_dashboard.php?page=users">Manage Users</a>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUsers as $ru): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ru['Name']); ?></td>
                                <td><?php echo htmlspecialchars($ru['Email']); ?></td>
                                <td><?php echo htmlspecialchars($ru['Role']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <!-- Theme styles for dark mode -->
    <style id="dark-mode-styles">
        body.dark-mode {
            --bg-primary: #1a1a2e;
            --bg-secondary: #16213e;
            --bg-tertiary: #0f3460;
            --text-primary: #f8f9fa;
            --text-secondary: #e9ecef;
            --text-muted: #adb5bd;
            --border-color: #343a40;
            --shadow-color: rgba(0, 0, 0, 0.5);
        }
        
        body.dark-mode .dash-shell {
            background-color: var(--bg-primary);
            color: var(--text-primary);
        }
        
        body.dark-mode .dash-topbar {
            background-color: var(--bg-secondary);
            border-bottom: 1px solid var(--border-color);
        }
        
        body.dark-mode .dash-sidebar {
            background-color: var(--bg-secondary);
            border-right: 1px solid var(--border-color);
        }
        
        body.dark-mode .dash-link {
            color: var(--text-secondary);
        }
        
        body.dark-mode .dash-link.active {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        body.dark-mode .stat-card {
            background-color: var(--bg-secondary);
            border: 1px solid var(--border-color);
        }
        
        body.dark-mode .table {
            background-color: var(--bg-secondary);
            border: 1px solid var(--border-color);
        }
        
        body.dark-mode .table th {
            background-color: var(--bg-tertiary);
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-color);
        }
        
        body.dark-mode .table td {
            color: var(--text-secondary);
            border-bottom: 1px solid var(--border-color);
        }
        
        body.dark-mode .table tr:hover {
            background-color: rgba(255, 255, 255, 0.05);
        }
        
        body.dark-mode .btn {
            transition: all 0.3s ease;
        }
        
        body.dark-mode .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        body.dark-mode .btn-primary:hover {
            background-color: #0056b3;
            transform: translateY(-1px);
        }
        
        body.dark-mode .btn-outline {
            border: 1px solid var(--text-muted);
            color: var(--text-secondary);
        }
        
        body.dark-mode .btn-outline:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
    </style>
    
    <script>
        // Helper function to create dropdowns
        function createDropdown(element, content) {
            // Remove any existing dropdown
            const existingDropdown = document.querySelector('.dropdown.active');
            if (existingDropdown) {
                existingDropdown.remove();
            }
            
            // Create new dropdown
            const dropdown = document.createElement('div');
            dropdown.className = 'dropdown active';
            dropdown.innerHTML = content;
            
            // Position dropdown
            const rect = element.getBoundingClientRect();
            dropdown.style.position = 'fixed';
            dropdown.style.top = `${rect.bottom + window.scrollY}px`;
            dropdown.style.right = `${window.innerWidth - rect.right + window.scrollX}px`;
            dropdown.style.minWidth = '250px';
            dropdown.style.backgroundColor = document.body.classList.contains('dark-mode') ? '#16213e' : 'white';
            dropdown.style.border = '1px solid ' + (document.body.classList.contains('dark-mode') ? '#343a40' : '#e0e0e0');
            dropdown.style.borderRadius = '8px';
            dropdown.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
            dropdown.style.zIndex = '1000';
            dropdown.style.padding = '8px 0';
            dropdown.style.color = document.body.classList.contains('dark-mode') ? '#f8f9fa' : 'black';
            
            document.body.appendChild(dropdown);
            
            // Add fade-in animation
            setTimeout(() => {
                dropdown.style.opacity = '1';
                dropdown.style.transform = 'translateY(0)';
            }, 10);
            
            return dropdown;
        }
        
        // Removed search/notifications/theme toggles for a cleaner admin UI
        
        // Profile functionality
        function toggleProfile() {
            const profileButton = document.querySelector('.avatar[title="Profile"]');
            const content = `
                <div style="padding: 12px; display: flex; align-items: center; gap: 12px; border-bottom: 1px solid ${document.body.classList.contains('dark-mode') ? '#343a40' : '#e0e0e0'};">
                    <div class="avatar" style="width: 40px; height: 40px; font-size: 1.25rem;">
                        ${profileButton.textContent}
                    </div>
                    <div>
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($displayName); ?></div>
                        <div style="font-size: 0.8rem; color: ${document.body.classList.contains('dark-mode') ? '#adb5bd' : '#6c757d'};">
                            <?php echo htmlspecialchars($role); ?>
                        </div>
                    </div>
                </div>
                <div>
                    <div style="padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 8px; 
                            hover: background-color: ${document.body.classList.contains('dark-mode') ? 'rgba(255,255,255,0.05)' : '#f8f9fa'};">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span>My Profile</span>
                    </div>
                    <div style="padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 8px; 
                            hover: background-color: ${document.body.classList.contains('dark-mode') ? 'rgba(255,255,255,0.05)' : '#f8f9fa'};">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                        </svg>
                        <span>Settings</span>
                    </div>
                    <div style="padding: 12px; cursor: pointer; display: flex; align-items: center; gap: 8px; 
                            color: ${document.body.classList.contains('dark-mode') ? '#ff7675' : '#dc3545'};">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                            <polyline points="16 17 21 12 16 7"></polyline>
                            <line x1="21" y1="12" x2="9" y2="12"></line>
                        </svg>
                        <span>Logout</span>
                    </div>
                </div>
            `;
            
            const dropdown = createDropdown(profileButton, content);
            
            // Add click event to logout
            const logoutButton = dropdown.querySelector('div:last-child > div:last-child');
            if (logoutButton) {
                logoutButton.addEventListener('click', function() {
                    window.location.href = 'logout.php';
                });
            }
        }
        
        // Add interactive effects to buttons
        function addButtonEffects() {
            const buttons = document.querySelectorAll('.btn, .icon-btn, .dash-link');
            
            buttons.forEach(button => {
                // Skip buttons that already have event listeners
                if (button.hasAttribute('data-interactive')) return;
                
                // Add hover effect
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 8px rgba(0, 0, 0, 0.1)';
                    this.style.transition = 'all 0.3s ease';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
                
                // Add click effect
                button.addEventListener('mousedown', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 2px 4px rgba(0, 0, 0, 0.1)';
                });
                
                button.addEventListener('mouseup', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 8px rgba(0, 0, 0, 0.1)';
                });
                
                // Mark as interactive
                button.setAttribute('data-interactive', 'true');
            });
        }
        
        // Add hover effect to stats cards
        function addStatsCardEffects() {
            const statsCards = document.querySelectorAll('.stat-card');
            
            statsCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 8px 16px rgba(0, 0, 0, 0.15)';
                    this.style.transition = 'all 0.3s ease';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
            });
        }
        
        // Make action buttons in the table functional
        function setupTableButtons() {
            // View buttons
            const viewButtons = document.querySelectorAll('.btn-view');
            viewButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const patientName = this.closest('tr').querySelector('td:nth-child(2) strong').textContent;
                    // In a real application, this would navigate to a patient details page
                    alert(`Viewing details for patient: ${patientName}`);
                });
            });
            
            // Edit buttons
            const editButtons = document.querySelectorAll('.btn-edit');
            editButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const patientName = this.closest('tr').querySelector('td:nth-child(2) strong').textContent;
                    // In a real application, this would open an edit form
                    alert(`Edit form for patient: ${patientName} will be opened.`);
                });
            });
            
            // Delete buttons
            const deleteButtons = document.querySelectorAll('.btn-delete');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    const patientName = this.closest('tr').querySelector('td:nth-child(2) strong').textContent;
                    
                    // Enhanced confirmation dialog
                    if (confirm(`Are you sure you want to delete patient: ${patientName}?\n\nThis action cannot be undone.`)) {
                        // Add visual feedback for deletion
                        const row = this.closest('tr');
                        row.style.backgroundColor = document.body.classList.contains('dark-mode') ? '#5c3131' : '#ffebee';
                        row.style.transition = 'all 0.3s ease';
                        
                        // Simulate deletion with a delay
                        setTimeout(() => {
                            row.style.opacity = '0';
                            setTimeout(() => {
                                row.remove();
                                // In a real application, this would call an API to delete the patient
                            }, 300);
                        }, 500);
                    }
                });
            });
        }
        
        // Add back button transition
        function setupBackButton() {
            // back button removed for cleaner UI
        }
        
        // Add logo click effect
        function setupLogoClick() {
            const logo = document.querySelector('.dash-brand');
            if (logo) {
                logo.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Add scale animation
                    this.style.transform = 'scale(1.1)';
                    this.style.transition = 'transform 0.3s ease';
                    
                    // Navigate to landing page after animation
                    setTimeout(() => {
                        window.location.href = 'landing.html';
                    }, 300);
                });
            }
        }
        
        // Close dropdowns when clicking outside
        function closeDropdownsOnClickOutside() {
            document.addEventListener('click', function(event) {
                const dropdowns = document.querySelectorAll('.dropdown.active');
                const isClickOnDropdown = Array.from(dropdowns).some(dropdown => 
                    dropdown.contains(event.target)
                );
                const isClickOnButton = event.target.closest('[title="Search"]') || 
                                      event.target.closest('[title="Theme"]') || 
                                      event.target.closest('[title="Notifications"]') || 
                                      event.target.closest('.avatar[title="Profile"]');
                
                if (!isClickOnDropdown && !isClickOnButton) {
                    dropdowns.forEach(dropdown => {
                        dropdown.remove();
                    });
                }
            });
        }
        
        // Initialize all functionality when DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Theme persistence can be added later if needed
            
            const profileButton = document.querySelector('.avatar[title="Profile"]');
            if (profileButton) {
                profileButton.addEventListener('click', function() {
                    toggleProfile();
                });
            }
            
            // Add hover effect to logout button
                const logoutButton = document.querySelector('.btn-outline[href="../Register/logout.php"]');
            if (logoutButton) {
                logoutButton.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = '#dc3545';
                    this.style.color = 'white';
                    this.style.borderColor = '#dc3545';
                });
                
                logoutButton.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                    this.style.color = '';
                    this.style.borderColor = '';
                });
            }
            
            // Setup other functionality
            addButtonEffects();
            addStatsCardEffects();
            setupTableButtons();
            setupLogoClick();
        });
    </script>
</body>
</html>


