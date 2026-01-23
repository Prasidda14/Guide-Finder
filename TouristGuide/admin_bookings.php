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

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_status') {
        $booking_id = intval($_POST['booking_id']);
        $new_status = $_POST['status'];
        
        if (in_array($new_status, ['pending', 'accepted', 'rejected', 'completed', 'cancelled'])) {
            $update_query = "UPDATE bookings SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $new_status, $booking_id);
            
            if ($stmt->execute()) {
                $success_message = "Booking status updated to " . strtoupper($new_status) . " successfully!";
            } else {
                $error_message = "Failed to update booking status.";
            }
            $stmt->close();
        }
    } elseif ($_POST['action'] === 'delete_booking') {
        $booking_id = intval($_POST['booking_id']);
        
        $delete_query = "DELETE FROM bookings WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $booking_id);
        
        if ($stmt->execute()) {
            $success_message = "Booking deleted successfully!";
        } else {
            $error_message = "Failed to delete booking.";
        }
        $stmt->close();
    }
}

// Get filter
$filter = $_GET['filter'] ?? 'all';
$where_clause = "";
if ($filter !== 'all') {
    $where_clause = "WHERE b.status = '" . $conn->real_escape_string($filter) . "'";
}

// Get all bookings with related data
$query = "
    SELECT 
        b.*,
        t.username as traveller_name,
        t.email as traveller_email,
        t.gender as traveller_gender,
        g_user.username as guide_name,
        g_user.email as guide_email,
        g_user.gender as guide_gender,
        g_profile.city as guide_city,
        g_profile.specialization as guide_specialization,
        g_profile.daily_charge as guide_daily_charge,
        g_profile.phone as guide_phone
    FROM bookings b
    JOIN users t ON b.traveller_id = t.id
    JOIN users g_user ON b.guide_id = g_user.id
    LEFT JOIN guides g_profile ON g_user.id = g_profile.user_id
    $where_clause
    ORDER BY 
        CASE 
            WHEN b.status = 'pending' THEN 1
            WHEN b.status = 'accepted' THEN 2
            WHEN b.status = 'completed' THEN 3
            WHEN b.status = 'cancelled' THEN 4
            WHEN b.status = 'rejected' THEN 5
            ELSE 6
        END,
        b.created_at DESC
";

