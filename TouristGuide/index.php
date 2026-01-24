<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Welcome - Tourist Guide</title>
	<link rel="stylesheet" href="css/responsive.css">
	<link rel="stylesheet" href="css/header.css">
	<link rel="stylesheet" href="css/register.css">
</head>
<body>
	<?php include 'includes/header.php'; ?>
	<main class="page-main">
		<div class="register-container">
			<h2>Welcome to Tourist Guide</h2>
			<p>Your journey starts here. Please log in or register to continue.</p>
			<div style="display: flex; gap: 20px; justify-content: center; margin-top: 30px;">
				<a href="Login.php" class="btn-register" style="text-align:center; text-decoration:none;">Login</a>
				<a href="Register.php" class="btn-register" style="text-align:center; text-decoration:none;">Register</a>
			</div>
		</div>
	</main>
	<footer style="background:#222; color:#fff; text-align:center; padding:1em 0; position:fixed; width:100%; bottom:0;">
    &copy; 2026 Your Website Name. All rights reserved.
</footer>
</body>
</html>