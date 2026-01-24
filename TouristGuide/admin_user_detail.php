<?php
session_start();


if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true || $_SESSION['email'] !== 'prasidda@gmail.com') {
    header("Location: Login.php");
    exit;
}


$user_id = intval($_GET['id'] ?? 0);
if ($user_id <= 0) {
    header("Location: admin_users.php");
    exit;
}


$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tourist_guide";
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}


$query = "
    SELECT 
        u.*,
        g.id as guide_profile_id,
        g.city as guide_city,
        g.specialization as guide_specialization,
        g.daily_charge as guide_daily_charge,
        u.phone as user_phone,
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
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin_user_details.css">

   
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👤 User Details</h1>
            <a href="admin_users.php" class="back-btn">← Back to Users</a>
        </div>

        <div class="content">
            <div class="user-header">
                <?php if (!empty($user['profile_pic'])): 
                    
                    $profile_pic_path = $user['profile_pic'];
                    if (!str_contains($profile_pic_path, 'uploads/') && !str_contains($profile_pic_path, 'img/')) {
                        $profile_pic_path = 'uploads/profile_pics/' . $profile_pic_path;
                    }
                ?>
                    <img src="<?php echo htmlspecialchars($profile_pic_path); ?>" alt="Profile" class="profile-pic-large">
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
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></span>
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
                            <span class="detail-value"><?php echo htmlspecialchars($user['user_phone'] ?? $user['phone'] ?? 'Not provided'); ?></span>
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
            <!-- <div class="raw-data">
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
            </div> -->
        </div>
    </div>
</body>
</html>
