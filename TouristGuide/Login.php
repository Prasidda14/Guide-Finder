<?php
session_start();

// Database configuration - adjust if needed
$servername = "localhost";
$dbUsername = "root";
$dbPassword = "";
$dbname = "tourist_guide";

// Create connection without selecting DB first
$conn = new mysqli($servername, $dbUsername, $dbPassword);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if missing
if (!$conn->query("CREATE DATABASE IF NOT EXISTS $dbname")) {
    die("Error creating database: " . $conn->error);
}

// Select database
$conn->select_db($dbname);

// Ensure users table exists (same structure as register)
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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error_message = "Email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, email, password, user_type FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        // Check for admin login first
        if ($email === 'prasidda@gmail.com' && $password === 'Prasidda@Admin') {
            // Admin login
            $_SESSION['user_id'] = 0; // Special ID for admin
            $_SESSION['username'] = 'Admin';
            $_SESSION['email'] = $email;
            $_SESSION['user_type'] = 'admin';
            $_SESSION['is_admin'] = true;
            
            header("Location: admin_panel.php");
            exit;
        }
        
        if ($result->num_rows === 0) {
            $error_message = "Invalid email or password.";
        } else {
            $user = $result->fetch_assoc();
            // Compare plain text password
            if ($password !== $user['password']) {
                $error_message = "Invalid email or password.";
            } else {
                // Successful login
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['user_type'] = $user['user_type'];

                // Redirect based on user_type
                if ($user['user_type'] === 'traveller') {
                    header("Location: traveller_dashboard.php");
                } elseif ($user['user_type'] === 'guide') {
                    header("Location: guide_dashboard.php");
                } else {
                    header("Location: index.php");
                }
                exit;
            }
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Tourist Guide</title>
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="page-main">
        <div class="login-container">
            <h2>Welcome Back</h2>

            <?php if (!empty($error_message)): ?>
                <div class="message error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required placeholder="Enter your email">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter your password">
                </div>

                <button type="submit" class="btn-login">Log In</button>
            </form>

            <div class="register-link">
                New here? <a href="Register.php">Create an account</a>
            </div>
        </div>
    </main>
</body>
</html>
