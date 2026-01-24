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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $user_name = trim($_POST['username'] ?? '');
    $dob = $_POST['dob'] ?? '';
    $gender = $_POST['gender'] ?? null;
    $user_password = $_POST['password'] ?? '';
    $user_type = $_POST['user_type'] ?? '';
    
    // Validate inputs
    if (empty($email) || empty($user_name) || empty($dob) || empty($user_password) || empty($user_type)) {
        $error_message = "All required fields must be filled.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (!in_array($user_type, ['traveller', 'guide'])) {
        $error_message = "Invalid user type.";
    } else {
        // Check if email already exists
        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        if ($check_email->get_result()->num_rows > 0) {
            $error_message = "Email already exists in the system.";
        } else {
            // Insert new user
            $insert_query = "INSERT INTO users (email, username, dob, gender, password, user_type) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("ssssss", $email, $user_name, $dob, $gender, $user_password, $user_type);
            
            if ($stmt->execute()) {
                $new_user_id = $conn->insert_id;
                
                // If guide, create guide profile
                if ($user_type === 'guide') {
                    $guide_city = $_POST['guide_city'] ?? 'Various Locations';
                    $guide_specialization = $_POST['guide_specialization'] ?? 'General Tour Guide';
                    $guide_daily_charge = floatval($_POST['guide_daily_charge'] ?? 50.00);
                    $guide_phone = $_POST['guide_phone'] ?? 'Not Available';
                    $guide_experience = intval($_POST['guide_experience'] ?? 0);
                    $guide_languages = $_POST['guide_languages'] ?? 'English';
                    $guide_bio = $_POST['guide_bio'] ?? 'No bio available';
                    
                    $guide_insert = "INSERT INTO guides (user_id, city, specialization, daily_charge, phone, experience_years, languages, bio) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                    $guide_stmt = $conn->prepare($guide_insert);
                    $guide_stmt->bind_param("issdssss", $new_user_id, $guide_city, $guide_specialization, $guide_daily_charge, $guide_phone, $guide_experience, $guide_languages, $guide_bio);
                    $guide_stmt->execute();
                }
                
                $success_message = "User created successfully! User ID: #" . $new_user_id;
            } else {
                $error_message = "Failed to create user: " . $conn->error;
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New User - Admin Panel</title>
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="css/admin_create_user.css">
    
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>➕ Create New User</h1>
            <a href="admin_users.php" class="back-btn">← Back to Users</a>
        </div>

        <div class="content">
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                    <br><a href="admin_users.php" style="color: #155724; text-decoration: underline;">Go to user list</a>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
            <?php endif; ?>

            <form method="POST" id="createUserForm">
                <div class="form-group">
                    <label>User Type <span class="required">*</span></label>
                    <select name="user_type" id="userType" required>
                        <option value="">Select user type</option>
                        <option value="traveller">Traveller</option>
                        <option value="guide">Guide</option>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Username <span class="required">*</span></label>
                        <input type="text" name="username" required>
                    </div>

                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="email" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <input type="text" name="password" required>
                        <div class="info-text">Password will be stored as plain text</div>
                    </div>

                    <div class="form-group">
                        <label>Date of Birth <span class="required">*</span></label>
                        <input type="date" name="dob" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender">
                        <option value="">Select gender (optional)</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <!-- Guide-specific fields -->
                <div id="guideFields" class="guide-fields">
                    <h3>🗺️ Guide Profile Information</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>City</label>
                            <input type="text" name="guide_city" value="Various Locations">
                        </div>

                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="guide_phone" value="Not Available">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Daily Charge ($)</label>
                            <input type="number" name="guide_daily_charge" step="0.01" value="50.00">
                        </div>

                        <div class="form-group">
                            <label>Experience (years)</label>
                            <input type="number" name="guide_experience" value="0">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Specialization</label>
                        <input type="text" name="guide_specialization" value="General Tour Guide">
                    </div>

                    <div class="form-group">
                        <label>Languages</label>
                        <input type="text" name="guide_languages" value="English">
                        <div class="info-text">Comma-separated (e.g., English, Spanish, French)</div>
                    </div>

                    <div class="form-group">
                        <label>Bio</label>
                        <textarea name="guide_bio">No bio available</textarea>
                    </div>
                </div>

                <button type="submit" class="submit-btn">✓ Create User</button>
            </form>
        </div>
    </div>

    <script>
        // Show/hide guide fields based on user type
        document.getElementById('userType').addEventListener('change', function() {
            const guideFields = document.getElementById('guideFields');
            if (this.value === 'guide') {
                guideFields.style.display = 'block';
            } else {
                guideFields.style.display = 'none';
            }
        });
    </script>
</body>
</html>
