<?php
include 'header.php';
include 'db_connection.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Ensure the user is logged in
if (!isset($_SESSION['userId'])) {
    header("Location: Login.php");
    exit();
}

$userId = $_SESSION['userId'];
$errors = [];
$successMessage = "";

// Handle accessibility changes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_changes'])) {
    $accessibilityUpdates = $_POST['accessibility'] ?? [];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE Album SET Accessibility_Code = :accessibility WHERE Album_Id = :albumId AND Owner_Id = :ownerId");
        foreach ($accessibilityUpdates as $albumId => $accessibility) {
            $stmt->execute([
                ':accessibility' => $accessibility,
                ':albumId' => $albumId,
                ':ownerId' => $userId,
            ]);
        }
        $pdo->commit();
        $successMessage = "Changes saved successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $errors[] = "Error saving changes: " . $e->getMessage();
    }
}

// Handle album deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_album'])) {
    $albumIdToDelete = $_POST['delete_album'];

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("DELETE FROM Picture WHERE Album_Id = :albumId");
        $stmt->execute([':albumId' => $albumIdToDelete]);

        $stmt = $pdo->prepare("DELETE FROM Album WHERE Album_Id = :albumId AND Owner_Id = :ownerId");
        $stmt->execute([':albumId' => $albumIdToDelete, ':ownerId' => $userId]);
        $pdo->commit();

        $successMessage = "Album deleted successfully!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $errors[] = "Error deleting album: " . $e->getMessage();
    }
}

// Fetch user's albums
try {
    $stmt = $pdo->prepare("
        SELECT a.Album_Id, a.Title, a.Description, a.Accessibility_Code, COUNT(p.Picture_Id) AS PictureCount
        FROM Album a
        LEFT JOIN Picture p ON a.Album_Id = p.Album_Id
        WHERE a.Owner_Id = :ownerId
        GROUP BY a.Album_Id
    ");
    $stmt->execute([':ownerId' => $userId]);
    $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errors[] = "Error fetching albums: " . $e->getMessage();
}

// Fetch accessibility options
try {
    $stmt = $pdo->query("SELECT Accessibility_Code, Description FROM Accessibility");
    $accessibilityOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching accessibility options: " . $e->getMessage());
}
?>

<div class="container mt-5">
    <h2>My Albums</h2>

    <!-- Success Message -->
    <?php if ($successMessage): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
    <?php endif; ?>

    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <a href="AddAlbum.php" class="btn btn-primary mb-3">Create a New Album</a>

    <?php if (!empty($albums)): ?>
        <form action="MyAlbums.php" method="POST">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Number of Pictures</th>
                            <th>Accessibility</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($albums as $album): ?>
                            <tr>
                                <td>
                                    <a href="MyPictures.php?album=<?= htmlspecialchars($album['Album_Id']) ?>">
                                        <?= htmlspecialchars($album['Title']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($album['PictureCount']) ?></td>
                                <td>
                                    <select name="accessibility[<?= htmlspecialchars($album['Album_Id']) ?>]" class="form-control">
                                        <?php foreach ($accessibilityOptions as $option): ?>
                                            <option value="<?= htmlspecialchars($option['Accessibility_Code']) ?>"
                                                <?= $option['Accessibility_Code'] === $album['Accessibility_Code'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($option['Description']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <button type="submit" name="delete_album" value="<?= htmlspecialchars($album['Album_Id']) ?>" class="btn btn-danger btn-sm">Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" name="save_changes" class="btn btn-success">Save Changes</button>
        </form>
    <?php else: ?>
        <p>No albums found. <a href="AddAlbum.php">Create one now!</a></p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
