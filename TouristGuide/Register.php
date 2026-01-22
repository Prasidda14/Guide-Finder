<?php
session_start();

// Database configuration - adjust these according to your setup
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tourist_guide";

// Create connection without database first
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if (!$conn->query($sql)) {
    die("Error creating database: " . $conn->error);
}

// Select the database
$conn->select_db($dbname);

// Create users table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    username VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    gender ENUM('male', 'female', 'other') DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('traveller', 'guide') NOT NULL,
    profile_pic VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$conn->query($create_table)) {
    die("Error creating table: " . $conn->error);
}

// Create guides table if it doesn't exist
$create_guide_profiles = "CREATE TABLE IF NOT EXISTS guides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE NOT NULL,
    city VARCHAR(255) DEFAULT 'Various Locations',
    specialization VARCHAR(255) DEFAULT 'General Tour Guide',
    daily_charge DECIMAL(10, 2) DEFAULT 0.00,
    phone VARCHAR(20) DEFAULT 'Not Available',
    experience_years INT DEFAULT 0,
    languages VARCHAR(500) DEFAULT 'English',
    bio TEXT DEFAULT 'No bio available',
    rating DECIMAL(3, 2) DEFAULT 4.0,
    total_tours INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";

if (!$conn->query($create_guide_profiles)) {
    die("Error creating guides table: " . $conn->error);
}

