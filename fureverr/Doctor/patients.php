<?php
// Furever Care - Patients Management Page
// This is a beginner-friendly version of the patients page that explains each part clearly.

// Start a session to access user login information
// Sessions help us remember who is logged in across different pages

session_start();

// ==========================================
// CHECK USER LOGIN STATUS
// ==========================================

// Check if the user is logged in
// If not, redirect them to the login page
if (!isset($_SESSION['display_name'])) {
    header('Location: ../Register/index.php'); // Send user to login page
    exit(); // Always exit after a header redirect
}

// Get the user's display name and role from the session
$displayName = $_SESSION['display_name'];
$role = $_SESSION['role'] ?? 'User'; // Default to 'User' if role isn't set

// Only doctors can access the Patients list
if ($role !== 'Doctor') {
    header('Location: ../Register/dashboard.php');
    exit();
}

// ==========================================
// DATABASE CONNECTION SETUP
// ==========================================

// Use centralized database configuration
require_once '../Register/config.php';
$db = getDatabaseConnection();

// ==========================================
// ENSURE DATABASE TABLE EXISTS
// ==========================================

// Check if we connected successfully to the database
// If yes, make sure the 'pet' table exists with the correct structure
if ($db && !$db->connect_error) {
    // This SQL creates the 'pet' table if it doesn't already exist
    $db->query("CREATE TABLE IF NOT EXISTS pet (
        PetID INT AUTO_INCREMENT PRIMARY KEY,
        Name VARCHAR(80) NOT NULL,
        Species VARCHAR(40) NOT NULL,
        Age VARCHAR(20) NOT NULL,
        Gender VARCHAR(10) NOT NULL
    )");
}

// ==========================================
// HANDLE STATUS MESSAGES (FROM URL PARAMETERS)
// ==========================================

// This is an example of the PRG (Post-Redirect-Get) pattern
// We use URL parameters to show messages after form submissions
$message = ''; // Will hold any message to display to the user

// Check if there's a 'status' parameter in the URL
if (isset($_GET['status'])) {
    // Set different messages based on the status value
    if ($_GET['status'] === 'ok') {
        $message = 'Pet registered successfully!';
    }
    if ($_GET['status'] === 'dup') {
        $message = 'This pet record already exists.';
    }
    if ($_GET['status'] === 'bad') {
        $message = 'Please complete all required fields.';
    }
    if ($_GET['status'] === 'updated') {
        $message = 'Pet information updated successfully!';
    }
    if ($_GET['status'] === 'deleted') {
        $message = 'Pet record deleted successfully!';
    }
}

// ==========================================
// HANDLE PET ACTIONS (VIEW, EDIT, DELETE)
// ==========================================

// Handle delete pet action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id']) && $db && !$db->connect_error) {
    $petId = intval($_GET['id']);
    
    // Prepare and execute delete query
    $deleteQuery = $db->prepare("DELETE FROM pet WHERE PetID = ?");
    $deleteQuery->bind_param('i', $petId);
    $deleteQuery->execute();
    $deleteQuery->close();
    
    // Redirect to show success message
    header('Location: patients.php?status=deleted');
    exit();
}

// Handle edit pet form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_pet']) && $db && !$db->connect_error) {
    $petId = intval($_POST['pet_id']);
    $name = trim($_POST['name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $age = trim($_POST['age'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    
    if ($name !== '' && $species !== '' && $age !== '' && $gender !== '') {
        // Prepare and execute update query
        $updateQuery = $db->prepare("UPDATE pet SET Name = ?, Species = ?, Age = ?, Gender = ? WHERE PetID = ?");
        $updateQuery->bind_param('ssssi', $name, $species, $age, $gender, $petId);
        $updateQuery->execute();
        $updateQuery->close();
        
        // Redirect to show success message
        header('Location: patients.php?status=updated');
        exit();
    } else {
        header('Location: patients.php?status=bad');
        exit();
    }
}

// Get pet data for editing if edit action is requested
$editPet = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id']) && $db && !$db->connect_error) {
    $petId = intval($_GET['id']);
    $getPetQuery = $db->prepare("SELECT * FROM pet WHERE PetID = ?");
    $getPetQuery->bind_param('i', $petId);
    $getPetQuery->execute();
    $result = $getPetQuery->get_result();
    $editPet = $result->fetch_assoc();
    $getPetQuery->close();
}

