<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Auth/login.php");
    exit();
}

$page_title = "Manage Orders";
$is_admin = true;

// Handle status update
if (isset($_POST['update_status']) && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    
    $allowed_statuses = ['pending', 'processing', 'completed', 'cancelled'];
    if (in_array($status, $allowed_statuses)) {
        $update_stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $status, $order_id);
        
        if ($update_stmt->execute()) {
            header("Location: manage_orders.php?view=$order_id&success=updated");
            exit();
        }
        $update_stmt->close();
    }
}

// Get all orders
$search = trim($_GET['search'] ?? '');
$status_filter = $_GET['status'] ?? '';

$query = "SELECT o.id, o.user_id, u.name, u.email, o.total, o.status, o.created_at FROM orders o JOIN users u ON o.user_id = u.id WHERE 1=1";

$params = [];
$types = '';

if ($search) {
    $search_param = "%$search%";
    $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $params = [$search_param, $search_param];
    $types = "ss";
}

if ($status_filter) {
    $query .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$query .= " ORDER BY o.created_at DESC";

if ($params) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
} else {
    $stmt = $conn->prepare($query);
}

$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// If viewing a specific order
$viewing_order = null;
$order_items = [];
if (isset($_GET['view'])) {
    $order_id = intval($_GET['view']);
    $view_stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
    $view_stmt->bind_param("i", $order_id);
    $view_stmt->execute();
    $viewing_order = $view_stmt->get_result()->fetch_assoc();
    $view_stmt->close();
    
    if ($viewing_order) {
        $items_stmt = $conn->prepare("
            SELECT b.title, b.author, oi.quantity, oi.price
            FROM order_items oi
            JOIN books b ON oi.book_id = b.id
            WHERE oi.order_id = ?
        ");
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $items_stmt->close();
    }
}

include '../Includes/headers.php';
?>

<?php if ($viewing_order && isset($_GET['view'])): ?>
    <!-- Single Order View -->
    <h1 class="mb-4"><i class="fas fa-receipt"></i> Order #<?= str_pad($viewing_order['id'], 6, '0', STR_PAD_LEFT) ?></h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> Order updated successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Order Information</h5>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p class="text-muted small">Order Date</p>
                            <p class="h6"><?= date('F d, Y', strtotime($viewing_order['created_at'])) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p class="text-muted small">Total Amount</p>
                            <p class="h6 price">$<?= number_format($viewing_order['total'], 2) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Items Order</h5>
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
                            <?php foreach ($order_items as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($item['title']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($item['author']) ?></small>
                                    </td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td>$<?= number_format($item['price'], 2) ?></td>
                                    <td>$<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Update Status</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="order_id" value="<?= $viewing_order['id'] ?>">
                        
                        <p class="text-muted small">Current Status</p>
                        <p class="mb-3">
                            <?php if ($viewing_order['status'] == 'pending'): ?>
                                <span class="badge bg-warning" style="font-size: 1rem;">Pending</span>
                            <?php elseif ($viewing_order['status'] == 'processing'): ?>
                                <span class="badge bg-info" style="font-size: 1rem;">Processing</span>
                            <?php elseif ($viewing_order['status'] == 'completed'): ?>
                                <span class="badge bg-success" style="font-size: 1rem;">Completed</span>
                            <?php else: ?>
                                <span class="badge bg-danger" style="font-size: 1rem;">Cancelled</span>
                            <?php endif; ?>
                        </p>

                        <label class="form-label">Change Status</label>
                        <select name="status" class="form-select mb-3">
                            <option value="pending" <?= $viewing_order['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="processing" <?= $viewing_order['status'] == 'processing' ? 'selected' : '' ?>>Processing</option>
                            <option value="completed" <?= $viewing_order['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $viewing_order['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>

                        <button type="submit" name="update_status" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-save"></i> Update Status
                        </button>
                    </form>

                    <a href="manage_orders.php" class="btn btn-secondary w-100">
                        <i class="fas fa-arrow-left"></i> Back to Orders
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Orders List View -->
    <h1 class="mb-4"><i class="fas fa-shopping-cart"></i> Manage Orders</h1>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search by customer name or email..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-4">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="processing" <?= $status_filter == 'processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="completed" <?= $status_filter == 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $status_filter == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button>
                    <a href="manage_orders.php" class="btn btn-secondary w-100 mt-2">Clear Filters</a>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div class="alert alert-info text-center">
            <i class="fas fa-info-circle"></i> No orders found.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong>#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><?= htmlspecialchars($order['name']) ?></td>
                            <td><?= htmlspecialchars($order['email']) ?></td>
                            <td><?= date('F d, Y', strtotime($order['created_at'])) ?></td>
                            <td>$<?= number_format($order['total'], 2) ?></td>
                            <td>
                                <?php if ($order['status'] == 'pending'): ?>
                                    <span class="badge bg-warning">Pending</span>
                                <?php elseif ($order['status'] == 'processing'): ?>
                                    <span class="badge bg-info">Processing</span>
                                <?php elseif ($order['status'] == 'completed'): ?>
                                    <span class="badge bg-success">Completed</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Cancelled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="manage_orders.php?view=<?= $order['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include '../Includes/footer.php'; ?>
