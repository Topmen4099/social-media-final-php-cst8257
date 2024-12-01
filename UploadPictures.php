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
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h2 class="mb-4" style="color: #343a40;">Upload Pictures</h2>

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
                <!-- Picture Upload Form -->
                <form action="UploadPictures.php" method="POST" enctype="multipart/form-data" novalidate>
                    <!-- Album Dropdown -->
                    <div class="form-group">
                        <label for="album" class="form-label">Select Album</label>
                        <select class="form-control <?php echo isset($errors['album']) ? 'is-invalid' : ''; ?>" id="album" name="album" required>
                            <option value="" disabled selected>Choose an album</option>
                            <?php foreach ($albums as $album): ?>
                                <option value="<?= htmlspecialchars($album['Album_Id']) ?>">
                                    <?= htmlspecialchars($album['Title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select an album.</div>
                    </div>

                    <!-- Title -->
                    <div class="form-group">
                        <label for="title" class="form-label">Title (optional)</label>
                        <input 
                            type="text" 
                            id="title" 
                            name="title" 
                            class="form-control" 
                            placeholder="Enter a title for the pictures">
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label for="description" class="form-label">Description (optional)</label>
                        <textarea 
                            id="description" 
                            name="description" 
                            class="form-control" 
                            rows="3" 
                            placeholder="Enter a description for the pictures"></textarea>
                    </div>

                    <!-- File Upload -->
                    <div class="form-group">
                        <label class="form-label">Select Pictures</label>
                        <!-- Custom button below the label -->
                        <label for="pictures" class="btn btn-light d-inline-flex align-items-center px-3 py-2 mt-2" style="background-color: #f8f9fa; border: 1px solid #ddd; color: #343a40; cursor: pointer;">
                            <i class="bi bi-upload mr-2" style="font-size: 1.2rem;"></i>
                            Upload Files
                        </label>
                        <!-- Hidden input -->
                        <input 
                            type="file" 
                            id="pictures" 
                            name="pictures[]" 
                            class="d-none" 
                            multiple 
                            required>
                        <div class="invalid-feedback">Please upload at least one picture.</div>
                    </div>

                    <!-- Submit and Reset Buttons -->
                    <div class="d-flex justify-content-between">
                        <a href="MyAlbums.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn" style="background-color: #00703D; color: white;">Upload</button>
                    </div>
                </form>
            <?php else: ?>
                <p>No albums found. <a href="AddAlbum.php" style="color: #00703D;">Create an album first.</a></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
