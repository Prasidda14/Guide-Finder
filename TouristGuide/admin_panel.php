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
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 600;
        }

        .header .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout-container {
            text-align: center;
            margin-top: 30px;
            padding-bottom: 20px;
        }

        .logout-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 15px 50px;
            border: 2px solid white;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .logout-btn:hover {
            background: white;
            color: #667eea;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 30px;
            background: #f8f9fa;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }

        .stat-card .label {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .navigation {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 30px;
        }

        .nav-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            border-radius: 10px;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .nav-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .nav-card h3 {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .nav-card p {
            font-size: 14px;
            opacity: 0.9;
        }

        .badge {
            background: #ff4757;
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 10px;
        }
    </style>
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

</body>
</html>
