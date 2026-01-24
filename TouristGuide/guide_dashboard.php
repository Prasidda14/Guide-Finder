<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'guide') {
    header('Location: Login.php');
    exit;
}
$username = $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guide Dashboard - Tourist Guide</title>
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/guide_dashboard.css">
    <link rel="stylesheet" href="css/notifications.css">
      
</head>
<body>
<?php include 'includes/header.php'; ?>
<main class="page-main">
    <div class="dashboard-container">
        <div class="dashboard-title">Welcome, Guide <?php echo htmlspecialchars($username); ?>!</div>
        <p class="dashboard-subtitle">Manage your bookings and guide requests</p>
        
        <div class="dashboard-section">
            <div class="section-header">
                <h2>Booking Requests</h2>
                <span class="notification-badge" id="pendingCount">0</span>
            </div>
            
            <div class="tabs">
                <button class="tab active" onclick="switchTab('pending')">Pending Requests</button>
                <button class="tab" onclick="switchTab('accepted')">Accepted Bookings</button>
                <button class="tab" onclick="switchTab('all')">All Bookings</button>
            </div>
            
            <div id="bookingsContainer" class="bookings-grid">
                <div class="loading">Loading bookings...</div>
            </div>
        </div>
    </div>
</main>

<script>
let allBookings = [];
let currentFilter = 'pending';

// Load bookings on page load
document.addEventListener('DOMContentLoaded', function() {
    loadBookings();
    // Auto-refresh every 30 seconds
    setInterval(loadBookings, 30000);
});

function loadBookings() {
    fetch('booking_handler.php?action=get_bookings')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allBookings = data.bookings;
                updatePendingCount();
                displayBookings(currentFilter);
            }
        })
        .catch(error => {
            console.error('Error loading bookings:', error);
            document.getElementById('bookingsContainer').innerHTML = '<div class="empty-state">Error loading bookings</div>';
        });
}

function updatePendingCount() {
    const pendingCount = allBookings.filter(b => b.status === 'pending').length;
    document.getElementById('pendingCount').textContent = pendingCount;
}

function switchTab(filter) {
    currentFilter = filter;
    document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
    event.target.classList.add('active');
    displayBookings(filter);
}

function displayBookings(filter) {
    let bookings = allBookings;
    
    if (filter === 'pending') {
        bookings = allBookings.filter(b => b.status === 'pending');
    } else if (filter === 'accepted') {
        bookings = allBookings.filter(b => b.status === 'accepted');
    }
    
    const container = document.getElementById('bookingsContainer');
    
    if (bookings.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <h3>No ${filter === 'all' ? '' : filter} bookings yet</h3>
                <p>Your booking requests will appear here</p>
            </div>
        `;
        return;
    }
    
    container.innerHTML = bookings.map(booking => createBookingCard(booking)).join('');
}

function createBookingCard(booking) {
    const endDate = new Date(booking.booking_date);
    endDate.setDate(endDate.getDate() + parseInt(booking.duration_days) - 1);
    
    const statusClass = `status-${booking.status}`;
    const cardClass = booking.status;
    
    let actions = '';
    if (booking.status === 'pending') {
        actions = `
            <div class="booking-actions">
                <button class="btn btn-accept" onclick="updateBookingStatus(${booking.id}, 'accepted')">
                    ✓ Accept Booking
                </button>
                <button class="btn btn-reject" onclick="updateBookingStatus(${booking.id}, 'rejected')">
                    ✗ Reject
                </button>
            </div>
        `;
    } else if (booking.status === 'accepted') {
        actions = `
            <div class="booking-actions">
                <button class="btn btn-complete" onclick="updateBookingStatus(${booking.id}, 'completed')">
                    Mark as Completed
                </button>
            </div>
        `;
    }
    
    return `
        <div class="booking-card ${cardClass}">
            <div class="booking-header">
                <div>
                    <div class="booking-traveller">${booking.traveller_name}</div>
                    <div style="color: #718096; font-size: 0.875rem; text-transform: capitalize;">
                        ${booking.traveller_gender || ''} ${booking.traveller_gender ? '•' : ''} ${booking.traveller_email}
                    </div>
                </div>
                <span class="booking-status ${statusClass}">${booking.status}</span>
            </div>
            
            <div class="booking-details">
                <div class="detail-item">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>${new Date(booking.booking_date).toLocaleDateString()} - ${endDate.toLocaleDateString()}</span>
                </div>
                <div class="detail-item">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span>${booking.duration_days} day${booking.duration_days > 1 ? 's' : ''}</span>
                </div>
                <div class="detail-item">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                    <span>$${parseFloat(booking.total_cost).toFixed(0)} USD</span>
                </div>
            </div>
            
            ${booking.trip_details ? `
                <div class="trip-details">
                    <strong>Trip Details:</strong><br>
                    ${booking.trip_details}
                </div>
            ` : ''}
            
            ${booking.status === 'cancelled' && booking.cancellation_reason ? `
                <div class="cancellation-notice">
                    <strong>⚠️ Cancelled by Traveller</strong>
                    <div style="margin-top: 0.5rem;"><strong>Reason:</strong> ${booking.cancellation_reason}</div>
                    ${booking.cancelled_by === 'traveller' ? '<div style="margin-top: 0.5rem; font-size: 0.875rem;"></div>' : ''}
                </div>
            ` : ''}
            
            ${actions}
        </div>
    `;
}

function updateBookingStatus(bookingId, status) {
    const confirmMessages = {
        'accepted': {
            title: 'Accept Booking',
            message: 'Are you sure you want to accept this booking?',
            type: 'info',
            confirmClass: 'primary'
        },
        'rejected': {
            title: 'Reject Booking',
            message: 'Are you sure you want to reject this booking?',
            type: 'danger',
            confirmClass: 'danger'
        },
        'completed': {
            title: 'Mark as Completed',
            message: 'Mark this booking as completed?',
            type: 'info',
            confirmClass: 'primary'
        }
    };
    
    const config = confirmMessages[status];
    
    showConfirm({
        title: config.title,
        message: config.message,
        type: config.type,
        confirmClass: config.confirmClass,
        confirmText: status === 'rejected' ? 'Reject' : 'Confirm',
        cancelText: 'Cancel'
    }).then(confirmed => {
        if (!confirmed) return;
        
        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('booking_id', bookingId);
        formData.append('status', status);
        
        fetch('booking_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (status === 'accepted') {
                    showSuccess(data.message, 'Booking Accepted');
                } else if (status === 'rejected') {
                    showInfo('Booking has been rejected', 'Booking Rejected');
                } else {
                    showSuccess(data.message, 'Status Updated');
                }
                loadBookings(); // Reload bookings
            } else {
                showError(data.message, 'Update Failed');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('An error occurred. Please try again.', 'Connection Error');
        });
    });
}
</script>
<script src="js/notifications.js"></script>
</body>
</html>
