<?php
include 'header.php';
include 'db_connection.php';

// Check if the user is logged in
if (!isset($_SESSION['userId'])) {
    header("Location: Login.php");
    exit();
}

$userId = $_SESSION['userId'];
$friendId = $_GET['friendId'] ?? null; // Get the friend's ID from the query parameter

if (!$friendId) {
    die("Friend ID is required to view shared albums.");
}

// Fetch the friend's shared albums
$stmt = $pdo->prepare("
    SELECT a.Album_Id, a.Title 
    FROM Album a
    WHERE a.Owner_Id = ? AND a.Accessibility_Code = 'shared'
");
$stmt->execute([$friendId]);
$albums = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle album selection
$selectedAlbumId = $_GET['albumId'] ?? ($albums[0]['Album_Id'] ?? null);
$pictures = [];
if ($selectedAlbumId) {
    $stmt = $pdo->prepare("
        SELECT Picture_Id, Title, File_Name, Description
        FROM Picture
        WHERE Album_Id = ?
    ");
    $stmt->execute([$selectedAlbumId]);
    $pictures = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="container mt-5">
    <h2>Friend's Pictures</h2>
    <p>Viewing shared albums of friend: <strong><?= htmlspecialchars($friendId) ?></strong></p>

    <?php if (!empty($albums)): ?>
        <!-- Album Selection -->
        <form method="GET" action="FriendPictures.php" class="mb-4">
            <input type="hidden" name="friendId" value="<?= htmlspecialchars($friendId) ?>">
            <div class="form-group" style="width: 30%;">
                <label for="albumId">Select an Album:</label>
                <select name="albumId" id="albumId" class="form-control" onchange="this.form.submit()">
                    <?php foreach ($albums as $album): ?>
                        <option value="<?= htmlspecialchars($album['Album_Id']) ?>" <?= $album['Album_Id'] == $selectedAlbumId ? 'selected' : '' ?>>
                            <?= htmlspecialchars($album['Title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <!-- Pictures Thumbnails -->
        <?php if (!empty($pictures)): ?>
            <div class="row">
                <?php foreach ($pictures as $picture): ?>
                    <div class="col-md-3">
                        <div class="card mb-4">
                            <img src="uploads/<?= htmlspecialchars($picture['File_Name']) ?>" class="card-img-top" alt="<?= htmlspecialchars($picture['Title']) ?>">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($picture['Title']) ?></h5>
                                <p class="card-text"><?= htmlspecialchars($picture['Description']) ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>No pictures found in the selected album.</p>
        <?php endif; ?>
    <?php else: ?>
        <p>This friend has no shared albums.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
