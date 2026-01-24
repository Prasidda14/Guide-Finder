<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: Login.php');
    exit;
}


$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tourist_guide";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST received: " . print_r($_POST, true));

    if (!isset($_POST['update_profile'])) {
        $error_message = 'Form submitted but update_profile button not found in POST data. POST keys: ' . implode(', ', array_keys($_POST));
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    error_log("Update profile triggered");
    $new_username = $conn->real_escape_string(trim($_POST['username']));
    $new_email = $conn->real_escape_string(trim($_POST['email']));
    $new_phone = $conn->real_escape_string(trim($_POST['phone']));
    $new_password = isset($_POST['password']) && !empty($_POST['password']) ? $_POST['password'] : null;
    

    if (empty($new_username) || empty($new_email)) {
        $error_message = 'Username and email are required.';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Invalid email format.';
    } else {

        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check_email->bind_param("si", $new_email, $user_id);
        $check_email->execute();
        if ($check_email->get_result()->num_rows > 0) {
            $error_message = 'Email is already in use by another account.';
        } else {

            if ($new_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ?, password = ? WHERE id = ?");
                $stmt->bind_param("ssssi", $new_username, $new_email, $new_phone, $hashed_password, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->bind_param("sssi", $new_username, $new_email, $new_phone, $user_id);
            }
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0 || $stmt->affected_rows === 0) {
                    $_SESSION['username'] = $new_username;
                    $_SESSION['email'] = $new_email;
                    $success_message = 'Profile updated successfully!';
                } else {
                    $error_message = 'No changes were made to your profile.';
                }
            } else {
                $error_message = 'Error updating profile: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}


if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
    $max_size = 5 * 1024 * 1024;
    
    if (!in_array($_FILES['profile_pic']['type'], $allowed_types)) {
        $error_message = 'Invalid file type. Only JPG, PNG, and GIF are allowed.';
    } elseif ($_FILES['profile_pic']['size'] > $max_size) {
        $error_message = 'File size must be less than 5MB.';
    } else {
        $targetDir = 'uploads/profile_pics/';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        
        $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        $fileName = 'user_' . $user_id . '_' . time() . '.' . $ext;
        $targetFile = $targetDir . $fileName;
        
        if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
            $stmt = $conn->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
            $stmt->bind_param("si", $fileName, $user_id);
            $stmt->execute();
            $success_message = 'Profile picture updated successfully!';
        } else {
            $error_message = 'Failed to upload profile picture.';
        }
    }
}


$result = $conn->query("SELECT username, email, phone, dob, gender, profile_pic, user_type FROM users WHERE id=$user_id");
$user = $result->fetch_assoc();

$pic = $user['profile_pic'];
if (!empty($pic)) {
    if (strpos($pic, 'uploads/') === false && strpos($pic, 'img/') === false) {
        $profilePicUrl = 'uploads/profile_pics/' . $pic;
    } else {
        $profilePicUrl = $pic;
    }
} else {
    $profilePicUrl = 'img/default_profile.png';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>My Profile - Tourist Guide</title>
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/notifications.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body style="margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
<?php include 'includes/header.php'; ?>

<main class="page-main">
    <div class="profile-wrapper">
        
        <div class="profile-header">
            <div class="profile-header-content">
                <div class="profile-avatar-section">
                    <div class="avatar-wrapper">
                        <img src="<?php echo htmlspecialchars($profilePicUrl); ?>" alt="Profile Picture" class="profile-avatar" id="avatarPreview">
                        <button type="button" class="avatar-edit-btn" onclick="document.getElementById('profile_pic_input').click()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 5v14M5 12h14"></path>
                            </svg>
                        </button>
                    </div>
                    <form method="POST" enctype="multipart/form-data" id="profilePicForm" style="display: none;">
                        <input type="file" name="profile_pic" id="profile_pic_input" accept="image/*" onchange="handleImageUpload(this)">
                    </form>
                </div>
                <div class="profile-header-info">
                    <h1 class="profile-name"><?php echo htmlspecialchars($user['username']); ?></h1>
                    <p class="profile-email"><?php echo htmlspecialchars($user['email']); ?></p>
                    <span class="profile-badge <?php echo $user['user_type']; ?>">
                        <?php echo ucfirst($user['user_type']); ?>
                    </span>
                </div>
            </div>
            <button type="button" class="btn-edit-profile" onclick="toggleEditMode()">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                <span id="editBtnText">Edit Profile</span>
            </button>
        </div>

        
        <div class="profile-content">
         
            <div id="viewMode" class="profile-view">
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-label">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                            Full Name
                        </div>
                        <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
                    </div>

                    <div class="info-card">
                        <div class="info-label">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                            Email Address
                        </div>
                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>

                    <div class="info-card">
                        <div class="info-label">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            Date of Birth
                        </div>
                        <div class="info-value"><?php echo $user['dob'] ? date('F j, Y', strtotime($user['dob'])) : 'Not provided'; ?></div>
                    </div>

                    <div class="info-card">
                        <div class="info-label">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"></path>
                                <path d="M12 12v10M9 15h6"></path>
                            </svg>
                            Gender
                        </div>
                        <div class="info-value"><?php echo $user['gender'] ? ucfirst($user['gender']) : 'Not specified'; ?></div>
                    </div>

                    <div class="info-card">
                        <div class="info-label">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                            </svg>
                            Phone Number
                        </div>
                        <div class="info-value"><?php echo $user['phone'] ? htmlspecialchars($user['phone']) : 'Not provided'; ?></div>
                    </div>

                    <div class="info-card">
                        <div class="info-label">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="8.5" cy="7" r="4"></circle>
                                <polyline points="17 11 19 13 23 9"></polyline>
                            </svg>
                            Account Type
                        </div>
                        <div class="info-value"><?php echo ucfirst($user['user_type']); ?></div>
                    </div>
                </div>
            </div>

         
            <div id="editMode" class="profile-edit" style="display: none;">
                <form method="POST" id="profileForm" action="">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="form-section">
                        <h3 class="form-section-title">Personal Information</h3>
                        
                        <div class="form-group">
                            <label for="username">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                Full Name <span class="required">*</span>
                            </label>
                            <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                                Email Address <span class="required">*</span>
                            </label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                                Phone Number
                            </label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="e.g., +977 9800000000">
                        </div>
                    </div>

                    <div class="form-section">
                        <h3 class="form-section-title">Security</h3>
                        
                        <div class="form-group">
                            <label for="password">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                New Password
                            </label>
                            <input type="password" id="password" name="password" placeholder="Leave blank to keep current password">
                            <small class="form-hint">Password must be at least 6 characters long</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                </svg>
                                Confirm New Password
                            </label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="toggleEditMode()">
                            Cancel
                        </button>
                        <button type="submit" class="btn-save">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
function toggleEditMode() {
    const viewMode = document.getElementById('viewMode');
    const editMode = document.getElementById('editMode');
    const editBtn = document.getElementById('editBtnText');
    
    if (editMode.style.display === 'none') {
        viewMode.style.display = 'none';
        editMode.style.display = 'block';
        editBtn.textContent = 'Cancel';
    } else {
        viewMode.style.display = 'block';
        editMode.style.display = 'none';
        editBtn.textContent = 'Edit Profile';
    }
}

function handleImageUpload(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const maxSize = 5 * 1024 * 1024; 
        
        if (file.size > maxSize) {
            showError('File size must be less than 5MB', 'Upload Error');
            input.value = '';
            return;
        }
        
        if (!file.type.match('image.*')) {
            showError('Please select a valid image file', 'Upload Error');
            input.value = '';
            return;
        }
        
       
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(file);
        
        
        showConfirm({
            title: 'Upload Profile Picture',
            message: 'Do you want to upload this profile picture?',
            type: 'info',
            confirmText: 'Upload',
            cancelText: 'Cancel'
        }).then(confirmed => {
            if (confirmed) {
                document.getElementById('profilePicForm').submit();
            } else {
                input.value = '';
                location.reload();
            }
        });
    }
}


document.getElementById('profileForm').addEventListener('submit', function(e) {
    console.log('Form submit triggered');
    console.log('Form data:', new FormData(this));
    
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    

    if (password || confirmPassword) {
        if (password && password.length < 6) {
            e.preventDefault();
            showError('Password must be at least 6 characters long', 'Validation Error');
            return false;
        }
        
        if (password !== confirmPassword) {
            e.preventDefault();
            showError('Passwords do not match', 'Validation Error');
            return false;
        }
    }
    
  
    const saveBtn = this.querySelector('.btn-save');
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span>Saving...</span>';
    
    console.log('Form validation passed, submitting...');
  
    return true;
});


<?php if ($success_message): ?>
showSuccess('<?php echo addslashes($success_message); ?>', 'Success');
setTimeout(() => {
    location.reload();
}, 1500);
<?php endif; ?>

<?php if ($error_message): ?>
showError('<?php echo addslashes($error_message); ?>', 'Error');
<?php endif; ?>
</script>
<script src="js/notifications.js"></script>
</body>
</html>
