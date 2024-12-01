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

// Fetch user's albums for the dropdown
try {
    $stmt = $pdo->prepare("SELECT Album_Id, Title FROM Album WHERE Owner_Id = :ownerId");
    $stmt->execute([':ownerId' => $userId]);
    $albums = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching albums: " . $e->getMessage());
}

// Handle picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pictures'])) {
    $albumId = $_POST['album'] ?? null;
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';

    if (!$albumId) {
        $errors[] = "You must select an album.";
    } elseif (!isset($albums[array_search($albumId, array_column($albums, 'Album_Id'))])) {
        $errors[] = "Invalid album selected.";
    }

    if (empty($_FILES['pictures']['name'][0])) {
        $errors[] = "You must upload at least one picture.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            foreach ($_FILES['pictures']['tmp_name'] as $key => $tmpName) {
                $fileName = $_FILES['pictures']['name'][$key];
                $filePath = "uploads/" . basename($fileName);

                if (move_uploaded_file($tmpName, $filePath)) {
                    $stmt = $pdo->prepare("
                        INSERT INTO Picture (Album_Id, File_Name, Title, Description)
                        VALUES (:albumId, :fileName, :title, :description)
                    ");
                    $stmt->execute([
                        ':albumId' => $albumId,
                        ':fileName' => $fileName,
                        ':title' => $title ?: $fileName,
                        ':description' => $description,
                    ]);
                } else {
                    $errors[] = "Failed to upload file: $fileName.";
                }
            }

            $pdo->commit();
            $successMessage = "Pictures uploaded successfully!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error saving pictures: " . $e->getMessage();
        }
    }
}
?>

<div class="container mt-5">
    <h2>Upload Pictures</h2>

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

    <?php if (!empty($albums)): ?>
        <form action="UploadPictures.php" method="POST" enctype="multipart/form-data">
            <!-- Album Dropdown -->
            <div class="form-group" style="width: 30%;">
                <label for="album">Select Album:</label>
                <select class="form-control" id="album" name="album" required>
                    <option value="">Choose an album</option>
                    <?php foreach ($albums as $album): ?>
                        <option value="<?= htmlspecialchars($album['Album_Id']) ?>"><?= htmlspecialchars($album['Title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Title -->
            <div class="form-group" style="width: 30%;">
                <label for="title">Title (optional):</label>
                <input type="text" class="form-control" id="title" name="title" placeholder="Enter a title for the pictures">
            </div>

            <!-- Description -->
            <div class="form-group" style="width: 30%;">
                <label for="description">Description (optional):</label>
                <textarea class="form-control" id="description" name="description" rows="3" placeholder="Enter a description for the pictures"></textarea>
            </div>

            <!-- File Upload -->
            <div class="form-group" style="width: 30%;">
                <label for="pictures">Select Pictures:</label>
                <input type="file" class="form-control-file" id="pictures" name="pictures[]" multiple required>
            </div>

            <!-- Submit and Reset Buttons -->
            <button type="submit" class="btn btn-primary">Upload</button>
            <button type="reset" class="btn btn-secondary">Clear</button>
        </form>
    <?php else: ?>
        <p>No albums found. <a href="AddAlbum.php">Create an album first.</a></p>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
