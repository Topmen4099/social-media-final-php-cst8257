<?php
session_start();
include 'header.php'; 
include 'Functions.php';

// Enable error reporting for development
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$userId = $name = $phone = $password = $passwordAgain = '';
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect form data
    $userId = isset($_POST['userId']) ? trim($_POST["userId"]) : '';
    $name = isset($_POST['name']) ? $_POST['name'] : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $password = trim($_POST["password"]);
    $passwordAgain = trim($_POST["passwordAgain"]);

    // Validate inputs
    $errors['name'] = validateName($name);
    $errors['phone'] = validatePhone($phone);
    $errors['userId'] = validateUserId($userId);
    $errors['password'] = validatePassword($password);
    $errors['passwordAgain'] = validatePasswordAgain($password, $passwordAgain);

    // Filter out empty error messages
    $errors = array_filter($errors);

    if (empty($errors)) {
        $addUserError = addNewUser($userId, $name, $phone, $password);

        if ($addUserError) {
            $errors['userId'] = $addUserError;
        } else {
            $_SESSION['userId'] = $userId;
            $_SESSION['name'] = $name;
            $_SESSION['phone'] = $phone;
            header("Location: MyAlbums.php");
            exit();
        }
    }
}
?>

<div class="d-flex flex-column ">

    <!-- Main Content -->
    <div class="d-flex flex-fill">
        <!-- Left Side: Sign Up Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center bg-light p-5">
            <div class="w-50" style="background-color: #EAF7EB; border: 1px solid #CCCCCC; padding: 40px 20px; border-radius: 8px;">
                <h3 class="text-center mb-3" style="color: #343a40;">Sign Up</h3>
                <p class="text-center text-muted mb-4">All fields are required.</p>

                <!-- Sign Up Form -->
                <form method="POST" action="NewUser.php" novalidate>
                    <!-- Name Field -->
                    <div class="form-group mb-3">
                        <label for="name" class="form-label">Name</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>" 
                            value="<?php echo htmlspecialchars($name); ?>" 
                            placeholder="Enter your full name" 
                            required>
                        <div class="invalid-feedback"><?php echo $errors['name'] ?? ''; ?></div>
                    </div>

                    <!-- Phone Field -->
                    <div class="form-group mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input 
                            type="text" 
                            id="phone" 
                            name="phone" 
                            class="form-control <?php echo isset($errors['phone']) ? 'is-invalid' : ''; ?>" 
                            value="<?php echo htmlspecialchars($phone); ?>" 
                            placeholder="nnn-nnn-nnnn" 
                            required>
                        <div class="invalid-feedback"><?php echo $errors['phone'] ?? ''; ?></div>
                    </div>

                    <!-- User ID Field -->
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

                    <!-- Password Field -->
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

                    <!-- Confirm Password Field -->
                    <div class="form-group mb-4">
                        <label for="passwordAgain" class="form-label">Confirm Password</label>
                        <input 
                            type="password" 
                            id="passwordAgain" 
                            name="passwordAgain" 
                            class="form-control <?php echo isset($errors['passwordAgain']) ? 'is-invalid' : ''; ?>" 
                            placeholder="Confirm your password" 
                            required>
                        <div class="invalid-feedback"><?php echo $errors['passwordAgain'] ?? ''; ?></div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-block w-100" style="border-radius: 5px; background-color: #00703D; color: #fff;">Sign Up</button>
                </form>
            </div>
        </div>

        <!-- Right Side: Background Image -->
        <div class="col-lg-6 d-none d-lg-block p-0">
            <div style="
                background-image: url('images/login-bkg.webp');
                background-size: cover;
                background-position: center;
                height: calc(100vh - 151px); 
                ">
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include 'footer.php'; ?>
</div>
