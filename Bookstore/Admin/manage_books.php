<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Auth/login.php");
    exit();
}

$page_title = "Manage Books";
$is_admin = true;

// Handle delete book
if (isset($_GET['delete'])) {
    $book_id = intval($_GET['delete']);
    $delete_stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
    $delete_stmt->bind_param("i", $book_id);
    
    if ($delete_stmt->execute()) {
        header("Location: manage_books.php?success=deleted");
        exit();
    }
    $delete_stmt->close();
}

// Get all books
$search = trim($_GET['search'] ?? '');
if ($search) {
    $search_param = "%$search%";
    $stmt = $conn->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? ORDER BY created_at DESC");
    $stmt->bind_param("ss", $search_param, $search_param);
} else {
    $stmt = $conn->prepare("SELECT * FROM books ORDER BY created_at DESC");
}

$stmt->execute();
$result = $stmt->get_result();
$books = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-book"></i> Manage Books</h1>

<div class="mb-4">
    <a href="add_book.php" class="btn btn-success btn-lg">
        <i class="fas fa-plus-circle"></i> Add New Book
    </a>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i> 
        <?= $_GET['success'] == 'deleted' ? 'Book deleted successfully!' : 'Operation completed!' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" class="form-control" placeholder="Search books..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <a href="manage_books.php" class="btn btn-secondary"><i class="fas fa-times"></i></a>
        </form>
    </div>
</div>

<?php if (empty($books)): ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle"></i> No books found.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars(substr($book['title'], 0, 40)) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($book['author']) ?></td>
                        <td>$<?= number_format($book['price'], 2) ?></td>
                        <td>
                            <?php if ($book['stock'] > 20): ?>
                                <span class="badge bg-success"><?= $book['stock'] ?></span>
                            <?php elseif ($book['stock'] > 5): ?>
                                <span class="badge bg-warning"><?= $book['stock'] ?></span>
                            <?php else: ?>
                                <span class="badge bg-danger"><?= $book['stock'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M d, Y', strtotime($book['created_at'])) ?></td>
                        <td>
                            <a href="edit_book.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="manage_books.php?delete=<?= $book['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this book?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include '../Includes/footer.php'; ?>