// ==========================================
// HANDLE NEW PET REGISTRATION FORM
// ==========================================

// Check if the user submitted the pet registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db && !$db->connect_error) {
    // Get the form data and remove any extra spaces (trim)
    // We use ?? '' to provide a default empty value if the field wasn't submitted
    $name = trim($_POST['name'] ?? '');
    $species = trim($_POST['species'] ?? '');
    $age = trim($_POST['age'] ?? '');
    $gender = trim($_POST['gender'] ?? '');

    // Check if all required fields are filled out
    if ($name !== '' && $species !== '' && $age !== '' && $gender !== '') {
        // First, check if a pet with the same information already exists
        // This prevents duplicate records in the database
        $checkDuplicateQuery = $db->prepare("SELECT COUNT(*) AS count FROM pet WHERE Name=? AND Species=? AND Age=? AND Gender=?");
        
        if ($checkDuplicateQuery) {
            // Bind the form values to the SQL query to prevent SQL injection
            $checkDuplicateQuery->bind_param('ssss', $name, $species, $age, $gender);
            
            // Execute the query
            $checkDuplicateQuery->execute();
            
            // Get the result
            $duplicateResult = $checkDuplicateQuery->get_result();
            
            // Get the row from the result (or default to 0 if there's an error)
            $duplicateRow = $duplicateResult ? $duplicateResult->fetch_assoc() : ['count' => 0];
            
            // Close the query to free up resources
            $checkDuplicateQuery->close();
            
            // If we found a duplicate record, show an error message
            if ((int)$duplicateRow['count'] > 0) {
                header('Location: patients.php?status=dup'); // Redirect with status parameter
                exit();
            }
        }

        // If no duplicate, prepare the SQL query to insert the new pet
        $insertPetQuery = $db->prepare("INSERT INTO pet (Name, Species, Age, Gender) VALUES (?,?,?,?)");
        
        if ($insertPetQuery) {
            // Bind the form values to the SQL query
            $insertPetQuery->bind_param('ssss', $name, $species, $age, $gender);
            
            // Execute the query to insert the data
            $insertPetQuery->execute();
            
            // Close the query
            $insertPetQuery->close();
            
            // Redirect to show success message
            header('Location: patients.php?status=ok');
            exit();
        }
    } else {
        // If required fields are missing, show an error message
        header('Location: patients.php?status=bad');
        exit();
    }
}

// ==========================================
// LOAD PATIENT DATA FROM APPROVED APPOINTMENTS ONLY
// ==========================================

// Create an empty array to hold approved-appointment-backed "patients"
$pets = [];

