<?php
// Email existence check (AJAX)
// Returns JSON: { exists: bool } or { error: string }

// Use centralized database configuration
require_once 'config.php';
$db = getDatabaseConnection();

// If connection fails, return a simple error JSON
if (!$db || $db->connect_error) {
    echo json_encode(['error' => 'Connection failed']);
    exit();
}

// Only accept POST with an 'email' field
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);

    // Validate email format early
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['exists' => false, 'error' => 'Invalid email format']);
        exit();
    }

    // Check if the email exists in the user table
    $sql = "SELECT Email FROM user WHERE Email = ?";
    $stmt = $db->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = ($result && $result->num_rows > 0);
        echo json_encode(['exists' => $exists]);
        $stmt->close();
    } else {
        echo json_encode(['error' => 'Query failed']);
    }
} else {
    echo json_encode(['error' => 'Invalid request']);
}

$db->close();
?>
