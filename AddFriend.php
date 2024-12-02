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

<div class="d-flex flex-column ">
    <!-- Main Content -->
    <div class="d-flex flex-fill" style="height: calc(100vh - 151px);">
        <!-- Left Side: Form -->
        <div class="col-lg-6 d-flex align-items-center justify-content-center">
            <div class="rounded p-5" style="background-color: #e9f7ec; border: 1px solid #d3d3d3; max-width: 400px; width: 100%; padding-top: 50px; padding-bottom: 50px;">
                <h3 class="text-center mb-4" style="color: #343a40;">Add Friend</h3>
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
                    <div class="form-group mb-3">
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
                    <button type="submit" class="btn" style="background-color: #00703D; color: white; width: 100%;">Send Friend Request</button>
                </form>
            </div>
        </div>

        <!-- Right Side: Background Image -->
        <div class="col-lg-6 d-none d-lg-block p-0">
            <div style="
                background-image: url('images/friends-bkg.webp');
                background-size: cover;
                background-position: center;
                height: calc(100vh - 151px);
                width: 100%;
            "></div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