// If connected, derive patients from appointments with Status='Approved'
if ($db && !$db->connect_error) {
    $sqlApproved = "SELECT t.PetName AS Name, t.Species, COALESCE(p.Age,'-') AS Age, COALESCE(p.Gender,'-') AS Gender
                    FROM (SELECT DISTINCT PetName, Species FROM appointments WHERE Status='Approved') t
                    LEFT JOIN pet p ON p.Name = t.PetName AND p.Species = t.Species
                    ORDER BY t.PetName ASC";
    $res = $db->query($sqlApproved);
    if ($res && $res->num_rows > 0) {
        while ($row = $res->fetch_assoc()) {
            // Normalize to patients list structure; Age/Gender unknown from appointment context
            $pets[] = [
                'Name' => $row['Name'] ?? '',
                'Species' => $row['Species'] ?? '',
                'Age' => $row['Age'] !== null && $row['Age'] !== '' ? $row['Age'] : '-',
                'Gender' => $row['Gender'] !== null && $row['Gender'] !== '' ? $row['Gender'] : '-',
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients - Furever Care</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        /* Enhanced Dashboard Styles */
        :root {
            --primary-color: #4F46E5; /* Modern indigo */
            --primary-dark: #4338CA;
            --primary-light: #EEF2FF;
            --secondary-color: #10B981; /* Green */
            --secondary-light: #D1FAE5;
            --danger-color: #EF4444; /* Red */
            --bg-primary: #FFFFFF;
            --bg-secondary: #F9FAFB;
            --text-primary: #111827;
            --text-secondary: #4B5563;
            --border-color: #E5E7EB;
            --border-radius: 12px;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --transition: all 0.25s ease-in-out;
        }
        
        /* Page Header Improvements */
        .page-head {
            background: linear-gradient(135deg, #e8f5e8, #d1fae5);
            border-radius: var(--border-radius);
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-md);
            margin-bottom: 24px;
        }
        
        /* Search Box Styling - now using inline styles to match doctor_appointments.php */
        
        /* Button Styles */
        .btn {
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 44px;
            padding: 0 20px;
            font-weight: 600;
            border-radius: var(--border-radius);
            transition: var(--transition);
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        /* Ensure pill shape applies globally, not only in topbar */
        .btn-pill { border-radius: 25px; }
        
        .btn:visited {
            text-decoration: none;
        }
        
        .btn-primary {
            /* Match doctor_appointments.php / global styles.css look */
            background: linear-gradient(135deg, #2e5f3e, #1f4d32);
            color: white;
            box-shadow: 0 4px 15px rgba(31, 77, 50, 0.35);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(31, 77, 50, 0.45);
            background: linear-gradient(135deg, #3b7a53, #2e5f3e);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--text-primary);
            border: 2px solid var(--border-color);
        }
        
        .btn-outline:hover {
            background: var(--bg-secondary);
            border-color: var(--text-secondary);
        }
        
        /* Back button styles removed - using global styles from styles.css */
        
        /* Navigation Link Styles */
        .dash-sidebar {
            padding: 20px;
            background: var(--bg-primary);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
        }
        
        .dash-link {
            display: block;
            padding: 14px 18px;
            margin-bottom: 8px;
            border-radius: var(--border-radius);
            text-decoration: none;
            color: var(--text-secondary);
            transition: var(--transition);
            font-weight: 500;
        }
        
        .dash-link:hover {
            background: var(--bg-secondary);
            color: var(--text-primary);
            transform: translateX(4px);
        }
        
        .dash-link.active {
            background: linear-gradient(135deg, var(--secondary-light), #D1FAE5);
            color: var(--secondary-color);
            font-weight: 600;
            border-left: 4px solid var(--secondary-color);
            transform: translateX(4px);
        }
        
        /* Form Styles */
        .pet-form {
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 24px;
            margin: 16px 0;
            display: none;
            box-shadow: var(--shadow-md);
            animation: fadeIn 0.3s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .pet-form .row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        /* Table Styles */
        .table-wrap {
            margin-top: 24px;
            box-shadow: var(--shadow-md);
            border-radius: var(--border-radius);
            overflow: hidden;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-primary);
        }
        
        .table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-primary);
            text-align: left;
            padding: 16px 20px;
            border-bottom: 2px solid var(--border-color);
            position: relative;
        }
        
        .table td {
            padding: 16px 20px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            transition: background-color var(--transition);
        }
        
        .table tbody tr:hover {
            background-color: var(--bg-secondary);
        }
        
        /* Action Buttons */
        .actions-group {
            display: flex;
            gap: 8px;
        }
        
        .btn-view, .btn-edit, .btn-delete {
            padding: 6px 12px;
            font-size: 12px;
            height: auto;
        }
        
        .btn-view {
            background: var(--primary-light);
            color: var(--primary-color);
        }
        
        .btn-view:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .btn-edit {
            background: var(--secondary-light);
            color: var(--secondary-color);
        }
        
        .btn-edit:hover {
            background: var(--secondary-color);
            color: white;
        }
        
        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .btn-delete:hover {
            background: var(--danger-color);
            color: white;
        }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4); }
        .modal-content { background-color: #fefefe; margin: 15% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 600px; border-radius: 8px; }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; }
        .close:hover, .close:focus { color: black; text-decoration: none; cursor: pointer; }
        .modal-title { margin-top: 0; }
        /* Use the same topbar button/badge look as doctor_appointments.php */
        .dash-topbar { display:flex; align-items:center; justify-content:flex-start; }
        .dash-topbar .badge { margin-left:auto; }
        .dash-topbar .btn { margin-left:8px; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; height:44px; padding:0 20px; font-weight:600; border-radius:12px; transition:all .25s ease-in-out; border:none; cursor:pointer; font-size:14px; }
        .dash-topbar .btn-auto { width:auto; }
        .dash-topbar .btn-pill { border-radius:25px; }
        .dash-topbar .btn-outline { background:transparent; color:#111827; border:2px solid #E5E7EB; }
        .dash-topbar .btn-outline:hover { background:#F9FAFB; border-color:#4B5563; }
    </style>
    <style>
        /* Uniform dashboard overrides to match User/SuperAdmin/Clients */
        .dash-topbar { background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:10px 16px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 6px 24px rgba(0,0,0,0.06); }
        .dash-grid { display:grid; grid-template-columns: 240px 1fr; gap:16px; margin-top:16px; }
        .dash-sidebar { background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:12px; }
        .dash-side-title { font-size:12px; text-transform:uppercase; color:#6f7c74; letter-spacing:0.6px; padding:10px; }
        .dash-link { display:flex; align-items:center; gap:10px; padding:10px 12px; color:#1f3626; text-decoration:none; border-radius:10px; transition:all .2s ease; margin-bottom:6px; }
        .dash-link:hover { background: linear-gradient(90deg, rgba(16,185,129,0.14), rgba(16,185,129,0)); transform: translateX(4px); box-shadow: 0 6px 16px rgba(0,0,0,0.06); }
        .dash-link.active { background: linear-gradient(90deg, rgba(16,185,129,0.22), rgba(16,185,129,0.05)); border-left:4px solid #10B981; }
        .dash-content { background:#ffffff; border:1px solid #e2ece5; border-radius:14px; padding:18px; }
        .toolbar { display:flex; gap:8px; justify-content:flex-end; align-items:center; }
        .badge { display:inline-block; padding:6px 10px; border-radius:999px; font-size:12px; font-weight:600; }
        .badge.user { background:#e6f3ec; color:#2e5f3e; }
        .badge.doctor { background:#D1FAE5; color:#10B981; }
    </style>
    <script>
        // Initialize theme on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Check for saved theme preference or use default
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.body.classList.add('dark-theme');
            } else {
                document.body.classList.remove('dark-theme');
            }
        });
        
        function togglePetForm(){
            var f = document.getElementById('petForm');
            f.style.display = (f.style.display==='none' || f.style.display==='') ? 'block' : 'none';
            
            // Add animation
            if (f.style.display === 'block') {
                f.classList.add('fadeIn');
            } else {
                f.classList.remove('fadeIn');
            }
        }
        function filterPets(){
            var q = document.getElementById('q').value.toLowerCase();
            var rows = document.querySelectorAll('#pets tbody tr');
            rows.forEach(function(r){ 
                r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none'; 
                // Add animation
                if (r.style.display === '') {
                    r.style.opacity = '0';
                    setTimeout(() => { r.style.opacity = '1'; }, 50);
                }
            });
        }
        
        // Wrapper to support copied markup that calls filterTable(...)
        function filterTable(term){
            var input = document.getElementById('q');
            if (typeof term === 'string' && input) { input.value = term; }
            filterPets();
        }
        
        // Function to handle pet deletion with confirmation
        function confirmDelete(petId, petName) {
            if (confirm('Are you sure you want to delete ' + petName + '?')) {
                window.location.href = 'patients.php?action=delete&id=' + petId;
            }
        }
        
        // View pet details modal functionality
        function viewPetDetails(petId, petName, species, age, gender) {
            var modal = document.getElementById('viewPetModal');
            var petNameElement = document.getElementById('modalPetName');
            var petDetailsElement = document.getElementById('modalPetDetails');
            
            petNameElement.textContent = petName;
            petDetailsElement.innerHTML = `
                <p><strong>Species:</strong> ${species}</p>
                <p><strong>Age:</strong> ${age}</p>
                <p><strong>Gender:</strong> ${gender}</p>
            `;
            
            // Add animation
            modal.style.display = 'block';
            setTimeout(() => {
                modal.querySelector('.modal-content').style.transform = 'scale(1)';
            }, 10);
        }
        
        // Close modal when the close button is clicked
        document.addEventListener('DOMContentLoaded', function() {
            var closeBtn = document.getElementsByClassName('close')[0];
            var modal = document.getElementById('viewPetModal');
            var modalContent = modal.querySelector('.modal-content');
            
            // Add modal animation style
            modalContent.style.transition = 'transform 0.3s ease';
            modalContent.style.transform = 'scale(0.95)';
            
            if (closeBtn) {
                closeBtn.onclick = function() {
                    modalContent.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        modal.style.display = 'none';
                    }, 200);
                }
            }
            
            // Close modal when clicking outside of it
            window.onclick = function(event) {
                if (event.target == modal) {
                    modalContent.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        modal.style.display = 'none';
                    }, 200);
                }
            }
            
            // Make theme toggle functional
            var themeBtn = document.querySelector('.icon-btn[title="Theme"]');
            if (themeBtn) {
                themeBtn.onclick = function() {
                    document.body.classList.toggle('dark-theme');
                    
                    // Add theme transition animation
                    document.body.style.transition = 'background-color 0.3s ease, color 0.3s ease';
                    
                    // Store theme preference in localStorage
                    if (document.body.classList.contains('dark-theme')) {
                        localStorage.setItem('theme', 'dark');
                        themeBtn.textContent = '☀️';
                    } else {
                        localStorage.setItem('theme', 'light');
                        themeBtn.textContent = '🌗';
                    }
                    
                    return false;
                }
            }
            
            // Make search icon functional
            var searchBtn = document.querySelector('.icon-btn[title="Search"]');
            if (searchBtn) {
                searchBtn.onclick = function() {
                    document.getElementById('q').focus();
                    return false;
                }
            }
            
            // Make search button functional
            var searchButton = document.querySelector('.btn-pill.btn-auto.btn-primary[href="#"]:nth-child(3)');
            if (searchButton) {
                searchButton.onclick = function() {
                    filterPets();
                    return false;
                }
            }
            
            // Make notifications icon functional
            var notificationsBtn = document.querySelector('.icon-btn[title="Notifications"]');
            if (notificationsBtn) {
                notificationsBtn.onclick = function() {
                    // Create notification dropdown
                    let notificationDropdown = document.createElement('div');
                    notificationDropdown.className = 'notification-dropdown';
                    notificationDropdown.style.position = 'fixed';
                    notificationDropdown.style.top = '60px';
                    notificationDropdown.style.right = '20px';
                    notificationDropdown.style.background = 'white';
                    notificationDropdown.style.borderRadius = '8px';
                    notificationDropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
                    notificationDropdown.style.padding = '16px';
                    notificationDropdown.style.width = '300px';
                    notificationDropdown.style.zIndex = '1000';
                    notificationDropdown.style.maxHeight = '400px';
                    notificationDropdown.style.overflowY = 'auto';
                    
                    // Add notification items
                    notificationDropdown.innerHTML = `
                        <div style="font-weight:600; margin-bottom:12px; color:#1f3626;">Notifications</div>
                        <div style="padding:12px; border-bottom:1px solid #e5e7eb;">No new notifications</div>
                        <button onclick="this.parentElement.remove()" style="margin-top:12px; width:100%; padding:8px; background:#f9fafb; border:none; border-radius:4px; cursor:pointer;">Close</button>
                    `;
                    
                    document.body.appendChild(notificationDropdown);
                    
                    // Close dropdown when clicking outside
                    document.addEventListener('click', function closeDropdown(e) {
                        if (!notificationDropdown.contains(e.target) && e.target !== notificationsBtn) {
                            notificationDropdown.remove();
                            document.removeEventListener('click', closeDropdown);
                        }
                    });
                    
                    return false;
                }
            }
            
            // Make profile button functional
            var profileBtn = document.querySelector('.avatar[title="Profile"]');
            if (profileBtn) {
                profileBtn.onclick = function() {
                    // Create profile dropdown
                    let profileDropdown = document.createElement('div');
                    profileDropdown.className = 'profile-dropdown';
                    profileDropdown.style.position = 'fixed';
                    profileDropdown.style.top = '60px';
                    profileDropdown.style.right = '20px';
                    profileDropdown.style.background = 'white';
                    profileDropdown.style.borderRadius = '8px';
                    profileDropdown.style.boxShadow = '0 4px 12px rgba(0,0,0,0.1)';
                    profileDropdown.style.padding = '8px 0';
                    profileDropdown.style.width = '200px';
                    profileDropdown.style.zIndex = '1000';
                    
                    // Add profile items
                    profileDropdown.innerHTML = `
                        <a href="#" onclick="alert('Profile page coming soon!'); return false;" style="display:block; padding:12px 16px; text-decoration:none; color:#1f3626;">Your Profile</a>
                        <a href="#" onclick="alert('Settings page coming soon!'); return false;" style="display:block; padding:12px 16px; text-decoration:none; color:#1f3626;">Settings</a>
                        <a href="../Register/logout.php" style="display:block; padding:12px 16px; text-decoration:none; color:#ef4444;">Logout</a>
                    `;
                    
                    document.body.appendChild(profileDropdown);
                    
                    // Add hover effects
                    let links = profileDropdown.querySelectorAll('a');
                    links.forEach(link => {
                        link.addEventListener('mouseenter', function() {
                            this.style.background = '#f9fafb';
                        });
                        link.addEventListener('mouseleave', function() {
                            this.style.background = 'transparent';
                        });
                    });
                    
                    // Close dropdown when clicking outside
                    document.addEventListener('click', function closeDropdown(e) {
                        if (!profileDropdown.contains(e.target) && e.target !== profileBtn) {
                            profileDropdown.remove();
                            document.removeEventListener('click', closeDropdown);
                        }
                    });
                    
                    return false;
                }
            }
            
            // Make navigation links interactive
            var dashLinks = document.querySelectorAll('.dash-link');
            dashLinks.forEach(link => {
                link.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(8px)';
                });
                link.addEventListener('mouseleave', function() {
                    if (!this.classList.contains('active')) {
                        this.style.transform = 'translateX(0)';
                    }
                });
            });
            
            // Make back button interactive
            var backButton = document.querySelector('.btn-back');
            if (backButton) {
                backButton.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateX(-4px)';
                });
                backButton.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateX(0)';
                });
            }
            
            // Make action buttons interactive
            var actionButtons = document.querySelectorAll('.actions-group .btn');
            actionButtons.forEach(button => {
                button.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
                });
                button.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'none';
                });
            });
        });
    </script>
    </head>