$result = $conn->query($query);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Management - Admin Panel</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        /* Booking-specific styles */

        .filters {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-btn {
            padding: 10px 20px;
            border: 2px solid #667eea;
            background: white;
            color: #667eea;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }

        .filter-btn:hover, .filter-btn.active {
            background: #667eea;
            color: white;
        }

        .bookings-grid {
            display: grid;
            gap: 20px;
        }

        .booking-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .booking-card:hover {
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #dee2e6;
        }

        .booking-id {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }

        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pending {
            background: #ffc107;
            color: #000;
        }

        .status-accepted {
            background: #28a745;
            color: white;
        }

        .status-rejected {
            background: #dc3545;
            color: white;
        }

        .status-completed {
            background: #17a2b8;
            color: white;
        }

        .status-cancelled {
            background: #6c757d;
            color: white;
        }

        .booking-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-section {
            background: white;
            padding: 15px;
            border-radius: 8px;
        }

        .detail-section h3 {
            color: #667eea;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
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
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-approve {
            background: #28a745;
            color: white;
        }

        .btn-approve:hover {
            background: #218838;
        }

        .btn-reject {
            background: #dc3545;
            color: white;
        }

        .btn-reject:hover {
            background: #c82333;
        }

        .btn-complete {
            background: #17a2b8;
            color: white;
        }

        .btn-complete:hover {
            background: #138496;
        }

        .btn-delete {
            background: #6c757d;
            color: white;
        }

        .btn-delete:hover {
            background: #5a6268;
        }

        .trip-details {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
        }

        .trip-details h4 {
            color: #667eea;
            margin-bottom: 10px;
        }

        .no-bookings {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-bookings h2 {
            margin-bottom: 10px;
            color: #999;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 Booking Management</h1>
            <a href="admin_panel.php" class="back-btn">← Back to Dashboard</a>
        </div>

        <div class="content">
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <div class="filters">
                <a href="?filter=all" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">All Bookings</a>
                <a href="?filter=pending" class="filter-btn <?php echo $filter === 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="?filter=accepted" class="filter-btn <?php echo $filter === 'accepted' ? 'active' : ''; ?>">Accepted</a>
                <a href="?filter=completed" class="filter-btn <?php echo $filter === 'completed' ? 'active' : ''; ?>">Completed</a>
                <a href="?filter=rejected" class="filter-btn <?php echo $filter === 'rejected' ? 'active' : ''; ?>">Rejected</a>
                <a href="?filter=cancelled" class="filter-btn <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
            </div>

            <div class="bookings-grid">
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($booking = $result->fetch_assoc()): ?>
                        <div class="booking-card">
                            <div class="booking-header">
                                <div class="booking-id">Booking #<?php echo $booking['id']; ?></div>
                                <span class="status-badge status-<?php echo $booking['status']; ?>">
                                    <?php echo strtoupper($booking['status']); ?>
                                </span>
                            </div>

                            <div class="booking-details">
                                <div class="detail-section">
                                    <h3>👤 Traveller Information</h3>
                                    <div class="detail-row">
                                        <span class="detail-label">Name:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['traveller_name']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Email:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['traveller_email']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Gender:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['traveller_gender'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">ID:</span>
                                        <span class="detail-value">#<?php echo $booking['traveller_id']; ?></span>
                                    </div>
                                </div>

                                <div class="detail-section">
                                    <h3>🗺️ Guide Information</h3>
                                    <div class="detail-row">
                                        <span class="detail-label">Name:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['guide_name']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Email:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['guide_email']); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">City:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['guide_city'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Specialization:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['guide_specialization'] ?? 'N/A'); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Phone:</span>
                                        <span class="detail-value"><?php echo htmlspecialchars($booking['guide_phone'] ?? 'N/A'); ?></span>
                                    </div>
                                </div>

                                <div class="detail-section">
                                    <h3>📅 Booking Details</h3>
                                    <div class="detail-row">
                                        <span class="detail-label">Booking Date:</span>
                                        <span class="detail-value"><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Duration:</span>
                                        <span class="detail-value"><?php echo $booking['duration_days']; ?> day(s)</span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Daily Rate:</span>
                                        <span class="detail-value">$<?php echo number_format($booking['guide_daily_charge'] ?? 0, 2); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Total Cost:</span>
                                        <span class="detail-value"><strong>$<?php echo number_format($booking['total_cost'], 2); ?></strong></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Created:</span>
                                        <span class="detail-value"><?php echo date('M d, Y H:i', strtotime($booking['created_at'])); ?></span>
                                    </div>
                                    <div class="detail-row">
                                        <span class="detail-label">Last Updated:</span>
                                        <span class="detail-value"><?php echo date('M d, Y H:i', strtotime($booking['updated_at'])); ?></span>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($booking['trip_details'])): ?>
                                <div class="trip-details">
                                    <h4>📝 Trip Details:</h4>
                                    <p><?php echo nl2br(htmlspecialchars($booking['trip_details'])); ?></p>
                                </div>
                            <?php endif; ?>

                            <div class="actions">
                                <?php if ($booking['status'] !== 'accepted'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="updateBookingStatus(<?php echo $booking['id']; ?>, 'accepted', event)">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <input type="hidden" name="status" value="accepted">
                                        <button type="submit" class="btn btn-approve">
                                            ✓ Approve
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($booking['status'] !== 'rejected'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="updateBookingStatus(<?php echo $booking['id']; ?>, 'rejected', event)">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn btn-reject">
                                            ✗ Reject
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($booking['status'] === 'accepted'): ?>
                                    <form method="POST" style="display: inline;" onsubmit="updateBookingStatus(<?php echo $booking['id']; ?>, 'completed', event)">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit" class="btn btn-complete">
                                            ✓ Mark Complete
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form method="POST" style="display: inline;" onsubmit="deleteBooking(<?php echo $booking['id']; ?>, event)">
                                    <input type="hidden" name="action" value="delete_booking">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" class="btn btn-delete">
                                        🗑️ Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-bookings">
                        <h2>📭 No Bookings Found</h2>
                        <p>There are no bookings matching your filter criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<script>
function updateBookingStatus(bookingId, status, event) {
    event.preventDefault();
    
    const confirmMessages = {
        'accepted': {
            title: 'Approve Booking',
            message: 'Are you sure you want to approve this booking?',
            type: 'info'
        },
        'rejected': {
            title: 'Reject Booking',
            message: 'Are you sure you want to reject this booking?',
            type: 'danger'
        },
        'completed': {
            title: 'Mark as Completed',
            message: 'Mark this booking as completed?',
            type: 'info'
        }
    };
    
    const config = confirmMessages[status];
    
    showConfirm({
        title: config.title,
        message: config.message,
        type: config.type,
        confirmClass: status === 'rejected' ? 'danger' : 'primary',
        confirmText: status === 'rejected' ? 'Reject' : 'Confirm',
        cancelText: 'Cancel'
    }).then(confirmed => {
        if (confirmed) {
            const form = event.target.closest('form');
            form.submit();
        }
    });
}

function deleteBooking(bookingId, event) {
    event.preventDefault();
    
    showConfirm({
        title: 'Delete Booking',
        message: 'Are you sure you want to delete this booking? This action cannot be undone.',
        type: 'danger',
        confirmClass: 'danger',
        confirmText: 'Delete',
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
