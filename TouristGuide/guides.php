<?php
session_start();

// Currency conversion rate (1 USD = 133 NPR approximately)
define('USD_TO_NPR', 143);

// Database connection
$servername = "localhost";
$username_db = "root";
$password_db = "";
$dbname = "tourist_guide";
$conn = new mysqli($servername, $username_db, $password_db, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if guides table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'guides'");
$hasProfilesTable = ($tableCheck && $tableCheck->num_rows > 0);

// Fetch all guides with their profile information
if ($hasProfilesTable) {
    $sql = "SELECT u.id, u.username, u.email, u.gender,
            COALESCE(g.city, 'Various Locations') as city,
            COALESCE(g.specialization, 'General Tour Guide') as specialization,
            COALESCE(g.daily_charge, 50) as daily_charge,
            COALESCE(g.phone, 'Contact via email') as phone,
            COALESCE(g.experience_years, 1) as experience_years,
            COALESCE(g.languages, 'English') as languages,
            COALESCE(g.bio, 'Experienced tour guide ready to show you the best places.') as bio,
            COALESCE(g.rating, 4.0) as rating,
            COALESCE(u.profile_pic, '') as profile_pic
            FROM users u
            LEFT JOIN guides g ON u.id = g.user_id
            WHERE u.user_type = 'guide'
            ORDER BY g.rating DESC, u.username ASC";
} 
else {
    // Fallback query if guides table doesn't exist
    $sql = "SELECT u.id, u.username, u.email, u.gender,
            'Various Locations' as city,
            'General Tour Guide' as specialization,
            50 as daily_charge,
            'Contact via email' as phone,
            1 as experience_years,
            'English' as languages,
            'Experienced tour guide ready to show you the best places.' as bio,
            4.0 as rating,
            COALESCE(u.profile_pic, '') as profile_pic
            FROM users u
            WHERE u.user_type = 'guide'
            ORDER BY u.username ASC";
}

$result = $conn->query($sql);
$guides = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $guides[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Your Guide - Tourist Guide</title>
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/guides.css">
    <link rel="stylesheet" href="css/notifications.css">
    <style>
        .booking-form-container { padding: 1rem; }
        .booking-form-container h2 { margin-bottom: 0.5rem; color: #2d3748; }
        .booking-subtitle { color: #718096; margin-bottom: 1.5rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; margin-bottom: 0.5rem; color: #2d3748; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 0.75rem; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s; }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus { outline: none; border-color: #667eea; }
        .cost-summary { background: #f7fafc; padding: 1rem; border-radius: 8px; margin: 1.5rem 0; }
        .cost-row { display: flex; justify-content: space-between; padding: 0.5rem 0; }
        .cost-row.total { border-top: 2px solid #e2e8f0; margin-top: 0.5rem; padding-top: 1rem; font-weight: 600; font-size: 1.1rem; color: #667eea; }
        .availability-message { margin: 1rem 0; padding: 0.75rem; border-radius: 6px; text-align: center; font-weight: 500; }
        .btn-cancel { background: #e2e8f0; color: #2d3748; }
        .btn-cancel:hover { background: #cbd5e0; }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>

<div class="guides-wrapper">
    <div class="guides-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>Find Your Perfect Guide</h1>
            <p>Discover experienced local guides ready to make your trip unforgettable</p>
        </div>


        
        <div class="search-section">
            <div class="search-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <path d="m21 21-4.35-4.35"></path>
                </svg>
                <input type="text" id="searchInput" placeholder="Search by name, city, or specialization...">
            </div>
            <div class="filter-buttons">
                <button class="filter-btn active" data-filter="all">All Guides</button>
                <button class="filter-btn" data-filter="top-rated">Top Rated</button>
                <button class="filter-btn" data-filter="experienced">Most Experienced</button>
            </div>
        </div>

        <!-- Guides Count -->
        <div class="guides-count">
            <span id="guidesCount"><?php echo count($guides); ?></span> guides available
        </div>

        <!-- Guides Grid -->
        <div class="guides-grid" id="guidesGrid">
            <?php if (empty($guides)): ?>
                <div class="no-guides">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                        <circle cx="9" cy="7" r="4"></circle>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                    </svg>
                    <h3>No guides available yet</h3>
                    <p>Check back soon for amazing local guides!</p>
                </div>
            <?php else: ?>
                <?php foreach ($guides as $guide): 
                    // Handle both full paths and filenames
                    $pic = $guide['profile_pic'];
                    if (!empty($pic)) {
                        if (strpos($pic, 'uploads/') === false && strpos($pic, 'img/') === false) {
                            $profilePicUrl = 'uploads/profile_pics/' . $pic;
                        } else {
                            $profilePicUrl = $pic;
                        }
                    } else {
                        $profilePicUrl = 'img/default_profile.png';
                    }
                    $rating = floatval($guide['rating']);
                    $fullStars = floor($rating);
                    $halfStar = ($rating - $fullStars) >= 0.5 ? 1 : 0;
                    $emptyStars = 5 - $fullStars - $halfStar;
                ?>
                <div class="guide-card" 
                     data-id="<?php echo $guide['id']; ?>"
                     data-rating="<?php echo $rating; ?>"
                     data-experience="<?php echo $guide['experience_years']; ?>"
                     onclick="showGuideDetails(<?php echo $guide['id']; ?>)">
                    <div class="guide-card-image">
                        <img src="<?php echo htmlspecialchars($profilePicUrl); ?>" alt="<?php echo htmlspecialchars($guide['username']); ?>">
                        <?php if ($rating >= 4.5): ?>
                            <div class="badge-top-rated">⭐ Top Rated</div>
                        <?php endif; ?>
                    </div>
                    <div class="guide-card-content">
                        <h3 class="guide-name"><?php echo htmlspecialchars($guide['username']); ?></h3>
                        <?php if (!empty($guide['gender'])): ?>
                            <p class="guide-gender" style="font-size: 0.85rem; color: #718096; margin: -8px 0 8px 0; text-transform: capitalize;">
                                <?php echo htmlspecialchars($guide['gender']); ?>
                            </p>
                        <?php endif; ?>
                        <p class="guide-specialization"><?php echo htmlspecialchars($guide['specialization']); ?></p>
                        <div class="guide-location">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <?php echo htmlspecialchars($guide['city']); ?>
                        </div>
                        <div class="guide-rating">
                            <div class="stars">
                                <?php for($i = 0; $i < $fullStars; $i++): ?>
                                    <span class="star filled">★</span>
                                <?php endfor; ?>
                                <?php if($halfStar): ?>
                                    <span class="star half">★</span>
                                <?php endif; ?>
                                <?php for($i = 0; $i < $emptyStars; $i++): ?>
                                    <span class="star">★</span>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-number"><?php echo number_format($rating, 1); ?></span>
                        </div>
                        <div class="guide-info-row">
                            <div class="info-item">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                                <?php echo $guide['experience_years']; ?> years
                            </div>
                            <div class="info-item price">
                                <div class="price-display">
                                    <span class="price-usd">$<?php echo number_format($guide['daily_charge'], 0)," USD<br>"; ?></span>
                                    <span class="price-npr">(NPR <?php echo number_format($guide['daily_charge'] * USD_TO_NPR, 0); ?>)</span>
                                    <!-- <span class="price-label">/day</span> -->
                                </div>
                            </div>
                        </div>
                        <button class="btn-view-details">View Details</button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Guide Details Modal -->
<div id="guideModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="closeModal()">&times;</button>
        <div id="modalBody">
            <!-- Details will be loaded here -->
        </div>
    </div>
</div>

<script>
// Guide data for JavaScript
const guidesData = <?php echo json_encode($guides); ?>;

// Show guide details in modal
function showGuideDetails(guideId) {
    const guide = guidesData.find(g => g.id == guideId);
    if (!guide) return;

    // Handle both full paths and filenames
    let profilePicUrl = 'img/default_profile.png';
    if (guide.profile_pic) {
        if (guide.profile_pic.includes('uploads/') || guide.profile_pic.includes('img/')) {
            profilePicUrl = guide.profile_pic;
        } else {
            profilePicUrl = 'uploads/profile_pics/' + guide.profile_pic;
        }
    }
    const rating = parseFloat(guide.rating);
    const fullStars = Math.floor(rating);
    const halfStar = (rating - fullStars) >= 0.5 ? 1 : 0;
    const emptyStars = 5 - fullStars - halfStar;
    
    let starsHtml = '';
    for(let i = 0; i < fullStars; i++) starsHtml += '<span class="star filled">★</span>';
    if(halfStar) starsHtml += '<span class="star half">★</span>';
    for(let i = 0; i < emptyStars; i++) starsHtml += '<span class="star">★</span>';

    const languages = guide.languages.split(',').map(l => `<span class="tag">${l.trim()}</span>`).join('');

    const modalBody = document.getElementById('modalBody');
    modalBody.innerHTML = `
        <div class="modal-header">
            <div class="modal-avatar">
                <img src="${profilePicUrl}" alt="${guide.username}">
            </div>
            <div class="modal-user-info">
                <h2>${guide.username}</h2>
                ${guide.gender ? `<p style="font-size: 0.9rem; color: #718096; margin: -5px 0 10px 0; text-transform: capitalize;">${guide.gender}</p>` : ''}
                <p class="modal-specialization">${guide.specialization}</p>
                <div class="modal-rating">
                    <div class="stars">${starsHtml}</div>
                    <span class="rating-number">${rating.toFixed(1)}</span>
                </div>
            </div>
        </div>

        <div class="modal-section">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                </svg>
                Pricing
            </h3>
            <div class="price-box">
                <div class="price-details">
                    <span class="price-label">Daily Rate</span>
                    <div class="price-amounts">
                        <span class="price-main">$${parseFloat(guide.daily_charge).toFixed(0)} USD</span>
                        <span class="price-converted">(NPR ${(parseFloat(guide.daily_charge) * <?php echo USD_TO_NPR; ?>).toFixed(0)})</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-section">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
                Location & Coverage
            </h3>
            <p class="location-text">${guide.city}</p>
        </div>

        <div class="modal-section">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="8.5" cy="7" r="4"></circle>
                    <polyline points="17 11 19 13 23 9"></polyline>
                </svg>
                Experience
            </h3>
            <p class="experience-text">${guide.experience_years} years of professional guiding experience</p>
        </div>

        <div class="modal-section">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                    <polyline points="9 22 9 12 15 12 15 22"></polyline>
                </svg>
                Languages
            </h3>
            <div class="languages-list">${languages}</div>
        </div>

        <div class="modal-section">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                About
            </h3>
            <p class="bio-text">${guide.bio}</p>
        </div>

        <div class="modal-section">
            <h3>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                </svg>
                Contact Information
            </h3>
            <div class="contact-info">
                <div class="contact-item">
                    <strong>Phone:</strong> ${guide.phone}
                </div>
                <div class="contact-item">
                    <strong>Email:</strong> ${guide.email}
                </div>
            </div>
        </div>

        <div class="modal-actions">
            <button class="btn-book" onclick="bookGuide(${guide.id})">Book This Guide</button>
            <button class="btn-contact" onclick="contactGuide('${guide.email}')">Send Message</button>
        </div>
    `;

    document.getElementById('guideModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('guideModal').style.display = 'none';
    document.body.style.overflow = 'auto';
}

function bookGuide(guideId) {
    <?php if (!isset($_SESSION['user_id'])): ?>
        showWarning('Please login to book a guide', 'Authentication Required');
        setTimeout(() => window.location.href = 'Login.php', 2000);
        return;
    <?php elseif (isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'traveller'): ?>
        showWarning('Only travellers can book guides', 'Access Denied');
        return;
    <?php endif; ?>
    
    const guide = guidesData.find(g => g.id == guideId);
    if (!guide) return;
    
    // Show booking form modal
    const modalBody = document.getElementById('modalBody');
    modalBody.innerHTML = `
        <div class="booking-form-container">
            <h2>Book ${guide.username}</h2>
            <p class="booking-subtitle">Fill in the details to request a booking</p>
            
            <form id="bookingForm" onsubmit="submitBooking(event, ${guideId})">
                <div class="form-group">
                    <label for="booking_date">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        Start Date
                    </label>
                    <input type="date" id="booking_date" name="booking_date" required min="${new Date().toISOString().split('T')[0]}" onchange="calculateCost()">
                </div>
                
                <div class="form-group">
                    <label for="duration_days">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                        Duration (days)
                    </label>
                    <input type="number" id="duration_days" name="duration_days" min="1" value="1" required onchange="calculateCost()">
                </div>
                
                <div class="form-group">
                    <label for="trip_details">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                        Trip Details (Optional)
                    </label>
                    <textarea id="trip_details" name="trip_details" rows="4" placeholder="Describe your trip plans, interests, or special requirements..."></textarea>
                </div>
                
                <div class="cost-summary">
                    <div class="cost-row">
                        <span>Daily Rate:</span>
                        <span>$${guide.daily_charge} USD</span>
                    </div>
                    <div class="cost-row">
                        <span>Duration:</span>
                        <span id="display_duration">1 day</span>
                    </div>
                    <div class="cost-row total">
                        <span>Total Cost:</span>
                        <span id="total_cost">$${guide.daily_charge} USD (NPR ${(parseFloat(guide.daily_charge) * <?php echo USD_TO_NPR; ?>).toFixed(0)})</span>
                    </div>
                </div>
                
                <div id="availability_message" class="availability-message"></div>
                
                <div class="modal-actions">
                    <button type="submit" class="btn-book" id="submit_booking">Request Booking</button>
                    <button type="button" class="btn-cancel" onclick="showGuideDetails(${guideId})">Cancel</button>
                </div>
            </form>
        </div>
    `;
    
    // Store guide data for calculation
    window.currentGuide = guide;
    
    document.getElementById('guideModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function calculateCost() {
    const guide = window.currentGuide;
    if (!guide) return;
    
    const duration = parseInt(document.getElementById('duration_days').value) || 1;
    const totalCost = guide.daily_charge * duration;
    const totalCostNPR = totalCost * <?php echo USD_TO_NPR; ?>;
    
    document.getElementById('display_duration').textContent = duration + (duration > 1 ? ' days' : ' day');
    document.getElementById('total_cost').textContent = `$${totalCost.toFixed(0)} USD (NPR ${totalCostNPR.toFixed(0)})`;
    
    // Check availability
    const bookingDate = document.getElementById('booking_date').value;
    if (bookingDate) {
        checkAvailability(guide.id, bookingDate, duration);
    }
}

function checkAvailability(guideId, bookingDate, duration) {
    fetch(`booking_handler.php?action=check_availability&guide_id=${guideId}&booking_date=${bookingDate}&duration_days=${duration}`)
        .then(response => response.json())
        .then(data => {
            const msgDiv = document.getElementById('availability_message');
            const submitBtn = document.getElementById('submit_booking');
            if (data.success && data.available) {
                msgDiv.innerHTML = '<span style="color: #51cf66;">✓ Guide is available for these dates</span>';
                submitBtn.disabled = false;
            } else if (data.success && !data.available) {
                msgDiv.innerHTML = '<span style="color: #ff6b6b;">✗ Guide is not available for these dates</span>';
                submitBtn.disabled = true;
            }
        })
        .catch(error => console.error('Error checking availability:', error));
}

function submitBooking(event, guideId) {
    event.preventDefault();
    
    const submitBtn = document.getElementById('submit_booking');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Processing...';
    
    const formData = new FormData(event.target);
    formData.append('action', 'create_booking');
    formData.append('guide_id', guideId);
    
    fetch('booking_handler.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess(data.message, 'Booking Requested');
            closeModal();
            // Optionally redirect to traveller dashboard
            setTimeout(() => window.location.href = 'traveller_dashboard.php', 1500);
        } else {
            showError(data.message, 'Booking Failed');
            submitBtn.disabled = false;
            submitBtn.textContent = 'Request Booking';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError('An error occurred. Please try again.', 'Connection Error');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Request Booking';
    });
}

function contactGuide(email) {
    window.location.href = 'mailto:' + email;
}

// Close modal when clicking outside
document.getElementById('guideModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Search functionality
document.getElementById('searchInput').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    filterGuides(searchTerm);
});

// Filter buttons
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        const filter = this.dataset.filter;
        const cards = document.querySelectorAll('.guide-card');
        
        cards.forEach(card => {
            card.style.display = 'block';
            
            if (filter === 'top-rated') {
                const rating = parseFloat(card.dataset.rating);
                if (rating < 4.5) card.style.display = 'none';
            } else if (filter === 'experienced') {
                const experience = parseInt(card.dataset.experience);
                if (experience < 5) card.style.display = 'none';
            }
        });
        
        updateGuidesCount();
    });
});

function filterGuides(searchTerm) {
    const cards = document.querySelectorAll('.guide-card');
    
    cards.forEach(card => {
        const name = card.querySelector('.guide-name').textContent.toLowerCase();
        const specialization = card.querySelector('.guide-specialization').textContent.toLowerCase();
        const location = card.querySelector('.guide-location').textContent.toLowerCase();
        
        if (name.includes(searchTerm) || specialization.includes(searchTerm) || location.includes(searchTerm)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
    
    updateGuidesCount();
}

function updateGuidesCount() {
    const visibleCards = document.querySelectorAll('.guide-card[style="display: block;"], .guide-card:not([style*="display: none"])').length;
    document.getElementById('guidesCount').textContent = visibleCards;
}

// Keyboard navigation
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});
</script>

<script src="js/notifications.js"></script>
</body>
</html>
<?php $conn->close(); ?>
