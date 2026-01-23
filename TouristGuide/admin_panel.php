<?php
session_start();

// Admin authentication check
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true || $_SESSION['email'] !== 'prasidda@gmail.com') {
    header("Location: Login.php");
    exit;
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tourist_guide";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get statistics
$total_users_query = "SELECT COUNT(*) as count FROM users";
$total_users = $conn->query($total_users_query)->fetch_assoc()['count'];

$total_bookings_query = "SELECT COUNT(*) as count FROM bookings";
$total_bookings = $conn->query($total_bookings_query)->fetch_assoc()['count'];

$pending_bookings_query = "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'";
$pending_bookings = $conn->query($pending_bookings_query)->fetch_assoc()['count'];

$travellers_query = "SELECT COUNT(*) as count FROM users WHERE user_type = 'traveller'";
$total_travellers = $conn->query($travellers_query)->fetch_assoc()['count'];

$guides_query = "SELECT COUNT(*) as count FROM users WHERE user_type = 'guide'";
$total_guides = $conn->query($guides_query)->fetch_assoc()['count'];

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Tourist Guide System</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/notifications.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🛡️ Admin Control Panel</h1>
            <div class="admin-info">
                <span><strong>Welcome, Admin</strong> (<?php echo htmlspecialchars($_SESSION['email']); ?>)</span>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="number"><?php echo $total_users; ?></div>
                <div class="label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $total_travellers; ?></div>
                <div class="label">Travellers</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $total_guides; ?></div>
                <div class="label">Guides</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $total_bookings; ?></div>
                <div class="label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="number"><?php echo $pending_bookings; ?></div>
                <div class="label">Pending Bookings</div>
            </div>
        </div>

        <div class="navigation">
            <a href="admin_users.php" class="nav-card">
                <h3>👥 User Management</h3>
                <p>View, create, edit, and delete users</p>
            </a>
            <a href="admin_bookings.php" class="nav-card">
                <h3>📋 Booking Management
                    <?php if ($pending_bookings > 0): ?>
                        <span class="badge"><?php echo $pending_bookings; ?></span>
                    <?php endif; ?>
                </h3>
                <p>Manage all bookings, approve or reject requests</p>
            </a>
        </div>
    </div>
    
    <div class="logout-container">
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>

<script src="js/notifications.js"></script>
</body>
</html>
