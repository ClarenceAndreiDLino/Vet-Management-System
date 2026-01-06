<?php
// Start session
session_start();

// Only doctors can access
if (!isset($_SESSION['display_name'])) { 
    header('Location: ../Register/index.php'); 
    exit(); 
}
if (($_SESSION['role'] ?? 'User') !== 'Doctor') { 
    header('Location: ../Register/dashboard.php'); 
    exit(); 
}

$displayName = $_SESSION['display_name'];
$role = $_SESSION['role'] ?? 'Doctor';

// DB connect (use config.php for consistency)
require_once '../Register/config.php';
$db = getDatabaseConnection();

// Initialize necessary tables if needed
if ($db && !$db->connect_error) {
    // Appointments table (should already exist)
    $db->query("CREATE TABLE IF NOT EXISTS appointments (
        AppointmentID INT AUTO_INCREMENT PRIMARY KEY,
        ClientName VARCHAR(80) NOT NULL,
        PetName VARCHAR(80) NOT NULL,
        Species VARCHAR(40) NOT NULL,
        ScheduledAt DATETIME NOT NULL,
        Status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Patients table if it doesn't exist
    $db->query("CREATE TABLE IF NOT EXISTS patients (
        PatientID INT AUTO_INCREMENT PRIMARY KEY,
        PetName VARCHAR(80) NOT NULL,
        Species VARCHAR(40) NOT NULL,
        Breed VARCHAR(40),
        Age INT,
        OwnerName VARCHAR(80) NOT NULL,
        OwnerContact VARCHAR(20),
        LastVisit DATE,
        Notes TEXT,
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    

}

// Get today's appointments
$todaysAppointments = [];
$upcomingAppointments = [];
$pendingCount = 0;
$totalPatients = 0;

if ($db && !$db->connect_error) {
    // Today's appointments
    $today = date('Y-m-d');
    $q = $db->query("SELECT * FROM appointments WHERE DATE(ScheduledAt) = '$today' ORDER BY ScheduledAt ASC");
    if ($q) { 
        while ($r = $q->fetch_assoc()) { 
            $todaysAppointments[] = $r; 
            if ($r['Status'] === 'Pending') $pendingCount++; 
        } 
    }
    
    // Upcoming appointments (next 7 days)
    $nextWeek = date('Y-m-d', strtotime('+7 days'));
    $q = $db->query("SELECT * FROM appointments WHERE DATE(ScheduledAt) > '$today' AND DATE(ScheduledAt) <= '$nextWeek' ORDER BY ScheduledAt ASC LIMIT 5");
    if ($q) { 
        while ($r = $q->fetch_assoc()) { 
            $upcomingAppointments[] = $r; 
        } 
    }
    
    // Total patients = number of APPROVED unique pets from appointments
    $q = $db->query("SELECT COUNT(DISTINCT CONCAT(PetName,'|',Species)) AS c FROM appointments WHERE Status='Approved'");
    if ($q && ($row = $q->fetch_assoc())) { 
        $totalPatients = (int)$row['c']; 
    }
    

}

// Close DB connection if it exists
if ($db && !$db->connect_error) {
    $db->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - Furever Care</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        /* Modern Doctor Dashboard Styles - Professional Design */
        :root {
            --primary-color: #2e5f3e; /* Green primary */
            --primary-dark: #1f4d32; /* Darker green */
            --primary-light: #e6f3ec; /* Light green background */
            --secondary-color: #10B981; /* Accent success green */
            --secondary-light: #D1FAE5; /* Light green */
            --secondary-dark: #059669; /* Dark green */
            --danger-color: #EF4444; /* Red for errors/delete */
            --warning-color: #F59E0B; /* Amber for warnings */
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
            --transition-fast: 0.15s ease-in-out;
            --transition-normal: 0.25s ease-in-out;
            --transition-slow: 0.35s ease-in-out;
        }
        
        /* Reset some default styles */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body.doctor-dashboard {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            color: var(--text-primary);
            background-color: var(--bg-secondary);
            min-height: 100vh;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        
        /* Stats overview */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
        }
        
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
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        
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
            border-radius: 3px;
        }
        
        .stat-card:hover::after {
            width: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary-color);
            background: var(--bg-light);
        }
        
        /* Stat card accent bar */
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--primary-color), var(--secondary-color));
            opacity: 0;
            transition: opacity var(--transition-normal);
        }
        
        .stat-card:hover::before {
            opacity: 1;
        }
        
        .stat-icon {
            font-size: 32px;
            margin-bottom: 16px;
            padding: 16px;
            border-radius: 50%;
            background: var(--primary-light);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-md);
            transition: all var(--transition-normal);
            border: 2px solid transparent;
        }
        
        .stat-card:hover .stat-icon {
            transform: scale(1.1) translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary-color);
        }
        
        .stat-icon.appointment {
            background: var(--primary-light);
            color: var(--primary-color);
        }
        
        .stat-icon.patient {
            background: var(--secondary-light);
            color: var(--secondary-color);
        }
        

        
        .stat-title {
            font-size: 14px;
            color: var(--text-muted);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 12px;
        }
        
        .stat-value {
            font-size: 36px;
            font-weight: 800;
            color: var(--text-primary);
            margin-bottom: 8px;
            line-height: 1.1;
            letter-spacing: -0.5px;
            transition: color var(--transition-normal);
            text-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }
        
        .stat-card:hover .stat-value {
            color: var(--primary-color);
        }
        
        .stat-change {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            display: inline-flex;
            align-items: center;
            margin-top: 16px;
            padding: 6px 16px;
            border-radius: var(--border-radius-full);
            transition: all var(--transition-normal);
            border: 1px solid transparent;
        }
        
        .stat-change.positive {
            background: rgba(22, 101, 52, 0.1);
            color: var(--success-color);
        }
        
        .stat-change.negative {
            background: rgba(153, 27, 27, 0.1);
            color: var(--danger-color);
        }
        
        .stat-card:hover .stat-change {
            transform: translateX(4px);
            border-color: var(--primary-color);
        }
        
        .stat-change.positive:hover {
            background: rgba(22, 101, 52, 0.15);
        }
        
        .stat-change.negative:hover {
            background: rgba(153, 27, 27, 0.15);
        }
        
        /* Sections layout */
        .dashboard-sections {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
            margin-top: 32px;
        }
        
        @media (max-width: 1200px) {
            .dashboard-sections {
                grid-template-columns: 1fr;
            }
        }
        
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
        
        /* Hover state for all interactive elements */
        button, a, .btn, .section-link, .stat-card, .appointment-item, .patient-item {
            cursor: pointer;
            transition: all var(--transition-normal);
        }
        
        /* Accessibility enhancements */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
        
        /* Section styling */
        .section {
            background: var(--bg-primary);
            border-radius: var(--border-radius-xl);
            padding: 32px;
            border: 1px solid var(--border-color);
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-normal);
            position: relative;
            overflow: hidden;
            margin-bottom: 32px;
            animation: fadeIn 0.6s ease-out;
        }
        
        .section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--secondary-color));
            opacity: 0;
            transition: opacity var(--transition-normal);
        }
        
        .section:hover { box-shadow: none; border-color: var(--border-color); transform: none; }
        
        .section:hover::before { opacity: 0; }
        
        /* Subtle background animation on hover */
        .section::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--primary-gradient, linear-gradient(90deg, var(--primary-color), var(--secondary-color)));
            transition: width var(--transition-normal);
            border-radius: 3px;
        }
        
        .section:hover::after { width: 0; }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .section-title::before {
            content: '';
            display: inline-block;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--primary-color);
        }
        
        .section-link {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: var(--border-radius-full);
            transition: all var(--transition-normal);
            background: transparent;
            border: 1px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        .section-link:hover {
            background: var(--primary-light);
            text-decoration: none;
            border-color: var(--primary-color);
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }
        
        /* Appointments list */
        .appointment-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        
        .appointment-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 24px;
            border-radius: var(--border-radius-lg);
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
            margin-bottom: 24px;
            animation: fadeIn 0.5s ease-out;
        }
        
        .appointment-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary-color);
            opacity: 0;
            transition: opacity var(--transition-normal);
        }
        
        .appointment-item:hover { background: var(--bg-primary); transform: none; box-shadow: none; border-color: var(--border-color); }
        
        .appointment-item:hover::before { opacity: 0; }
        
        /* Subtle background animation on hover */
        .appointment-item::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--primary-gradient, linear-gradient(90deg, var(--primary-color), var(--secondary-color)));
            transition: width var(--transition-normal);
            border-radius: 3px;
        }
        
        .appointment-item:hover::after { width: 0; }
        
        .appointment-time {
            font-weight: 700;
            color: var(--primary-color);
            min-width: 90px;
            font-size: 14px;
            background: var(--primary-light);
            padding: 10px 16px;
            border-radius: var(--border-radius-md);
            text-align: center;
            margin-right: 12px;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition-normal);
        }
        
        .appointment-item:hover .appointment-time { transform: none; }
        
        .appointment-details {
            flex: 1;
            padding: 12px 16px;
            background: var(--bg-light);
            border-radius: var(--border-radius-md);
            transition: all var(--transition-normal);
        }
        
        .appointment-pet {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 16px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color var(--transition-normal);
        }
        
        .appointment-item:hover .appointment-pet { color: inherit; }
        
        .appointment-owner {
            font-size: 13px;
            color: var(--text-secondary);
            margin-bottom: 4px;
        }
        
        .appointment-species {
            font-size: 12px;
            color: var(--text-muted);
        }
        
        .appointment-status {
            padding: 6px 12px;
            border-radius: var(--border-radius-full);
            font-size: 12px;
            font-weight: 600;
            min-width: 80px;
            text-align: center;
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-sm);
        }
        
        .appointment-status.pending {
            background: var(--warning-light);
            color: var(--warning-color);
        }
        
        .appointment-status.approved {
            background: var(--primary-light);
            color: var(--primary-color);
        }
        
        .appointment-status.rejected {
            background: var(--danger-light);
            color: var(--danger-color);
        }
        
        .appointment-item:hover .appointment-status { transform: none; box-shadow: none; }
        

        
        /* Recent patients section */
        .recent-patients-section {
            margin-top: 36px;
            background: var(--bg-white);
            border-radius: var(--border-radius-lg);
            padding: 32px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        
        .recent-patients-section:hover {
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
        }
        
        .recent-patients-section .section-header {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            position: relative;
            padding-bottom: 12px;
        }
        
        .recent-patients-section .section-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background: linear-gradient(to right, var(--secondary-color), transparent);
            opacity: 0.7;
        }
        
        .recent-patients-section .section-title {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .recent-patients-section .section-title::before {
            content: '👥';
            font-size: 24px;
        }
        
        .recent-patients-section .section-link {
            color: var(--secondary-color);
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 6px 12px;
            border-radius: var(--border-radius-md);
            background: var(--bg-light);
            border: 1px solid transparent;
        }
        
        .recent-patients-section .section-link:hover {
            color: var(--secondary-dark);
            background: var(--secondary-light);
            border-color: var(--secondary-color);
            transform: translateX(2px);
        }
        
        .arrow-icon {
            transition: transform 0.3s ease;
        }
        
        .recent-patients-section .section-link:hover .arrow-icon {
            transform: translateX(2px);
        }
        
        .patients-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .patient-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 24px;
            border-radius: var(--border-radius-lg);
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            transition: all var(--transition-normal);
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.5s ease-out;
        }
        
        /* Animation delays for patient items */
        .patient-item:nth-child(1) { animation-delay: 0.1s; }
        .patient-item:nth-child(2) { animation-delay: 0.2s; }
        .patient-item:nth-child(3) { animation-delay: 0.3s; }
        
        .patient-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--secondary-color);
            opacity: 0;
            transition: opacity var(--transition-normal);
        }
        
        .patient-item:hover {
            background: var(--bg-light);
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            border-color: var(--secondary-color);
        }
        
        .patient-item:hover::before {
            opacity: 1;
        }
        
        /* Subtle background animation on hover */
        .patient-item::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--secondary-color), var(--accent-color));
            transition: width var(--transition-normal);
            border-radius: 3px;
        }
        
        .patient-item:hover::after {
            width: 100%;
        }
        
        .patient-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: var(--secondary-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
            transition: all var(--transition-normal);
            border: 2px solid var(--border-color);
            box-shadow: var(--shadow-sm);
        }
        
        .patient-item:hover .patient-icon {
            transform: scale(1.1);
            background: var(--secondary-color);
            border-color: var(--secondary-dark);
            box-shadow: var(--shadow-md);
        }
        
        .patient-info {
            flex: 1;
            min-width: 0;
            padding: 12px 16px;
            background: var(--bg-light);
            border-radius: var(--border-radius-md);
            transition: all var(--transition-normal);
        }
        
        .patient-name {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 18px;
            margin-bottom: 8px;
            transition: color var(--transition-normal);
        }
        
        .patient-item:hover .patient-name {
            color: var(--secondary-color);
        }
        
        .patient-details {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            color: var(--text-secondary);
        }
        
        .patient-details .detail-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 8px;
            background: var(--bg-light);
            border-radius: var(--border-radius-full);
            transition: all var(--transition-normal);
            border: 1px solid var(--border-color);
        }
        
        .patient-item:hover .patient-details .detail-item {
            background: var(--secondary-light);
            color: var(--secondary-color);
            border-color: var(--secondary-light);
            transform: translateY(-1px);
        }
        
        .detail-item.species::before {
            content: '🐾';
            font-size: 14px;
        }
        
        .detail-item.age::before {
            content: '📅';
            font-size: 14px;
        }
        
        .detail-item.last-visit::before {
            content: '⏱️';
            font-size: 14px;
        }
        
        .detail-item.appointments::before {
            content: '🔄';
            font-size: 14px;
        }
        
        /* Enhanced View button styles */
        .patient-item .btn {
            background: var(--secondary-color);
            color: white;
            border: 2px solid transparent;
            padding: 8px 16px;
            border-radius: var(--border-radius-md);
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition-normal);
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            box-shadow: var(--shadow-sm);
        }
        
        .patient-item .btn:hover {
            background: var(--secondary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
            border-color: var(--secondary-light);
        }
        
        .patient-item .btn:active {
            transform: translateY(0);
            box-shadow: var(--shadow-sm);
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .recent-patients-section {
                padding: 16px;
            }
            
            .patient-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
                padding: 16px;
            }
            
            .patient-info {
                width: 100%;
            }
            
            .patient-item .btn {
                align-self: flex-end;
                width: 100%;
                justify-content: center;
            }
            
            .patient-details {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            
            .patient-details span {
                padding-left: 20px;
                position: relative;
            }
            
            .patient-details span::before {
                position: absolute;
                left: 0;
                top: 50%;
                transform: translateY(-50%);
            }
        }
        

        

        

        

        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border: none;
            color: white;
            padding: 12px 24px;
            border-radius: var(--border-radius-md);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-normal);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: all 0.5s ease;
        }

        .btn-primary:hover::before {
            left: 100%;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(78, 115, 223, 0.6);
        }

        .btn-primary:active {
            transform: translateY(0);
            box-shadow: 0 4px 10px rgba(78, 115, 223, 0.4);
        }
        
        /* Enhanced buttons - consolidated and optimized */
        .btn {
            padding: 14px 24px;
            border-radius: var(--border-radius-md);
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            font-size: 14px;
            outline: none;
            position: relative;
            overflow: hidden;
            min-width: 120px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s;
            z-index: 0;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        
        .btn-auto { min-width: auto; }
        .btn-pill { border-radius: 50px; }
        .btn-sm { padding: 8px 16px; font-size: 13px; min-width: 70px; }
        
        /* Primary button */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.3);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }
        
        .btn-primary:active {
            transform: translateY(-1px);
        }
        
        /* Outline button */
        .btn-outline {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }
        
        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(45, 122, 80, 0.2);
        }
        
        .btn-outline:active { transform: translateY(0); }
        
        /* Back button styles removed - using global styles from styles.css */
        
        /* Back button styles removed - using global styles from styles.css */
        
        /* Patient item button */
        .patient-item .btn-outline.btn-sm {
            background: transparent;
            color: var(--secondary-color);
            border-color: var(--secondary-color);
            transition: all 0.3s ease;
        }
        
        .patient-item .btn-outline.btn-sm:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(117, 137, 94, 0.2);
        }
        
        /* Toolbar styling */
        .toolbar {
            display: flex;
            align-items: center;
            padding: 16px 24px;
            background: var(--bg-light);
            border-radius: var(--border-radius-lg);
            margin-bottom: 8px;
            box-shadow: var(--shadow-sm);
        }
        
        /* Welcome header styling */
        .welcome-header {
            margin-top: 0;
            padding-top: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        /* Back button styles removed - using global styles from styles.css */
        
        /* Icon button styling */
        .icon-btn {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: var(--bg-light);
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }
        
        .icon-btn:hover {
            background: white;
            border-color: var(--border-color);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transform: translateY(-1px);
        }
        
        /* Tooltip styles for enhanced UX */
        .tooltip {
            position: relative;
            display: inline-block;
        }
        
        .tooltip .tooltiptext {
            visibility: hidden;
            width: 120px;
            background-color: rgba(0, 0, 0, 0.8);
            color: white;
            text-align: center;
            border-radius: 8px;
            padding: 8px;
            position: absolute;
            z-index: 1;
            bottom: 125%;
            left: 50%;
            margin-left: -60px;
            opacity: 0;
            transition: opacity 0.3s;
            font-size: 12px;
        }
        
        .tooltip:hover .tooltiptext {
            visibility: visible;
            opacity: 1;
        }
        
        /* Responsive adjustments */
        @media (max-width: 1400px) {
            .dashboard-sections {
                grid-template-columns: 1.5fr 1fr;
                gap: 24px;
            }
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .dashboard-sections {
                grid-template-columns: 1fr;
                gap: 24px;
            }
        }
        
        @media (max-width: 1024px) {
            .welcome-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }
            
            .section {
                padding: 24px;
            }
        }
        
        @media (max-width: 768px) {
            .layout {
                grid-template-columns: 1fr;
                padding: 8px;
                gap: 12px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-icon {
                width: 56px;
                height: 56px;
                font-size: 28px;
            }
            
            .stat-value {
                font-size: 32px;
            }
            
            .section {
                padding: 20px 16px;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            
            .appointment-item,
            .patient-item {
                padding: 16px;
                gap: 16px;
                flex-wrap: wrap;
            }
            
            .appointment-time,
            .appointment-status {
                min-width: auto;
            }
            
            .welcome-header h1 {
                font-size: 24px;
            }
            
            .patient-icon {
                width: 56px;
                height: 56px;
                font-size: 32px;
            }
        }
        
        @media (max-width: 480px) {
            .stat-card {
                padding: 16px;
            }
            
            .stat-value {
                font-size: 28px;
            }
            
            .welcome-header h1 {
                font-size: 20px;
            }
            
            .section {
                padding: 16px 12px;
            }
        }
        
        /* Animations */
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
        
        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.03);
            }
            100% {
                transform: scale(1);
            }
        }
        
        @keyframes slideInFromLeft {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes float {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-5px);
            }
        }
        
        .welcome-header {
            animation: slideInFromLeft 0.7s ease-out;
        }
        
        .stat-card {
            animation: fadeIn 0.6s ease-out;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .stat-card:hover {
            transform: translateY(-5px) scale(1.01);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
        }
        
        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        
        /* Enhanced stat card hover effect with underline animation */
        .stat-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: var(--primary-gradient, linear-gradient(90deg, var(--primary-color), var(--secondary-color)));
            transition: width 0.4s ease;
            border-radius: 3px;
        }
        
        .stat-card:hover::after {
            width: 100%;
        }
        .section {
            animation: fadeIn 0.8s ease-out;
            background: var(--bg-primary);
            border-radius: var(--border-radius-lg);
            padding: 28px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-color);
            transition: all var(--transition-normal);
        }
        
        .section:hover { box-shadow: none; }
        
        .appointment-item, .patient-item {
            animation: fadeIn 0.5s ease-out;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 16px;
            border: 1px solid var(--color-border);
            overflow: hidden;
        }
        
        .appointment-item:hover, .patient-item:hover { transform: none; box-shadow: none; border-color: var(--color-border); }
        
        /* Animation delays for appointment items */
        .appointment-item:nth-child(1) { animation-delay: 0.1s; }
        .appointment-item:nth-child(2) { animation-delay: 0.2s; }
        .appointment-item:nth-child(3) { animation-delay: 0.3s; }
        .appointment-item:nth-child(4) { animation-delay: 0.4s; }
        .appointment-item:nth-child(5) { animation-delay: 0.5s; }
        
        /* Animation delays for patient items */
        .patient-item:nth-child(1) { animation-delay: 0.1s; }
        .patient-item:nth-child(2) { animation-delay: 0.2s; }
        .patient-item:nth-child(3) { animation-delay: 0.3s; }
        .patient-item:nth-child(4) { animation-delay: 0.4s; }
        .patient-item:nth-child(5) { animation-delay: 0.5s; }
        
        /* Pulse animation for important elements */
        .stat-value {
            animation: pulse 3s ease-in-out infinite;
        }
        
        /* No Data Message */
        .no-data-message {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-muted);
            background-color: var(--bg-secondary);
            border-radius: var(--border-radius-md);
            margin-top: 16px;
            border: 1px dashed var(--border-color);
        }
        
        .no-data-message p {
            margin: 0;
            font-size: 16px;
        }
        
        /* Small button styling */
        .btn-sm {
            padding: 6px 16px !important;
            font-size: 0.875rem;
        }
        
        /* Table wrapper styling */
        .table-wrap {
            background: white;
            border-radius: 20px;
            border: 1px solid var(--color-border);
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
        }
        
        /* Table header styling */
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .table-header h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
        }
        
        /* Table styling */
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th,
        .table td {
            padding: 16px 12px;
            text-align: left;
            border-bottom: 1px solid var(--color-border);
        }
        
        .table th {
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .table tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Status badge styling */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-badge.active {
            background-color: #DCFCE7;
            color: #166534;
        }
        
        .status-badge.pending {
            background-color: #FEF3C7;
            color: #92400E;
        }
        
        /* Action buttons styling */
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-view,
        .btn-edit,
        .btn-delete {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        
        .btn-view {
            background-color: #EBF5FF;
            color: #1E40AF;
        }
        
        .btn-edit {
            background-color: #FEF3C7;
            color: #92400E;
        }
        
        .btn-delete {
            background-color: #FEE2E2;
            color: #991B1B;
        }
        
        .btn-view:hover,
        .btn-edit:hover,
        .btn-delete:hover {
            opacity: 0.8;
            transform: translateY(-1px);
        }
        
        /* Appointment status badge colors */
        .appointment-status.pending {
            background-color: #FEF3C7;
            color: #92400E;
        }
        
        .appointment-status.confirmed {
            background-color: #DCFCE7;
            color: #166534;
        }
        
        .appointment-status.completed {
            background-color: #DBEAFE;
            color: #1E40AF;
        }
        
        .appointment-status.cancelled {
            background-color: #FEE2E2;
            color: #991B1B;
        }
        
        .appointment-status.cancelled {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        
        /* Dashboard sections layout */
        .dashboard-sections {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 28px;
        }
        
        @media (max-width: 1024px) {
            .dashboard-sections {
                grid-template-columns: 1fr;
            }
        }
        
        /* Welcome header styling */
        .welcome-header {
            padding: 28px;
            border-radius: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: #fff;
            box-shadow: var(--shadow-lg);
        }
        
        .welcome-header h1 {
            font-size: 28px;
            color: var(--text-primary);
            margin: 0 0 8px 0;
            font-weight: 700;
        }
        
        .welcome-subtitle {
            font-size: 16px;
            color: var(--text-secondary);
            font-weight: 500;
            margin: 0;
        }
        
        /* Container styling (legacy, disabled to match unified shell) */
        .dash-shell-legacy {
            max-width: 1600px;
            width: 95vw;
            margin: 0 auto;
            padding: 28px 20px;
            background: var(--color-background);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            gap: 28px;
        }
        
        /* Logo styling */
        .logo-image {
            height: 32px;
            width: auto;
        }
        
        /* Topbar improvements */
        /* remove legacy duplicate; unified styles provided later in file */
        .dash-topbar .badge { margin-left:auto; }
        .dash-topbar .btn { margin-left:8px; }
        
        .top-controls {
            display: flex;
            align-items: center;
            gap: 24px;
        }
        
        .top-icons {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        /* duplicate legacy baseline removed */
        .dash-topbar .badge { margin-left:auto; }
        .dash-topbar .btn { margin-left:8px; }
        .btn { text-decoration:none; display:inline-flex; align-items:center; justify-content:center; height:44px; padding:0 20px; font-weight:600; border-radius:12px; transition:all .25s ease-in-out; border:none; cursor:pointer; font-size:14px; }
        .btn-auto { width:auto; }
        .btn-pill { border-radius:25px; }
        .btn-outline { background:transparent; color:#111827; border:2px solid #E5E7EB; }
        .btn-outline:hover { background:#F9FAFB; border-color:#4B5563; }
        
        /* Appointment date time display */
        .appointment-date-time {
            font-size: 0.875rem;
            color: var(--color-secondary);
            margin-top: 4px;
        }
        
        /* Enhanced appointment list styling */
        .appointment-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .appointment-item {
            position: relative;
            overflow: hidden;
        }
        
        .appointment-item:hover { transform: none; box-shadow: none; }
        
        .appointment-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            width: 4px;
            background: linear-gradient(180deg, var(--color-primary), var(--color-secondary));
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }
        
        .appointment-item:hover::before { transform: none; }
        
        /* Sidebar improvements (kept same tokens as appointments) */
        .dash-sidebar {
            width: 260px;
            background: #ffffff;
            border-radius: 14px;
            padding: 12px;
            box-shadow: 0 6px 24px rgba(0, 0, 0, 0.06);
            border: 1px solid #e2ece5;
            height: fit-content;
            position: sticky;
            top: 28px;
        }
        
        /* Grid layout */
        /* use shared 2-col layout; no extra alignment so it matches other pages */
        .dash-grid { display:grid; grid-template-columns:240px 1fr; gap:16px; margin-top:16px; }
        
        @media (max-width: 1200px) {
            .dash-grid { gap:16px; }
            
            .dash-sidebar {
                width: 220px;
            }
        }
        
        @media (max-width: 768px) {
            .dash-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .stat-card {
                padding: 20px;
            }
            .section-link {
                padding: 15px 20px;
            }
            .appointment-item,
            .patient-item {
                flex-direction: column;
                align-items: flex-start;
                padding: 20px;
            }
            .patient-info {
                margin-top: 15px;
                width: 100%;
            }
            .top-controls {
                flex-direction: column;
                gap: 15px;
            }
            .appointment-actions {
                margin-top: 15px;
                width: 100%;
                justify-content: flex-start;
            }
        }

        /* Dashboard container styling - match patients.php wrapper (dark shell handled globally) */
        .container.dash-shell {
            max-width: 1600px;
            width: 95vw;
            margin: 24px auto;
            padding: 8px;
            background: #0f213a; /* dark blue shell */
            border-radius: 14px;
        }

        @media (max-width: 480px) {
            .container.dash-shell {
                padding: 15px;
                margin: 10px;
            }
            .welcome-header h1 {
                font-size: 24px;
            }
            .stat-card h3 {
                font-size: 28px;
            }
            .btn-primary {
                width: 100%;
                padding: 14px;
            }
            .topbar-title {
                display: none;
            }
        }
        
        .patient-item:hover::before {
            opacity: 1;
        }
        
        .patient-icon {
            font-size: 40px;
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: var(--secondary-light);
            transition: transform 0.3s ease;
            flex-shrink: 0;
        }
        
        .patient-item:hover .patient-icon {
            transform: rotate(15deg) scale(1.1);
        }
        
        .patient-info {
            flex: 1;
            min-width: 0;
        }
        
        .patient-name {
            font-weight: 700;
            color: var(--text-primary);
            font-size: 16px;
            margin-bottom: 4px;
            line-height: 1.2;
        }
        
        .patient-details {
            font-size: 13px;
            color: var(--text-secondary);
            line-height: 1.4;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        
        .patient-details span {
            display: inline-block;
        }
        
        /* Improved button alignment in patient items */
        .patient-item .btn {
            flex-shrink: 0;
            margin-left: auto;
        }
        
        /* Enhanced View button styling */
        .patient-item .btn-outline.btn-sm {
            background: transparent;
            color: var(--secondary-color);
            border-color: var(--secondary-color);
            transition: all 0.3s ease;
        }
        
        .patient-item .btn-outline.btn-sm:hover {
            background: var(--secondary-color);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(117, 137, 94, 0.2);
        }
        
        /* Enhanced buttons */
        .btn {
            padding: 14px 24px;
            border-radius: var(--border-radius-md);
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: none;
            cursor: pointer;
            font-size: 14px;
            outline: none;
            position: relative;
            overflow: hidden;
            min-width: 120px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        
        /* Auto width button class */
        .btn-auto {
            min-width: auto;
        }
        
        /* Pill-shaped button */
        .btn-pill {
            border-radius: 50px;
        }
        
        /* Small button size */
        .btn-sm {
            padding: 8px 16px;
            font-size: 13px;
            min-width: 70px;
        }
        
        /* Back button fixed position - upper left corner */
        /* Back button styles removed - using global styles from styles.css */
        
        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s;
        }
        
        .btn:hover::before {
            left: 100%;
        }
        

        
        .btn-outline {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }
        
        .btn-outline:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(45, 122, 80, 0.2);
        }
        
        .btn-outline:active {
            transform: translateY(0);
        }
        
</style>
<style>
    /* Uniform dashboard overrides - inherit from styles.css; keep only minimal helpers */
    .dash-topbar { background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:10px 16px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 6px 24px rgba(0,0,0,0.06); }
    .dash-link { display:flex; align-items:center; gap:10px; padding:10px 12px; color:#1f3626; text-decoration:none; border-radius:10px; transition:all .2s ease; }
    .dash-link:hover { background: linear-gradient(90deg, rgba(16,185,129,0.14), rgba(16,185,129,0)); transform: translateX(4px); box-shadow: 0 6px 16px rgba(0,0,0,0.06); }
    .dash-link.active { background: linear-gradient(90deg, rgba(16,185,129,0.22), rgba(16,185,129,0.05)); border-left:4px solid #10B981; }
    .dash-content { background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:18px; }
    .toolbar { display:flex; gap:8px; justify-content:flex-end; align-items:center; }
    .badge { display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:600; }
    .badge.user { background:#e6f3ec; color:#2e5f3e; }
    .badge.doctor { background:#D1FAE5; color:#10B981; }
    /* Force cards and grids to match appointments/patients */
    .section { background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:18px; box-shadow:none; }
    .dashboard-sections { display:grid; grid-template-columns: 1fr 1fr; gap:16px; }
    @media (max-width: 1200px){ .dashboard-sections { grid-template-columns:1fr; } }
</style>
</head>
<body>
    
    <div class="container dash-shell" style="max-width: 1600px; width: 95vw;">
        <!-- Top Navigation -->
        <div class="dash-topbar">
            <a href="../Register/landing.html" class="dash-brand">
                <img src="../images/furever-logo-new.svg" alt="Furever Care logo" class="logo-image" />
            </a>
            <span class="badge <?php echo strtolower($role); ?>"><?php echo htmlspecialchars($role); ?></span>
            <a class="btn btn-auto btn-outline btn-pill" href="../Register/logout.php">Logout</a>
        </div>

        <!-- Sidebar Navigation -->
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

            <!-- Main Content -->
            <main class="dash-content">
                <!-- Toolbar -->
                
                
                <!-- Welcome Header -->
                <div class="welcome-header">
                    <div>
                        <h1 style="color:#ffffff;">Welcome, Dr. <?php echo htmlspecialchars(explode(' ', $displayName)[0]); ?>!</h1>
                        <p class="welcome-subtitle" style="color:#f0fff4;">Manage your practice with ease</p>
                    </div>
                </div>

                <!-- Top Summary (simple headers) -->
                <div class="dashboard-sections">
                    <div class="section">
                        <div class="section-header">
                            <h2 class="section-title">Today's Appointments</h2>
                        </div>
                        <p style="font-weight:800; font-size:24px; color:#1f3626; margin:0;">
                            <?php echo count($todaysAppointments); ?>
                        </p>
                    </div>
                    <div class="section">
                        <div class="section-header">
                            <h2 class="section-title">Total Patients (Approved)</h2>
                        </div>
                        <p style="font-weight:800; font-size:24px; color:#1f3626; margin:0;">
                            <?php echo $totalPatients; ?>
                        </p>
                    </div>
                </div>

                <!-- Dashboard Sections -->
                <div class="dashboard-sections">
                    <!-- Today's Appointments -->
                    <div class="section">
                        <div class="section-header">
                            <h2 class="section-title">Today's Appointments</h2>
                            <a href="doctor_appointments.php" class="section-link">View All</a>
                        </div>
                          
                        <div class="appointment-list">
                            <?php if (!empty($todaysAppointments)): ?>
                                <?php foreach ($todaysAppointments as $appointment): ?>
                                    <div class="appointment-item">
                                        <div class="appointment-time">
                                            <?php echo date('g:i A', strtotime($appointment['ScheduledAt'])); ?>
                                        </div>
                                        <div class="appointment-details">
                                            <div class="appointment-pet">
                                                <?php echo htmlspecialchars($appointment['PetName']); ?>
                                            </div>
                                            <div class="appointment-owner">
                                                Owner: <?php echo htmlspecialchars($appointment['ClientName']); ?>
                                            </div>
                                            <div class="appointment-date-time">
                                                <?php echo date('g:i A', strtotime($appointment['ScheduledAt'])); ?>
                                            </div>
                                            <div class="appointment-species">
                                                <?php echo htmlspecialchars($appointment['Species']); ?>
                                            </div>
                                        </div>
                                        <div class="appointment-status <?php echo strtolower($appointment['Status']); ?>">
                                            <?php echo htmlspecialchars($appointment['Status']); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="no-data-message">
                                    No appointments scheduled for today.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Column - Upcoming Appointments -->
                    <div class="section">
                        <div class="section-header">
                            <h2 class="section-title">Upcoming Appointments</h2>
                            <a href="doctor_appointments.php" class="section-link">Next 7 Days</a>
                        </div>
                        
                        <div class="appointment-list">
                            <?php if (!empty($upcomingAppointments)): ?>
                                <?php foreach ($upcomingAppointments as $appointment): ?>
                                    <div class="appointment-item">
                                        <div class="appointment-time">
                                            <?php echo date('M d', strtotime($appointment['ScheduledAt'])); ?>
                                        </div>
                                        <div class="appointment-details">
                                            <div class="appointment-pet">
                                                <?php echo htmlspecialchars($appointment['PetName']); ?>
                                            </div>
                                            <div class="appointment-owner">
                                                Owner: <?php echo htmlspecialchars($appointment['ClientName']); ?>
                                            </div>
                                        </div>
                                        <div class="appointment-status <?php echo strtolower($appointment['Status']); ?>">
                                            <?php echo htmlspecialchars($appointment['Status']); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="no-data-message">
                                    No upcoming appointments.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Recent Patients Section removed per request -->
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
            
            // Theme toggle functionality
            const themeBtn = document.querySelector('a[title="Theme"]');
            if (themeBtn) {
                themeBtn.addEventListener('click', toggleTheme);
            }
            
            // Search functionality
            const searchBtn = document.querySelector('a[title="Search"]');
            if (searchBtn) {
                searchBtn.addEventListener('click', function() {
                    // Create and show search dropdown if not exists
                    let searchDropdown = document.querySelector('.search-dropdown');
                    if (!searchDropdown) {
                        searchDropdown = document.createElement('div');
                        searchDropdown.className = 'search-dropdown';
                        searchDropdown.style.position = 'absolute';
                        searchDropdown.style.top = '50px';
                        searchDropdown.style.right = '100px';
                        searchDropdown.style.width = '300px';
                        searchDropdown.style.background = 'white';
                        searchDropdown.style.border = '1px solid #ddd';
                        searchDropdown.style.borderRadius = '8px';
                        searchDropdown.style.padding = '16px';
                        searchDropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                        searchDropdown.style.zIndex = '1000';
                        searchDropdown.style.display = 'none';
                        
                        searchDropdown.innerHTML = `
                            <div style="display: flex; flex-direction: column; gap: 12px;">
                                <h3 style="margin: 0; font-size: 16px;">Search</h3>
                                <input type="text" placeholder="Search patients, appointments..." style="padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; width: 100%;">
                                <div style="display: flex; gap: 8px;">
                                    <button class="btn btn-primary" style="flex: 1;">Search</button>
                                    <button class="btn btn-outline" style="flex: 1;">Cancel</button>
                                </div>
                            </div>
                        `;
                        document.body.appendChild(searchDropdown);
                    }
                    
                    // Toggle visibility
                    searchDropdown.style.display = searchDropdown.style.display === 'none' ? 'block' : 'none';
                });
            }
            
            // Notifications functionality
            const notificationsBtn = document.querySelector('a[title="Notifications"]');
            if (notificationsBtn) {
                notificationsBtn.addEventListener('click', function() {
                    // Create and show notifications dropdown if not exists
                    let notificationsDropdown = document.querySelector('.notifications-dropdown');
                    if (!notificationsDropdown) {
                        notificationsDropdown = document.createElement('div');
                        notificationsDropdown.className = 'notifications-dropdown';
                        notificationsDropdown.style.position = 'absolute';
                        notificationsDropdown.style.top = '50px';
                        notificationsDropdown.style.right = '50px';
                        notificationsDropdown.style.width = '350px';
                        notificationsDropdown.style.maxHeight = '400px';
                        notificationsDropdown.style.overflowY = 'auto';
                        notificationsDropdown.style.background = 'white';
                        notificationsDropdown.style.border = '1px solid #ddd';
                        notificationsDropdown.style.borderRadius = '8px';
                        notificationsDropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                        notificationsDropdown.style.zIndex = '1000';
                        notificationsDropdown.style.display = 'none';
                        
                        notificationsDropdown.innerHTML = `
                            <div style="padding: 12px 16px; border-bottom: 1px solid #ddd; display: flex; justify-content: space-between; align-items: center;">
                                <h3 style="margin: 0; font-size: 16px;">Notifications</h3>
                                <button class="clear-all" style="background: none; border: none; color: #4F46E5; cursor: pointer; font-size: 14px;">Clear All</button>
                            </div>
                            <div style="padding: 8px;">
                                <div style="padding: 12px; margin-bottom: 8px; background: #f9fafb; border-radius: 6px; border-left: 3px solid #4F46E5;">
                                    <p style="margin: 0 0 4px 0; font-weight: 500;">New appointment request</p>
                                    <p style="margin: 0; font-size: 14px; color: #6b7280;">Buddy (Golden Retriever) - Today at 3:00 PM</p>
                                    <p style="margin: 8px 0 0 0; font-size: 12px; color: #9ca3af;">1 hour ago</p>
                                </div>
                                <div style="padding: 12px; margin-bottom: 8px; background: #f9fafb; border-radius: 6px;">
                                    <p style="margin: 0 0 4px 0; font-weight: 500;">Patient follow-up needed</p>
                                    <p style="margin: 0; font-size: 14px; color: #6b7280;">Whiskers (Persian Cat) - Vaccination due</p>
                                    <p style="margin: 8px 0 0 0; font-size: 12px; color: #9ca3af;">Yesterday</p>
                                </div>
                                <div style="padding: 12px; background: #f9fafb; border-radius: 6px;">
                                    <p style="margin: 0 0 4px 0; font-weight: 500;">System update</p>
                                    <p style="margin: 0; font-size: 14px; color: #6b7280;">New features added to patient records</p>
                                    <p style="margin: 8px 0 0 0; font-size: 12px; color: #9ca3af;">2 days ago</p>
                                </div>
                            </div>
                        `;
                        document.body.appendChild(notificationsDropdown);
                    }
                    
                    // Toggle visibility
                    notificationsDropdown.style.display = notificationsDropdown.style.display === 'none' ? 'block' : 'none';
                });
            }
            
            // Profile dropdown functionality
            const profileBtn = document.querySelector('a[title="Profile"]');
            if (profileBtn) {
                profileBtn.addEventListener('click', function() {
                    // Create and show profile dropdown if not exists
                    let profileDropdown = document.querySelector('.profile-dropdown');
                    if (!profileDropdown) {
                        profileDropdown = document.createElement('div');
                        profileDropdown.className = 'profile-dropdown';
                        profileDropdown.style.position = 'absolute';
                        profileDropdown.style.top = '50px';
                        profileDropdown.style.right = '10px';
                        profileDropdown.style.width = '200px';
                        profileDropdown.style.background = 'white';
                        profileDropdown.style.border = '1px solid #ddd';
                        profileDropdown.style.borderRadius = '8px';
                        profileDropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
                        profileDropdown.style.zIndex = '1000';
                        profileDropdown.style.display = 'none';
                        
                        profileDropdown.innerHTML = `
                            <div style="padding: 12px 16px; border-bottom: 1px solid #ddd;">
                                <p style="margin: 0; font-weight: 500;">Dr. <?php echo htmlspecialchars($displayName); ?></p>
                                <p style="margin: 2px 0 0 0; font-size: 12px; color: #9ca3af;">Veterinarian</p>
                            </div>
                            <div style="display: flex; flex-direction: column;">
                                <button class="profile-option" style="padding: 12px 16px; text-align: left; border: none; background: none; cursor: pointer; hover: background: #f9fafb;">My Profile</button>
                                <button class="profile-option" style="padding: 12px 16px; text-align: left; border: none; background: none; cursor: pointer; hover: background: #f9fafb;">Settings</button>
                                <button class="profile-option" style="padding: 12px 16px; text-align: left; border: none; background: none; cursor: pointer; hover: background: #f9fafb; color: #ef4444;">Logout</button>
                            </div>
                        `;
                        document.body.appendChild(profileDropdown);
                    }
                    
                    // Toggle visibility
                    profileDropdown.style.display = profileDropdown.style.display === 'none' ? 'block' : 'none';
                });
            }
            
            // Make appointment items clickable with animation
            const appointmentItems = document.querySelectorAll('.appointment-item');
            appointmentItems.forEach(item => {
                item.style.cursor = 'pointer';
                item.addEventListener('click', function() {
                    this.style.transform = 'scale(0.98)';
                    setTimeout(() => {
                        window.location.href = 'doctor_appointments.php';
                    }, 150);
                });
            });
            
            // Add interactive effects to all buttons
            const buttons = document.querySelectorAll('button, .btn, .section-link, .dash-link');
            buttons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                button.addEventListener('mouseleave', function() {
                    this.style.transform = '';
                });
            });
            
            // Back button functionality
            const backButton = document.querySelector('.btn-back');
            if (backButton) {
                backButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.body.style.opacity = '0';
                    document.body.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => {
                        window.location.href = '../Register/dashboard.php';
                    }, 300);
                });
            }
            
            // Close dropdowns when clicking outside
            document.addEventListener('click', function(event) {
                const dropdowns = document.querySelectorAll('.search-dropdown, .notifications-dropdown, .profile-dropdown');
                const dropdownButtons = document.querySelectorAll('a[title="Search"], a[title="Notifications"], a[title="Profile"]');
                
                let isClickInsideButton = false;
                dropdownButtons.forEach(btn => {
                    if (btn.contains(event.target)) {
                        isClickInsideButton = true;
                    }
                });
                
                let isClickInsideDropdown = false;
                dropdowns.forEach(dropdown => {
                    if (dropdown.contains(event.target)) {
                        isClickInsideDropdown = true;
                    }
                });
                
                if (!isClickInsideButton && !isClickInsideDropdown) {
                    dropdowns.forEach(dropdown => {
                        dropdown.style.display = 'none';
                    });
                }
            });
        });
        
        // Enhanced theme toggle function
        function toggleTheme() {
            const body = document.body;
            const isDarkMode = body.classList.toggle('dark-mode');
            
            // Apply dark mode styles
            if (isDarkMode) {
                body.style.backgroundColor = '#1a1a2e';
                body.style.color = '#f8f9fa';
                
                // Update cards and sections
                const cards = document.querySelectorAll('.stat-card, .appointment-item, .patient-item, .section');
                cards.forEach(card => {
                    card.style.backgroundColor = '#16213e';
                    card.style.borderColor = '#0f3460';
                });
                
                // Update text colors
                const texts = document.querySelectorAll('.stat-title, .stat-change, .appointment-owner, .appointment-species');
                texts.forEach(text => {
                    text.style.color = '#d1d5db';
                });
                
                localStorage.setItem('theme', 'dark');
            } else {
                // Reset to light mode
                body.style.backgroundColor = '';
                body.style.color = '';
                
                // Reset cards and sections
                const cards = document.querySelectorAll('.stat-card, .appointment-item, .patient-item, .section');
                cards.forEach(card => {
                    card.style.backgroundColor = '';
                    card.style.borderColor = '';
                });
                
                // Reset text colors
                const texts = document.querySelectorAll('.stat-title, .stat-change, .appointment-owner, .appointment-species');
                texts.forEach(text => {
                    text.style.color = '';
                });
                
                localStorage.setItem('theme', 'light');
            }
            
            // Update theme icon
            updateThemeIcon(isDarkMode);
        }
        
        // Update theme icon based on current mode
        function updateThemeIcon(isDarkMode) {
            const themeBtn = document.querySelector('button[title="Theme"]');
            if (themeBtn) {
                themeBtn.textContent = isDarkMode ? '☀️' : '🌙';
            }
        }
    </script>
</body>
</html>