<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$isLoggedIn = isset($_SESSION['user_id']);
$username = $isLoggedIn ? $_SESSION['username'] : '';
?>

<header role="banner">
    <div class="header-container">
        <?php

        $logoLink = 'index.php';
        if ($isLoggedIn && isset($_SESSION['user_type'])) {
            if ($_SESSION['user_type'] === 'traveller') {
                $logoLink = 'traveller_dashboard.php';
            } elseif ($_SESSION['user_type'] === 'guide') {
                $logoLink = 'guide_dashboard.php';
            }
        }
        ?>
        <a href="<?php echo $logoLink; ?>" class="logo">
            <span class="logo-icon">🌍</span>
            <span>Tourist Guide</span>
        </a>
        
        <button class="hamburger" id="hamburger" aria-label="Toggle navigation" aria-controls="nav-menu" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>
        
        <nav id="nav-menu" class="nav-menu" aria-label="Primary">
            <?php
            
            $homeLink = 'index.php';
            if ($isLoggedIn && isset($_SESSION['user_type'])) {
                if ($_SESSION['user_type'] === 'traveller') {
                    $homeLink = 'traveller_dashboard.php';
                } elseif ($_SESSION['user_type'] === 'guide') {
                    $homeLink = 'guide_dashboard.php';
                }
            }
            ?>
            <a href="<?php echo $homeLink; ?>" class="nav-btn"><span>Home</span></a>
           
           <?php
          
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
            
            
            if ($isLoggedIn && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'guide') {
                echo '<a href="guide_dashboard.php" class="nav-btn" style="position: relative;">
                        <span>Dashboard</span>
                        <span id="headerNotificationBadge" class="notification-dot" style="display: none;"></span>
                      </a>';
            }
            ?>
            
            <?php
            $currentPage = basename($_SERVER['PHP_SELF']);
            if ($isLoggedIn) {
                
                if ($currentPage !== 'Login.php' && $currentPage !== 'Register.php' && $currentPage !== 'index.php') {
                    echo '<a href="profile.php" class="nav-btn"><span>👤 </span></a>';
                    echo '<a href="logout.php" class="nav-btn logout-btn"><span>Logout</span></a>';
                }
                
                } elseif ($currentPage === 'Register.php' || $currentPage === 'index.php') {
                    echo '<a href="Login.php" class="nav-btn login-btn"><span>Login</span></a>';
                }
            else {
                if ($currentPage === 'Register.php') {
                    echo '<a href="Login.php" class="nav-btn login-btn"><span>Login</span></a>';
                }
            }
            ?>

            <?php
            if ($currentPage === 'Login.php' ) {
                    echo '<a href="Register.php" class="nav-btn login-btn"><span>Register</span></a>';}
            ?>
        </nav>
    </div>
</header>

<script>
    
    const hamburger = document.getElementById('hamburger');
    const navMenu = document.getElementById('nav-menu');
    
    hamburger.addEventListener('click', function(e) {
        e.stopPropagation();
        const expanded = hamburger.getAttribute('aria-expanded') === 'true';
        navMenu.classList.toggle('active');
        hamburger.classList.toggle('active');
        hamburger.setAttribute('aria-expanded', String(!expanded));
    });
    
    
    document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            navMenu.classList.remove('active');
            hamburger.classList.remove('active');
            hamburger.setAttribute('aria-expanded', 'false');
        });
    });

    
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            const isClickInsideNav = navMenu.contains(e.target);
            const isClickOnHamburger = hamburger.contains(e.target);
            
            if (!isClickInsideNav && !isClickOnHamburger && navMenu.classList.contains('active')) {
                navMenu.classList.remove('active');
                hamburger.classList.remove('active');
                hamburger.setAttribute('aria-expanded', 'false');
            }
        }
    });

    
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            navMenu.classList.remove('active');
            hamburger.classList.remove('active');
            hamburger.setAttribute('aria-expanded', 'false');
        }
    });
    
    <?php if ($isLoggedIn && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'guide'): ?>
    
    function checkPendingBookings() {
        fetch('booking_handler.php?action=get_pending_count')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.count > 0) {
                    const badge = document.getElementById('headerNotificationBadge');
                    if (badge) {
                        badge.style.display = 'block';
                    }
                }
            })
            .catch(error => console.error('Error checking notifications:', error));
    }
    
    
    checkPendingBookings();
    
    
    setInterval(checkPendingBookings, 60000);
    <?php endif; ?>
</script>

