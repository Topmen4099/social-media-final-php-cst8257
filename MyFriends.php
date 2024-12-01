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

<div class="container mt-5">
    <h2>My Friends</h2>
    <p>Welcome <?= htmlspecialchars($_SESSION['name']) ?>! (<a href="Logout.php">Not you? Change user here</a>)</p>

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

    <form method="POST" action="MyFriends.php" onsubmit="return confirmAction();">
        <h4>Friends:</h4>
        <?php if (!empty($friends)): ?>
            <table class="table table-bordered">
                <thead>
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
                                <a href="FriendPictures.php?friendId=<?= htmlspecialchars($friend['FriendId']) ?>">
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
            <button type="submit" name="defriend" class="btn btn-danger">Defriend Selected</button>
            <a href="AddFriend.php" class="btn btn-success ml-3">Add Friends</a>
        <?php else: ?>
            <p>No friends to display.</p>
            <a href="AddFriend.php" class="btn btn-success">Add Friends</a>
        <?php endif; ?>

        <hr>

        <h4>Friend Requests:</h4>
        <?php if (!empty($friendRequests)): ?>
            <table class="table table-bordered">
                <thead>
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
            <button type="submit" name="accept_requests" class="btn btn-primary">Accept Selected</button>
            <button type="submit" name="deny_requests" class="btn btn-secondary" onclick="return confirm('Are you sure you want to deny the selected requests?');">Deny Selected</button>
        <?php else: ?>
            <p>No friend requests to display.</p>
        <?php endif; ?>
    </form>
</div>

<!-- JavaScript for Confirmation -->
<script>
function confirmAction() {
    const defriendButtonClicked = document.activeElement.getAttribute('name') === 'defriend';
    if (defriendButtonClicked) {
        return confirm("The selected friends will be defriended. Are you sure?");
    }
    return true;
}
</script>

<?php include 'footer.php'; ?>
   