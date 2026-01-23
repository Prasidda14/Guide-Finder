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
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        .dashboard-container { max-width: 1200px; margin: 0 auto; padding: 2rem 1rem; background: #fff; border-radius: 10px; box-shadow: 0 6px 24px rgba(102,126,234,0.08); margin-top: 120px; }
        .dashboard-title { font-size: 2rem; margin-bottom: 0.5rem; color: #667eea; }
        .dashboard-subtitle { color: #718096; margin-bottom: 2rem; }
        .dashboard-section { margin-bottom: 2rem; }
        .section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .section-header h2 { margin: 0; color: #2d3748; }
        .btn-primary { background: #667eea; color: white; padding: 0.75rem 1.5rem; border-radius: 8px; text-decoration: none; font-weight: 600; display: inline-block; transition: background 0.3s; }
        .btn-primary:hover { background: #5568d3; }
        .bookings-grid { display: grid; gap: 1.5rem; }
        .booking-card { background: #f7fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.5rem; transition: transform 0.2s, box-shadow 0.2s; display: flex; gap: 1.5rem; }
        .booking-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .booking-card.pending { border-left: 4px solid #f59e0b; }
        .booking-card.accepted { border-left: 4px solid #10b981; }
        .booking-card.rejected { border-left: 4px solid #ef4444; }
        .booking-card.completed { border-left: 4px solid #3b82f6; }
        .guide-avatar { width: 80px; height: 80px; border-radius: 12px; object-fit: cover; flex-shrink: 0; }
        .booking-content { flex: 1; }
        .booking-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; }
        .guide-name { font-size: 1.25rem; font-weight: 600; color: #2d3748; margin-bottom: 0.25rem; }
        .guide-info { color: #718096; font-size: 0.875rem; text-transform: capitalize; }
        .booking-status { padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 0.875rem; font-weight: 600; text-transform: uppercase; }
        .status-pending { background: #fef3c7; color: #f59e0b; }
        .status-accepted { background: #d1fae5; color: #10b981; }
        .status-rejected { background: #fee2e2; color: #ef4444; }
        .status-completed { background: #dbeafe; color: #3b82f6; }
        .booking-details { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem; margin: 1rem 0; }
        .detail-item { display: flex; align-items: center; gap: 0.5rem; color: #4a5568; font-size: 0.875rem; }
        .detail-item svg { flex-shrink: 0; color: #667eea; }
        .guide-contact { background: white; padding: 1rem; border-radius: 8px; margin-top: 1rem; }
        .contact-row { display: flex; align-items: center; gap: 0.5rem; color: #4a5568; font-size: 0.875rem; margin: 0.5rem 0; }
        .contact-row svg { color: #667eea; }
        .empty-state { text-align: center; padding: 3rem; color: #718096; }
        .empty-state svg { margin: 0 auto 1rem; opacity: 0.5; }
        .loading { text-align: center; padding: 2rem; color: #718096; }
        .tabs { display: flex; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 2px solid #e2e8f0; }
        .tab { padding: 0.75rem 1.5rem; background: none; border: none; cursor: pointer; font-weight: 600; color: #718096; transition: all 0.3s; position: relative; }
        .tab.active { color: #667eea; }
        .tab.active::after { content: ''; position: absolute; bottom: -2px; left: 0; right: 0; height: 2px; background: #667eea; }
        .tab:hover { color: #667eea; }
        .status-message { padding: 0.75rem; border-radius: 8px; margin-top: 1rem; }
        .status-message.pending { background: #fef3c7; color: #92400e; }
        .status-message.accepted { background: #d1fae5; color: #065f46; }
        .status-message.rejected { background: #fee2e2; color: #991b1b; }
    </style>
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
    
    const profilePic = booking.guide_profile_pic ? 
        `uploads/profile_pics/${booking.guide_profile_pic}` : 
        'img/default_profile.png';
    
    let statusMessage = '';
    if (booking.status === 'pending') {
        statusMessage = '<div class="status-message pending">⏳ Waiting for guide approval</div>';
    } else if (booking.status === 'accepted') {
        statusMessage = '<div class="status-message accepted">✓ Booking confirmed! Your guide is ready</div>';
    } else if (booking.status === 'rejected') {
        statusMessage = '<div class="status-message rejected">✗ Booking was not accepted by the guide</div>';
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
            </div>
        </div>
    `;
}
</script>
<script src="js/notifications.js"></script>
</body>
</html>
