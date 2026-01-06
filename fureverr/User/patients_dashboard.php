<?php
/*
 * Patients Dashboard for Furever Care
 * 
 * This script provides comprehensive patient management for Doctors and SuperAdmins:
 * 1. View all patients with detailed information
 * 2. Add new patients to the system
 * 3. Edit existing patient information
 * 4. Delete patients (with confirmation)
 * 5. Search and filter patients
 * 6. View patient statistics
 * 
 * Access is restricted to Doctor and SuperAdmin roles only.
 */

// Start a PHP session to access user information
session_start();

// ------------------------- USER AUTHENTICATION CHECK -------------------------
// Check if the user is logged in
if (!isset($_SESSION['display_name'])) {
    header('Location: ../Register/index.php');
    exit();
}

// Determine role
$role = $_SESSION['role'] ?? 'User';
$displayName = $_SESSION['display_name'];

// If regular User, render a simplified user dashboard matching my_pets layout and spacing
if ($role === 'User') {
    $page_title = 'Patients - Furever Care';
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $page_title; ?></title>
        <link rel="stylesheet" href="../styles.css">
        <style>
            :root { --primary-color:#2e5f3e; --primary-dark:#1f4d32; --primary-light:#e6f3ec; --secondary-color:#10B981; --secondary-light:#D1FAE5; --text-primary:#111827; --text-secondary:#4B5563; --bg-primary:#FFFFFF; --bg-secondary:#F9FAFB; --border-color:#E5E7EB; }
            .btn { padding: 12px 20px; border-radius: 8px; font-weight: 600; text-decoration: none; display: inline-block; transition: all .25s ease-in-out; border: none; cursor: pointer; }
            .btn-primary { background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: #fff; }
            .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(31,77,50,.25); }
            .btn-outline { background: transparent; color: var(--primary-color); border: 2px solid var(--primary-color); }
            .btn-outline:hover { background: var(--primary-color); color: #fff; }
            .btn-sm { padding: 8px 16px; font-size: 13px; }
            .btn-pill { border-radius: 25px; }
            .btn-auto { width: auto; }
            .badge { display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:600; }
            .badge.user { background: var(--primary-light); color: var(--primary-color); }
            .toolbar { display:flex; gap:8px; justify-content:flex-end; align-items:center; }
            /* Sidebar styles (reuse from my_pets) */
            .dash-sidebar { background: var(--bg-primary); border-radius: 12px; border: 1px solid #E5E7EB; padding: 20px; }
            .dash-side-title { font-weight: 700; color: #111827; margin-bottom: 16px; font-size: 1.2rem; }
            .dash-link { display: block; padding: 12px 16px; color: #111827; text-decoration: none; border-radius: 8px; transition: all 0.25s ease-in-out; margin-bottom: 6px; font-weight: 500; position: relative; }
            .dash-link:hover { background: #F9FAFB; transform: translateX(2px); }
            .dash-link.active { background: #D1FAE5; color: #10B981; font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,0.05); border-left: 4px solid #10B981; }
            .dash-link.active::before { content:''; position:absolute; left:0; top:0; height:100%; width:4px; background:#10B981; border-radius:0 6px 6px 0; }
            /* Welcome hero */
            .welcome-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; padding:28px; border-radius:24px; background:linear-gradient(135deg,var(--primary-color),var(--primary-dark)); color:#fff; box-shadow:0 10px 15px -3px rgba(0,0,0,.1),0 4px 6px -2px rgba(0,0,0,.05); position:relative; overflow:hidden; }
            .dash-content { background: var(--bg-secondary); padding:24px; position:relative; }
        </style>
    </head>
    <body>
        <div class="container dash-shell" style="max-width: 1600px; width: 95vw;">
            <div class="dash-topbar">
                <a href="../Register/landing.html" class="dash-brand"><img src="../images/furever-logo-new.svg" alt="Furever Care" style="height:28px; width:auto;" /></a>
                <div class="toolbar">
                    <span class="badge <?php echo strtolower($role); ?>"><?php echo htmlspecialchars($role); ?></span>
                <a class="btn btn-auto btn-outline btn-pill" href="../Register/logout.php">Logout</a>
                </div>
            </div>

            <div class="dash-grid">
                <aside class="dash-sidebar">
                    <div class="dash-side-title">Vet Dashboard</div>
                    <a class="dash-link active" href="patients_dashboard.php">Dashboard</a>
                    <a class="dash-link" href="my_pets.php">My Pets</a>
                    <a class="dash-link" href="client_appointments.php">Book Appointment</a>
                    <a class="dash-link" href="../Register/logout.php">Logout</a>
                    <div class="side-profile">
                        <div class="avatar"><?php echo strtoupper(substr($displayName,0,1)); ?></div>
                        <div class="name"><?php echo htmlspecialchars($displayName); ?></div>
                        <div class="role">User</div>
                    </div>
                </aside>

                <main class="dash-content">
                    <div class="welcome-header">
                        <div>
                            <div style="font-size:2rem;font-weight:800">Welcome, <?php echo htmlspecialchars($displayName); ?>!</div>
                            <div style="opacity:.9">Manage your pet's healthcare with ease</div>
                        </div>
                        <a href="client_appointments.php" class="btn btn-primary btn-pill btn-auto">Book Appointment</a>
                    </div>
                    <div class="page-head" style="background:#f3fbf6;border-radius:12px;padding:16px 20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 6px 24px rgba(0,0,0,0.06)">
                        <div>
                            <div style="font-size:18px; font-weight:800; color:#1f3626;">Get started</div>
                            <div style="font-size:13px; color:#46614f;">Register your pet to keep records and book appointments faster.</div>
                        </div>
                        <div style="display:flex; gap:10px; align-items:center;">
                            <a class="btn btn-primary btn-pill btn-auto" href="my_pets.php">Register Your Pet</a>
                        </div>
                    </div>
                </main>
            </div>
        </div>
        <script></script>
    </body>
    </html>
    <?php
    exit();
}

// Block non-User roles from accessing this page (redirect to dashboard)
if ($role !== 'User') {
    header('Location: dashboard.php');
    exit();
}

// ----------------------------- DATABASE CONNECTION -----------------------------
$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "furevercare";

$db = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);

if ($db->connect_error) {
    die("Connection failed: " . $db->connect_error);
}

// ---------------------------- PATIENT MANAGEMENT OPERATIONS -----------------------------
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $petName = trim($_POST['pet_name'] ?? '');
        $species = trim($_POST['species'] ?? '');
        $breed = trim($_POST['breed'] ?? '');
        $age = (int)($_POST['age'] ?? 0);
        $ownerName = trim($_POST['owner_name'] ?? '');
        $ownerContact = trim($_POST['owner_contact'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($petName) || empty($species) || empty($ownerName)) {
            $message = "Pet name, species, and owner name are required.";
            $messageType = "error";
        } else {
            $insertSql = "INSERT INTO patients (PetName, Species, Breed, Age, OwnerName, OwnerContact, Notes) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $insertStmt = $db->prepare($insertSql);
            $insertStmt->bind_param("sssisss", $petName, $species, $breed, $age, $ownerName, $ownerContact, $notes);
            
            if ($insertStmt->execute()) {
                $message = "Patient added successfully.";
                $messageType = "success";
            } else {
                $message = "Failed to add patient.";
                $messageType = "error";
            }
        }
    }
    
    if ($action === 'update') {
        $patientID = (int)$_POST['patient_id'];
        $petName = trim($_POST['pet_name'] ?? '');
        $species = trim($_POST['species'] ?? '');
        $breed = trim($_POST['breed'] ?? '');
        $age = (int)($_POST['age'] ?? 0);
        $ownerName = trim($_POST['owner_name'] ?? '');
        $ownerContact = trim($_POST['owner_contact'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        
        if (empty($petName) || empty($species) || empty($ownerName)) {
            $message = "Pet name, species, and owner name are required.";
            $messageType = "error";
        } else {
            $updateSql = "UPDATE patients SET PetName = ?, Species = ?, Breed = ?, Age = ?, OwnerName = ?, OwnerContact = ?, Notes = ? WHERE PatientID = ?";
            $updateStmt = $db->prepare($updateSql);
            $updateStmt->bind_param("sssisssi", $petName, $species, $breed, $age, $ownerName, $ownerContact, $notes, $patientID);
            
            if ($updateStmt->execute()) {
                $message = "Patient updated successfully.";
                $messageType = "success";
            } else {
                $message = "Failed to update patient.";
                $messageType = "error";
            }
        }
    }
    
    if ($action === 'delete') {
        $patientID = (int)$_POST['patient_id'];
        
        $deleteSql = "DELETE FROM patients WHERE PatientID = ?";
        $deleteStmt = $db->prepare($deleteSql);
        $deleteStmt->bind_param("i", $patientID);
        
        if ($deleteStmt->execute()) {
            $message = "Patient deleted successfully.";
            $messageType = "success";
        } else {
            $message = "Failed to delete patient.";
            $messageType = "error";
        }
    }
}

// Handle search functionality
$searchTerm = $_GET['search'] ?? '';
$whereClause = '';
$searchParams = [];

if (!empty($searchTerm)) {
    $whereClause = "WHERE PetName LIKE ? OR OwnerName LIKE ? OR Species LIKE ?";
    $searchParams = ["%$searchTerm%", "%$searchTerm%", "%$searchTerm%"];
}

// Fetch all patients
$patientsSql = "SELECT PatientID, PetName, Species, Breed, Age, OwnerName, OwnerContact, LastVisit, Notes, CreatedAt FROM patients $whereClause ORDER BY CreatedAt DESC";
$patientsStmt = $db->prepare($patientsSql);

if (!empty($searchParams)) {
    $patientsStmt->bind_param("sss", ...$searchParams);
}

$patientsStmt->execute();
$patientsResult = $patientsStmt->get_result();

// Get patient statistics
$statsSql = "SELECT 
    COUNT(*) as total_patients,
    COUNT(DISTINCT OwnerName) as unique_owners,
    SUM(CASE WHEN Species = 'Dog' THEN 1 ELSE 0 END) as dogs_count,
    SUM(CASE WHEN Species = 'Cat' THEN 1 ELSE 0 END) as cats_count,
    SUM(CASE WHEN Species = 'Bird' THEN 1 ELSE 0 END) as birds_count,
    SUM(CASE WHEN Species = 'Other' THEN 1 ELSE 0 END) as others_count
    FROM patients";
$statsResult = $db->query($statsSql);
$stats = $statsResult->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients Dashboard - Furever Care</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* =====================================================
        CSS VARIABLES
        These variables help maintain consistent styling across the dashboard
        ===================================================== */
        :root {
            --primary-color: #4F46E5; /* Modern indigo for primary actions */
            --primary-dark: #4338CA; /* Dark indigo for hover states */
            --primary-light: #EEF2FF; /* Light indigo for backgrounds */
            --secondary-color: #10B981; /* Green for success states */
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
        }

        /* =====================================================
        LAYOUT STYLES
        Define the overall structure of the dashboard
        ===================================================== */
        .layout { display: grid; grid-template-columns: 240px 1fr; gap: 16px; padding: 16px; }
        .sidebar { background: var(--bg-primary); border-radius: var(--border-radius-lg); border: 1px solid var(--border-color); padding: 12px; }
        .content { background: var(--bg-primary); border-radius: var(--border-radius-lg); border: 1px solid var(--border-color); padding: 18px; }
        
        /* Dashboard Sidebar Links */
        .dash-sidebar { background: var(--bg-primary); border-radius: var(--border-radius-lg); border: 1px solid var(--border-color); padding: 20px; }
        .dash-side-title { font-weight: 700; color: var(--text-primary); margin-bottom: 16px; font-size: 1.2rem; }
        .dash-link { display:block; padding:12px 16px; color: var(--text-primary); text-decoration:none; border-radius: var(--border-radius-md); transition: all var(--transition-normal); margin-bottom:6px; font-weight:500; position:relative; }
        .dash-link:hover { background: var(--bg-secondary); transform: translateX(2px); }
        .dash-link.active { background: var(--secondary-light); color: var(--secondary-color); font-weight:600; box-shadow: var(--shadow-sm); border-left:4px solid var(--secondary-color); }
        .dash-link.active::before { content:''; position:absolute; left:0; top:0; height:100%; width:4px; background: var(--secondary-color); border-radius:0 var(--border-radius-sm) var(--border-radius-sm) 0; }

        /* =====================================================
        STATISTICS CARDS
        ===================================================== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 24px;
            border-radius: var(--border-radius-lg);
            text-align: center;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-normal);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        .stat-label {
            font-size: 0.9em;
            opacity: 0.9;
            font-weight: 500;
        }

        /* =====================================================
        SEARCH AND FILTERS
        ===================================================== */
        .search-section {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-color);
        }
        
        .search-form {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        
        .search-input {
            flex: 1;
            padding: 12px 16px;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius-md);
            font-size: 1em;
            transition: border-color var(--transition-fast);
        }
        
        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        
        .search-btn {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: var(--border-radius-md);
            cursor: pointer;
            font-weight: 600;
            transition: all var(--transition-normal);
        }
        
        .search-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* =====================================================
        PATIENTS SECTION
        ===================================================== */
        .patients-section {
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            padding: 24px;
            box-shadow: var(--shadow-md);
            margin-bottom: 30px;
            border: 1px solid var(--border-color);
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .section-title {
            font-size: 1.5em;
            font-weight: bold;
            color: var(--text-primary);
        }
        
        .btn-create {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: var(--border-radius-md);
            cursor: pointer;
            font-weight: 600;
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-create:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* =====================================================
        TABLE STYLES
        ===================================================== */
        .patients-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: var(--bg-primary);
            border-radius: var(--border-radius-md);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        
        .patients-table th,
        .patients-table td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
        }
        
        .patients-table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .patients-table tr:hover {
            background: var(--bg-secondary);
        }
        
        .patients-table tr:last-child td {
            border-bottom: none;
        }

        /* =====================================================
        SPECIES BADGES
        ===================================================== */
        .species-badge {
            padding: 6px 12px;
            border-radius: var(--border-radius-xl);
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .species-dog { background: var(--primary-color); color: white; }
        .species-cat { background: var(--secondary-color); color: white; }
        .species-bird { background: var(--warning-color); color: white; }
        .species-other { background: var(--text-muted); color: white; }

        /* =====================================================
        ACTION BUTTONS
        ===================================================== */
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-edit, .btn-delete {
            padding: 8px 16px;
            border: none;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            font-size: 0.9em;
            font-weight: 500;
            transition: all var(--transition-fast);
        }
        
        .btn-edit {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-edit:hover {
            background: var(--secondary-dark);
            transform: translateY(-1px);
        }
        
        .btn-delete {
            background: var(--danger-color);
            color: white;
        }
        
        .btn-delete:hover {
            background: #dc2626;
            transform: translateY(-1px);
        }

        /* =====================================================
        MODAL STYLES
        ===================================================== */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
        }
        
        .modal-content {
            background-color: var(--bg-primary);
            margin: 5% auto;
            padding: 32px;
            border-radius: var(--border-radius-lg);
            width: 90%;
            max-width: 600px;
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--border-color);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .modal-title {
            font-size: 1.3em;
            font-weight: bold;
            color: var(--text-primary);
        }
        
        .close {
            color: var(--text-muted);
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color var(--transition-fast);
        }
        
        .close:hover {
            color: var(--text-primary);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius-md);
            font-size: 1em;
            transition: border-color var(--transition-fast);
            background: var(--bg-primary);
            color: var(--text-primary);
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px var(--primary-light);
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 24px;
        }
        
        .btn-save, .btn-cancel {
            padding: 12px 24px;
            border: none;
            border-radius: var(--border-radius-md);
            cursor: pointer;
            font-weight: 600;
            transition: all var(--transition-normal);
        }
        
        .btn-save {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn-cancel {
            background: var(--text-muted);
            color: white;
        }
        
        .btn-cancel:hover {
            background: var(--text-secondary);
        }

        /* =====================================================
        MESSAGE STYLES
        ===================================================== */
        .message {
            padding: 16px;
            border-radius: var(--border-radius-md);
            margin-bottom: 20px;
            font-weight: 500;
            border: 1px solid;
        }
        
        .message.success {
            background: var(--secondary-light);
            color: var(--secondary-dark);
            border-color: var(--secondary-color);
        }
        
        .message.error {
            background: var(--danger-light);
            color: #721c24;
            border-color: var(--danger-color);
        }

        /* =====================================================
        EMPTY STATE
        ===================================================== */
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-muted);
        }
        
        .empty-state i {
            font-size: 3em;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* =====================================================
        RESPONSIVE DESIGN
        ===================================================== */
        @media (max-width: 800px) {
            .layout { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr; }
            .section-header { flex-direction: column; gap: 16px; align-items: stretch; }
            .patients-table { font-size: 0.9em; }
            .patients-table th, .patients-table td { padding: 12px 8px; }
            .search-form { flex-direction: column; }
        }
    </style>
</head>
<body class="<?php echo isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark' ? 'dark-theme' : ''; ?>">
    <!-- =====================================================
    MAIN DASHBOARD LAYOUT (Unified with other pages)
    ===================================================== -->
    <div class="container dash-shell" style="max-width: 1600px; width: 95vw; margin: 0 auto;">
        <div class="dash-topbar" style="background: var(--bg-primary); border-bottom: 1px solid var(--border-color); padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: var(--shadow-sm);">
            <a href="../Register/landing.html" class="dash-brand"><img src="../images/furever-logo-new.svg" alt="Furever Care logo" style="height:28px; width:auto;" /></a>
            <div class="toolbar">
                <span class="badge <?php echo strtolower($role); ?>"><?php echo htmlspecialchars($role); ?></span>
                <a class="btn btn-auto btn-outline btn-pill" href="../Register/logout.php">Logout</a>
            </div>
        </div>

        <div class="dash-grid" style="display:grid; grid-template-columns: 240px 1fr; gap:16px; padding:16px;">
            <!-- =====================================================
            SIDEBAR NAVIGATION
            Contains navigation links and user profile
            ===================================================== -->
            <aside class="dash-sidebar">
                <!-- Sidebar title -->
                <div class="dash-side-title">Vet Dashboard</div>
                <!-- Navigation links unified -->
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'patients_dashboard.php' ? ' active' : ''; ?>" href="patients_dashboard.php">Dashboard</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'my_pets.php' ? ' active' : ''; ?>" href="my_pets.php">My Pets</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'client_appointments.php' ? ' active' : ''; ?>" href="client_appointments.php">Book Appointment</a>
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
            Contains the dashboard content
            ===================================================== -->
            <main class="dash-content" style="background: var(--bg-primary); border-radius: var(--border-radius-lg); border: 1px solid var(--border-color); padding: 18px; position: relative; overflow: hidden;">
                <!-- Decorative moving paw for parity with other pages -->
                <div id="movingPaw" style="position:absolute; right:20px; top:20px; width:60px; height:60px; background:#ff69b4; border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-size:24px; box-shadow: var(--shadow-lg);">🐾</div>

                <!-- Header (unified welcome style) -->
                <div class="welcome-header" style="margin-bottom: 24px; padding: 28px; border-radius: 24px; background: linear-gradient(135deg, var(--primary-color), var(--primary-dark)); color: #fff; box-shadow: var(--shadow-lg); display:flex; align-items:center; justify-content: space-between;">
                    <div>
                        <div style="font-size: 2rem; font-weight: 800;">Patients Dashboard</div>
                        <div style="opacity: .9;">Manage patient records and information</div>
                    </div>
                    <a href="#patients" class="btn" style="background:#fff;color:var(--primary-color)">View Records</a>
                </div>

                <!-- Message Display -->
                <?php if (!empty($message)): ?>
                    <div class="message <?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_patients']; ?></div>
                        <div class="stat-label">Total Patients</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['unique_owners']; ?></div>
                        <div class="stat-label">Unique Owners</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['dogs_count']; ?></div>
                        <div class="stat-label">Dogs</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['cats_count']; ?></div>
                        <div class="stat-label">Cats</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['birds_count']; ?></div>
                        <div class="stat-label">Birds</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['others_count']; ?></div>
                        <div class="stat-label">Others</div>
                    </div>
                </div>

                <!-- Search Section -->
                <div class="search-section">
                    <form method="GET" action="" class="search-form">
                        <input type="text" name="search" class="search-input" placeholder="Search patients by name, owner, or species..." value="<?php echo htmlspecialchars($searchTerm); ?>">
                        <button type="submit" class="search-btn">Search</button>
                        <?php if (!empty($searchTerm)): ?>
                            <a href="patients_dashboard.php" class="btn-cancel">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Patients Management -->
                <div id="patients" class="patients-section">
                    <div class="section-header">
                        <h2 class="section-title">Patient Records</h2>
                        <button class="btn-create" onclick="openCreateModal()">+ Add Patient</button>
                    </div>

                    <?php if ($patientsResult && $patientsResult->num_rows > 0): ?>
                        <table class="patients-table">
                            <thead>
                                <tr>
                                    <th>Pet Name</th>
                                    <th>Species</th>
                                    <th>Breed</th>
                                    <th>Age</th>
                                    <th>Owner</th>
                                    <th>Contact</th>
                                    <th>Last Visit</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($patient = $patientsResult->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($patient['PetName']); ?></strong></td>
                                        <td>
                                            <span class="species-badge species-<?php echo strtolower($patient['Species']); ?>">
                                                <?php echo htmlspecialchars($patient['Species']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($patient['Breed'] ?: 'N/A'); ?></td>
                                        <td><?php echo $patient['Age'] ?: 'N/A'; ?></td>
                                        <td><?php echo htmlspecialchars($patient['OwnerName']); ?></td>
                                        <td><?php echo htmlspecialchars($patient['OwnerContact'] ?: 'N/A'); ?></td>
                                        <td><?php echo $patient['LastVisit'] ? date('M j, Y', strtotime($patient['LastVisit'])) : 'Never'; ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-edit" onclick="openEditModal(<?php echo $patient['PatientID']; ?>, '<?php echo htmlspecialchars($patient['PetName']); ?>', '<?php echo htmlspecialchars($patient['Species']); ?>', '<?php echo htmlspecialchars($patient['Breed']); ?>', <?php echo $patient['Age']; ?>, '<?php echo htmlspecialchars($patient['OwnerName']); ?>', '<?php echo htmlspecialchars($patient['OwnerContact']); ?>', '<?php echo htmlspecialchars($patient['Notes']); ?>')">
                                                    Edit
                                                </button>
                                                <button class="btn-delete" onclick="deletePatient(<?php echo $patient['PatientID']; ?>, '<?php echo htmlspecialchars($patient['PetName']); ?>')">
                                                    Delete
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i>🐾</i>
                            <h3>No patients found</h3>
                            <p><?php echo !empty($searchTerm) ? 'Try adjusting your search criteria.' : 'Add your first patient to get started.'; ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Create Patient Modal -->
    <div id="createModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Add New Patient</h3>
                <span class="close" onclick="closeModal('createModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create">
                <div class="form-group">
                    <label for="create_pet_name">Pet Name:</label>
                    <input type="text" id="create_pet_name" name="pet_name" required>
                </div>
                <div class="form-group">
                    <label for="create_species">Species:</label>
                    <select id="create_species" name="species" required>
                        <option value="">Select Species</option>
                        <option value="Dog">Dog</option>
                        <option value="Cat">Cat</option>
                        <option value="Bird">Bird</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="create_breed">Breed:</label>
                    <input type="text" id="create_breed" name="breed">
                </div>
                <div class="form-group">
                    <label for="create_age">Age:</label>
                    <input type="number" id="create_age" name="age" min="0" max="50">
                </div>
                <div class="form-group">
                    <label for="create_owner_name">Owner Name:</label>
                    <input type="text" id="create_owner_name" name="owner_name" required>
                </div>
                <div class="form-group">
                    <label for="create_owner_contact">Owner Contact:</label>
                    <input type="text" id="create_owner_contact" name="owner_contact">
                </div>
                <div class="form-group">
                    <label for="create_notes">Notes:</label>
                    <textarea id="create_notes" name="notes" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('createModal')">Cancel</button>
                    <button type="submit" class="btn-save">Add Patient</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Patient Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Patient</h3>
                <span class="close" onclick="closeModal('editModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="edit_patient_id" name="patient_id">
                <div class="form-group">
                    <label for="edit_pet_name">Pet Name:</label>
                    <input type="text" id="edit_pet_name" name="pet_name" required>
                </div>
                <div class="form-group">
                    <label for="edit_species">Species:</label>
                    <select id="edit_species" name="species" required>
                        <option value="">Select Species</option>
                        <option value="Dog">Dog</option>
                        <option value="Cat">Cat</option>
                        <option value="Bird">Bird</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_breed">Breed:</label>
                    <input type="text" id="edit_breed" name="breed">
                </div>
                <div class="form-group">
                    <label for="edit_age">Age:</label>
                    <input type="number" id="edit_age" name="age" min="0" max="50">
                </div>
                <div class="form-group">
                    <label for="edit_owner_name">Owner Name:</label>
                    <input type="text" id="edit_owner_name" name="owner_name" required>
                </div>
                <div class="form-group">
                    <label for="edit_owner_contact">Owner Contact:</label>
                    <input type="text" id="edit_owner_contact" name="owner_contact">
                </div>
                <div class="form-group">
                    <label for="edit_notes">Notes:</label>
                    <textarea id="edit_notes" name="notes" rows="3"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                    <button type="submit" class="btn-save">Update Patient</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Confirm Delete</h3>
                <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="delete_patient_id" name="patient_id">
                <p>Are you sure you want to delete patient <strong id="delete_patient_name"></strong>?</p>
                <p style="color: var(--danger-color); font-weight: 600;">This action cannot be undone!</p>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn-delete">Delete Patient</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Simple floating animation for moving paw (kept lightweight)
        (function(){
            const paw = document.getElementById('movingPaw');
            if (!paw) return;
            let dir = 1; let y = 0;
            setInterval(()=>{ y += dir; if (y > 8) dir = -1; if (y < 0) dir = 1; paw.style.transform = 'translateY(' + y + 'px)'; }, 60);
        })();
        function openCreateModal() {
            document.getElementById('createModal').style.display = 'block';
        }

        function openEditModal(patientId, petName, species, breed, age, ownerName, ownerContact, notes) {
            document.getElementById('edit_patient_id').value = patientId;
            document.getElementById('edit_pet_name').value = petName;
            document.getElementById('edit_species').value = species;
            document.getElementById('edit_breed').value = breed || '';
            document.getElementById('edit_age').value = age || '';
            document.getElementById('edit_owner_name').value = ownerName;
            document.getElementById('edit_owner_contact').value = ownerContact || '';
            document.getElementById('edit_notes').value = notes || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function deletePatient(patientId, petName) {
            document.getElementById('delete_patient_id').value = patientId;
            document.getElementById('delete_patient_name').textContent = petName;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
