<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Auth/login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: my_orders.php");
    exit();
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// Get order details
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: my_orders.php");
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

$page_title = "Order Details";
$is_admin = false;
include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-receipt"></i> Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></h1>

<div class="row">
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Order Information</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <p class="text-muted small">Order Date</p>
                        <p class="h6"><?= date('F d, Y', strtotime($order['created_at'])) ?></p>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small">Status</p>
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
                    <div class="col-md-4">
                        <p class="text-muted small">Order Total</p>
                        <p class="h6 price">$<?= number_format($order['total'], 2) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Items Ordered</h5>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $items_stmt = $conn->prepare("
                            SELECT b.title, b.author, b.image, oi.quantity, oi.price
                            FROM order_items oi
                            JOIN books b ON oi.book_id = b.id
                            WHERE oi.order_id = ?
                        ");
                        $items_stmt->bind_param("i", $order_id);
                        $items_stmt->execute();
                        $items_result = $items_stmt->get_result();

                        while ($item = $items_result->fetch_assoc()):
                        ?>
                            <tr>
                                <td>
                                    <div class="d-flex gap-3">
                                        <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" style="width: 50px; height: 70px; object-fit: cover; border-radius: 5px;">
                                        <div>
                                            <h6><?= htmlspecialchars($item['title']) ?></h6>
                                            <small class="text-muted"><?= htmlspecialchars($item['author']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $item['quantity'] ?></td>
                                <td>$<?= number_format($item['price'], 2) ?></td>
                                <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php $items_stmt->close(); ?>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow">
            <div class="card-body">
                <h5 class="card-title mb-4">Order Summary</h5>

                <?php
                $total_items = 0;
                $subtotal = 0;
                $items_stmt = $conn->prepare("
                    SELECT SUM(oi.quantity) as total_qty, SUM(oi.price * oi.quantity) as subtotal
                    FROM order_items oi
                    WHERE oi.order_id = ?
                ");
                $items_stmt->bind_param("i", $order_id);
                $items_stmt->execute();
                $summary = $items_stmt->get_result()->fetch_assoc();
                $items_stmt->close();
                ?>

                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal (<?= $summary['total_qty'] ?> items):</span>
                    <span>$<?= number_format($summary['subtotal'], 2) ?></span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span>Tax (10%):</span>
                    <span>$<?= number_format($summary['subtotal'] * 0.1, 2) ?></span>
                </div>

                <div class="d-flex justify-content-between mb-3">
                    <span>Shipping:</span>
                    <span><?= $summary['subtotal'] > 50 ? '<span class="text-success">FREE</span>' : '$5.00' ?></span>
                </div>

                <hr>

                <div class="d-flex justify-content-between mb-4">
                    <strong>Total:</strong>
                    <strong class="price">$<?= number_format($order['total'], 2) ?></strong>
                </div>

                <a href="my_orders.php" class="btn btn-secondary w-100">
                    <i class="fas fa-arrow-left"></i> Back to Orders
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>
