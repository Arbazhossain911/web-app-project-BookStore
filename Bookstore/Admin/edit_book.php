<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Auth/login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: manage_books.php");
    exit();
}

$book_id = intval($_GET['id']);

// Get book details
$stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: manage_books.php");
    exit();
}

$book = $result->fetch_assoc();
$stmt->close();

$page_title = "Edit Book";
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
        $update_stmt = $conn->prepare("UPDATE books SET title = ?, author = ?, category = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?");
        $update_stmt->bind_param("ssssidsi", $title, $author, $category, $description, $price, $stock, $image, $book_id);

        if ($update_stmt->execute()) {
            $success = "Book updated successfully!";
            $book['title'] = $title;
            $book['author'] = $author;
            $book['category'] = $category;
            $book['description'] = $description;
            $book['price'] = $price;
            $book['stock'] = $stock;
            $book['image'] = $image;
        } else {
            $error = "Failed to update book. Please try again!";
        }
        $update_stmt->close();
    }
}

include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-edit"></i> Edit Book</h1>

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
                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($book['title']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Author *</label>
                        <input type="text" class="form-control" name="author" value="<?= htmlspecialchars($book['author']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Category *</label>
                        <input type="text" class="form-control" name="category" value="<?= htmlspecialchars($book['category'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description *</label>
                        <textarea class="form-control" name="description" rows="4" required><?= htmlspecialchars($book['description']) ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price ($) *</label>
                            <input type="number" class="form-control" name="price" step="0.01" value="<?= $book['price'] ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock Quantity *</label>
                            <input type="number" class="form-control" name="stock" value="<?= $book['stock'] ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Image URL</label>
                        <input type="url" class="form-control" name="image" placeholder="https://example.com/image.jpg" value="<?= htmlspecialchars($book['image']) ?>">
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Save Changes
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
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Book Preview</h5>
            </div>
            <div class="card-body">
                <img src="<?= htmlspecialchars($book['image']) ?>" class="img-fluid rounded mb-3" alt="<?= htmlspecialchars($book['title']) ?>">
                <h5><?= htmlspecialchars($book['title']) ?></h5>
                <p class="text-muted"><?= htmlspecialchars($book['author']) ?></p>
                <p class="price">$<?= number_format($book['price'], 2) ?></p>
                <p class="small text-muted">Stock: <strong><?= $book['stock'] ?></strong> copies</p>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>
