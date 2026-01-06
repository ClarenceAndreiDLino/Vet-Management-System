<?php
// Furever Care - Pet Management System Login Page
// This is a beginner-friendly version of the login page that explains each part clearly.

// Include configuration file
require_once 'config.php';

// Start a session to keep track of user login status and error messages
// Sessions help us store information across different pages of the website
session_start(); 

// ==========================================
// DATABASE CONNECTION SETUP
// ==========================================

// Create a connection to the MySQL database using the configuration
$db = getDatabaseConnection();

// ==========================================
// INITIALIZE VARIABLES
// ==========================================

// Variables to store important information
$petList = [];           // Will hold the list of pets from the database
$errorMessage = "";     // Any error message we need to show to the user
$displayName = "Guest"; // The name that will be shown after login
$isLoggedIn = false;     // A flag to check if the user is logged in or not

// ==========================================
// CHECK FOR ERRORS FROM PREVIOUS REQUEST
// ==========================================

// If there was a login error in a previous request, we display it
// Then we clear it so it doesn't show again
if (isset($_SESSION['login_error'])) {
    $errorMessage = $_SESSION['login_error'];
    unset($_SESSION['login_error']); // Clear the error after retrieving it
}

// ==========================================
// DATABASE CONNECTION CHECK
// ==========================================

