<?php
session_start();

// Admin authentication check
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true || $_SESSION['email'] !== 'prasidda@gmail.com') {
    header("Location: Login.php");
    exit;
}

// Get user ID
$user_id = intval($_GET['id'] ?? 0);
if ($user_id <= 0) {
    header("Location: admin_users.php");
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

// Get user details
$query = "
    SELECT 
        u.*,
        g.id as guide_profile_id,
        g.city as guide_city,
        g.specialization as guide_specialization,
        g.daily_charge as guide_daily_charge,
        g.phone as guide_phone,
        g.experience_years as guide_experience,
        g.languages as guide_languages,
        g.bio as guide_bio,
        g.rating as guide_rating,
        g.total_tours as guide_total_tours,
        g.created_at as guide_created_at,
        g.updated_at as guide_updated_at
    FROM users u
    LEFT JOIN guides g ON u.id = g.user_id
    WHERE u.id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: admin_users.php");
    exit;
}

$user = $result->fetch_assoc();

// Get user's bookings
$bookings_query = "";
if ($user['user_type'] === 'guide') {
    $bookings_query = "
        SELECT b.*, 
               t.username as other_user_name, 
               t.email as other_user_email
        FROM bookings b
        JOIN users t ON b.traveller_id = t.id
        WHERE b.guide_id = ?
        ORDER BY b.created_at DESC
    ";
} else {
    $bookings_query = "
        SELECT b.*, 
               g_user.username as other_user_name, 
               g_user.email as other_user_email
        FROM bookings b
        JOIN users g_user ON b.guide_id = g_user.id
        WHERE b.traveller_id = ?
        ORDER BY b.created_at DESC
    ";
}

