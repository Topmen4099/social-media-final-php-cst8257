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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $accessibility = $_POST['accessibility'] ?? null;

    // Validation
    if (empty($title)) {
        $errors[] = "Title is required.";
    }
    if (empty($accessibility)) {
        $errors[] = "Accessibility is required.";
    }

    // If no errors, insert album into the database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO Album (Title, Description, Owner_Id, Accessibility_Code) 
                VALUES (:title, :description, :ownerId, :accessibility)
            ");
            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':ownerId' => $userId,
                ':accessibility' => $accessibility,
            ]);
            $successMessage = "Album created successfully!";
        } catch (PDOException $e) {
            $errors[] = "Error creating album: " . $e->getMessage();
        }
    }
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
    <h2>Create a New Album</h2>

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

    <form action="AddAlbum.php" method="POST">
        <!-- Title -->
        <div class="form-group" style="width: 50%;">
            <label for="title">Album Title:</label>
            <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
        </div>

        <!-- Description -->
        <div class="form-group" style="width: 50%;">
            <label for="description">Description (optional):</label>
            <textarea class="form-control" id="description" name="description" rows="3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <!-- Accessibility -->
        <div class="form-group" style="width: 50%;">
            <label for="accessibility">Accessibility:</label>
            <select class="form-control" id="accessibility" name="accessibility" required>
                <option value="">Select accessibility</option>
                <?php foreach ($accessibilityOptions as $option): ?>
                    <option value="<?= htmlspecialchars($option['Accessibility_Code']) ?>"
                        <?= (isset($_POST['accessibility']) && $_POST['accessibility'] === $option['Accessibility_Code']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($option['Description']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary">Create Album</button>
        <a href="MyAlbums.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php include 'footer.php'; ?>
