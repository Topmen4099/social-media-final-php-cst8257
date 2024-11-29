<?php
// Start the session to track login status
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check login status
$isLoggedIn = isset($_SESSION['user_id']); // Assuming 'user_id' stores login state
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Algonquin Social Media</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .header {
            background-color: #333A40;
            padding: 4px;
        }
        .header a {
            color: #ffffff;
            margin-right: 15px;
            font-weight: bold;
            text-decoration: none;
        }
        .navbar-brand img {
            max-width: 60px;
            height: auto;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
<!-- Header -->
<header class="header">
    <nav class="navbar navbar-expand-lg navbar-dark">
        <a class="navbar-brand" href="index.php">
            <img src="images/ac-logo.png" alt="Algonquin Logo">
        </a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <li class="nav-item"><a href="index.php" class="nav-link">Home</a></li>
                <li class="nav-item"><a href="MyFriends.php" class="nav-link">My Friends</a></li>
                <li class="nav-item"><a href="MyAlbums.php" class="nav-link">My Albums</a></li>
                <li class="nav-item"><a href="MyPictures.php" class="nav-link">My Pictures</a></li>
                <li class="nav-item"><a href="UploadPictures.php" class="nav-link">Upload Pictures</a></li>
                <li class="nav-item">
                    <?php if ($isLoggedIn): ?>
                        <a href="Logout.php" class="nav-link">Log Out</a>
                    <?php else: ?>
                        <a href="Login.php" class="nav-link">Log In</a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </nav>
</header>
