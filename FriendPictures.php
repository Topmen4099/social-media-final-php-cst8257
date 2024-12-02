<?php
include 'header.php';
include 'db_connection.php';

// Check if the user is logged in
if (!isset($_SESSION['userId'])) {
    header("Location: Login.php");
    exit();
}

$userId = $_SESSION['userId'];
$friendId = $_GET['friendId'] ?? null;
$albumId = $_GET['albumId'] ?? null;

// Fetch friend's shared albums for the dropdown
try {
    $stmt = $pdo->prepare("
        SELECT Album_Id, Title 
        FROM Album 
        WHERE Owner_Id = ? AND Accessibility_Code = 'shared'
    ");
    $stmt->execute([$friendId]);
    $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch pictures for the selected album
$pictures = [];
if ($albumId) {
    try {
        $stmt = $pdo->prepare("
            SELECT Picture_Id, File_Name, Title, Description 
            FROM Picture 
            WHERE Album_Id = ?
        ");
        $stmt->execute([$albumId]);
        $pictures = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}

// Add a comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_text'], $_POST['picture_id'])) {
    $commentText = trim($_POST['comment_text']);
    $pictureId = $_POST['picture_id'];

    if (!empty($commentText)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO Comment (Author_Id, Picture_Id, Comment_Text) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$userId, $pictureId, $commentText]);
        } catch (PDOException $e) {
            die("Database error: " . $e->getMessage());
        }
    }
}

// Fetch comments for the selected picture
$comments = [];
$selectedPictureId = $_GET['pictureId'] ?? ($pictures[0]['Picture_Id'] ?? null);
if ($selectedPictureId) {
    try {
        $stmt = $pdo->prepare("
            SELECT c.Comment_Text, u.Name 
            FROM Comment c 
            INNER JOIN User u ON c.Author_Id = u.UserId 
            WHERE c.Picture_Id = ? 
            ORDER BY c.Comment_Id DESC
        ");
        $stmt->execute([$selectedPictureId]);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}
?>

<style>
/* Thumbnail hover effect */
.thumbnail-bar img {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.thumbnail-bar img:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}
</style>

<div class="container mt-5">
    <h2>Friend's Pictures</h2>

    <!-- Album Dropdown -->
    <form method="GET" action="FriendPictures.php" class="mb-4">
        <input type="hidden" name="friendId" value="<?= htmlspecialchars($friendId) ?>">
        <div class="form-group" style="width: 50%;">
            <label for="albumId">Select Album:</label>
            <select class="form-control" id="albumId" name="albumId" onchange="this.form.submit()">
                <option value="">-- Choose an Album --</option>
                <?php foreach ($albums as $album): ?>
                    <option value="<?= htmlspecialchars($album['Album_Id']) ?>" <?= $album['Album_Id'] == $albumId ? 'selected' : '' ?>>
                        <?= htmlspecialchars($album['Title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <!-- Pictures Section -->
    <?php if ($albumId && !empty($pictures)): ?>
        <div class="row">
            <!-- Picture Display Area -->
            <div class="col-md-8">
                <?php
                $selectedPicture = array_filter($pictures, fn($p) => $p['Picture_Id'] == $selectedPictureId);
                $selectedPicture = reset($selectedPicture);
                ?>
                <div class="card">
                    <img src="uploads/<?= htmlspecialchars($selectedPicture['File_Name']) ?>" 
                         alt="<?= htmlspecialchars($selectedPicture['Title']) ?>" 
                         class="card-img-top">
                    <div class="card-body">
                        <h5 class="card-title"><?= htmlspecialchars($selectedPicture['Title']) ?></h5>
                        <p class="card-text"><?= htmlspecialchars($selectedPicture['Description']) ?></p>
                    </div>
                </div>
            </div>

            <!-- Thumbnail Bar -->
            <div class="col-md-4">
                <h5>Thumbnails</h5>
                <div class="thumbnail-bar">
                    <?php foreach ($pictures as $picture): ?>
                        <a href="FriendPictures.php?friendId=<?= $friendId ?>&albumId=<?= $albumId ?>&pictureId=<?= $picture['Picture_Id'] ?>">
                            <img src="uploads/<?= htmlspecialchars($picture['File_Name']) ?>" 
                                 alt="<?= htmlspecialchars($picture['Title']) ?>" 
                                 class="img-thumbnail <?= $picture['Picture_Id'] == $selectedPictureId ? 'border-success' : '' ?>" 
                                 style="width: 100px; height: auto;">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Comments Section -->
        <div class="mt-4 mb-5">
            <h5>Comments</h5>
            <?php if (!empty($comments)): ?>
                <ul class="list-group">
                    <?php foreach ($comments as $comment): ?>
                        <li class="list-group-item">
                            <strong><?= htmlspecialchars($comment['Name']) ?>:</strong>
                            <?= htmlspecialchars($comment['Comment_Text']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No comments yet.</p>
            <?php endif; ?>

            <!-- Add Comment -->
            <form method="POST" action="FriendPictures.php?friendId=<?= $friendId ?>&albumId=<?= $albumId ?>&pictureId=<?= $selectedPictureId ?>">
                <div class="form-group">
                    <textarea class="form-control" name="comment_text" rows="3" placeholder="Add a comment..." required></textarea>
                </div>
                <input type="hidden" name="picture_id" value="<?= $selectedPictureId ?>">
                <button type="submit" class="btn" style="background-color: #00703D; color: white;">Add Comment</button>
            </form>
        </div>
    <?php elseif ($albumId): ?>
        <p>No pictures available in this album.</p>
    <?php else: ?>
        <p>Select an album to view pictures.</p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
