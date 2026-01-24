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

$success_message = "";
$error_message = "";

// Handle user deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_user') {
        $user_id = intval($_POST['user_id']);
        
        // Delete user (cascade will handle guides and bookings)
        $delete_query = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $success_message = "User deleted successfully!";
        } else {
            $error_message = "Failed to delete user: " . $conn->error;
        }
        $stmt->close();
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

$where_clauses = [];
if ($filter !== 'all') {
    $where_clauses[] = "user_type = '" . $conn->real_escape_string($filter) . "'";
}
if (!empty($search)) {
    $search_term = $conn->real_escape_string($search);
    $where_clauses[] = "(u.username LIKE '%$search_term%' OR u.email LIKE '%$search_term%' OR u.id LIKE '%$search_term%')";
}

$where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Get all users
$query = "
    SELECT 
        u.*,
        g.city as guide_city,
        g.specialization as guide_specialization,
        g.daily_charge as guide_daily_charge,
        g.phone as guide_phone,
        g.experience_years as guide_experience,
        g.languages as guide_languages,
        g.rating as guide_rating,
        g.total_tours as guide_total_tours
    FROM users u
    LEFT JOIN guides g ON u.id = g.user_id
    $where_sql
    ORDER BY u.created_at DESC
";

$result = $conn->query($query);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Admin Panel</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin_users.css">
    <link rel="stylesheet" href="css/notifications.css">
     
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👥 User Management</h1>
            <div class="header-actions">
                <a href="admin_create_user.php" class="add-btn">➕ Create New User</a>
                <a href="admin_panel.php" class="back-btn">← Back to Dashboard</a>
            </div>
        </div>

        <div class="content">
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <div class="controls">
                <div class="filters">
                    <a href="?filter=all<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                       class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All Users</a>
                    <a href="?filter=traveller<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                       class="filter-btn <?php echo $filter === 'traveller' ? 'active' : ''; ?>">Travellers</a>
                    <a href="?filter=guide<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" 
                       class="filter-btn <?php echo $filter === 'guide' ? 'active' : ''; ?>">Guides</a>
                </div>

                <form method="GET" class="search-box">
                    <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                    <input type="text" name="search" class="search-input" 
                           placeholder="Search by name, email, or ID..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="search-btn">🔍 Search</button>
                </form>
            </div>

            <?php if ($result && $result->num_rows > 0): ?>
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>Type</th>
                            <th>DOB</th>
                            <th>Gender</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $user['id']; ?></strong></td>
                                <td>
                                    <div class="user-info">
                                        <?php if (!empty($user['profile_pic'])): ?>
                                            <?php 
                                                // Handle both full paths and filenames
                                                $pic_path = $user['profile_pic'];
                                                if (strpos($pic_path, 'uploads/') === false && strpos($pic_path, 'img/') === false) {
                                                    $pic_path = 'uploads/profile_pics/' . $pic_path;
                                                }
                                            ?>
                                            <img src="<?php echo htmlspecialchars($pic_path); ?>" 
                                                 alt="Profile" class="profile-pic">
                                        <?php else: ?>
                                            <div class="profile-pic" style="background: #667eea; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                                                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                        <span><?php echo htmlspecialchars($user['username']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <span class="user-type-badge badge-<?php echo $user['user_type']; ?>">
                                        <?php echo ucfirst($user['user_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['dob'])); ?></td>
                                <td><?php echo ucfirst($user['gender'] ?? 'N/A'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <a href="admin_user_detail.php?id=<?php echo $user['id']; ?>" 
                                       class="btn btn-view">👁️ View</a>
                                    <form method="POST" style="display: inline;" onsubmit="deleteUser(<?php echo $user['id']; ?>, '<?php echo addslashes($user['username']); ?>', event)">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" class="btn btn-delete">
                                            🗑️ Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-users">
                    <h2>👤 No Users Found</h2>
                    <p>There are no users matching your criteria.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

<script>
function deleteUser(userId, username, event) {
    event.preventDefault();
    
    showConfirm({
        title: 'Delete User',
        message: `Are you sure you want to delete user "${username}"? This will also delete all their bookings and guide profile if applicable. This action cannot be undone.`,
        type: 'danger',
        confirmClass: 'danger',
        confirmText: 'Delete User',
        cancelText: 'Cancel'
    }).then(confirmed => {
        if (confirmed) {
            const form = event.target.closest('form');
            form.submit();
        }
    });
}

// Show success or error messages from server
<?php if ($success_message): ?>
showSuccess('<?php echo addslashes($success_message); ?>', 'Success');
<?php endif; ?>

<?php if ($error_message): ?>
showError('<?php echo addslashes($error_message); ?>', 'Error');
<?php endif; ?>
</script>
<script src="js/notifications.js"></script>
</body>
</html>
