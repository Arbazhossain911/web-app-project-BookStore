<?php
session_start();
include '../Config/db.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id']) || $_SESSION['role'] == 'admin') {
    header("Location: ../Auth/login.php");
    exit();
}

$page_title = "Home";
$is_admin = false;

// Handle search
$search = trim($_GET['search'] ?? '');
$sort = $_GET['sort'] ?? 'latest';

// Build query based on search
if ($search) {
    $search_param = "%$search%";
    $stmt = $conn->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR description LIKE ?");
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
} else {
    $stmt = $conn->prepare("SELECT * FROM books");
}

// Apply sorting
$order = "created_at DESC";
if ($sort == 'price_low') {
    $order = "price ASC";
} elseif ($sort == 'price_high') {
    $order = "price DESC";
} elseif ($sort == 'popular') {
    $order = "id DESC"; // Can be enhanced with sales count
}

$stmt->execute();
$result = $stmt->get_result();
$books = $result->fetch_all(MYSQLI_ASSOC);

include '../Includes/headers.php';
?>

<div class="hero">
    <div class="container">
        <h1><i class="fas fa-book"></i> Welcome to Our Bookstore</h1>
        <p class="lead">Discover your next favorite read from thousands of books</p>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <form method="GET" action="" class="d-flex gap-2">
            <input type="text" name="search" class="form-control" placeholder="Search by title, author, or keyword..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <a href="home.php" class="btn btn-secondary"><i class="fas fa-times"></i></a>
        </form>
    </div>
    <div class="col-md-6">
        <form method="GET" action="" class="d-flex gap-2">
            <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
            <select name="sort" class="form-select" onchange="this.form.submit();">
                <option value="latest" <?= $sort == 'latest' ? 'selected' : '' ?>>Latest</option>
                <option value="price_low" <?= $sort == 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_high" <?= $sort == 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
        </form>
    </div>
</div>

<?php if (empty($books)): ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle"></i> No books found. Try a different search!
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($books as $book): ?>
            <div class="col-md-3 col-sm-6">
                <div class="card h-100">
                    <img src="<?= htmlspecialchars($book['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($book['title']) ?>">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title"><?= htmlspecialchars($book['title']) ?></h5>
                        <p class="card-text text-muted small"><?= htmlspecialchars($book['author']) ?></p>
                        <p class="card-text"><?= htmlspecialchars(substr($book['description'], 0, 100)) ?>...</p>
                        <p class="price mt-auto mb-3">$<?= number_format($book['price'], 2) ?></p>
                        <div class="btn-group w-100" role="group">
                            <a href="book.php?id=<?= $book['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <form method="POST" action="add_to_cart.php" class="w-50">
                                <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="btn btn-success btn-sm w-100">
                                    <i class="fas fa-cart-plus"></i> Add
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../Includes/footer.php'; ?>
