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

// Handle friend requests (Accept, Deny, or Defriend)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accept_requests']) && !empty($_POST['requests'])) {
        try {
            $requests = $_POST['requests'];

            // Begin transaction to accept friend requests
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE Friendship SET Status = 'accepted' WHERE Friend_RequesterId = ? AND Friend_RequesteeId = ?");

            foreach ($requests as $requesterId) {
                $stmt->execute([$requesterId, $userId]);
            }

            $pdo->commit();
            $successMessage = "Selected friend requests have been accepted.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error processing requests: " . htmlspecialchars($e->getMessage());
        }
    } elseif (isset($_POST['deny_requests']) && !empty($_POST['requests'])) {
        try {
            $requests = $_POST['requests'];

            // Begin transaction to deny friend requests
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("DELETE FROM Friendship WHERE Friend_RequesterId = ? AND Friend_RequesteeId = ?");

            foreach ($requests as $requesterId) {
                $stmt->execute([$requesterId, $userId]);
            }

            $pdo->commit();
            $successMessage = "Selected friend requests have been denied.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error processing requests: " . htmlspecialchars($e->getMessage());
        }
    } elseif (isset($_POST['defriend']) && !empty($_POST['friends'])) {
        try {
            $friends = $_POST['friends'];

            // Begin transaction to defriend users
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                DELETE FROM Friendship 
                WHERE (Friend_RequesterId = ? AND Friend_RequesteeId = ?)
                   OR (Friend_RequesterId = ? AND Friend_RequesteeId = ?)
            ");

            foreach ($friends as $friendId) {
                $stmt->execute([$userId, $friendId, $friendId, $userId]);
            }

            $pdo->commit();
            $successMessage = "Selected friends have been removed.";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error removing friends: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Fetch current friends with shared albums
$stmt = $pdo->prepare("
    SELECT 
        u.UserId AS FriendId,
        u.Name AS FriendName,
        COUNT(a.Album_Id) AS SharedAlbums
    FROM Friendship f
    JOIN User u 
        ON (f.Friend_RequesterId = u.UserId AND f.Friend_RequesteeId = ? AND f.Status = 'accepted')
        OR (f.Friend_RequesteeId = u.UserId AND f.Friend_RequesterId = ? AND f.Status = 'accepted')
    LEFT JOIN Album a 
        ON u.UserId = a.Owner_Id
    GROUP BY u.UserId, u.Name
");
$stmt->execute([$userId, $userId]);
$friends = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch friend requests
$stmt = $pdo->prepare("
    SELECT Friend_RequesterId AS RequesterId 
    FROM Friendship 
    WHERE Friend_RequesteeId = ? AND Status = 'request'
");
$stmt->execute([$userId]);
$friendRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid" style="min-height: calc(100vh - 56px);">
    <div class="row">
        <div class="col-lg-8 mx-auto mt-5">
            <h2 class="mb-3" style="color: #343a40;">My Friends</h2>
            <p style="color: #555;">
                Welcome <strong><?= htmlspecialchars($_SESSION['name']) ?></strong>! 
                (<a href="Logout.php" style="color: #00703D;">Not you? Change user here</a>)
            </p>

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

            <form method="POST" action="MyFriends.php" onsubmit="return confirmDefriend();">
                <div class="card mb-4">
                    <div class="card-body">
                        <h4 class="card-title" style="color: #343a40;">Friends</h4>
                        <?php if (!empty($friends)): ?>
                            <table class="table table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Shared Albums</th>
                                        <th>Defriend</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($friends as $friend): ?>
                                        <tr>
                                            <td>
                                                <a href="FriendPictures.php?friendId=<?= htmlspecialchars($friend['FriendId']) ?>" style="color: #00703D;">
                                                    <?= htmlspecialchars($friend['FriendName']) ?>
                                                </a>
                                            </td>
                                            <td><?= htmlspecialchars($friend['SharedAlbums']) ?></td>
                                            <td>
                                                <input type="checkbox" name="friends[]" value="<?= htmlspecialchars($friend['FriendId']) ?>">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" name="defriend" class="btn" style="background-color: #00703D; color: #fff;">Defriend Selected</button>
                            <a href="AddFriend.php" class="btn ml-3" style="background-color: #00703D; color: #fff;">Add Friends</a>
                        <?php else: ?>
                            <p>No friends to display.</p>
                            <a href="AddFriend.php" class="btn" style="background-color: #00703D; color: #fff;">Add Friends</a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title" style="color: #343a40;">Friend Requests</h4>
                        <?php if (!empty($friendRequests)): ?>
                            <table class="table table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Accept or Deny</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($friendRequests as $request): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($request['RequesterId']) ?></td>
                                            <td>
                                                <input type="checkbox" name="requests[]" value="<?= htmlspecialchars($request['RequesterId']) ?>">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" name="accept_requests" class="btn" style="background-color: #00703D; color: #fff;">Accept Selected</button>
                            <button type="submit" name="deny_requests" class="btn btn-secondary" onclick="return confirm('Are you sure you want to deny the selected requests?');">Deny Selected</button>
                        <?php else: ?>
                            <p>No friend requests to display.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function confirmDefriend() {
    const defriendSelected = document.activeElement.getAttribute('name') === 'defriend';
    if (defriendSelected) {
        return confirm("Are you sure you want to remove the selected friends?");
    }
    return true;
}
</script>

<?php include 'footer.php'; ?>