// Check if we could connect to the database
// If not, show a generic error message (we don't want to reveal technical details)
if (!$db) {
    $errorMessage = "Sorry, we couldn't connect to the database. Please try again later.";
} else {
    // ==========================================
    // HANDLE LOGIN FORM SUBMISSION
    // ==========================================

    // Check if the user submitted the login form
    // 'POST' is the method used when submitting forms
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        // Get the form data and remove any extra spaces (trim)
        // We use ?? '' to provide a default empty value if the field wasn't submitted
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        // Authenticate against database users only (no demo bypass accounts)
        {
            // Look up registered user in the database by email and name
            // Using prepared statements to prevent SQL injection attacks
            $sql = "SELECT UserID, Name, Email, Password, Role FROM user WHERE Email = ? AND Name = ?";
            $stmt = $db->prepare($sql);
            
            if ($stmt) {
                // Bind the email and name values to the SQL query
                $stmt->bind_param("ss", $email, $name);
                
                // Execute the query
                $stmt->execute();
                
                // Get the results
                $result = $stmt->get_result();
                
                // Check if we found a matching user
                if ($result && $result->num_rows > 0) {
                    // Get the user information
                    $row = $result->fetch_assoc();
                    
                    // Verify that the password matches the stored hash
                    // password_verify() is a secure way to check passwords
                    if (password_verify($password, $row['Password'])) {
                        // Password is correct - log the user in
                        $displayName = $row['Name'];
                        $isLoggedIn = true;
                        
                        // Save user information in session
                        $_SESSION['display_name'] = $displayName;
                        $_SESSION['role'] = $row['Role'] ?? 'User'; // Get the user's role
                        
                        // Redirect to the dashboard page
                        safeRedirect("dashboard.php");
                    } else {
                        // Wrong password - set error message and redirect back
                        $_SESSION['login_error'] = "Invalid credentials - please check your password";
                        safeRedirect($_SERVER['PHP_SELF']);
                    }
                } else {
                    // No matching user found - set error message
                    $_SESSION['login_error'] = "Invalid credentials - user not found";
                    safeRedirect($_SERVER['PHP_SELF']);
                }
                
                // Close the statement to free up resources
                $stmt->close();
            } else {
                // If there was an error preparing the statement
                $_SESSION['login_error'] = "Something went wrong with the login process";
                safeRedirect($_SERVER['PHP_SELF']);
            }
        }
    }
    
    // ==========================================
    // LOAD PET DATA AFTER LOGIN
    // ==========================================

    // If user is logged in, load the list of pets from the database
    if ($isLoggedIn) {
        // Simple SQL query to get all pets
        $sql = "SELECT * FROM pet";
        $result = $db->query($sql);
        
        // Check if we got any results
        if ($result && $result->num_rows > 0) {
            // Loop through each row and add to our pet list
            while ($row = $result->fetch_assoc()) {
                $petList[] = $row;
            }
        } else {
            // No pets found in the database
            $errorMessage = "No pets found in database";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FurEver Care - Pet Database</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <div class="container">
        <?php if (!$isLoggedIn): ?>
            <!-- Login Screen -->
            <div class="header">
                <div class="logo">
                    <div class="logo-icon"></div>
                    <div class="logo-text">
                        <div>FurEver</div>
                        <div>Care</div>
                    </div>
                </div>
                <div class="subtitle">Pet Management System</div>
            </div>
            
            <div class="login-container">
                <a href="landing.html" class="btn btn-home">← Back to Home</a>
                <!-- Show any login error -->
                <?php if (!empty($errorMessage)): ?>
                    <div class="error-message">
                        <?php echo htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Login form posts back to this page -->
                <form method="POST" action="index.php" id="loginForm">
                    <div class="form-group">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" id="name" class="form-input" placeholder="Enter your name" maxlength="50" required>
                        <div class="validation-message" id="nameError" style="display: none; color: #dc3545; font-size: 12px; margin-top: 5px;"></div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-input" placeholder="Enter your email" maxlength="50" required>
                        <div class="validation-message" id="emailError" style="display: none; color: #dc3545; font-size: 12px; margin-top: 5px;"></div>
                    </div>
                    
                    <div class="form-group password-wrapper">
                        <label class="form-label">Password</label>
                        <div class="password-container">
                            <input id="password" type="password" name="password" class="form-input has-toggle" placeholder="Enter password" maxlength="20" required>
                            <button type="button" id="togglePassword" class="password-toggle" aria-label="Show password" aria-pressed="false">
                                👁 Show
                            </button>
                        </div>
                        <div class="validation-message" id="passwordError" style="display: none; color: #dc3545; font-size: 12px; margin-top: 5px;"></div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        ⏎ Login
                    </button>
                </form>
                
                <!-- Sign up link -->
                <div style="margin-top: 30px; text-align: center; color: #7a9a7a; font-size: 14px;">
                    <a href="signup.html" style="color: #2d4a3e; text-decoration: none; font-weight: 600;">Create New Account</a>
                </div>
            </div>
        <?php else: ?>
            <!-- Dashboard (visible after successful login) -->
            <div class="dashboard">
                <div class="dashboard-header">
                    <div class="welcome-text">
                        🏡 Welcome, <?php echo htmlspecialchars($displayName); ?>!
                    </div>
                    <a href="logout.php" class="logout-btn">
                        Logout
                    </a>
                </div>

                <!-- Pet table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="table-title">
                            <div class="logo-icon" style="width: 30px; height: 30px; font-size: 12px;"></div> Pet Database
                        </div>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Species</th>
                                <th>Age</th>
                                <th>Gender</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // If there was an error while loading pets, show it instead of rows
                            if (!empty($errorMessage)) {
                                echo "<tr><td colspan='4' style='text-align: center; padding: 30px; color: #666;'>" . htmlspecialchars($errorMessage) . "</td></tr>";
                            } else {
                                foreach ($petList as $pet) {
                                    echo "<tr>";
                                    foreach (['Name', 'Species', 'Age', 'Gender'] as $field) {
                                        echo "<td>" . ($field === 'Name' ? "<strong>" : "") . htmlspecialchars($pet[$field]) . ($field === 'Name' ? "</strong>" : "") . "</td>";
                                    }
                                    echo "</tr>";
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$isLoggedIn): ?>
    <script>
        (function() {
            // Elements
            var passwordInput = document.getElementById('password');
            var togglePasswordBtn = document.getElementById('togglePassword');
            var form = document.getElementById('loginForm');
            var nameInput = document.getElementById('name');
            var emailInput = document.getElementById('email');
            
            // Password show/hide button
            if (passwordInput && togglePasswordBtn) {
                togglePasswordBtn.addEventListener('click', function() {
                    var isHidden = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                    togglePasswordBtn.setAttribute('aria-pressed', String(isHidden));
                    togglePasswordBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
                    togglePasswordBtn.textContent = isHidden ? '🙈 Hide' : '👁 Show';
                });
            }
            
            // Helper: show/hide inline validation messages
            function showError(elementId, message) {
                var el = document.getElementById(elementId);
                el.textContent = message;
                el.style.display = 'block';
            }
            function hideError(elementId) {
                var el = document.getElementById(elementId);
                el.style.display = 'none';
            }
            
            // Field validators (simple client-side checks)
            function validateName() {
                var value = nameInput.value.trim();
                if (value === '') { showError('nameError', 'Please enter your name'); return false; }
                hideError('nameError');
                return true;
            }
            function validateEmail() {
                var value = emailInput.value.trim();
                if (value === '') { showError('emailError', 'Please enter your email address'); return false; }
                var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) { showError('emailError', 'Please enter a valid email address'); return false; }
                hideError('emailError');
                return true;
            }
            function validatePassword() {
                var value = passwordInput.value;
                if (value === '') { showError('passwordError', 'Please enter your password'); return false; }
                if (value.length < 8) { showError('passwordError', 'Password must be at least 8 characters long'); return false; }
                if (value.length > 20) { showError('passwordError', 'Password cannot exceed 20 characters'); return false; }
                var hasUpper = /[A-Z]/.test(value);
                var hasDigit = /[0-9]/.test(value);
                var hasSpecial = /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(value);
                if (!hasUpper || !hasDigit || !hasSpecial) {
                    showError('passwordError', 'Password must contain uppercase, number, and special character');
                    return false;
                }
                hideError('passwordError');
                return true;
            }
            
            // Live validation
            nameInput.addEventListener('blur', validateName);
            emailInput.addEventListener('blur', validateEmail);
            passwordInput.addEventListener('blur', validatePassword);
            
            nameInput.addEventListener('input', function() { if (this.value.trim() !== '') hideError('nameError'); });
            emailInput.addEventListener('input', function() { if (this.value.trim() !== '') hideError('emailError'); });
            passwordInput.addEventListener('input', function() { if (this.value !== '') hideError('passwordError'); });
            
            // Prevent submission if any field is invalid
            if (form) {
                form.addEventListener('submit', function(e) {
                    var okName = validateName();
                    var okEmail = validateEmail();
                    var okPass = validatePassword();
                    if (!okName || !okEmail || !okPass) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
        })();
    </script>
    <?php endif; ?>
</body>
</html>
