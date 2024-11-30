<?php
session_start();
include 'header.php';
include 'Functions.php';

// Enable error reporting for development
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
        
        if (isset($loginResult['error'])) {
            // Add login error to errors array
            $errors['login'] = $loginResult['error'];
        } else {
            // Login successful - store userId and name in session
            $_SESSION['userId'] = $loginResult['userId'];
            $_SESSION['name'] = $loginResult['name'];
            
            header("Location: MyAlbums.php");
            exit();
        }
    }
}
?>

<html>
<head>
    <meta charset="UTF-8">
    <title>Log In</title>
    <style>
        .error-message {
            color: red;
            margin-left: 10px;
            width: 100%;
        }
    </style>
</head>
<body>
    <h1 align="center">Log In</h1>
    <p align="center">You need to <a href="NewUser.php">sign up</a> if you are a new user</p>
    
    <form method="POST" action="Login.php">
        <table align="center" style="width: fit-content;">
            <?php if (isset($errors['login'])): ?>
            <tr>
                <td colspan="2" align="center">
                    <span class="error-message"><?php echo $errors['login']; ?></span>
                </td>
            </tr>
            <?php endif; ?>
            <tr>
                <th>User Id:</th>
                <td>
                    <input type="text" id="userId" name="userId" value="<?php echo htmlspecialchars($userId); ?>">
                    <span class="error-message"><?php echo $errors['userId'] ?? ''; ?></span><br>
                </td>
            </tr>

            <tr>
                <th>Password:</th>
                <td>
                    <input type="password" id="password" name="password">
                    <span class="error-message"><?php echo $errors['password'] ?? ''; ?></span><br>
                </td>
            </tr>
        </table>
        <br>
        <div align="center">
            <button type="submit" class="btn btn-primary">Log In</button>
        </div>
    </form>
</body>
</html>

<?php include 'footer.php'; ?>
