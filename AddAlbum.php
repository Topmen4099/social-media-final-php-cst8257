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
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $accessibility = $_POST['accessibility'] ?? '';

    // Validate inputs
    if (empty($title)) {
        $errors[] = "Title is required.";
    }

    if (empty($accessibility)) {
        $errors[] = "Accessibility is required.";
    }

    // If no errors, insert the new album
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO Album (Title, Description, Accessibility_Code, Owner_Id)
                VALUES (:title, :description, :accessibility, :ownerId)
            ");
            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':accessibility' => $accessibility,
                ':ownerId' => $userId,
            ]);

            $successMessage = "Album created successfully!";
        } catch (PDOException $e) {
            $errors[] = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}

// Fetch accessibility options
try {
    $stmt = $pdo->query("SELECT Accessibility_Code, Description FROM Accessibility");
    $accessibilityOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching accessibility options: " . htmlspecialchars($e->getMessage()));
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <h2 class="mb-4" style="color: #343a40;">Create a New Album</h2>

            <!-- Success Message -->
            <?php if ($successMessage): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($successMessage) ?>
                </div>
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

            <!-- Album Form -->
            <form method="POST" action="AddAlbum.php" novalidate>
                <div class="form-group">
                    <label for="title" class="form-label">Title</label>
                    <input 
                        type="text" 
                        id="title" 
                        name="title" 
                        class="form-control <?php echo in_array("Title is required.", $errors) ? 'is-invalid' : ''; ?>" 
                        value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" 
                        placeholder="Enter album title" 
                        required>
                    <div class="invalid-feedback">Title is required.</div>
                </div>

                <div class="form-group">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea 
                        id="description" 
                        name="description" 
                        class="form-control" 
                        rows="4" 
                        placeholder="Enter album description (optional)"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="accessibility" class="form-label">Accessibility</label>
                    <select 
                        id="accessibility" 
                        name="accessibility" 
                        class="form-control <?php echo in_array("Accessibility is required.", $errors) ? 'is-invalid' : ''; ?>" 
                        required>
                        <option value="" disabled selected>Select accessibility</option>
                        <?php foreach ($accessibilityOptions as $option): ?>
                            <option 
                                value="<?= htmlspecialchars($option['Accessibility_Code']) ?>" 
                                <?= (isset($_POST['accessibility']) && $_POST['accessibility'] === $option['Accessibility_Code']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($option['Description']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Accessibility is required.</div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="MyAlbums.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn" style="background-color: #00703D; color: white;">Create Album</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
