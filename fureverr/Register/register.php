<?php
/*
 * Registration System for Furever Care
 * 
 * This script handles the registration process for new users. It:
 * 1. Connects to the database
 * 2. Ensures the user table exists with correct structure
 * 3. Validates user input from the registration form
 * 4. Checks if the email is already registered
 * 5. Creates a new user account with a hashed password
 * 6. Sends error messages back to the signup page if something goes wrong
 */

// Start a PHP session to store temporary data (like error messages)
session_start(); 

// ----------------------------- DATABASE CONNECTION -----------------------------
// Use centralized database configuration
require_once 'config.php';
$db = getDatabaseConnection();

// Array to store any validation or processing errors
$errors = [];

// Check if the database connection was successful
if (!$db || $db->connect_error) {
    // Add a generic error message (we don't show technical details to users)
    $errors[] = "Registration failed. Please try again.";
}

// ---------------------------- DATABASE TABLE SETUP -----------------------------
// If there are no errors yet, make sure our user table exists and has the right structure
if (empty($errors)) {
    // Make sure the Password column can store long hashed values (up to 255 characters)
    // We use IGNORE to prevent errors if the table doesn't exist yet
    $db->query("ALTER TABLE user MODIFY COLUMN Password VARCHAR(255) NOT NULL");
    
    // Add SuperAdmin role to existing databases and remove Admin
    $db->query("ALTER TABLE user MODIFY COLUMN Role ENUM('SuperAdmin','Doctor','User') DEFAULT 'User'");

    // Create the user table if it doesn't already exist
    $createUserTableSql = "CREATE TABLE IF NOT EXISTS user (
        UserID INT AUTO_INCREMENT PRIMARY KEY,
        Name VARCHAR(50) NOT NULL,
        Email VARCHAR(50) NOT NULL UNIQUE,
        Password VARCHAR(255) NOT NULL,
        Role ENUM('SuperAdmin','Doctor','User') DEFAULT 'User',
        CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    // Execute the SQL query to create the table
    if (!$db->query($createUserTableSql)) {
        $errors[] = "Registration failed. Please try again.";
    }
}

// --------------------------- FORM SUBMISSION HANDLING --------------------------
// Check if the form was submitted (POST request) and there are no errors yet
if (empty($errors) && $_SERVER["REQUEST_METHOD"] === "POST") {
    // Get user input from the form and remove extra spaces (trim)
    // The ?? '' syntax provides a default empty string if the field wasn't submitted
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // ------------------------- INPUT VALIDATION -------------------------
    // Check if the name field is empty
    if ($name === '') {
        $errors[] = "Name is required";
    }

    // Check if the email field is empty or has an invalid format
    if ($email === '') {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    // Check password requirements
    if ($password === '') {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long";
    } elseif (strlen($password) > 20) {
        $errors[] = "Password cannot exceed 20 characters";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        // Check for at least one uppercase letter
        $errors[] = "Password must contain at least one uppercase letter";
    } elseif (!preg_match('/[0-9]/', $password)) {
        // Check for at least one number
        $errors[] = "Password must contain at least one number";
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        // Check for at least one special character (not a letter or number)
        $errors[] = "Password must contain at least one special character";
    }

    // Make sure the password and confirm password match
    if ($password !== $confirmPassword) {
        $errors[] = "Passwords do not match";
    }

    // ----------------------- CHECK FOR EXISTING EMAIL -----------------------
    // If all validation checks passed, check if the email is already registered
    if (empty($errors)) {
        // Use a prepared statement to prevent SQL injection (security best practice)
        $checkEmailSql = "SELECT Email FROM user WHERE Email = ?";
        $stmt = $db->prepare($checkEmailSql);
        
        if ($stmt) {
            // Bind the email variable to the SQL query ("s" means string)
            $stmt->bind_param("s", $email);
            
            // Execute the query
            $stmt->execute();
            
            // Get the result
            $result = $stmt->get_result();
            
            // Check if we found any rows (meaning the email is already in use)
            if ($result && $result->num_rows > 0) {
                $errors[] = "Email already exists. Please use a different email or login.";
            }
            
            // Close the statement to free up resources
            $stmt->close();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }

    // ------------------------- CREATE NEW USER -------------------------
    // If all checks passed, create the new user account
    if (empty($errors)) {
        // Create a secure hash of the password (never store plain text passwords!)
        // PASSWORD_DEFAULT automatically uses the best hashing algorithm available
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Prepare the SQL query to insert the new user
        $insertUserSql = "INSERT INTO user (Name, Email, Password, Role) VALUES (?, ?, ?, ?)";
        $stmt = $db->prepare($insertUserSql);
        
        if ($stmt) {
            $role = 'User'; // All new registrations are set to 'User' role by default
            
            // Bind the variables to the SQL query (four strings: "ssss")
            $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
            
            // Execute the query to insert the new user
            if ($stmt->execute()) {
                // Registration was successful! Redirect to the login page
                // The ?registered=1 parameter is a flag to show a success message
                header("Location: login.html?registered=1");
                exit(); // Always exit after a redirect to stop script execution
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
            
            // Close the statement
            $stmt->close();
        } else {
            $errors[] = "Registration failed. Please try again.";
        }
    }
}

// ------------------------- ERROR HANDLING -------------------------
// If there were any errors during the process, send them back to the signup page
if (!empty($errors)) {
    // Store the errors in a session variable so they can be accessed on the signup page
    $_SESSION['registration_errors'] = $errors;
    // Redirect back to the signup page
    header("Location: signup.html");
    exit();
} else {
    // If someone accesses this script directly (not through a form submission),
    // redirect them to the login page with a success flag
    header("Location: login.html?registered=1");
    exit();
}
?>