$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $user_name = $_POST['username'];
    $dob = $_POST['dob'];
    $gender = isset($_POST['gender']) ? $_POST['gender'] : null;
    $user_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = $_POST['user_type'];
    
    // Guide-specific fields
    $city = isset($_POST['city']) ? $_POST['city'] : '';
    $specialization = isset($_POST['specialization']) ? $_POST['specialization'] : '';
    $daily_charge = isset($_POST['daily_charge']) ? floatval($_POST['daily_charge']) : 0;
    $phone = isset($_POST['phone']) ? $_POST['phone'] : '';
    $experience_years = isset($_POST['experience_years']) ? intval($_POST['experience_years']) : 0;
    $languages = isset($_POST['languages']) ? $_POST['languages'] : '';
    $bio = isset($_POST['bio']) ? $_POST['bio'] : '';
    
    // Validation
    if (empty($email) || empty($user_name) || empty($dob) || empty($gender) || empty($user_password) || empty($confirm_password) || empty($user_type)) {
        $error_message = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format!";
    } elseif ($user_password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    } elseif (strlen($user_password) < 6) {
        $error_message = "Password must be at least 6 characters long!";
    } elseif ($user_type === 'guide' && (empty($city) || empty($specialization) || empty($phone) || empty($languages) || empty($bio))) {
        $error_message = "All guide information fields are required!";
    } elseif ($user_type === 'guide' && $daily_charge <= 0) {
        $error_message = "Daily charge must be greater than 0!";
    } else {
        // Check if email already exists
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $result = $check_email->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = "Email already registered!";
        } else {
            // Save password in plain text
            $plain_password = $user_password;
            // If password is a number, cast to int, else keep as string
            if (is_numeric($plain_password)) {
                $plain_password = (string)intval($plain_password);
            }
            
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Insert user into database
                $stmt = $conn->prepare("INSERT INTO users (email, username, dob, gender, password, user_type) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $email, $user_name, $dob, $gender, $plain_password, $user_type);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error inserting user: " . $stmt->error);
                }
                
                $user_id = $conn->insert_id;
                
                // If user is a guide, insert guide profile
                if ($user_type === 'guide') {
                    $stmt_guide = $conn->prepare("INSERT INTO guides (user_id, city, specialization, daily_charge, phone, experience_years, languages, bio) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt_guide->bind_param("issdsiss", $user_id, $city, $specialization, $daily_charge, $phone, $experience_years, $languages, $bio);
                    
                    if (!$stmt_guide->execute()) {
                        throw new Exception("Error inserting guide profile: " . $stmt_guide->error);
                    }
                    $stmt_guide->close();
                }
                
                // Commit transaction
                $conn->commit();
                
                $success_message = "Registration successful! You can now login.";
                // Redirect to login page after 1 second
                header("refresh:1;url=Login.php");
                
                $stmt->close();
            } catch (Exception $e) {
                // Rollback transaction on error
                $conn->rollback();
                $error_message = "Error: " . $e->getMessage();
            }
        }
        $check_email->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Tourist Guide</title>
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/register.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <main class="page-main">
        <div class="register-container">
        <h2>Create Account</h2>
        
        <?php if (!empty($error_message)): ?>
            <div class="message error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="message success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="Enter your email">
            </div>
            
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required placeholder="Choose a username">
            </div>
            
            <div class="form-group">
                <label for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" required>
            </div>
            
            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="">Select Gender</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="Enter password (min 6 characters)">
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
            </div>
            
            <div class="form-group">
                <label>I want to register as:</label>
                <div class="radio-group">
                    <div class="radio-option">
                        <input type="radio" id="traveller" name="user_type" value="traveller" required>
                        <label for="traveller">Traveller</label>
                    </div>
                    <div class="radio-option">
                        <input type="radio" id="guide" name="user_type" value="guide" required>
                        <label for="guide">Guide</label>
                    </div>
                </div>
            </div>

            <!-- Guide-specific fields (hidden by default) -->
            <div id="guideFields" class="guide-fields" style="display: none;">
                <div class="section-header">
                    <h3>📋 Guide Profile Information</h3>
                    <p>Please provide your professional details</p>
                </div>

                <div class="form-group">
                    <label for="city">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                        City / Location
                    </label>
                    <input type="text" id="city" name="city" placeholder="e.g., Kathmandu, Solukhumbu">
                </div>

                <div class="form-group">
                    <label for="specialization">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>
                        </svg>
                        Specialization
                    </label>
                    <input type="text" id="specialization" name="specialization" placeholder="e.g., Historical Tours, Adventure Tours, Food Tours">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="daily_charge">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                            </svg>
                            Daily Charge ($)
                        </label>
                        <input type="number" id="daily_charge" name="daily_charge" min="1" step="0.01" placeholder="e.g., 150">
                    </div>

                    <div class="form-group">
                        <label for="experience_years">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            Years of Experience
                        </label>
                        <input type="number" id="experience_years" name="experience_years" min="0" max="50" placeholder="e.g., 5">
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                        Phone Number
                    </label>
                    <input type="tel" id="phone" name="phone" placeholder="e.g., +977 9800000000">
                </div>

                <div class="form-group">
                    <label for="languages">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                        Languages Spoken
                    </label>
                    <input type="text" id="languages" name="languages" placeholder="e.g., Nepali, English, Spanish, French">
                </div>

                <div class="form-group">
                    <label for="bio">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        Bio / About You
                    </label>
                    <textarea id="bio" name="bio" rows="4" placeholder="Tell travelers about yourself, your experience, and what makes you a great guide..."></textarea>
                    <small class="form-hint">Minimum 50 characters recommended</small>
                </div>
            </div>
            
            <button type="submit" class="btn-register">Register</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="Login.php">Login here</a>
        </div>
        </div>
    </main>

    <script>
        // Show/hide guide fields based on user type selection
        const travellerRadio = document.getElementById('traveller');
        const guideRadio = document.getElementById('guide');
        const guideFields = document.getElementById('guideFields');
        
        function toggleGuideFields() {
            if (guideRadio.checked) {
                guideFields.style.display = 'block';
                // Make guide fields required
                document.getElementById('city').required = true;
                document.getElementById('specialization').required = true;
                document.getElementById('daily_charge').required = true;
                document.getElementById('phone').required = true;
                document.getElementById('languages').required = true;
                document.getElementById('bio').required = true;
                
                // Smooth scroll to guide fields
                setTimeout(() => {
                    guideFields.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }, 100);
            } else {
                guideFields.style.display = 'none';
                // Make guide fields not required
                document.getElementById('city').required = false;
                document.getElementById('specialization').required = false;
                document.getElementById('daily_charge').required = false;
                document.getElementById('phone').required = false;
                document.getElementById('languages').required = false;
                document.getElementById('bio').required = false;
            }
        }
        
        travellerRadio.addEventListener('change', toggleGuideFields);
        guideRadio.addEventListener('change', toggleGuideFields);
        
        // Form validation for bio character count
        const bioField = document.getElementById('bio');
        if (bioField) {
            bioField.addEventListener('input', function() {
                const charCount = this.value.length;
                const hint = this.nextElementSibling;
                if (charCount > 0 && charCount < 50) {
                    hint.style.color = '#ff6b6b';
                    hint.textContent = `${charCount}/50 characters (${50 - charCount} more needed)`;
                } else if (charCount >= 50) {
                    hint.style.color = '#51cf66';
                    hint.textContent = `${charCount} characters - Great!`;
                } else {
                    hint.style.color = '#718096';
                    hint.textContent = 'Minimum 50 characters recommended';
                }
            });
        }
    </script>
</body>
</html>
