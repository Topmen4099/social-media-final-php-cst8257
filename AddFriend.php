<?php
include 'header.php';
include 'db_connection.php';

// Check if the user is logged in
if (!isset($_SESSION['userId'])) {
    header("Location: Login.php");
    exit();
}

$userId = $_SESSION['userId'];
$errors = [];
$successMessage = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $friendId = trim($_POST['friend_id']);

    // Validation
    if (empty($friendId)) {
        $errors[] = "Friend ID is required.";
    } elseif ($friendId === $userId) {
        $errors[] = "You cannot send a friend request to yourself.";
    } else {
        try {
            // Check if the user exists
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM User WHERE UserId = ?");
            $stmt->execute([$friendId]);
            $userExists = $stmt->fetchColumn();

            if (!$userExists) {
                $errors[] = "The specified user does not exist.";
            } else {
                // Check for existing relationships or requests
                $stmt = $pdo->prepare("
                    SELECT Status 
                    FROM Friendship 
                    WHERE (Friend_RequesterId = ? AND Friend_RequesteeId = ?) 
                       OR (Friend_RequesterId = ? AND Friend_RequesteeId = ?)
                ");
                $stmt->execute([$userId, $friendId, $friendId, $userId]);
                $existingStatus = $stmt->fetchColumn();

                if ($existingStatus === 'accepted') {
                    $errors[] = "You and {$friendId} are already friends.";
                } elseif ($existingStatus === 'request') {
                    $errors[] = "A friend request already exists between you and {$friendId}.";
                } else {
                    // Insert a new friend request
                    $stmt = $pdo->prepare("
                        INSERT INTO Friendship (Friend_RequesterId, Friend_RequesteeId, Status) 
                        VALUES (?, ?, 'request')
                    ");
                    $stmt->execute([$userId, $friendId]);

                    $successMessage = "Friend request sent to {$friendId}.";
                }
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<div class="container-fluid d-flex align-items-center justify-content-center p-0" style="min-height: 100vh; background-color: #f8f9fa;">
    <div class="row w-100">
        <div class="col-lg-6 d-flex flex-column align-items-center justify-content-center bg-light py-5">
            <div class="p-4 w-75">
                <h3 class="text-center mb-3" style="color: #343a40;">Add Friend</h3>
                <p class="text-center text-muted mb-4">Send a friend request to another user.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($successMessage): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
                <?php endif; ?>

                <form method="POST" action="AddFriend.php" class="needs-validation" novalidate>
                    <div class="form-group mb-4">
                        <label for="friend_id" class="form-label">Friend ID</label>
                        <input 
                            type="text" 
                            class="form-control <?= !empty($errors) ? 'is-invalid' : '' ?>" 
                            id="friend_id" 
                            name="friend_id" 
                            value="<?= htmlspecialchars($_POST['friend_id'] ?? '') ?>" 
                            placeholder="Enter the User ID of your friend" 
                            required>
                        <div class="invalid-feedback">Please provide a valid Friend ID.</div>
                    </div>
                    <button type="submit" class="btn" style="background-color: #00703D; color: #fff; width: 100%;">Send Friend Request</button>
                </form>
            </div>
        </div>

        <div class="col-lg-6 d-none d-lg-block" style="
            background-image: url('images/friends-bkg.webp');
            background-size: cover;
            background-position: center;
            height: 100vh;
        ">
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