$bookings_stmt = $conn->prepare($bookings_query);
$bookings_stmt->bind_param("i", $user_id);
$bookings_stmt->execute();
$bookings_result = $bookings_stmt->get_result();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Details - <?php echo htmlspecialchars($user['username']); ?></title>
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

        .back-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border: 2px solid white;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: white;
            color: #667eea;
        }

        .content {
            padding: 30px;
        }

        .user-header {
            display: flex;
            align-items: center;
            gap: 25px;
            margin-bottom: 30px;
            padding: 25px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .profile-pic-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #667eea;
        }

        .profile-placeholder {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
            border: 5px solid #667eea;
        }

        .user-info-header {
            flex: 1;
        }

        .user-info-header h2 {
            color: #333;
            margin-bottom: 10px;
            font-size: 32px;
        }

        .user-type-badge {
            display: inline-block;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .badge-traveller {
            background: #17a2b8;
            color: white;
        }

        .badge-guide {
            background: #28a745;
            color: white;
        }

        .sections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .section-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        .section-card h3 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #667eea;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #666;
        }

        .detail-value {
            color: #333;
            font-weight: 500;
            text-align: right;
            max-width: 60%;
            word-wrap: break-word;
        }

        .raw-data {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 20px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 13px;
            overflow-x: auto;
            margin-top: 20px;
        }

        .raw-data h3 {
            color: #f8f8f2;
            margin-bottom: 15px;
        }

        .raw-data pre {
            margin: 0;
            white-space: pre-wrap;
            word-wrap: break-word;
        }

        .bookings-section {
            margin-top: 30px;
        }

        .bookings-section h3 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 24px;
        }

        .booking-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }

        .booking-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pending { background: #ffc107; color: #000; }
        .status-accepted { background: #28a745; color: white; }
        .status-rejected { background: #dc3545; color: white; }
        .status-completed { background: #17a2b8; color: white; }
        .status-cancelled { background: #6c757d; color: white; }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👤 User Details</h1>
            <a href="admin_users.php" class="back-btn">← Back to Users</a>
        </div>

        <div class="content">
            <div class="user-header">
                <?php if (!empty($user['profile_pic'])): ?>
                    <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="Profile" class="profile-pic-large">
                <?php else: ?>
                    <div class="profile-placeholder">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                
                <div class="user-info-header">
                    <h2><?php echo htmlspecialchars($user['username']); ?></h2>
                    <span class="user-type-badge badge-<?php echo $user['user_type']; ?>">
                        <?php echo ucfirst($user['user_type']); ?>
                    </span>
                    <div style="color: #666; font-size: 16px;">
                        📧 <?php echo htmlspecialchars($user['email']); ?>
                    </div>
                </div>
            </div>

            <div class="sections-grid">
                <!-- Basic User Information -->
                <div class="section-card">
                    <h3>📋 Basic Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">User ID:</span>
                        <span class="detail-value">#<?php echo $user['id']; ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Username:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['username']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Password:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['password']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Date of Birth:</span>
                        <span class="detail-value"><?php echo date('F d, Y', strtotime($user['dob'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Gender:</span>
                        <span class="detail-value"><?php echo ucfirst($user['gender'] ?? 'Not specified'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">User Type:</span>
                        <span class="detail-value"><?php echo ucfirst($user['user_type']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Profile Picture:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['profile_pic'] ?? 'None'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Account Created:</span>
                        <span class="detail-value"><?php echo date('M d, Y H:i:s', strtotime($user['created_at'])); ?></span>
                    </div>
                </div>

                <?php if ($user['user_type'] === 'guide' && $user['guide_profile_id']): ?>
                    <!-- Guide Profile Information -->
                    <div class="section-card">
                        <h3>🗺️ Guide Profile</h3>
                        <div class="detail-row">
                            <span class="detail-label">Guide Profile ID:</span>
                            <span class="detail-value">#<?php echo $user['guide_profile_id']; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">City:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($user['guide_city']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Specialization:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($user['guide_specialization']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Daily Charge:</span>
                            <span class="detail-value">$<?php echo number_format($user['guide_daily_charge'], 2); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Phone:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($user['guide_phone']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Experience:</span>
                            <span class="detail-value"><?php echo $user['guide_experience']; ?> years</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Languages:</span>
                            <span class="detail-value"><?php echo htmlspecialchars($user['guide_languages']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Rating:</span>
                            <span class="detail-value">⭐ <?php echo number_format($user['guide_rating'], 2); ?>/5.00</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Total Tours:</span>
                            <span class="detail-value"><?php echo $user['guide_total_tours']; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Profile Created:</span>
                            <span class="detail-value"><?php echo date('M d, Y H:i:s', strtotime($user['guide_created_at'])); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Last Updated:</span>
                            <span class="detail-value"><?php echo date('M d, Y H:i:s', strtotime($user['guide_updated_at'])); ?></span>
                        </div>
                    </div>

                    <div class="section-card" style="grid-column: 1 / -1;">
                        <h3>📝 Guide Bio</h3>
                        <p style="padding: 10px 0; color: #333; line-height: 1.6;">
                            <?php echo nl2br(htmlspecialchars($user['guide_bio'])); ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- User's Bookings -->
            <div class="bookings-section">
                <h3>📋 Booking History (<?php echo $bookings_result->num_rows; ?> total)</h3>
                <?php if ($bookings_result->num_rows > 0): ?>
                    <?php while ($booking = $bookings_result->fetch_assoc()): ?>
                        <div class="booking-item">
                            <div class="booking-item-header">
                                <strong>Booking #<?php echo $booking['id']; ?></strong>
                                <span class="status-badge status-<?php echo $booking['status']; ?>">
                                    <?php echo strtoupper($booking['status']); ?>
                                </span>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; font-size: 14px;">
                                <div>
                                    <strong><?php echo $user['user_type'] === 'guide' ? 'Traveller' : 'Guide'; ?>:</strong>
                                    <?php echo htmlspecialchars($booking['other_user_name']); ?>
                                </div>
                                <div>
                                    <strong>Date:</strong> <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                </div>
                                <div>
                                    <strong>Duration:</strong> <?php echo $booking['duration_days']; ?> day(s)
                                </div>
                                <div>
                                    <strong>Cost:</strong> $<?php echo number_format($booking['total_cost'], 2); ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-data">No bookings found for this user.</div>
                <?php endif; ?>
            </div>

            <!-- Raw Database Data -->
            <div class="raw-data">
                <h3>🔍 Raw Database Data (All Fields)</h3>
                <pre><?php 
                    echo "=== USERS TABLE DATA ===\n";
                    foreach ($user as $key => $value) {
                        if (!str_starts_with($key, 'guide_')) {
                            printf("%-20s : %s\n", $key, $value ?? 'NULL');
                        }
                    }
                    
                    if ($user['user_type'] === 'guide' && $user['guide_profile_id']) {
                        echo "\n=== GUIDES TABLE DATA ===\n";
                        foreach ($user as $key => $value) {
                            if (str_starts_with($key, 'guide_')) {
                                printf("%-20s : %s\n", $key, $value ?? 'NULL');
                            }
                        }
                    }
                ?></pre>
            </div>
        </div>
    </div>
</body>
</html>
