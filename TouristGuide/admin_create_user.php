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
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 600;
        }

        .back-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px 20px;
            border: 2px solid white;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: white;
            color: #667eea;
        }

        .content {
            padding: 40px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .required {
            color: #dc3545;
        }

        .guide-fields {
            display: none;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 10px;
        }

        .guide-fields h3 {
            color: #667eea;
            margin-bottom: 15px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .info-text {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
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
