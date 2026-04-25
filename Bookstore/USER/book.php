<?php
session_start();
include '../Config/db.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Auth/login.php");
    exit();
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: home.php");
    exit();
}

$book_id = intval($_GET['id']);

// Get book details using prepared statement
$stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
$stmt->bind_param("i", $book_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: home.php");
    exit();
}

$book = $result->fetch_assoc();
$stmt->close();

$page_title = $book['title'];
$is_admin = false;
include '../Includes/headers.php';
?>

<div class="row mt-4">
    <div class="col-md-5">
        <img src="<?= htmlspecialchars($book['image']) ?>" class="img-fluid rounded shadow" alt="<?= htmlspecialchars($book['title']) ?>">
    </div>
    <div class="col-md-7">
        <h1><?= htmlspecialchars($book['title']) ?></h1>
        <p class="text-muted lead">by <?= htmlspecialchars($book['author']) ?></p>

        <hr>

        <p class="fs-5"><?= htmlspecialchars($book['description']) ?></p>

        <div class="my-4">
            <span class="price">Price: $<?= number_format($book['price'], 2) ?></span>
        </div>

        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            <?php if ($book['stock'] > 10): ?>
                <strong>In Stock:</strong> <?= $book['stock'] ?> copies available
            <?php elseif ($book['stock'] > 0): ?>
                <strong>Limited Stock:</strong> Only <?= $book['stock'] ?> copies left
            <?php else: ?>
                <strong>Out of Stock</strong>
            <?php endif; ?>
        </div>

        <?php if ($book['stock'] > 0): ?>
            <form method="POST" action="add_to_cart.php" class="mb-3">
                <div class="input-group mb-3" style="width: 200px;">
                    <span class="input-group-text">Quantity</span>
                    <input type="number" name="qty" class="form-control" value="1" min="1" max="<?= $book['stock'] ?>" required>
                </div>

                <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-cart-plus"></i> Add to Cart
                </button>
                <a href="home.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </form>
        <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> This book is currently out of stock.
            </div>
            <a href="home.php" class="btn btn-secondary btn-lg">
                <i class="fas fa-arrow-left"></i> Back to Home
            </a>
        <?php endif; ?>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>

