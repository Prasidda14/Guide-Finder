<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'traveller') {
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
    <title>Traveller Dashboard - Tourist Guide</title>
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/traveller_dashboard.css">
    <link rel="stylesheet" href="css/notifications.css">
       
</head>
<body>
<?php include 'includes/header.php'; ?>
<main class="page-main">
    <div class="dashboard-container">
        <div class="dashboard-title">Welcome, <?php echo htmlspecialchars($username); ?>!</div>
        <p class="dashboard-subtitle">Manage your bookings and discover new guides</p>
        
        <div class="dashboard-section">
            <div class="section-header">
                <h2>Your Bookings</h2>
                <a href="guides.php" class="btn-primary">+ Book a Guide</a>
            </div>
            
            <div class="tabs">
                <button class="tab active" onclick="switchTab('pending')">Pending</button>
                <button class="tab" onclick="switchTab('accepted')">Confirmed</button>
                <button class="tab" onclick="switchTab('all')">All Bookings</button>
            </div>
            
            <div id="bookingsContainer" class="bookings-grid">
                <div class="loading">Loading your bookings...</div>
            </div>
        </div>
    </div>
</main>

<!-- Cancellation Modal -->
<div id="cancelModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Cancel Booking</h2>
            <span class="close" onclick="closeCancelModal()">&times;</span>
        </div>
        <form id="cancelForm" onsubmit="submitCancellation(event)">
            <input type="hidden" id="cancel_booking_id" name="booking_id">
            <div class="form-group">
                <label for="cancellation_reason">Please provide a reason for cancellation: <span style="color: red;">*</span></label>
                <textarea id="cancellation_reason" name="cancellation_reason" required placeholder="e.g., Change in travel plans, found alternative guide, etc."></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-secondary" onclick="closeCancelModal()">Keep Booking</button>
                <button type="submit" class="btn-submit">Confirm Cancellation</button>
            </div>
        </form>
    </div>
</div>

<script>
let allBookings = [];
let currentFilter = 'pending';


document.addEventListener('DOMContentLoaded', function() {
    loadBookings();

    setInterval(loadBookings, 30000);
});

function loadBookings() {
    fetch('booking_handler.php?action=get_bookings')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allBookings = data.bookings;
                displayBookings(currentFilter);
            }
        })
        .catch(error => {
            console.error('Error loading bookings:', error);
            document.getElementById('bookingsContainer').innerHTML = '<div class="empty-state">Error loading bookings</div>';
        });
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
        let message = 'No bookings yet';
        let subMessage = 'Book a guide to start your adventure!';
        
        if (filter === 'pending') {
            message = 'No pending bookings';
            subMessage = 'Your pending booking requests will appear here';
        } else if (filter === 'accepted') {
            message = 'No confirmed bookings';
            subMessage = 'Your confirmed bookings will appear here';
        }
        
        container.innerHTML = `
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <h3>${message}</h3>
                <p>${subMessage}</p>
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
    

    let profilePic = 'img/default_profile.png';
    if (booking.guide_profile_pic) {
        if (booking.guide_profile_pic.includes('uploads/') || booking.guide_profile_pic.includes('img/')) {
            profilePic = booking.guide_profile_pic;
        } else {
            profilePic = 'uploads/profile_pics/' + booking.guide_profile_pic;
        }
    }
    
    let statusMessage = '';
    if (booking.status === 'pending') {
        statusMessage = '<div class="status-message pending">⏳ Waiting for guide approval</div>';
    } else if (booking.status === 'accepted') {
        statusMessage = '<div class="status-message accepted">✓ Booking confirmed! Your guide is ready</div>';
    } else if (booking.status === 'rejected') {
        statusMessage = '<div class="status-message rejected">✗ Booking was not accepted by the guide</div>';
    } else if (booking.status === 'cancelled') {
        statusMessage = '<div class="status-message cancelled">✗ Booking has been cancelled</div>';
        if (booking.cancellation_reason) {
            statusMessage += `<div style="margin-top: 0.5rem; font-size: 0.875rem; color: #6b7280;"><strong>Reason:</strong> ${booking.cancellation_reason}</div>`;
        }
    }
    
    const contactInfo = booking.status === 'accepted' ? `
        <div class="guide-contact">
            <strong style="display: block; margin-bottom: 0.5rem;">Guide Contact Information:</strong>
            <div class="contact-row">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
                <span>${booking.guide_phone || 'Contact via email'}</span>
            </div>
            <div class="contact-row">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                    <polyline points="22,6 12,13 2,6"></polyline>
                </svg>
                <span>${booking.guide_email}</span>
            </div>
        </div>
    ` : '';
    

    const cancelButton = (booking.status === 'pending' || booking.status === 'accepted') ? `
        <button class="btn-cancel" onclick="openCancelModal(${booking.id}, '${booking.guide_name}')">
            ✗ Cancel Booking
        </button>
    ` : '';
    
    return `
        <div class="booking-card ${cardClass}">
            <img src="${profilePic}" alt="${booking.guide_name}" class="guide-avatar">
            <div class="booking-content">
                <div class="booking-header">
                    <div>
                        <div class="guide-name">${booking.guide_name}</div>
                        <div class="guide-info">
                            ${booking.guide_gender || ''} ${booking.guide_gender ? '•' : ''} 
                            ${booking.guide_specialization || 'Tour Guide'} ${booking.guide_city ? '• ' + booking.guide_city : ''}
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
                
                ${statusMessage}
                ${contactInfo}
                ${cancelButton}
            </div>
        </div>
    `;
}

function openCancelModal(bookingId, guideName) {
    document.getElementById('cancel_booking_id').value = bookingId;
    document.getElementById('cancellation_reason').value = '';
    document.getElementById('cancelModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

function submitCancellation(event) {
    event.preventDefault();
    
    const bookingId = document.getElementById('cancel_booking_id').value;
    const reason = document.getElementById('cancellation_reason').value.trim();
    
    if (!reason) {
        showError('Please provide a reason for cancellation', 'Cancellation Error');
        return;
    }
    
    showConfirm({
        title: 'Cancel Booking',
        message: 'Are you sure you want to cancel this booking? This action cannot be undone.',
        confirmText: 'Yes, Cancel',
        cancelText: 'No, Keep It',
        type: 'warning'
    }).then(confirmed => {
        if (!confirmed) return;
        
        const formData = new FormData();
        formData.append('action', 'cancel_booking');
        formData.append('booking_id', bookingId);
        formData.append('cancellation_reason', reason);
        
        fetch('booking_handler.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeCancelModal();
                
                let message = 'Your booking has been cancelled successfully!';
                if (data.was_accepted) {
                    message += ' The guide has been notified about this cancellation.';
                }
                
                showSuccess(message, 'Booking Cancelled');
                loadBookings(); 
            } else {
                showError(data.message || 'Failed to cancel booking', 'Cancellation Failed');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showError('An error occurred while cancelling the booking', 'Connection Error');
        });
    });
}


window.onclick = function(event) {
    const modal = document.getElementById('cancelModal');
    if (event.target === modal) {
        closeCancelModal();
    }
}
</script>
<script src="js/notifications.js"></script>
</body>
</html>
