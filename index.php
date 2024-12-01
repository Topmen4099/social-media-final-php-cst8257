<?php
// Include the header
include 'header.php';
?>

<style>
    body {
        background: url('images/home-bkg.webp') no-repeat center center fixed;
        background-size: cover;
    }
    .main-content {
        background: #fff; /* White background */
        color: #333A40; /* Text color */
        padding: 40px;
        border-radius: 8px;
        max-width: 600px;
        margin: 100px 0;
        box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
    }
    h1 {
        font-size: 2.5rem;
        font-weight: bold;
        margin-bottom: 20px;
    }
    p {
        font-size: 1.2rem;
        margin-bottom: 20px;
    }
    .btn-custom {
        background-color: #00703D;
        color: #fff;
        font-size: 1.1rem;
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        text-transform: uppercase;
        font-weight: bold;
        box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
    }
    .btn-custom:hover {
        background-color: #005A2F;
        color: #fff;
    }
</style>

<div class="container">
    <div class="main-content">
        <!-- Page title -->
        <h1>Welcome to Algonquin Social Media Website</h1>
        <p>
            Click one of the buttons below to get started!
        </p>
        <!-- Buttons for Login and Sign Up -->
        <div class="d-flex">
            <a href="Login.php" class="btn btn-custom mr-3">Log In</a>
            <a href="NewUser.php" class="btn btn-custom">Sign Up</a>
        </div>
    </div>
</div>

<?php
// Include the footer
include 'footer.php';
?>
