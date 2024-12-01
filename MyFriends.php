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
    if (isset($_POST['defriend'])) {
        $selectedFriends = $_POST['friends'] ?? [];
        if (!empty($selectedFriends)) {
            try {
                $pdo->beginTransaction();

                foreach ($selectedFriends as $friendId) {
                    // Remove the friendship relationship
                    $stmt = $pdo->prepare("DELETE FROM Friendship WHERE (Friend_RequesterId = ? AND Friend_RequesteeId = ?) OR (Friend_RequesterId = ? AND Friend_RequesteeId = ?)");
                    $stmt->execute([$userId, $friendId, $friendId, $userId]);
                }

                $pdo->commit();
                $successMessage = "Selected friend(s) have been removed.";
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = "An error occurred while removing friends.";
            }
        } else {
            $errors[] = "You must select at least one friend to remove.";
        }
    }

    if (isset($_POST['accept_requests'])) {
        $selectedRequests = $_POST['requests'] ?? [];
        if (!empty($selectedRequests)) {
            try {
                $pdo->beginTransaction();

                foreach ($selectedRequests as $requesterId) {
                    // Update request status to accepted
                    $stmt = $pdo->prepare("UPDATE Friendship SET Status = 'accepted' WHERE Friend_RequesterId = ? AND Friend_RequesteeId = ?");
                    $stmt->execute([$requesterId, $userId]);

                    // Add reciprocal relationship
                    $stmt = $pdo->prepare("INSERT INTO Friendship (Friend_RequesterId, Friend_RequesteeId, Status) VALUES (?, ?, 'accepted')");
                    $stmt->execute([$userId, $requesterId]);
                }

                $pdo->commit();
                $successMessage = "Selected friend request(s) have been accepted.";
            } catch (PDOException $e) {
                $pdo->rollBack();
                $errors[] = "An error occurred while accepting friend requests.";
            }
        } else {
            $errors[] = "You must select at least one request to accept.";
        }
    }

    if (isset($_POST['deny_requests'])) {
        $selectedRequests = $_POST['requests'] ?? [];
        if (!empty($selectedRequests)) {
            try {
                foreach ($selectedRequests as $requesterId) {
                    // Remove the friend request
                    $stmt = $pdo->prepare("DELETE FROM Friendship WHERE Friend_RequesterId = ? AND Friend_RequesteeId = ?");
                    $stmt->execute([$requesterId, $userId]);
                }

                $successMessage = "Selected friend request(s) have been denied.";
            } catch (PDOException $e) {
                $errors[] = "An error occurred while denying friend requests.";
            }
        } else {
            $errors[] = "You must select at least one request to deny.";
        }
    }
}

// Fetch current friends
$stmt = $pdo->prepare("SELECT Friend_RequesterId AS FriendId FROM Friendship WHERE Friend_RequesteeId = ? AND Status = 'accepted'
                       UNION
                       SELECT Friend_RequesteeId AS FriendId FROM Friendship WHERE Friend_RequesterId = ? AND Status = 'accepted'");
$stmt->execute([$userId, $userId]);
$friends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch friend requests
$stmt = $pdo->prepare("SELECT Friend_RequesterId AS RequesterId FROM Friendship WHERE Friend_RequesteeId = ? AND Status = 'request'");
$stmt->execute([$userId]);
$friendRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container mt-5">
    <h2>My Friends</h2>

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

    <form method="POST" action="MyFriends.php">
        <h4>Your Friends</h4>
        <?php if (!empty($friends)): ?>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Friend Name</th>
                        <th>Select</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($friends as $friend): ?>
                        <tr>
                            <td><a href="FriendPictures.php?friendId=<?= htmlspecialchars($friend['FriendId']) ?>"><?= htmlspecialchars($friend['FriendId']) ?></a></td>
                            <td><input type="checkbox" name="friends[]" value="<?= htmlspecialchars($friend['FriendId']) ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" name="defriend" class="btn btn-danger">Defriend Selected</button>
        <?php else: ?>
            <p>No friends to display.</p>
        <?php endif; ?>
        <hr>

        <h4>Friend Requests</h4>
        <?php if (!empty($friendRequests)): ?>
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Requester Name</th>
                        <th>Select</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($friendRequests as $request): ?>
                        <tr>
                            <td><?= htmlspecialchars($request['RequesterId']) ?></td>
                            <td><input type="checkbox" name="requests[]" value="<?= htmlspecialchars($request['RequesterId']) ?>"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" name="accept_requests" class="btn btn-primary">Accept Selected</button>
            <button type="submit" name="deny_requests" class="btn btn-secondary">Deny Selected</button>
        <?php else: ?>
            <p>No friend requests to display.</p>
        <?php endif; ?>
    </form>
</div>

<?php include 'footer.php'; ?>
