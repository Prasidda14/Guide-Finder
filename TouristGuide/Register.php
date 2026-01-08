<?php
session_start();

// Database configuration - adjust these according to your setup
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tourist_guide";

// Create connection without database first
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if (!$conn->query($sql)) {
    die("Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db($dbname);

// Create users table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    username VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('traveller', 'guide') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($create_table)) {
    die("Error creating table: " . $conn->error);
}

$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $user_name = $_POST['username'];
    $dob = $_POST['dob'];
    $user_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = $_POST['user_type'];
    
    // Validation
    if (empty($email) || empty($user_name) || empty($dob) || empty($user_password) || empty($confirm_password) || empty($user_type)) {
        $error_message = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format!";
    } elseif ($user_password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    } elseif (strlen($user_password) < 6) {
        $error_message = "Password must be at least 6 characters long!";
    } else {
        // Check if email already exists
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $result = $check_email->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = "Email already registered!";
        } else {
            // Save password in plain text
            $plain_password = $user_password;
            // If password is a number, cast to int, else keep as string
            if (is_numeric($plain_password)) {
                $plain_password = (string)intval($plain_password);
            }
            // Insert user into database
            $stmt = $conn->prepare("INSERT INTO users (email, username, dob, password, user_type) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $email, $user_name, $dob, $plain_password, $user_type);
            
            if ($stmt->execute()) {
                $success_message = "Registration successful! You can now login.";
                // Redirect to login page after 1 second
                header("refresh:1;url=Login.php");
            } else {
                $error_message = "Error: " . $stmt->error;
            }
            
            $stmt->close();
        }
        $check_email->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Tourist Guide</title>
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/register.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="page-main">
        <div class="register-container">
        <h2>Create Account</h2>
        
        <?php if (!empty($error_message)): ?>
            <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="message success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="Enter your email">
            </div>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required placeholder="Choose a username">
            </div>
            
            <div class="form-group">
                <label for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter password (min 6 characters)">
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
            </div>
            
            <div class="form-group">
                <label>I want to register as:</label>
                <div class="radio-group">
                    <div class="radio-option">
                        <input type="radio" id="traveller" name="user_type" value="traveller" required>
                        <label for="traveller">Traveller</label>
                    </div>
                    <div class="radio-option">
                        <input type="radio" id="guide" name="user_type" value="guide" required>
                        <label for="guide">Guide</label>
                    </div>
                </div>
            </div>
            
            <button type="submit" class="btn-register">Register</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="Login.php">Login here</a>
        </div>
        </div>
    </main>
</body>
</html>
