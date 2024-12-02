<?php
include 'header.php';
include 'db_connection.php';

// Check if the user is logged in
if (!isset($_SESSION['userId'])) {
    header("Location: Login.php");
    exit();
}

$userId = $_SESSION['userId'];

// Fetch the latest albums by the user's friends
$stmt = $pdo->prepare("
    SELECT a.Album_Id, a.Title, a.Description, a.Owner_Id, u.Name AS OwnerName, 
           (SELECT File_Name FROM Picture p WHERE p.Album_Id = a.Album_Id LIMIT 1) AS Thumbnail
    FROM Friendship f
    JOIN Album a ON (f.Friend_RequesterId = a.Owner_Id AND f.Friend_RequesteeId = ? AND f.Status = 'accepted')
                 OR (f.Friend_RequesteeId = a.Owner_Id AND f.Friend_RequesterId = ? AND f.Status = 'accepted')
    JOIN User u ON a.Owner_Id = u.UserId
    ORDER BY a.Album_Id DESC
    LIMIT 10
");
$stmt->execute([$userId, $userId]);
$albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container mt-5 text-center">
    <h2>Feed</h2>
    <p>Here are the latest albums from your friends:</p>

    <?php if (!empty($albums)): ?>
        <div class="d-flex flex-wrap justify-content-center">
            <?php foreach ($albums as $album): ?>
                <div class="card m-3" style="width: 18rem;">
                    <!-- Thumbnail Image -->
                    <?php if (!empty($album['Thumbnail'])): ?>
                        <img src="uploads/<?= htmlspecialchars($album['Thumbnail']) ?>" class="card-img-top" alt="Album Thumbnail">
                    <?php else: ?>
                        <img src="images/placeholder.png" class="card-img-top" alt="Placeholder Thumbnail">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($album['Title']) ?></h5>
                        <h6 class="card-subtitle mb-2 text-muted">By <?= htmlspecialchars($album['OwnerName']) ?></h6>
                        <p class="card-text"><?= htmlspecialchars($album['Description']) ?></p>
                        <p class="text-muted">Date Posted: <em>Placeholder Date</em></p>
                        <a href="FriendPictures.php?friendId=<?= htmlspecialchars($album['Owner_Id']) ?>&albumId=<?= htmlspecialchars($album['Album_Id']) ?>" class="btn btn-primary">View Album</a>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p>No albums to display. Encourage your friends to share their albums!</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
