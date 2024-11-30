<!DOCTYPE html>
<!--
Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/EmptyPHPWebPage.php to edit this template
-->
<?php
session_start();
include 'header.php'; 
include 'Functions.php';
?>
<html>
    <head>
        <meta charset="UTF-8">
        <title>New User</title>
        <style>
            tr {
                height: 35px;
                width: 100%;
            }

            th {
                padding-right: 10px;
            }

            td {
                width: fit-content;
                margin-right: 10px;
                padding-right: 10px;
            }

            .error-message {
                color: red;
                margin-left: 10px;
                width: 100%;
            }
        </style>
    </head>
    <body>
        <h1 align="center">Sign Up</h1>  
        <?php
        // put your code here
        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $userId = $name = $phone = $password = $passwordAgain = '';
        $errors = [];

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            // collect form data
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
                }
                
                else {
                    $_SESSION['userId'] = $userId;
                    $_SESSION['name'] = $name;
                    $_SESSION['phone'] = $phone;
                    $_SESSION['password'] = $password;
                    $_SESSION['passwordAgain'] = $passwordAgain;
                    header("Location: MyAlbums.php");
                    exit();
                }
            }
        }
        ?>
        <form method="POST" action="NewUser.php">
            <p align="center">All fields are required.</p>
            <table align="center" style="width: fit-content;">
                <tr>
                    <th>User Id:</th>
                    <td>
                        <input type="text" id="userId" name="userId" value="<?php echo htmlspecialchars($userId); ?>">
                        <span class="error-message"><?php echo $errors['userId'] ?? ''; ?></span><br>
                    </td>
                </tr>

                <tr>
                    <th>Name:</th>
                    <td>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>">
                        <span class="error-message"><?php echo $errors['name'] ?? ''; ?></span><br>
                    </td>
                </tr>

                <tr>
                    <th>Phone Number:<br><small>(nnn-nnn-nnnn)</small></th>
                    <td>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
                        <span class="error-message"><?php echo $errors['phone'] ?? ''; ?></span><br>
                    </td>
                </tr>

                <tr>
                    <th>Password:</th>
                    <td>
                        <input type="password" id="password" name="password" value="<?php echo htmlspecialchars($password); ?>">
                        <span class="error-message"><?php echo $errors['password'] ?? ''; ?></span><br>
                    </td>
                </tr>

                <tr>
                    <th>Confirm Password:</th>
                    <td>
                        <input type="password" id="passwordAgain" name="passwordAgain" value="<?php echo htmlspecialchars($passwordAgain); ?>">
                        <span class="error-message"><?php echo $errors['passwordAgain'] ?? ''; ?></span><br>
                    </td>
                </tr>
            </table>
            <br>
            <div id="buttons" align="center">
                <button type="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>
        <?php
        ?>
    </body>
</html>
<?php include 'footer.php'; ?>
