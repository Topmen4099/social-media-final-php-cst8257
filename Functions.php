<?php
class User {

    private $userId;
    private $name;
    private $phone;
    private $messages;

    public function __construct($userId, $name, $phone) {
        $this->userId = $userId;
        $this->name = $name;
        $this->phone = $phone;

        $this->messages = array();
    }

    public function getUserId() {
        return $this->userId;
    }

    public function getName() {
        return $this->name;
    }

    public function getPhone() {
        return $this->phone;
    }
}

function getPDO() {
    $dbConnection = parse_ini_file("FinalProject.ini");
    extract($dbConnection);
    return new PDO($dsn, $scriptUser, $scriptPassword);
}

// New User
function validateUserId($userId) {
    if (empty($userId)) {
        return "User Id is required.";
    }
    return "";
}

function validateName($name) {
    if (empty($name)) {
        return "Name is required.";
    }
    return "";
}

function validatePhone($phone) {
    if (!preg_match('/^[2-9]\d{2}-\d{3}-\d{4}$/', $phone)) {
        return "Phone number must be in format nnn-nnn-nnnn.";
    }
    return "";
}

function validatePassword($password) {
    if (strlen($password) < 6 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
        return "Password must be at least 6 characters long and contain at least one uppercase letter, one lowercase letter, and one digit.";
    }
    return "";
}

function validatePasswordAgain($password, $passwordAgain) {
    if ($password !== $passwordAgain) {
        return "Passwords do not match.";
    }
    return "";
}

function addNewUser($userId, $name, $phone, $password) {
    try {
        $pdo = getPDO();

        // Check if User Id already exists
        $checkStmt = $pdo->prepare("SELECT * FROM User WHERE UserId = :userId");
        $checkStmt->execute(['userId' => $userId]);

        if ($checkStmt->rowCount() > 0) {
            return "A user with this Id has already signed up.";
        }

        // Insert new student with hashed password
        $insertStmt = $pdo->prepare("INSERT INTO User (UserId, Name, Phone, Password) VALUES (:userId, :name, :phone, :password)");
        $insertStmt->execute([
            'userId' => $userId,
            'name' => $name,
            'phone' => $phone,
            'password' => password_hash($password, PASSWORD_DEFAULT) // Hash password
        ]);

        return null; // Success, no error
    } catch (PDOException $e) {
        return "Database error: " . $e->getMessage();
    }
}

// Login
function validateUserIdLogin($userId) {
    if (empty($userId)) {
        return "User Id cannot be blank.";
    }
}

function validatePasswordLogin($password) {
    if (empty($password)) {
        return "Password cannot be blank.";
    }
}

function validateLoginInfo($userId, $password) {
    try {
        $pdo = getPDO();

        // Check if the UserId exists
        $query = $pdo->prepare("SELECT * FROM User WHERE UserId = :userId");
        $query->execute(['userId' => $userId]);
        $user = $query->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['Password'])) {
            return "Incorrect User Id and/or Password!";
        }

        // Return the user's name if login is successful
        return ["name" => $user['Name'], "userId" => $userId];
    } catch (PDOException $e) {
        return ["error" => "Database error: " . $e->getMessage()];
    }
}