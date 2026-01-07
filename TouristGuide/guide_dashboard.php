<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'guide') {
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
    <title>Guide Dashboard - Tourist Guide</title>
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="css/header.css">
    <style>
        .dashboard-container { max-width: 700px; margin: 0 auto; padding: 2rem 1rem; background: #fff; border-radius: 10px; box-shadow: 0 6px 24px rgba(102,126,234,0.08); margin-top: 120px; }
        .dashboard-title { font-size: 2rem; margin-bottom: 1.5rem; color: #764ba2; }
        .dashboard-section { margin-bottom: 2rem; }
    </style>
</head>
<body>
<?php include 'includes/header.php'; ?>
<main class="page-main">
    <div class="dashboard-container">
        <div class="dashboard-title">Welcome, Guide <?php echo htmlspecialchars($username); ?>!</div>
        <div class="dashboard-section">
            <h2 class="h2">Your Assigned Tours</h2>
            <!-- <p>Coming soon: List of tours you are guiding.</p> -->
        </div>
        <div class="dashboard-section">
            <!-- <h2 class="h2">Manage Your Profile</h2> -->
            <!-- <a href="profile.php" class="btn btn-primary">Edit Profile</a> -->
        </div>
    </div>
</main>
</body>
</html>
