<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Auth/login.php");
    exit();
}

$page_title = "Add Book";
$is_admin = true;
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $image = trim($_POST['image'] ?? '');

    if (empty($title) || empty($author) || empty($description) || $price <= 0 || $stock < 0) {
        $error = "Please fill in all required fields with valid data!";
    } else {
        $stmt = $conn->prepare("INSERT INTO books (title, author, category, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdis", $title, $author, $category, $description, $price, $stock, $image);

        if ($stmt->execute()) {
            $success = "Book added successfully!";
            $_POST = []; // Clear form
        } else {
            $error = "Failed to add book. Please try again!";
        }
        $stmt->close();
    }
}

include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-plus-circle"></i> Add New Book</h1>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow">
            <div class="card-body p-4">
                <form method="POST" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Book Title *</label>
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Author *</label>
                        <input type="text" class="form-control" name="author" value="<?= htmlspecialchars($_POST['author'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Category *</label>
                        <input type="text" class="form-control" name="category" value="<?= htmlspecialchars($_POST['category'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description *</label>
                        <textarea class="form-control" name="description" rows="4" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price ($) *</label>
                            <input type="number" class="form-control" name="price" step="0.01" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock Quantity *</label>
                            <input type="number" class="form-control" name="stock" value="<?= htmlspecialchars($_POST['stock'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Image URL</label>
                        <input type="url" class="form-control" name="image" placeholder="https://example.com/image.jpg" value="<?= htmlspecialchars($_POST['image'] ?? '') ?>">
                        <small class="text-muted">Leave empty to use placeholder image</small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Add Book
                        </button>
                        <a href="manage_books.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card bg-info text-white">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-info-circle"></i> Tips</h5>
                <ul class="small mb-0">
                    <li>Book title and author are required</li>
                    <li>Price should be greater than 0</li>
                    <li>You can add quantity later</li>
                    <li>Use direct image URLs for best results</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>
