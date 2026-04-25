<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = "Shopping Cart";
$is_admin = false;

// Handle item removal
if (isset($_GET['remove'])) {
    $item_id = intval($_GET['remove']);
    $delete_stmt = $conn->prepare("DELETE FROM cart_items WHERE id = ? AND cart_id IN (SELECT id FROM cart WHERE user_id = ?)");
    $delete_stmt->bind_param("ii", $item_id, $user_id);
    $delete_stmt->execute();
    $delete_stmt->close();
    header("Location: cart.php?success=removed");
    exit();
}

// Handle quantity update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_qty'])) {
    $item_id = intval($_POST['item_id']);
    $qty = intval($_POST['qty']);

    if ($qty > 0) {
        $update_stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE id = ? AND cart_id IN (SELECT id FROM cart WHERE user_id = ?)");
        $update_stmt->bind_param("iii", $qty, $item_id, $user_id);
        $update_stmt->execute();
        $update_stmt->close();
        header("Location: cart.php?success=updated");
        exit();
    }
}

// Get cart items
$cart_stmt = $conn->prepare("
    SELECT ci.id, ci.quantity, b.id as book_id, b.title, b.author, b.price, b.image
    FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.id
    JOIN books b ON ci.book_id = b.id
    WHERE c.user_id = ?
    ORDER BY ci.id DESC
");
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();
$cart_items = $cart_result->fetch_all(MYSQLI_ASSOC);
$cart_stmt->close();

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i>
        <?php if ($_GET['success'] == 'added'): ?>
            Book added to cart successfully!
        <?php elseif ($_GET['success'] == 'removed'): ?>
            Item removed from cart!
        <?php elseif ($_GET['success'] == 'updated'): ?>
            Cart updated successfully!
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (empty($cart_items)): ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle"></i> Your cart is empty!
        <br><br>
        <a href="home.php" class="btn btn-primary">
            <i class="fas fa-arrow-left"></i> Continue Shopping
        </a>
    </div>
<?php else: ?>
    <div class="row">
        <div class="col-lg-8">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td>
                                    <div class="d-flex gap-3">
                                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" style="width: 60px; height: 80px; object-fit: cover; border-radius: 5px;">
                                        <div>
                                            <h6><?= htmlspecialchars($item['title']) ?></h6>
                                            <small class="text-muted"><?= htmlspecialchars($item['author']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>$<?= number_format($item['price'], 2) ?></td>
                                <td>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                                        <input type="number" name="qty" class="form-control" style="width: 70px;" value="<?= $item['quantity'] ?>" min="1" max="100">
                                        <button type="submit" name="update_qty" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-sync"></i>
                                        </button>
                                    </form>
                                </td>
                                <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                <td>
                                    <a href="cart.php?remove=<?= $item['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove this item?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="home.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow">
                <div class="card-body">
                    <h5 class="card-title mb-4">Order Summary</h5>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span>$<?= number_format($total, 2) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Tax (10%):</span>
                        <span>$<?= number_format($total * 0.1, 2) ?></span>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span>Shipping:</span>
                        <span><?= $total > 50 ? '<span class="text-success">FREE</span>' : '$5.00' ?></span>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-4">
                        <strong>Total:</strong>
                        <strong class="price">$<?php 
                            $shipping = $total > 50 ? 0 : 5;
                            echo number_format($total + ($total * 0.1) + $shipping, 2);
                        ?></strong>
                    </div>

                    <a href="checkout.php" class="btn btn-success w-100 btn-lg">
                        <i class="fas fa-credit-card"></i> Proceed to Checkout
                    </a>

                    <small class="text-muted d-block text-center mt-3">
                        Free shipping on orders over $50
                    </small>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include '../Includes/footer.php'; ?>
