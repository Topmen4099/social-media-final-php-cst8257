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

<div class="container-fluid" style="background-color: #f8f9fa; min-height: calc(100vh - 112px);">
    <div class="row justify-content-center">
        <div class="col-lg-8 col-md-10">
            <h2 class="my-4 text-center" style="color: #343a40;">Feed</h2>
            <p class="text-center text-muted">Here are the latest albums from your friends:</p>

            <?php if (!empty($albums)): ?>
                <div class="d-flex flex-column align-items-center">
                    <?php foreach ($albums as $album): ?>
                        <div class="card mb-4 w-100" style="max-width: 700px; border: 1px solid #d3d3d3; background-color: #ffffff;">
                            <!-- Album Thumbnail -->
                            <?php if (!empty($album['Thumbnail'])): ?>
                                <img src="uploads/<?= htmlspecialchars($album['Thumbnail']) ?>" 
                                     class="card-img-top" 
                                     style="height: 300px; object-fit: cover;" 
                                     alt="Album Thumbnail">
                            <?php else: ?>
                                <img src="images/placeholder.png" 
                                     class="card-img-top" 
                                     style="height: 300px; object-fit: cover;" 
                                     alt="Placeholder Thumbnail">
                            <?php endif; ?>

                            <div class="card-body">
                                <!-- Album Title -->
                                <h4 class="card-title" style="color: #00703D;"><?= htmlspecialchars($album['Title']) ?></h4>
                                
                                <!-- Album Owner -->
                                <h6 class="card-subtitle mb-3 text-muted">By <?= htmlspecialchars($album['OwnerName']) ?></h6>

                                <!-- Album Description -->
                                <p class="card-text"><?= htmlspecialchars($album['Description']) ?></p>

                                <!-- View Album Button -->
                                <div class="text-center">
                                    <a href="FriendPictures.php?friendId=<?= htmlspecialchars($album['Owner_Id']) ?>&albumId=<?= htmlspecialchars($album['Album_Id']) ?>" class="btn" style="background-color: #00703D; color: white; width: 150px;">View Album</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-center text-muted">No albums to display. Encourage your friends to share their albums!</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
