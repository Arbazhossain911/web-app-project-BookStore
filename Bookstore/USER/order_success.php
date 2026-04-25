<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Auth/login.php");
    exit();
}

if (!isset($_GET['order_id'])) {
    header("Location: home.php");
    exit();
}

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Get order details
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: home.php");
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

$page_title = "Order Confirmation";
$is_admin = false;
include '../Includes/headers.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-8">
        <div class="card shadow border-success">
            <div class="card-body text-center p-5">
                <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                <h1 class="mt-3 mb-2">Order Placed Successfully!</h1>
                <p class="text-muted lead">Thank you for your purchase</p>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-receipt"></i> Order Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="text-muted">Order ID</p>
                        <p class="h6">#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted">Order Date</p>
                        <p class="h6"><?= date('F d, Y', strtotime($order['created_at'])) ?></p>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <p class="text-muted">Order Status</p>
                        <p class="h6">
                            <?php if ($order['status'] == 'pending'): ?>
                                <span class="badge bg-warning">Pending</span>
                            <?php elseif ($order['status'] == 'processing'): ?>
                                <span class="badge bg-info">Processing</span>
                            <?php elseif ($order['status'] == 'completed'): ?>
                                <span class="badge bg-success">Completed</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Cancelled</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted">Order Total</p>
                        <p class="h6 price">$<?= number_format($order['total'], 2) ?></p>
                    </div>
                </div>

                <hr>

                <h6 class="mb-3">Items Ordered:</h6>
                <?php
                $items_stmt = $conn->prepare("
                    SELECT b.title, b.author, oi.quantity, oi.price
                    FROM order_items oi
                    JOIN books b ON oi.book_id = b.id
                    WHERE oi.order_id = ?
                ");
                $items_stmt->bind_param("i", $order_id);
                $items_stmt->execute();
                $items_result = $items_stmt->get_result();
                ?>

                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $items_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['title']) ?></td>
                                <td><?= $item['quantity'] ?></td>
                                <td>$<?= number_format($item['price'], 2) ?></td>
                                <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>

                <?php $items_stmt->close(); ?>
            </div>
        </div>

        <div class="mt-4">
            <a href="my_orders.php" class="btn btn-primary btn-lg">
                <i class="fas fa-list"></i> View All Orders
            </a>
            <a href="home.php" class="btn btn-secondary btn-lg">
                <i class="fas fa-arrow-left"></i> Continue Shopping
            </a>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>
