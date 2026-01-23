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
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        .dashboard-container { max-width: 1200px; margin: 0 auto; padding: 2rem 1rem; background: #fff; border-radius: 10px; box-shadow: 0 6px 24px rgba(102,126,234,0.08); margin-top: 120px; }
        .dashboard-title { font-size: 2rem; margin-bottom: 0.5rem; color: #764ba2; }
        .dashboard-subtitle { color: #718096; margin-bottom: 2rem; }
        .dashboard-section { margin-bottom: 2rem; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .section-header h2 { margin: 0; color: #2d3748; }
        .notification-badge { background: #ff6b6b; color: white; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.875rem; font-weight: 600; }
        .bookings-grid { display: grid; gap: 1.5rem; }
        .booking-card { background: #f7fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.5rem; transition: transform 0.2s, box-shadow 0.2s; }
        .booking-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .booking-card.pending { border-left: 4px solid #f59e0b; }
        .booking-card.accepted { border-left: 4px solid #10b981; }
        .booking-card.rejected { border-left: 4px solid #ef4444; }
        .booking-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; }
        .booking-traveller { font-size: 1.25rem; font-weight: 600; color: #2d3748; }
        .booking-status { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.875rem; font-weight: 600; text-transform: uppercase; }
        .status-pending { background: #fef3c7; color: #f59e0b; }
        .status-accepted { background: #d1fae5; color: #10b981; }
        .status-rejected { background: #fee2e2; color: #ef4444; }
        .status-completed { background: #dbeafe; color: #3b82f6; }
        .booking-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin: 1rem 0; }
        .detail-item { display: flex; align-items: center; gap: 0.5rem; color: #4a5568; }
        .detail-item svg { flex-shrink: 0; color: #667eea; }
        .trip-details { background: white; padding: 1rem; border-radius: 8px; margin: 1rem 0; color: #4a5568; }
        .booking-actions { display: flex; gap: 1rem; margin-top: 1rem; }
        .btn { padding: 0.75rem 1.5rem; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-accept { background: #10b981; color: white; }
        .btn-accept:hover { background: #059669; }
        .btn-reject { background: #ef4444; color: white; }
        .btn-reject:hover { background: #dc2626; }
        .btn-complete { background: #3b82f6; color: white; }
        .btn-complete:hover { background: #2563eb; }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .empty-state { text-align: center; padding: 3rem; color: #718096; }
        .empty-state svg { margin: 0 auto 1rem; opacity: 0.5; }
        .loading { text-align: center; padding: 2rem; color: #718096; }
        .tabs { display: flex; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 2px solid #e2e8f0; }
        .tab { padding: 0.75rem 1.5rem; background: none; border: none; cursor: pointer; font-weight: 600; color: #718096; transition: all 0.3s; position: relative; }
        .tab.active { color: #764ba2; }
        .tab.active::after { content: ''; position: absolute; bottom: -2px; left: 0; right: 0; height: 2px; background: #764ba2; }
        .tab:hover { color: #764ba2; }
    </style>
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
