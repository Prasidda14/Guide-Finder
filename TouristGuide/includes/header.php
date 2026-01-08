<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? $_SESSION['username'] : '';
?>

<header role="banner">
    <div class="header-container">
        <a href="index.php" class="logo">
            <span class="logo-icon">🌍</span>
            <span>Tourist Guide</span>
        </a>
        
        <button class="hamburger" id="hamburger" aria-label="Toggle navigation" aria-controls="nav-menu" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>
        
        <nav id="nav-menu" class="nav-menu" aria-label="Primary">
            <a href="index.php" class="nav-btn"><span>Home</span></a>
           
           <?php
            // Change Destinations to Client on guide_dashboard.php
            if (basename($_SERVER['PHP_SELF']) === 'guide_dashboard.php') {
                echo '<a href="client.php" class="nav-btn"><span>Client</span></a>';
            } elseif(basename($_SERVER['PHP_SELF']) === 'traveller_dashboard.php') {
                echo '<a href="destinations.php" class="nav-btn"><span>Destinations</span></a>';
            }
            ?>
            <?php
            $currentPage = basename($_SERVER['PHP_SELF']);
            if (
                $currentPage !== 'Login.php' &&
                $currentPage !== 'Register.php' &&
                $currentPage !== 'index.php' &&
                (!$isLoggedIn || (isset($_SESSION['user_type']) && $_SESSION['user_type'] !== 'guide'))
            ) {
                echo '<a href="guides.php" class="nav-btn"><span>Guides</span></a>';
            }
            ?>
            
            <?php
            $currentPage = basename($_SERVER['PHP_SELF']);
            if ($isLoggedIn) {
                // Show dashboard link based on user_type, except on login/register and on their own dashboard
                $onTravellerDashboard = ($currentPage === 'traveller_dashboard.php');
                $onGuideDashboard = ($currentPage === 'guide_dashboard.php');
                if (($currentPage !== 'Login.php') && ($currentPage !== 'Register.php')) {
                    if (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'traveller' && !$onTravellerDashboard) {
                        echo '<a href="traveller_dashboard.php" class="nav-btn"><span>Traveller Dashboard</span></a>';
                    } elseif (isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'guide' && !$onGuideDashboard) {
                        echo '<a href="guide_dashboard.php" class="nav-btn"><span>Guide Dashboard</span></a>';
                    }
                }
                // Profile and logout/register/login button logic
                if ($currentPage !== 'Login.php' && $currentPage !== 'Register.php') {
                    echo '<a href="profile.php" class="nav-btn"><span>👤 </span></a>';
                    echo '<a href="logout.php" class="nav-btn logout-btn"><span>Logout</span></a>';
                } elseif ($currentPage === 'Login.php') {
                    echo '<a href="Register.php" class="nav-btn login-btn"><span>Register</span></a>';
                } elseif ($currentPage === 'Register.php') {
                    echo '<a href="Login.php" class="nav-btn login-btn"><span>Login</span></a>';
                }
            } else {
                // Not logged in: only show login except on login/register
                if ($currentPage === 'Register.php') {
                    echo '<a href="Login.php" class="nav-btn login-btn"><span>Login</span></a>';
                } else {
                    echo '<a href="Login.php" class="nav-btn login-btn"><span>Login</span></a>';
                }
            }
            ?>
        </nav>
    </div>
</header>

<script>
    // Hamburger menu toggle
    const hamburger = document.getElementById('hamburger');
    const navMenu = document.getElementById('nav-menu');
    
    hamburger.addEventListener('click', function() {
        const expanded = hamburger.getAttribute('aria-expanded') === 'true';
        navMenu.classList.toggle('active');
        hamburger.classList.toggle('active');
        hamburger.setAttribute('aria-expanded', String(!expanded));
    });
    
    // Close menu when a nav link is clicked
    document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            navMenu.classList.remove('active');
            hamburger.classList.remove('active');
            hamburger.setAttribute('aria-expanded', 'false');
        });
    });
</script>
