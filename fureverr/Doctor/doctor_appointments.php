<?php
session_start();
// Only doctors can access
if (!isset($_SESSION['display_name'])) { header('Location: ../Register/index.php'); exit(); }
if (($_SESSION['role'] ?? 'User') !== 'Doctor') { header('Location: ../Register/dashboard.php'); exit(); }

// Consistent display name for sidebar/profile
$displayName = isset($_SESSION['display_name']) && $_SESSION['display_name'] !== ''
    ? $_SESSION['display_name']
    : 'Doctor';
$role = $_SESSION['role'] ?? 'Doctor';

// DB connect (reuse same config as index.php)
require_once '../Register/config.php';
$db = getDatabaseConnection();

// Initialize table if needed
if ($db && !$db->connect_error) {
    $db->query("CREATE TABLE IF NOT EXISTS appointments (
        AppointmentID INT AUTO_INCREMENT PRIMARY KEY,
        ClientName VARCHAR(80) NOT NULL,
        PetName VARCHAR(80) NOT NULL,
        Species VARCHAR(40) NOT NULL,
        ScheduledAt DATETIME NOT NULL,
        Status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // Seed a few rows if empty
    $res = $db->query("SELECT COUNT(*) AS c FROM appointments");
    if ($res && ($row = $res->fetch_assoc()) && (int)$row['c'] === 0) {
        $db->query("INSERT INTO appointments (ClientName, PetName, Species, ScheduledAt) VALUES
            ('Mrs. Johnson','Buddy','Dog','2025-09-20 10:00:00'),
            ('Mr. Davis','Whiskers','Cat','2025-09-20 11:00:00'),
            ('Ms. Wilson','Hoppy','Rabbit','2025-09-21 09:30:00')");
    }
}

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db->connect_error) {
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id > 0 && in_array($action, ['approve','reject'], true)) {
        $new = $action === 'approve' ? 'Approved' : 'Rejected';
        $stmt = $db->prepare("UPDATE appointments SET Status=? WHERE AppointmentID=?");
        if ($stmt) {
            $stmt->bind_param('si', $new, $id);
            $stmt->execute();
            $stmt->close();
        }
    }
    header('Location: doctor_appointments.php');
    exit();
}

