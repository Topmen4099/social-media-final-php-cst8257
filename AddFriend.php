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
                // **Corrected: Removed incorrect `$stmt->fetchColumn()` and changed logic**
                // Check if they are already friends or mutual request exists
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) 
                    FROM Friendship 
                    WHERE (Friend_RequesterId = ? AND Friend_RequesteeId = ? AND Status = 'accepted')
                       OR (Friend_RequesterId = ? AND Friend_RequesteeId = ? AND Status = 'accepted')
                ");
                $stmt->execute([$userId, $friendId, $friendId, $userId]);
                $alreadyFriends = $stmt->fetchColumn(); // **Fetch the count**

                if ($alreadyFriends > 0) { // **Corrected comparison**
                    $errors[] = "You and {$friendId} are already friends.";
                } else {
                    // Check for mutual pending request
                    $stmt = $pdo->prepare("
                        SELECT COUNT(*) 
                        FROM Friendship 
                        WHERE Friend_RequesterId = ? AND Friend_RequesteeId = ? AND Status = 'request'
                    ");
                    $stmt->execute([$friendId, $userId]); // **Switched friendId and userId for mutual check**
                    $mutualRequest = $stmt->fetchColumn(); // **Fetch the count**

                    if ($mutualRequest > 0) { // **Corrected comparison**
                        // Automatically establish friendship
                        $pdo->beginTransaction();

                        // Update the status of the mutual request to 'accepted' for both users
                        $stmt = $pdo->prepare("
                            UPDATE Friendship 
                            SET Status = 'accepted' 
                            WHERE (Friend_RequesterId = ? AND Friend_RequesteeId = ?) 
                               OR (Friend_RequesterId = ? AND Friend_RequesteeId = ?)
                        ");
                        $stmt->execute([$userId, $friendId, $friendId, $userId]); // **Fixed query parameters**

                        $pdo->commit();
                        $successMessage = "You and {$friendId} are now friends.";
                    } else {
                        // Insert a new friend request
                        $stmt = $pdo->prepare("
                            INSERT INTO Friendship (Friend_RequesterId, Friend_RequesteeId, Status) 
                            VALUES (?, ?, 'request')
                        ");
                        $stmt->execute([$userId, $friendId]); // **Insert new request**

                        $successMessage = "Friend request sent to {$friendId}.";
                    }
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<div class="container mt-5">
    <h2>Add Friend</h2>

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
        <div class="alert alert-success">
            <?= htmlspecialchars($successMessage) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="AddFriend.php" class="needs-validation" novalidate>
        <div class="form-group" style="width: 30%;">
            <label for="friend_id">Friend ID:</label>
            <input 
                type="text" 
                class="form-control <?= !empty($errors) ? 'is-invalid' : '' ?>" 
                id="friend_id" 
                name="friend_id" 
                value="<?= htmlspecialchars($_POST['friend_id'] ?? '') ?>" 
                required>
            <div class="invalid-feedback">Please provide a valid Friend ID.</div>
        </div>
        <button type="submit" class="btn btn-primary">Send Friend Request</button>
        <button type="reset" class="btn btn-secondary">Clear</button>
    </form>
</div>

<?php include 'footer.php'; ?>
 