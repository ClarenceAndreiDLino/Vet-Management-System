<?php
session_start();
// Only logged-in Users can access (role User)
if (!isset($_SESSION['display_name'])) { header('Location: ../Register/index.php'); exit(); }
$role = $_SESSION['role'] ?? 'User';
if ($role !== 'User') { header('Location: ../Register/dashboard.php'); exit(); }

// DB connect
require_once '../Register/config.php';
$db = getDatabaseConnection();

// Ensure table exists (same schema used elsewhere)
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
    // Note: We prevent duplicates at insert-time in application logic below
}

// Handle create booking
$message = '';
// Accept redirected status messages (PRG pattern)
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'ok') { $message = 'Appointment requested!'; }
    if ($_GET['status'] === 'dup') { $message = 'An identical appointment already exists.'; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$db->connect_error) {
    $client = trim($_POST['client'] ?? '');
    $pet = trim($_POST['pet'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $schedule = trim($_POST['schedule'] ?? '');
    if ($client !== '' && $pet !== '' && $species !== '' && $schedule !== '') {
        // Check for an exact duplicate before inserting
        $chk = $db->prepare("SELECT COUNT(*) AS c FROM appointments WHERE ClientName=? AND PetName=? AND ScheduledAt=?");
        if ($chk) {
            $chk->bind_param('sss', $client, $pet, $schedule);
            $chk->execute();
            $res = $chk->get_result();
            $row = $res ? $res->fetch_assoc() : ['c' => 0];
            $chk->close();
            if ((int)$row['c'] > 0) {
                header('Location: client_appointments.php?status=dup');
                exit();
            }
        }

        $stmt = $db->prepare("INSERT INTO appointments (ClientName, PetName, Species, ScheduledAt) VALUES (?,?,?,?)");
        if ($stmt) {
            $stmt->bind_param('ssss', $client, $pet, $species, $schedule);
            $stmt->execute();
            $stmt->close();
            // Redirect to avoid duplicate submissions on refresh
            header('Location: client_appointments.php?status=ok');
            exit();
        }
    } else {
        $message = 'Please fill in all fields.';
    }
}

// Fetch my bookings (by client name)
$displayName = $_SESSION['display_name'];
$rows = [];
$pets = [];
if ($db && !$db->connect_error) {
    $stmt = $db->prepare("SELECT * FROM appointments WHERE ClientName = ? ORDER BY ScheduledAt DESC");
    if ($stmt) {
        $stmt->bind_param('s', $displayName);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($r = $result->fetch_assoc()) { $rows[] = $r; }
        $stmt->close();
    }
    // Load registered pets for this user to power the appointment form
    $stmt2 = $db->prepare("SELECT PetID, Name, Species FROM pet WHERE OwnerName = ? ORDER BY Name ASC");
    if ($stmt2) {
        $stmt2->bind_param('s', $displayName);
        $stmt2->execute();
        $petsRes = $stmt2->get_result();
        while ($p = $petsRes->fetch_assoc()) { $pets[] = $p; }
        $stmt2->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic Appointments - Furever Care</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        /* Base tokens and shared components to mirror superadmin/dashboard */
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
        .dash-content{ background: var(--bg-secondary); padding:24px; }
        .appointment-calendar {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 20px;
            margin-top: 20px;
        }
        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px 20px;
            background: #e8f5e8;
            border-radius: 8px;
        }
        .calendar-nav {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-btn {
            background: #2d4a3e;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 12px;
            cursor: pointer;
            font-size: 14px;
        }
        .today-btn {
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 8px 16px;
            cursor: pointer;
            font-size: 14px;
        }
        .add-appointment-btn {
            background: #2d4a3e;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        .month-year {
            font-size: 24px;
            font-weight: 700;
            color: #1f3626;
        }
        .view-toggles {
            display: flex;
            gap: 5px;
        }
        .view-btn {
            background: #e9ecef;
            color: #495057;
            border: none;
            border-radius: 4px;
            padding: 6px 12px;
            cursor: pointer;
            font-size: 12px;
        }
        .view-btn.active {
            background: #2d4a3e;
            color: white;
        }
        .calendar-grid {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .calendar-header-row {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }
        .day-header {
            padding: 12px 8px;
            text-align: center;
            font-weight: 600;
            color: #495057;
            font-size: 14px;
        }
        .calendar-body {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
        }
        .calendar-day {
            min-height: 100px;
            padding: 8px;
            border-right: 1px solid #dee2e6;
            border-bottom: 1px solid #dee2e6;
            position: relative;
            background: white;
        }
        .calendar-day.other-month {
            background: #f8f9fa;
            color: #6c757d;
        }
        .calendar-day.today {
            background: #fff3cd;
        }
        .day-number {
            font-weight: 600;
            margin-bottom: 4px;
            font-size: 14px;
        }
        .appointment-item {
            background: #e3f2fd;
            color: #1565c0;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 11px;
            margin-bottom: 2px;
            cursor: pointer;
        }
        .appointment-item::before {
            content: "●";
            margin-right: 4px;
        }
        .booking-form {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .hint{font-size:12px;color:#6b7280}
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #1f3626;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 14px;
        }
        .submit-btn {
            background: #2d4a3e;
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        .decorative-paw {
            position: absolute;
            right: 20px;
            top: 20px;
            width: 60px;
            height: 60px;
            background: #ff69b4;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        
        /* Sidebar styles (consistent with dashboard/superadmin) */
        .dash-sidebar { background: var(--bg-primary); border-radius: 12px; border: 1px solid #E5E7EB; padding: 20px; }
        .dash-side-title { font-weight: 700; color: #111827; margin-bottom: 16px; font-size: 1.2rem; }
        .dash-link { display: block; padding: 12px 16px; color: #111827; text-decoration: none; border-radius: 8px; transition: all 0.25s ease-in-out; margin-bottom: 6px; font-weight: 500; position: relative; }
        .dash-link:hover { background: #F9FAFB; transform: translateX(2px); }
        .dash-link.active { background: #D1FAE5; color: #10B981; font-weight: 600; box-shadow: 0 1px 2px rgba(0,0,0,0.05); border-left: 4px solid #10B981; }
        .dash-link.active::before { content:''; position:absolute; left:0; top:0; height:100%; width:4px; background:#10B981; border-radius:0 6px 6px 0; }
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
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'patients_dashboard.php' ? ' active' : ''; ?>" href="patients_dashboard.php">Dashboard</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'my_pets.php' ? ' active' : ''; ?>" href="my_pets.php">My Pets</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'client_appointments.php' ? ' active' : ''; ?>" href="client_appointments.php">Book Appointment</a>
                <a class="dash-link" href="../Register/logout.php">Logout</a>
                <div class="side-profile">
                    <div class="avatar"><?php echo strtoupper(substr($displayName,0,1)); ?></div>
                    <div class="name"><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="role"><?php echo htmlspecialchars($role); ?></div>
                </div>
            </aside>

            <main class="dash-content">
                <div class="appointment-calendar">
                    <div class="calendar-header">
                        <div class="calendar-nav">
                            <button class="nav-btn" onclick="changeMonth(-1)">‹</button>
                            <button class="today-btn" onclick="goToToday()">today</button>
                            <button class="nav-btn" onclick="changeMonth(1)">›</button>
                        </div>
                        <div class="month-year" id="currentMonth">November 2024</div>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <button class="add-appointment-btn" onclick="toggleBookingForm()">Add Appointment</button>
                            <span id="phTime" style="color: #1f3626; font-weight:700; white-space:nowrap;">PH Time: --:-- --</span>
                        </div>
                    </div>

                    <div class="booking-form" id="bookingForm" style="display: none;">
                        <h3 style="margin-bottom: 15px; color: #46614f;">Book New Appointment</h3>
                        <?php if ($message): ?>
                            <div style="margin-bottom: 15px; padding: 10px; background: #d4edda; color: #155724; border-radius: 4px;">
                                <?php echo htmlspecialchars($message); ?>
                            </div>
                        <?php endif; ?>
                        <form method="post">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Your Name</label>
                                    <input type="text" name="client" value="<?php echo htmlspecialchars($displayName); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label>Pet</label>
                                    <select name="pet" required>
                                        <option value="">Select your pet</option>
                                        <?php foreach ($pets as $p): ?>
                                            <option value="<?php echo htmlspecialchars($p['Name']); ?>" data-species="<?php echo htmlspecialchars($p['Species']); ?>">
                                                <?php echo htmlspecialchars($p['Name']); ?> (<?php echo htmlspecialchars($p['Species']); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="hint">Manage pets in My Pets</div>
                                </div>
                                <div class="form-group">
                                    <label>Species</label>
                                    <input type="text" name="species" id="speciesInput" placeholder="Auto-filled from pet" required readonly>
                                </div>
                                <div class="form-group">
                                    <label>Date & Time</label>
                                    <input type="datetime-local" name="schedule" required>
                                </div>
                            </div>
                            <button type="submit" class="submit-btn">Request Appointment</button>
                        </form>
                    </div>

                    <div class="calendar-grid">
                        <div class="calendar-header-row">
                            <div class="day-header">Sun</div>
                            <div class="day-header">Mon</div>
                            <div class="day-header">Tue</div>
                            <div class="day-header">Wed</div>
                            <div class="day-header">Thu</div>
                            <div class="day-header">Fri</div>
                            <div class="day-header">Sat</div>
                        </div>
                        <div class="calendar-body" id="calendarBody">
                            <!-- Calendar will be generated by JavaScript -->
                        </div>
                    </div>
                </div>
                <div class="decorative-paw">🐾</div>
            </main>
        </div>
    </div>

    <script>
        let currentDate = new Date();
        let appointments = <?php echo json_encode($rows); ?>

        // Initialize theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Check for saved theme preference
            if (localStorage.getItem('theme') === 'dark') {
                document.body.classList.add('dark-mode');
                updateThemeIcon(true);
            }
            
            // Initialize pet -> species autofill
            const petSelect = document.querySelector('select[name="pet"]');
            const speciesInput = document.getElementById('speciesInput');
            if (petSelect && speciesInput) {
                petSelect.addEventListener('change', function(){
                    const opt = this.options[this.selectedIndex];
                    const sp = opt ? opt.getAttribute('data-species') : '';
                    speciesInput.value = sp || '';
                });
            }

            // Initialize calendar
            generateCalendar();
            
            // Initialize theme toggle
            const themeBtn = document.querySelector('a[title="Theme"]');
            if (themeBtn) {
                themeBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    toggleTheme();
                });
            }
            
            // Initialize notifications dropdown
            const notificationsBtn = document.querySelector('a[title="Notifications"]');
            if (notificationsBtn) {
                notificationsBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    toggleNotificationsDropdown();
                });
            }
            
            // Initialize profile dropdown
            const profileBtn = document.querySelector('.avatar[title="Profile"]');
            if (profileBtn) {
                profileBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    toggleProfileDropdown();
                });
            }
            
            // Initialize search functionality
            const searchBtn = document.querySelector('a[title="Search"]');
            if (searchBtn) {
                searchBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    toggleSearchDropdown();
                });
            }
            
            // Add interactive effects to all buttons
            const buttons = document.querySelectorAll('button, .btn, .dash-link, .icon-btn');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                });
            });
            
            // Enhance calendar navigation buttons
            document.querySelectorAll('.nav-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            });
            
            // Init Philippine time display (Asia/Manila)
            function updatePhTime(){
                var el = document.getElementById('phTime');
                if (!el) return;
                var nowPh = new Date().toLocaleTimeString('en-PH', {
                    hour: 'numeric', minute: '2-digit', hour12: true, timeZone: 'Asia/Manila'
                });
                el.textContent = nowPh;
            }
            updatePhTime();
            setInterval(updatePhTime, 60000);
            
            // Enhance add appointment button
            const addAppointmentBtn = document.querySelector('.add-appointment-btn');
            if (addAppointmentBtn) {
                addAppointmentBtn.addEventListener('click', function() {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            }
            
            // Enhance appointment items
            document.querySelectorAll('.appointment-item').forEach(item => {
                item.addEventListener('click', function() {
                    const appointmentText = this.textContent;
                    alert(`Appointment details: ${appointmentText}`);
                });
                
                item.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(2px)';
                    this.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)';
                    this.style.transition = 'transform 0.2s ease, box-shadow 0.2s ease';
                });
                
                item.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                    this.style.boxShadow = '';
                });
            });
            
            // Back button transition effect
            const backBtn = document.querySelector('.btn-back');
            if (backBtn) {
                backBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.body.style.opacity = '0';
                    document.body.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => {
                        window.location.href = this.getAttribute('href');
                    }, 300);
                });
            }
            
            // Logo click effect
            const logo = document.querySelector('.dash-brand');
            if (logo) {
                logo.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Navigate immediately without fade so back button doesn't show a blank page
                    window.location.href = 'landing.html';
                });
            }
            // Ensure opacity is reset when returning via back/forward cache
            window.addEventListener('pageshow', function(){
                document.body.style.opacity = '';
            });
            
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

        function generateCalendar() {
            const year = currentDate.getFullYear();
            const month = currentDate.getMonth();
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            const startDate = new Date(firstDay);
            startDate.setDate(startDate.getDate() - firstDay.getDay());
            
            const monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun",
                "Jul", "Aug", "Sept", "Oct", "Nov", "Dec"];
            
            document.getElementById('currentMonth').textContent = monthNames[month] + ' ' + year;
            
            const calendarBody = document.getElementById('calendarBody');
            calendarBody.innerHTML = '';
            
            // Get current theme for styling
            const isDarkMode = document.body.classList.contains('dark-mode');
            const dayCellBg = isDarkMode ? '#16213e' : 'white';
            const otherMonthBg = isDarkMode ? '#1a1a2e' : '#f8f9fa';
            const todayBg = isDarkMode ? '#1e3a8a' : '#fff3cd';
            const borderColor = isDarkMode ? '#0f3460' : '#dee2e6';
            const textColor = isDarkMode ? '#f8f9fa' : '#1f3626';
            const otherMonthTextColor = isDarkMode ? '#6b7280' : '#6c757d';
            
            for (let i = 0; i < 42; i++) {
                const cellDate = new Date(startDate);
                cellDate.setDate(startDate.getDate() + i);
                
                const dayDiv = document.createElement('div');
                dayDiv.className = 'calendar-day';
                
                // Apply theme-specific styles
                dayDiv.style.background = dayCellBg;
                dayDiv.style.borderRight = `1px solid ${borderColor}`;
                dayDiv.style.borderBottom = `1px solid ${borderColor}`;
                
                if (cellDate.getMonth() !== month) {
                    dayDiv.classList.add('other-month');
                    dayDiv.style.background = otherMonthBg;
                }
                
                if (cellDate.toDateString() === new Date().toDateString()) {
                    dayDiv.classList.add('today');
                    dayDiv.style.background = todayBg;
                }
                
                const dayNumber = document.createElement('div');
                dayNumber.className = 'day-number';
                dayNumber.textContent = cellDate.getDate();
                dayNumber.style.color = cellDate.getMonth() !== month ? otherMonthTextColor : textColor;
                dayDiv.appendChild(dayNumber);
                
                // Add appointments for this day
                const dayAppointments = appointments.filter(apt => {
                    const aptDate = new Date(apt.ScheduledAt);
                    return aptDate.toDateString() === cellDate.toDateString();
                });
                
                dayAppointments.forEach(apt => {
                    const aptDiv = document.createElement('div');
                    aptDiv.className = 'appointment-item';
                    
                    // Apply theme-specific styles to appointment items
                    aptDiv.style.background = isDarkMode ? '#1e3a8a' : '#e3f2fd';
                    aptDiv.style.color = isDarkMode ? '#bfdbfe' : '#1565c0';
                    
                    const time = new Date(apt.ScheduledAt).toLocaleTimeString('en-US', { 
                        hour: 'numeric', 
                        minute: '2-digit',
                        hour12: true 
                    });
                    aptDiv.textContent = `${time} ${apt.PetName}`;
                    
                    // Add event listeners to appointment items
                    aptDiv.addEventListener('click', function() {
                        alert(`Appointment details:\nPet: ${apt.PetName}\nSpecies: ${apt.Species}\nTime: ${time}\nStatus: ${apt.Status}`);
                    });
                    
                    aptDiv.addEventListener('mouseenter', function() {
                        this.style.transform = 'translateX(2px)';
                        this.style.boxShadow = '0 2px 4px rgba(0,0,0,0.15)';
                        this.style.transition = 'transform 0.2s ease, box-shadow 0.2s ease';
                    });
                    
                    aptDiv.addEventListener('mouseleave', function() {
                        this.style.transform = '';
                        this.style.boxShadow = '';
                    });
                    
                    dayDiv.appendChild(aptDiv);
                });
                
                calendarBody.appendChild(dayDiv);
            }
        }

        function changeMonth(direction) {
            currentDate.setMonth(currentDate.getMonth() + direction);
            // Add animation to calendar transition
            const calendarBody = document.getElementById('calendarBody');
            calendarBody.style.opacity = '0';
            calendarBody.style.transform = 'translateX(' + (direction > 0 ? '20px' : '-20px') + ')';
            calendarBody.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            
            setTimeout(() => {
                generateCalendar();
                calendarBody.style.opacity = '1';
                calendarBody.style.transform = 'translateX(0)';
            }, 300);
        }

        function goToToday() {
            currentDate = new Date();
            // Add animation to calendar transition
            const calendarBody = document.getElementById('calendarBody');
            calendarBody.style.opacity = '0';
            calendarBody.style.transform = 'scale(0.95)';
            calendarBody.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            
            setTimeout(() => {
                generateCalendar();
                calendarBody.style.opacity = '1';
                calendarBody.style.transform = 'scale(1)';
            }, 300);
        }

        function toggleBookingForm() {
            const form = document.getElementById('bookingForm');
            if (form.style.display === 'none' || form.style.display === '') {
                form.style.display = 'block';
                form.style.opacity = '0';
                form.style.transform = 'translateY(-20px)';
                form.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                setTimeout(() => {
                    form.style.opacity = '1';
                    form.style.transform = 'translateY(0)';
                }, 10);
            } else {
                form.style.opacity = '0';
                form.style.transform = 'translateY(-20px)';
                setTimeout(() => {
                    form.style.display = 'none';
                }, 300);
            }
        }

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
                
                // Update calendar header
                const calendarHeader = document.querySelector('.calendar-header');
                const monthYear = document.getElementById('currentMonth');
                if (calendarHeader) calendarHeader.style.backgroundColor = '#0f3460';
                if (monthYear) monthYear.style.color = '#f8f9fa';
                
                // Update booking form
                const bookingForm = document.getElementById('bookingForm');
                if (bookingForm) bookingForm.style.backgroundColor = '#16213e';
                
                // Update form labels and inputs
                const formLabels = document.querySelectorAll('.form-group label');
                const formInputs = document.querySelectorAll('.form-group input, .form-group select');
                formLabels.forEach(label => label.style.color = '#f8f9fa');
                formInputs.forEach(input => {
                    input.style.backgroundColor = '#0f3460';
                    input.style.color = '#f8f9fa';
                    input.style.borderColor = '#1e3a8a';
                });
                
                // Update buttons
                const buttons = document.querySelectorAll('button, .btn');
                buttons.forEach(btn => {
                    if (btn.classList.contains('btn-outline') || btn.classList.contains('view-btn')) {
                        btn.style.borderColor = '#475569';
                        btn.style.color = '#e2e8f0';
                    }
                });
                
                // Update sidebar
                const sidebar = document.querySelector('.dash-sidebar');
                const dashLinks = document.querySelectorAll('.dash-link');
                if (sidebar) sidebar.style.backgroundColor = '#16213e';
                dashLinks.forEach(link => {
                    link.style.color = '#9ca3af';
                    link.style.background = link.classList.contains('active') ? 'linear-gradient(135deg, #0f3460, #1e3a8a)' : '';
                    link.style.borderLeftColor = link.classList.contains('active') ? '#475569' : '';
                });
                
                // Update decorative paw
                const decorativePaw = document.querySelector('.decorative-paw');
                if (decorativePaw) decorativePaw.style.backgroundColor = '#7e22ce';
                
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
                
                // Reset calendar header
                const calendarHeader = document.querySelector('.calendar-header');
                const monthYear = document.getElementById('currentMonth');
                if (calendarHeader) calendarHeader.style.backgroundColor = '';
                if (monthYear) monthYear.style.color = '';
                
                // Reset booking form
                const bookingForm = document.getElementById('bookingForm');
                if (bookingForm) bookingForm.style.backgroundColor = '';
                
                // Reset form labels and inputs
                const formLabels = document.querySelectorAll('.form-group label');
                const formInputs = document.querySelectorAll('.form-group input, .form-group select');
                formLabels.forEach(label => label.style.color = '');
                formInputs.forEach(input => {
                    input.style.backgroundColor = '';
                    input.style.color = '';
                    input.style.borderColor = '';
                });
                
                // Reset buttons
                const buttons = document.querySelectorAll('button, .btn');
                buttons.forEach(btn => {
                    if (btn.classList.contains('btn-outline') || btn.classList.contains('view-btn')) {
                        btn.style.borderColor = '';
                        btn.style.color = '';
                    }
                });
                
                // Reset sidebar
                const sidebar = document.querySelector('.dash-sidebar');
                const dashLinks = document.querySelectorAll('.dash-link');
                if (sidebar) sidebar.style.backgroundColor = '';
                dashLinks.forEach(link => {
                    link.style.color = '';
                    link.style.background = link.classList.contains('active') ? 'linear-gradient(135deg, #e8f5e8, #d1fae5)' : '';
                    link.style.borderLeftColor = link.classList.contains('active') ? '#2d4a3e' : '';
                });
                
                // Reset decorative paw
                const decorativePaw = document.querySelector('.decorative-paw');
                if (decorativePaw) decorativePaw.style.backgroundColor = '';
                
                localStorage.setItem('theme', 'light');
            }
            
            // Update theme icon and regenerate calendar with new theme
            updateThemeIcon(isDarkMode);
            generateCalendar();
        }

        // Update theme icon based on current mode
        function updateThemeIcon(isDarkMode) {
            const themeBtn = document.querySelector('a[title="Theme"]');
            if (themeBtn) {
                themeBtn.textContent = isDarkMode ? '☀️' : '🌗';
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
                        Search by pet name, date, or species
                    </div>
                `;
                document.body.appendChild(dropdown);
                
                // Add event listener to search button
                dropdown.querySelector('.search-button').addEventListener('click', function() {
                    const searchInput = dropdown.querySelector('input');
                    const searchTerm = searchInput.value.toLowerCase();
                    performAppointmentSearch(searchTerm);
                });
                
                // Add event listener for Enter key
                dropdown.querySelector('input').addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        const searchTerm = this.value.toLowerCase();
                        performAppointmentSearch(searchTerm);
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

        // Perform appointment search
        function performAppointmentSearch(searchTerm) {
            const filteredAppointments = appointments.filter(apt => {
                const petName = apt.PetName.toLowerCase();
                const species = apt.Species.toLowerCase();
                const scheduledAt = new Date(apt.ScheduledAt).toLocaleDateString().toLowerCase();
                return petName.includes(searchTerm) || species.includes(searchTerm) || scheduledAt.includes(searchTerm);
            });
            
            if (filteredAppointments.length > 0) {
                // For simplicity, we'll just show the first matching date in the calendar
                const firstMatchDate = new Date(filteredAppointments[0].ScheduledAt);
                currentDate = firstMatchDate;
                generateCalendar();
                
                // Highlight the matching day
                setTimeout(() => {
                    const calendarDays = document.querySelectorAll('.calendar-day');
                    calendarDays.forEach(day => {
                        const dayNumber = day.querySelector('.day-number');
                        if (dayNumber && parseInt(dayNumber.textContent) === firstMatchDate.getDate() && 
                            day.querySelector('.appointment-item')) {
                            day.style.boxShadow = 'inset 0 0 0 3px #4F46E5';
                            day.style.zIndex = '10';
                        }
                    });
                }, 300);
                
                alert(`Found ${filteredAppointments.length} matching appointment(s). Showing first match in calendar.`);
            } else {
                alert('No matching appointments found.');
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
                            <p style="margin: 0 0 4px 0; font-weight: 500; color: ${textColor};">Appointment Confirmed</p>
                            <p style="margin: 0; font-size: 14px; color: ${document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280'};">Your appointment for Buddy on Nov 15 has been approved</p>
                            <p style="margin: 8px 0 0 0; font-size: 12px; color: ${document.body.classList.contains('dark-mode') ? '#6b7280' : '#9ca3af'};">2 hours ago</p>
                        </div>
                        <div style="padding: 12px; margin-bottom: 8px; background: ${document.body.classList.contains('dark-mode') ? '#0f3460' : '#f9fafb'}; border-radius: 6px;">
                            <p style="margin: 0 0 4px 0; font-weight: 500; color: ${textColor};">Reminder: Upcoming Appointment</p>
                            <p style="margin: 0; font-size: 14px; color: ${document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280'};">You have an appointment with Fluffy tomorrow at 10:30 AM</p>
                            <p style="margin: 8px 0 0 0; font-size: 12px; color: ${document.body.classList.contains('dark-mode') ? '#6b7280' : '#9ca3af'};">Yesterday</p>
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
                
                // Get user info
                const roleText = document.querySelector('.badge')?.textContent || 'User';
                const userName = document.querySelector('.side-profile .name')?.textContent || 'User';
                
                dropdown.innerHTML = `
                    <div style="padding: 12px 16px; border-bottom: 1px solid ${borderColor};">
                        <p style="margin: 0; font-weight: 500; color: ${textColor};">${userName}</p>
                        <p style="margin: 2px 0 0 0; font-size: 12px; color: ${document.body.classList.contains('dark-mode') ? '#9ca3af' : '#6b7280'};">${roleText}</p>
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
                    window.location.href = 'logout.php';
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