// Fetch rows
$appointments = [];
if ($db && !$db->connect_error) {
    $q = $db->query("SELECT * FROM appointments ORDER BY ScheduledAt ASC");
    if ($q) { while ($r = $q->fetch_assoc()) { $appointments[] = $r; } }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Appointments - Furever Care</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        :root { 
            --primary-color:#2e5f3e; --primary-dark:#1f4d32; --primary-light:#e6f3ec; 
            --secondary-color:#10B981; --secondary-light:#D1FAE5; 
            --text-primary:#111827; --text-secondary:#4B5563; 
            --bg-primary:#FFFFFF; --bg-secondary:#F9FAFB; --border-color:#E5E7EB;
        }
        .dash-grid{ display:grid; grid-template-columns:240px 1fr; gap:16px; margin-top:16px; }
        .dash-sidebar{ background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:12px; }
        .dash-side-title{ font-size:12px; text-transform:uppercase; color:#6f7c74; letter-spacing:0.6px; padding:10px; }
        .dash-link{ display:flex; align-items:center; gap:10px; padding:10px 12px; color:#1f3626; text-decoration:none; border-radius:10px; transition:all .2s ease; margin-bottom:6px; }
        .dash-link:hover{ background: linear-gradient(90deg, rgba(16,185,129,0.14), rgba(16,185,129,0)); transform: translateX(4px); box-shadow: 0 6px 16px rgba(0,0,0,0.06); }
        .dash-link.active{ background: linear-gradient(90deg, rgba(16,185,129,0.22), rgba(16,185,129,0.05)); border-left:4px solid #10B981; }
        .dash-content{ background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:18px; }
        /* Topbar layout without toolbar wrapper */
        .dash-topbar { display:flex; align-items:center; justify-content:flex-start; }
        .dash-topbar .badge { margin-left:auto; }
        .dash-topbar .btn { margin-left:8px; }
        .badge { display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:600; }
        .badge.user { background:#e6f3ec; color:#2e5f3e; }
        .badge.doctor { background:#D1FAE5; color:#10B981; }
        /* Button styles to match patients.php (for Logout) */
        .btn { text-decoration:none; display:inline-flex; align-items:center; justify-content:center; height:44px; padding:0 20px; font-weight:600; border-radius:12px; transition:all .25s ease-in-out; border:none; cursor:pointer; font-size:14px; }
        .btn-auto { width:auto; }
        .btn-pill { border-radius:25px; }
        .btn-outline { background:transparent; color:#111827; border:2px solid #E5E7EB; }
        .btn-outline:hover { background:#F9FAFB; border-color:#4B5563; }
        /* Remove any stray pseudo separators that may come from global styles */
        /* Also target the status/actions row stripe if it uses ::before on td */
        td::before, td::after { content:none !important; display:none !important; }
    </style>
</head>
<body>
    <div class="container dash-shell" style="max-width: 1600px; width: 95vw;">
        <div class="dash-topbar">
            <a href="../Register/landing.html" class="dash-brand"><img src="../images/furever-logo-new.svg" alt="Furever Care" style="height:28px; width:auto;" /></a>
            <span class="badge <?php echo strtolower($role); ?>"><?php echo htmlspecialchars($role); ?></span>
            <a class="btn btn-auto btn-outline btn-pill" href="../Register/logout.php">Logout</a>
        </div>
        <div class="dash-grid">
            <aside class="dash-sidebar">
                <div class="dash-side-title">Doctor Dashboard</div>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'doctor_dashboard.php' ? ' active' : ''; ?>" href="doctor_dashboard.php">Overview</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'doctor_appointments.php' ? ' active' : ''; ?>" href="doctor_appointments.php">Appointments</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'patients.php' ? ' active' : ''; ?>" href="patients.php">Patients</a>
                <a class="dash-link" href="../Register/logout.php">Logout</a>
                <div class="side-profile" style="margin-top: 24px;">
                    <div class="avatar"><?php echo strtoupper(substr($displayName,0,1)); ?></div>
                    <div class="name"><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="role">Veterinarian</div>
                </div>
            </aside>
            <main class="dash-content">
                <div class="page-head" style="background: linear-gradient(135deg, #e8f5e8, #d1fae5); border-radius: 12px; padding: 20px 24px; display:flex; align-items:center; justify-content:space-between; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); margin-bottom: 24px;">
                    <div>
                        <div style="font-size:18px; font-weight:800; color:#1f3626;">Manage Appointments</div>
                    </div>
                    <div class="search-box" style="display:flex; gap:12px; align-items:center;">
                        <input id="q" type="search" placeholder="Search client / pet / species..." oninput="filterTable(this.value.toLowerCase());" style="border:2px solid #E5E7EB; border-radius:12px; padding:12px 16px; width:320px; height:44px; font-size:14px;" />
                        <a class="btn btn-primary btn-pill btn-auto" href="#" onclick="filterTable(document.getElementById('q').value.toLowerCase()); return false;">Search</a>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th><th>Client</th><th>Pet</th><th>Species</th><th>Schedule</th><th>Status</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $a): ?>
                                <tr>
                                    <td><?php echo (int)$a['AppointmentID']; ?></td>
                                    <td><?php echo htmlspecialchars($a['ClientName']); ?></td>
                                    <td><strong><?php echo htmlspecialchars($a['PetName']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($a['Species']); ?></td>
                                    <td><?php echo htmlspecialchars(date('M d, Y g:i A', strtotime($a['ScheduledAt']))); ?></td>
                                    <td>
                                        <?php if ($a['Status'] === 'Approved'): ?>
                                            <span class="badge-chip chip-active">Approved</span>
                                        <?php elseif ($a['Status'] === 'Rejected'): ?>
                                            <span class="badge-chip chip-pending" style="background:#ffe4d6; color:#c65328;">Rejected</span>
                                        <?php else: ?>
                                            <span class="badge-chip chip-pending">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="actions-group">
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="id" value="<?php echo (int)$a['AppointmentID']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button class="btn btn-primary btn-sm btn-pill" type="submit" value="approve">Approve</button>
                                        </form>
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="id" value="<?php echo (int)$a['AppointmentID']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button class="btn btn-danger btn-sm btn-pill" type="submit" value="reject">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <script>
        // Initialize theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Check for saved theme preference
            if (localStorage.getItem('theme') === 'dark') {
                document.body.classList.add('dark-mode');
                updateThemeIcon(true);
            }
            
            // Topbar icons are rendered in HTML; no dynamic injection to avoid duplicates
            
            // Add interactive effects to all buttons
            const buttons = document.querySelectorAll('button, .btn');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                });
            });
            
            // Add confirmation dialogs for approve/reject actions
                const approveButtons = document.querySelectorAll('button[value="approve"], .btn.btn-primary[value="approve"]');
            approveButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to approve this appointment?')) {
                        e.preventDefault();
                    }
                });
                
                button.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = '#22c55e';
                    this.style.color = 'white';
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1)';
                    this.style.transition = 'all 0.2s ease';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                    this.style.color = '';
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
            });
            
                const rejectButtons = document.querySelectorAll('button[value="reject"], .btn.btn-danger[value="reject"]');
            rejectButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to reject this appointment?')) {
                        e.preventDefault();
                    }
                });
                
                button.addEventListener('mouseenter', function() {
                    this.style.backgroundColor = '#ef4444';
                    this.style.color = 'white';
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1)';
                    this.style.transition = 'all 0.2s ease';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.backgroundColor = '';
                    this.style.color = '';
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
            });
            
            // Back button transition effect
            const backButton = document.querySelector('.dash-brand');
            if (backButton) {
                backButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.location.href = '../Register/landing.html';
                });
            }
            window.addEventListener('pageshow', function(){ document.body.style.opacity = ''; });
            
            // Logout button hover effect
            const logoutButton = document.querySelector('a[href="../Register/logout.php"]');
            if (logoutButton) {
                logoutButton.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                logoutButton.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                });
            }
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function(event) {
                // Close search dropdown
                const searchDropdown = document.querySelector('.search-dropdown');
                const searchBtn = document.querySelector('a[title="Search"]');
                if (searchDropdown && !searchBtn.contains(event.target) && 
                    !searchDropdown.contains(event.target)) {
                    searchDropdown.style.display = 'none';
                }
                
                // Close notifications dropdown
                const notificationsDropdown = document.querySelector('.notifications-dropdown');
                const notificationsBtn = document.querySelector('a[title="Notifications"]');
                if (notificationsDropdown && !notificationsBtn.contains(event.target) && 
                    !notificationsDropdown.contains(event.target)) {
                    notificationsDropdown.style.display = 'none';
                }
                
                // Close profile dropdown
                const profileDropdown = document.querySelector('.profile-dropdown');
                const profileBtn = document.querySelector('.avatar[title="Profile"]');
                if (profileDropdown && !profileBtn.contains(event.target) && 
                    !profileDropdown.contains(event.target)) {
                    profileDropdown.style.display = 'none';
                }
            });
        });
        
        // Topbar icon actions use existing HTML buttons
        
        // Enhanced theme toggle function
        function toggleTheme() {
            const body = document.body;
            const isDarkMode = body.classList.toggle('dark-mode');
            
            // Apply dark mode styles
            if (isDarkMode) {
                body.style.backgroundColor = '#1a1a2e';
                body.style.color = '#f8f9fa';
                body.style.transition = 'background-color 0.3s ease, color 0.3s ease';
                
                // Update container and topbar
                const container = document.querySelector('.container');
                const topbar = document.querySelector('.dash-topbar');
                if (container) container.style.backgroundColor = '#16213e';
                if (topbar) topbar.style.backgroundColor = '#0f3460';
                
                // Update table
                const table = document.querySelector('.table');
                const tableHead = document.querySelector('.table thead');
                const tableRows = document.querySelectorAll('.table tbody tr');
                const tableCells = document.querySelectorAll('.table th, .table td');
                
                if (table) table.style.background = '#16213e';
                if (tableHead) tableHead.style.background = '#0f3460';
                tableCells.forEach(cell => {
                    cell.style.borderColor = '#0f3460';
                    cell.style.color = '#f8f9fa';
                });
                
                // Update status badges
                const badges = document.querySelectorAll('.badge-chip');
                badges.forEach(badge => {
                    if (badge.classList.contains('chip-active')) {
                        badge.style.background = '#059669';
                        badge.style.color = '#d1fae5';
                    } else if (badge.classList.contains('chip-pending')) {
                        if (badge.textContent === 'Rejected') {
                            badge.style.background = '#991b1b';
                            badge.style.color = '#fee2e2';
                        } else {
                            badge.style.background = '#0369a1';
                            badge.style.color = '#bfdbfe';
                        }
                    }
                });
                
                // Update buttons
                const buttons = document.querySelectorAll('button, .btn');
                buttons.forEach(btn => {
                    if (btn.classList.contains('btn-outline')) {
                        btn.style.borderColor = '#475569';
                        btn.style.color = '#e2e8f0';
                    } else if (btn.classList.contains('btn-edit')) {
                        btn.style.background = '#059669';
                        btn.style.color = '#d1fae5';
                    } else if (btn.classList.contains('btn-delete')) {
                        btn.style.background = '#991b1b';
                        btn.style.color = '#fee2e2';
                    }
                });
                
                localStorage.setItem('theme', 'dark');
            } else {
                // Reset to light mode
                body.style.backgroundColor = '';
                body.style.color = '';
                
                // Reset container and topbar
                const container = document.querySelector('.container');
                const topbar = document.querySelector('.dash-topbar');
                if (container) container.style.backgroundColor = '';
                if (topbar) topbar.style.backgroundColor = '';
                
                // Reset table
                const table = document.querySelector('.table');
                const tableHead = document.querySelector('.table thead');
                const tableCells = document.querySelectorAll('.table th, .table td');
                
                if (table) table.style.background = '';
                if (tableHead) tableHead.style.background = '';
                tableCells.forEach(cell => {
                    cell.style.borderColor = '';
                    cell.style.color = '';
                });
                
                // Reset status badges
                const badges = document.querySelectorAll('.badge-chip');
                badges.forEach(badge => {
                    if (badge.classList.contains('chip-active')) {
                        badge.style.background = '';
                        badge.style.color = '';
                    } else if (badge.classList.contains('chip-pending')) {
                        if (badge.textContent === 'Rejected') {
                            badge.style.background = '#ffe4d6';
                            badge.style.color = '#c65328';
                        } else {
                            badge.style.background = '';
                            badge.style.color = '';
                        }
                    }
                });
                
                // Reset buttons
                const buttons = document.querySelectorAll('button, .btn');
                buttons.forEach(btn => {
                    if (btn.classList.contains('btn-outline')) {
                        btn.style.borderColor = '';
                        btn.style.color = '';
                    } else if (btn.classList.contains('btn-edit')) {
                        btn.style.background = '';
                        btn.style.color = '';
                    } else if (btn.classList.contains('btn-delete')) {
                        btn.style.background = '';
                        btn.style.color = '';
                    }
                });
                
                localStorage.setItem('theme', 'light');
            }
            
            // Update theme icon
            updateThemeIcon(isDarkMode);
        }
        
        // Update theme icon based on current mode
        function updateThemeIcon(isDarkMode) {
            const themeBtn = document.querySelector('a[title="Theme"]');
            if (themeBtn) {
                themeBtn.innerHTML = isDarkMode ? '☀️' : '🌗';
            }
        }
        
        // Toggle search dropdown
        function toggleSearchDropdown() {
            // Create and show search dropdown if not exists
            let dropdown = document.querySelector('.search-dropdown');
            if (!dropdown) {
                dropdown = document.createElement('div');
                dropdown.className = 'search-dropdown';
                dropdown.style.position = 'absolute';
                dropdown.style.top = '50px';
                dropdown.style.right = '200px';
                dropdown.style.width = '300px';
                dropdown.style.background = document.body.classList.contains('dark-mode') ? '#16213e' : 'white';
                dropdown.style.border = '1px solid #ddd';
                dropdown.style.borderRadius = '8px';
                dropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                dropdown.style.zIndex = '1000';
                dropdown.style.display = 'none';
                dropdown.style.padding = '12px';
                
                dropdown.innerHTML = `
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <input type="text" placeholder="Search appointments..." 
                            style="flex: 1; padding: 8px 12px; border: 1px solid #ced4da; border-radius: 6px; font-size: 14px; 
                                   background: ${document.body.classList.contains('dark-mode') ? '#0f3460' : 'white'}; 
                                   color: ${document.body.classList.contains('dark-mode') ? '#f8f9fa' : '#1f3626'};">
                        <button class="search-button" 
                            style="padding: 8px 16px; background: #2d4a3e; color: white; border: none; border-radius: 6px; cursor: pointer;">
                            Search
                        </button>
                    </div>
                    <div style="margin-top: 12px; font-size: 12px; color: ${document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280'};">
                        Search by client name, pet name, or species
                    </div>
                `;
                document.body.appendChild(dropdown);
                
                // Add event listener to search button
                dropdown.querySelector('.search-button').addEventListener('click', function() {
                    const searchInput = dropdown.querySelector('input');
                    const searchTerm = searchInput.value.toLowerCase();
                    filterTable(searchTerm);
                });
                
                // Add event listener for Enter key
                dropdown.querySelector('input').addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const searchTerm = this.value.toLowerCase();
                        filterTable(searchTerm);
                    }
                });
            }
            
            // Toggle visibility with animation
            if (dropdown.style.display === 'none' || dropdown.style.display === '') {
                dropdown.style.display = 'block';
                dropdown.style.opacity = '0';
                dropdown.style.transform = 'translateY(-10px)';
                dropdown.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                setTimeout(() => {
                    dropdown.style.opacity = '1';
                    dropdown.style.transform = 'translateY(0)';
                    // Focus the search input
                    const searchInput = dropdown.querySelector('input');
                    if (searchInput) searchInput.focus();
                }, 10);
            } else {
                dropdown.style.opacity = '0';
                dropdown.style.transform = 'translateY(-10px)';
                setTimeout(() => {
                    dropdown.style.display = 'none';
                }, 300);
            }
        }
        
        // Filter table rows based on search term
        function filterTable(searchTerm) {
            const tableRows = document.querySelectorAll('.table tbody tr');
            let foundResults = false;
            
            tableRows.forEach(row => {
                const cells = row.querySelectorAll('td');
                let matchFound = false;
                
                // Check client name, pet name, and species columns
                for (let i = 1; i <= 3; i++) {
                    if (cells[i] && cells[i].textContent.toLowerCase().includes(searchTerm)) {
                        matchFound = true;
                        break;
                    }
                }
                
                if (matchFound) {
                    foundResults = true;
                    // Add highlight animation
                    row.style.display = '';
                    row.style.opacity = '0';
                    row.style.transform = 'translateX(-10px)';
                    row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    setTimeout(() => {
                        row.style.opacity = '1';
                        row.style.transform = 'translateX(0)';
                    }, 10);
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Show message if no results found
            let noResultsMessage = document.querySelector('.no-results-message');
            if (!foundResults) {
                if (!noResultsMessage) {
                    noResultsMessage = document.createElement('div');
                    noResultsMessage.className = 'no-results-message';
                    noResultsMessage.style.padding = '20px';
                    noResultsMessage.style.textAlign = 'center';
                    noResultsMessage.style.color = document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280';
                    noResultsMessage.textContent = 'No matching appointments found.';
                    
                    const tableContainer = document.querySelector('.table-wrap');
                    if (tableContainer && tableContainer.querySelector('table')) {
                        tableContainer.appendChild(noResultsMessage);
                    }
                } else {
                    noResultsMessage.style.display = 'block';
                }
            } else if (noResultsMessage) {
                noResultsMessage.style.display = 'none';
            }
        }
        
        // Toggle notifications dropdown
        function toggleNotificationsDropdown() {
            // Create and show notifications dropdown if not exists
            let dropdown = document.querySelector('.notifications-dropdown');
            if (!dropdown) {
                dropdown = document.createElement('div');
                dropdown.className = 'notifications-dropdown';
                dropdown.style.position = 'absolute';
                dropdown.style.top = '50px';
                dropdown.style.right = '120px';
                dropdown.style.width = '350px';
                dropdown.style.maxHeight = '400px';
                dropdown.style.overflowY = 'auto';
                dropdown.style.background = document.body.classList.contains('dark-mode') ? '#16213e' : 'white';
                dropdown.style.border = '1px solid #ddd';
                dropdown.style.borderRadius = '8px';
                dropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                dropdown.style.zIndex = '1000';
                dropdown.style.display = 'none';
                
                const textColor = document.body.classList.contains('dark-mode') ? '#f8f9fa' : '#1f3626';
                const borderColor = document.body.classList.contains('dark-mode') ? '#0f3460' : '#e2ece5';
                
                dropdown.innerHTML = `
                    <div style="padding: 12px 16px; border-bottom: 1px solid ${borderColor}; display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="margin: 0; font-size: 16px; color: ${textColor};">Appointment Notifications</h3>
                        <button class="clear-all" style="background: none; border: none; color: #4F46E5; cursor: pointer; font-size: 14px;">Clear All</button>
                    </div>
                    <div style="padding: 8px;">
                        <div style="padding: 12px; margin-bottom: 8px; background: ${document.body.classList.contains('dark-mode') ? '#0f3460' : '#f9fafb'}; border-radius: 6px; border-left: 3px solid #4F46E5;">
                            <p style="margin: 0 0 4px 0; font-weight: 500; color: ${textColor};">New Appointment Request</p>
                            <p style="margin: 0; font-size: 14px; color: ${document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280'};">Mrs. Johnson has requested an appointment for Buddy tomorrow</p>
                            <p style="margin: 8px 0 0 0; font-size: 12px; color: ${document.body.classList.contains('dark-mode') ? '#6b7280' : '#9ca3af'};">1 hour ago</p>
                        </div>
                        <div style="padding: 12px; margin-bottom: 8px; background: ${document.body.classList.contains('dark-mode') ? '#0f3460' : '#f9fafb'}; border-radius: 6px;">
                            <p style="margin: 0 0 4px 0; font-weight: 500; color: ${textColor};">Upcoming Appointment</p>
                            <p style="margin: 0; font-size: 14px; color: ${document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280'};">You have an appointment with Whiskers in 2 hours</p>
                            <p style="margin: 8px 0 0 0; font-size: 12px; color: ${document.body.classList.contains('dark-mode') ? '#6b7280' : '#9ca3af'};">30 minutes ago</p>
                        </div>
                    </div>
                `;
                document.body.appendChild(dropdown);
            }
            
            // Toggle visibility with animation
            if (dropdown.style.display === 'none' || dropdown.style.display === '') {
                dropdown.style.display = 'block';
                dropdown.style.opacity = '0';
                dropdown.style.transform = 'translateY(-10px)';
                dropdown.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                setTimeout(() => {
                    dropdown.style.opacity = '1';
                    dropdown.style.transform = 'translateY(0)';
                }, 10);
            } else {
                dropdown.style.opacity = '0';
                dropdown.style.transform = 'translateY(-10px)';
                setTimeout(() => {
                    dropdown.style.display = 'none';
                }, 300);
            }
        }
        
        // Toggle profile dropdown
        function toggleProfileDropdown() {
            // Create and show profile dropdown if not exists
            let dropdown = document.querySelector('.profile-dropdown');
            if (!dropdown) {
                dropdown = document.createElement('div');
                dropdown.className = 'profile-dropdown';
                dropdown.style.position = 'absolute';
                dropdown.style.top = '50px';
                dropdown.style.right = '40px';
                dropdown.style.width = '200px';
                dropdown.style.background = document.body.classList.contains('dark-mode') ? '#16213e' : 'white';
                dropdown.style.border = '1px solid #ddd';
                dropdown.style.borderRadius = '8px';
                dropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                dropdown.style.zIndex = '1000';
                dropdown.style.display = 'none';
                
                const textColor = document.body.classList.contains('dark-mode') ? '#f8f9fa' : '#1f3626';
                const borderColor = document.body.classList.contains('dark-mode') ? '#0f3460' : '#e2ece5';
                const hoverBgColor = document.body.classList.contains('dark-mode') ? '#0f3460' : '#f9fafb';
                
                // Get user name from session (fallback if not available)
                const userName = '<?php echo isset($_SESSION["display_name"]) ? htmlspecialchars($_SESSION["display_name"]) : "Doctor"; ?>';
                
                dropdown.innerHTML = `
                    <div style="padding: 12px 16px; border-bottom: 1px solid ${borderColor};">
                        <p style="margin: 0; font-weight: 500; color: ${textColor};">Dr. ${userName}</p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; color: ${document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280'};">Veterinarian</p>
                    </div>
                    <div style="display: flex; flex-direction: column;">
                        <button class="profile-option" style="padding: 12px 16px; text-align: left; border: none; background: none; cursor: pointer; color: ${textColor};
                            hover: background: ${hoverBgColor};">Profile</button>
                        <button class="profile-option" style="padding: 12px 16px; text-align: left; border: none; background: none; cursor: pointer; color: ${textColor};
                            hover: background: ${hoverBgColor};">Settings</button>
                        <button class="profile-option logout" style="padding: 12px 16px; text-align: left; border: none; background: none; cursor: pointer; color: #ef4444;
                            hover: background: ${hoverBgColor};">Logout</button>
                    </div>
                `;
                document.body.appendChild(dropdown);
                
                // Add event listeners to options
                dropdown.querySelector('.logout').addEventListener('click', function() {
                    window.location.href = '../Register/logout.php';
                });
            }
            
            // Toggle visibility with animation
            if (dropdown.style.display === 'none' || dropdown.style.display === '') {
                dropdown.style.display = 'block';
                dropdown.style.opacity = '0';
                dropdown.style.transform = 'translateY(-10px)';
                dropdown.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                setTimeout(() => {
                    dropdown.style.opacity = '1';
                    dropdown.style.transform = 'translateY(0)';
                }, 10);
            } else {
                dropdown.style.opacity = '0';
                dropdown.style.transform = 'translateY(-10px)';
                setTimeout(() => {
                    dropdown.style.display = 'none';
                }, 300);
            }
        }
    </script>
</body>
</html>


