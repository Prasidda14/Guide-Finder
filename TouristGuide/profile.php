<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: Login.php');
    exit;
}

// Database connection (update with your DB credentials)

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tourist_guide";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];

// Handle profile update
$updateMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = $conn->real_escape_string($_POST['username']);
    $email = $conn->real_escape_string($_POST['email']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $sql = "UPDATE users SET username='$username', email='$email', gender='$gender' WHERE id=$user_id";
    if ($conn->query($sql)) {
        $updateMsg = 'Profile updated successfully!';
        $_SESSION['username'] = $username;
    } else {
        $updateMsg = 'Error updating profile.';
    }
}

// Handle profile picture upload
$profilePicMsg = '';
if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
    $targetDir = 'uploads/profile_pics/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
    $fileName = 'user_' . $user_id . '.' . $ext;
    $targetFile = $targetDir . $fileName;
    if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $targetFile)) {
        $conn->query("UPDATE users SET profile_pic='$fileName' WHERE id=$user_id");
        $profilePicMsg = 'Profile picture updated!';
    } else {
        $profilePicMsg = 'Failed to upload profile picture.';
    }
}

// Fetch user info
$result = $conn->query("SELECT username, email, gender, profile_pic FROM users WHERE id=$user_id");
$user = $result->fetch_assoc();
$profilePicUrl = $user['profile_pic'] ? 'uploads/profile_pics/' . $user['profile_pic'] : 'img/default_profile.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="css/header.css">
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<div class="profile-container">
    <h2>Your Profile</h2>
    <img src="<?php echo htmlspecialchars($profilePicUrl); ?>" alt="Profile Picture" class="profile-pic">
    <form method="post" enctype="multipart/form-data" class="profile-form">
        <label>Change Profile Picture:</label><br>
        <input type="file" name="profile_pic" accept="image/*"><br>
        <button type="submit">Upload</button>
        <?php if ($profilePicMsg) echo '<div class="msg">' . htmlspecialchars($profilePicMsg) . '</div>'; ?>
    </form>
    <form method="post" class="profile-form">
        <label>Username:</label>
        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
        <label>Email:</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        <label>Gender:</label>
        <select name="gender" required>
            <option value="">Select Gender</option>
            <option value="male" <?php echo ($user['gender'] == 'male') ? 'selected' : ''; ?>>Male</option>
            <option value="female" <?php echo ($user['gender'] == 'female') ? 'selected' : ''; ?>>Female</option>
            <option value="other" <?php echo ($user['gender'] == 'other') ? 'selected' : ''; ?>>Other</option>
        </select>
        <button type="submit" name="update_profile">Update Profile</button>
        <?php if ($updateMsg) echo '<div class="msg">' . htmlspecialchars($updateMsg) . '</div>'; ?>
    </form>
</div>
</body>
</html>
