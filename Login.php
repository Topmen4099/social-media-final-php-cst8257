<?php
session_start();
include 'Functions.php';

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$userId = $password = '';
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $userId = trim($_POST["userId"]);
    $password = trim($_POST["password"]);

    // Validate inputs
    $errors['userId'] = validateUserIdLogin($userId);
    $errors['password'] = validatePasswordLogin($password);

    // Filter out empty error messages
    $errors = array_filter($errors);

    if (empty($errors)) {
        $loginResult = validateLoginInfo($userId, $password);

        if (!is_array($loginResult)) {
            $errors['login'] = "An unexpected error occurred. Please try again.";
        } elseif (isset($loginResult['error'])) {
            $errors['login'] = $loginResult['error'];
        } else {
            $_SESSION['userId'] = $loginResult['userId'];
            $_SESSION['name'] = $loginResult['name'];
            
            header("Location: Feed.php");
            exit();
        }
    }
}
?>

<div class="d-flex flex-column min-vh-100">
    <!-- Header -->
    <?php include 'header.php'; ?>

    <!-- Main Content -->
    <div class="d-flex flex-fill">
        <!-- Left Side: Login Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center bg-light p-5">
            <div class="w-50" style="background-color: #EAF7EB; border: 1px solid #CCCCCC; padding: 40px 20px; border-radius: 8px;">
                <h3 class="text-center mb-3" style="color: #343a40;">Log In</h3>
                <p class="text-center text-muted mb-4">
                    You need to <a href="NewUser.php" style="color: #00703D;">sign up</a> if you are a new user.
                </p>

                <!-- Login Form -->
                <form method="POST" action="Login.php" novalidate>
                    <div class="form-group mb-3">
                        <label for="userId" class="form-label">User ID</label>
                        <input 
                            type="text" 
                            id="userId" 
                            name="userId" 
                            class="form-control <?php echo isset($errors['userId']) ? 'is-invalid' : ''; ?>" 
                            value="<?php echo htmlspecialchars($userId); ?>" 
                            placeholder="Enter your User ID" 
                            required>
                        <div class="invalid-feedback"><?php echo $errors['userId'] ?? ''; ?></div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" 
                            placeholder="Enter your password" 
                            required>
                        <div class="invalid-feedback"><?php echo $errors['password'] ?? ''; ?></div>
                    </div>

                    <?php if (isset($errors['login'])): ?>
                    <div class="alert alert-danger text-center">
                        <?php echo $errors['login']; ?>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-block w-100" style="border-radius: 5px; background-color: #00703D; color: #fff;">Log In</button>
                </form>
            </div>
        </div>

        <!-- Right Side: Background Image -->
        <div class="col-lg-6 d-none d-lg-block p-0">
            <div style="
                background-image: url('images/login-bkg.webp');
                background-size: cover;
                background-position: center;
                height: calc(100vh - 151px); /* 151px is the combined height of the header and footer */
                ">
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'footer.php'; ?>
</div>