<body class="<?php echo isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'dark' ? 'dark-theme' : ''; ?>">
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
                <div class="dash-side-title">Doctor Dashboard</div>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'doctor_dashboard.php' ? ' active' : ''; ?>" href="doctor_dashboard.php">Overview</a>
                <a class="dash-link<?php echo basename($_SERVER['PHP_SELF']) === 'doctor_appointments.php' ? ' active' : ''; ?>" href="doctor_appointments.php">Appointments</a>
                <a class="dash-link active" href="patients.php">Patients</a>
                <a class="dash-link" href="../Register/logout.php">Logout</a>
                <div class="side-profile">
                    <div class="avatar"><?php echo strtoupper(substr($displayName,0,1)); ?></div>
                    <div class="name"><?php echo htmlspecialchars($displayName); ?></div>
                    <div class="role">Veterinarian</div>
                </div>
            </aside>

            <main class="dash-content">
                <div class="page-head">
                    <div>
                        <div style="font-size:18px; font-weight:800; color:#1f3626;">Approved Patients List</div>
                    </div>
                    <div class="search-box" style="display:flex; gap:12px; align-items:center;">
                    <input id="q" type="search" placeholder="Search client / pet / species..." oninput="filterTable(this.value.toLowerCase());" style="border:2px solid #E5E7EB; border-radius:12px; padding:12px 16px; width:320px; height:44px; font-size:14px;" />
                    <a class="btn btn-primary btn-pill btn-auto" href="#" onclick="filterTable(document.getElementById('q').value.toLowerCase()); return false;">Search</a>
                </div>
                </div>

                <?php if ($message): ?>
                    <div class="section-text" style="margin:12px 0; color:#1f3626;">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form id="petForm" method="post" class="pet-form">
                    <div class="row">
                        <div>
                            <label class="form-label">Pet Name</label>
                            <input class="form-input" name="name" placeholder="e.g., Buddy" required />
                        </div>
                        <div>
                            <label class="form-label">Species</label>
                            <input class="form-input" name="species" placeholder="Dog/Cat/etc" required />
                        </div>
                        <div>
                            <label class="form-label">Age</label>
                            <input class="form-input" name="age" placeholder="e.g., 3" required />
                        </div>
                        <div>
                            <label class="form-label">Gender</label>
                            <select class="form-input" name="gender" required>
                                <option value="">Select</option>
                                <option>Male</option>
                                <option>Female</option>
                            </select>
                        </div>
                    </div>
                    <div style="margin-top:20px; display: flex; gap: 12px;">
                            <button class="btn btn-primary btn-pill" type="submit">Save Pet</button>
                            <button type="button" class="btn btn-outline btn-pill" style="font-weight: 600;" onclick="window.location.href='patients.php'">Cancel</button>
                        </div>
                </form>

                <!-- Pet Edit Form (only shown when editing) -->
                <?php if ($editPet): ?>
                <div class="pet-form" style="display:block;">
                    <h3>Edit Pet: <?php echo htmlspecialchars($editPet['Name']); ?></h3>
                    <form method="post">
                        <input type="hidden" name="edit_pet" value="1">
                        <input type="hidden" name="pet_id" value="<?php echo $editPet['PetID']; ?>">
                        <div class="row">
                            <div>
                                <label class="form-label">Pet Name</label>
                                <input class="form-input" name="name" value="<?php echo htmlspecialchars($editPet['Name']); ?>" required />
                            </div>
                            <div>
                                <label class="form-label">Species</label>
                                <input class="form-input" name="species" value="<?php echo htmlspecialchars($editPet['Species']); ?>" required />
                            </div>
                            <div>
                                <label class="form-label">Age</label>
                                <input class="form-input" name="age" value="<?php echo htmlspecialchars($editPet['Age']); ?>" required />
                            </div>
                            <div>
                                <label class="form-label">Gender</label>
                                <select class="form-input" name="gender" required>
                                    <option value="">Select</option>
                                    <option value="Male" <?php echo ($editPet['Gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($editPet['Gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                        </div>
                        <div style="margin-top:20px; display: flex; gap: 12px;">
                            <button class="btn btn-primary btn-pill" type="submit">Update Pet</button>
                            <button type="button" class="btn btn-outline btn-pill" style="font-weight: 600;" onclick="window.location.href='patients.php'">Cancel</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <div class="table-wrap" id="pets">
                    <table class="table">
                        <thead>
                            <tr><th>Pet Name</th><th>Species</th><th>Age</th><th>Gender</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pets as $p): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($p['Name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($p['Species']); ?></td>
                                    <td><?php echo htmlspecialchars($p['Age']); ?></td>
                                    <td><?php echo htmlspecialchars($p['Gender']); ?></td>
                                    
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Pet Details Modal -->
    <div id="viewPetModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 class="modal-title" id="modalPetName"></h2>
            <div id="modalPetDetails"></div>
        </div>
    </div>
</body>
</html>


