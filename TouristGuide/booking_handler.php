<?php
session_start();
header('Content-Type: application/json');


$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "tourist_guide";
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}


$create_bookings_table = "CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    traveller_id INT NOT NULL,
    guide_id INT NOT NULL,
    booking_date DATE NOT NULL,
    duration_days INT DEFAULT 1,
    total_cost DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'accepted', 'rejected', 'completed', 'cancelled') DEFAULT 'pending',
    trip_details TEXT,
    cancellation_reason TEXT,
    cancelled_by ENUM('traveller', 'guide', 'admin') DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (traveller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (guide_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($create_bookings_table);


$add_cancellation_reason = "ALTER TABLE bookings 
    ADD COLUMN IF NOT EXISTS cancellation_reason TEXT,
    ADD COLUMN IF NOT EXISTS cancelled_by ENUM('traveller', 'guide', 'admin') DEFAULT NULL";
$conn->query($add_cancellation_reason);


$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'create_booking':
        createBooking($conn);
        break;
    case 'update_status':
        updateBookingStatus($conn);
        break;
    case 'cancel_booking':
        cancelBooking($conn);
        break;
    case 'get_bookings':
        getBookings($conn);
        break;
    case 'get_pending_count':
        getPendingCount($conn);
        break;
    case 'check_availability':
        checkAvailability($conn);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

$conn->close();

function createBooking($conn) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'traveller') {
        echo json_encode(['success' => false, 'message' => 'Please login as a traveller to book a guide']);
        return;
    }

    $traveller_id = $_SESSION['user_id'];
    $guide_id = intval($_POST['guide_id'] ?? 0);
    $booking_date = $_POST['booking_date'] ?? '';
    $duration_days = intval($_POST['duration_days'] ?? 1);
    $trip_details = $_POST['trip_details'] ?? '';


    if ($guide_id <= 0 || empty($booking_date) || $duration_days <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking details']);
        return;
    }


    $check_guide = $conn->prepare("SELECT id FROM users WHERE id = ? AND user_type = 'guide'");
    $check_guide->bind_param("i", $guide_id);
    $check_guide->execute();
    if ($check_guide->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Guide not found']);
        return;
    }


    $availability = checkGuideAvailability($conn, $guide_id, $booking_date, $duration_days);
    if (!$availability['available']) {
        echo json_encode(['success' => false, 'message' => 'Guide is not available for the selected dates']);
        return;
    }


    $charge_query = $conn->prepare("SELECT daily_charge FROM guides WHERE user_id = ?");
    $charge_query->bind_param("i", $guide_id);
    $charge_query->execute();
    $charge_result = $charge_query->get_result();
    $daily_charge = 50; 
    if ($charge_result->num_rows > 0) {
        $daily_charge = $charge_result->fetch_assoc()['daily_charge'];
    }
    $total_cost = $daily_charge * $duration_days;

    
    $stmt = $conn->prepare("INSERT INTO bookings (traveller_id, guide_id, booking_date, duration_days, total_cost, trip_details, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iisids", $traveller_id, $guide_id, $booking_date, $duration_days, $total_cost, $trip_details);
    
    if ($stmt->execute()) {
        $booking_id = $conn->insert_id;
        echo json_encode([
            'success' => true, 
            'message' => 'Booking request sent successfully! Waiting for guide approval.',
            'booking_id' => $booking_id
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create booking']);
    }
}

function checkGuideAvailability($conn, $guide_id, $start_date, $duration_days) {
    
    $end_date = date('Y-m-d', strtotime($start_date . ' + ' . ($duration_days - 1) . ' days'));
    
    
    $check = $conn->prepare("
        SELECT COUNT(*) as conflicts 
        FROM bookings 
        WHERE guide_id = ? 
        AND status = 'accepted' 
        AND (
            (booking_date <= ? AND DATE_ADD(booking_date, INTERVAL duration_days - 1 DAY) >= ?)
            OR (booking_date <= ? AND DATE_ADD(booking_date, INTERVAL duration_days - 1 DAY) >= ?)
            OR (booking_date >= ? AND booking_date <= ?)
        )
    ");
    $check->bind_param("issssss", $guide_id, $end_date, $start_date, $start_date, $start_date, $start_date, $end_date);
    $check->execute();
    $result = $check->get_result()->fetch_assoc();
    
    return ['available' => $result['conflicts'] == 0];
}

function checkAvailability($conn) {
    $guide_id = intval($_GET['guide_id'] ?? 0);
    $booking_date = $_GET['booking_date'] ?? '';
    $duration_days = intval($_GET['duration_days'] ?? 1);

    if ($guide_id <= 0 || empty($booking_date)) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        return;
    }

    $availability = checkGuideAvailability($conn, $guide_id, $booking_date, $duration_days);
    echo json_encode(['success' => true, 'available' => $availability['available']]);
}

function updateBookingStatus($conn) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
        echo json_encode(['success' => false, 'message' => 'Only guides can update booking status']);
        return;
    }

    $booking_id = intval($_POST['booking_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $guide_id = $_SESSION['user_id'];

    if (!in_array($status, ['accepted', 'rejected', 'completed'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        return;
    }

    
    $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ? AND guide_id = ?");
    $stmt->bind_param("sii", $status, $booking_id, $guide_id);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = $status === 'accepted' ? 'Booking accepted successfully!' : 
                   ($status === 'rejected' ? 'Booking rejected' : 'Booking marked as completed');
        echo json_encode(['success' => true, 'message' => $message]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update booking']);
    }
}

function getBookings($conn) {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        return;
    }

    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];

    if ($user_type === 'guide') {
        
        $sql = "SELECT b.*, 
                u.username as traveller_name, 
                u.email as traveller_email,
                u.gender as traveller_gender
                FROM bookings b
                JOIN users u ON b.traveller_id = u.id
                WHERE b.guide_id = ?
                ORDER BY 
                    CASE 
                        WHEN b.status = 'pending' THEN 1
                        WHEN b.status = 'accepted' THEN 2
                        ELSE 3
                    END,
                    b.created_at DESC";
    } else {
        
        $sql = "SELECT b.*, 
                u.username as guide_name, 
                u.email as guide_email,
                u.gender as guide_gender,
                u.profile_pic as guide_profile_pic,
                g.phone as guide_phone,
                g.city as guide_city,
                g.specialization as guide_specialization
                FROM bookings b
                JOIN users u ON b.guide_id = u.id
                LEFT JOIN guides g ON u.id = g.user_id
                WHERE b.traveller_id = ?
                ORDER BY 
                    CASE 
                        WHEN b.status = 'pending' THEN 1
                        WHEN b.status = 'accepted' THEN 2
                        ELSE 3
                    END,
                    b.created_at DESC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $bookings = [];
    while ($row = $result->fetch_assoc()) {
        $bookings[] = $row;
    }

    echo json_encode(['success' => true, 'bookings' => $bookings]);
}

function getPendingCount($conn) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'guide') {
        echo json_encode(['success' => false, 'count' => 0]);
        return;
    }

    $guide_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM bookings WHERE guide_id = ? AND status = 'pending'");
    $stmt->bind_param("i", $guide_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    echo json_encode(['success' => true, 'count' => $result['count']]);
}

function cancelBooking($conn) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'traveller') {
        echo json_encode(['success' => false, 'message' => 'Only travellers can cancel their bookings']);
        return;
    }

    $booking_id = intval($_POST['booking_id'] ?? 0);
    $cancellation_reason = trim($_POST['cancellation_reason'] ?? '');
    $traveller_id = $_SESSION['user_id'];

    if ($booking_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
        return;
    }

    if (empty($cancellation_reason)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a reason for cancellation']);
        return;
    }

    
    $check_stmt = $conn->prepare("SELECT status, guide_id FROM bookings WHERE id = ? AND traveller_id = ?");
    $check_stmt->bind_param("ii", $booking_id, $traveller_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Booking not found or does not belong to you']);
        return;
    }

    $booking = $result->fetch_assoc();
    $previous_status = $booking['status'];

    
    if (!in_array($booking['status'], ['pending', 'accepted'])) {
        echo json_encode(['success' => false, 'message' => 'This booking cannot be cancelled']);
        return;
    }

    
    $update_stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled', cancellation_reason = ?, cancelled_by = 'traveller' WHERE id = ?");
    $update_stmt->bind_param("si", $cancellation_reason, $booking_id);
    
    if ($update_stmt->execute()) {
        
        $notification_sent = false;
        if ($previous_status === 'accepted') {
         
            $notification_sent = true;
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Booking cancelled successfully',
            'was_accepted' => $previous_status === 'accepted',
            'notification_sent' => $notification_sent
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to cancel booking']);
    }
}
?>
