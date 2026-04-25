<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Auth/login.php");
    exit();
}

$page_title = "Admin Dashboard";
$is_admin = true;

// Get statistics
$stats = [];

// Total users
$users_stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
$stats['users'] = $users_stmt->fetch_assoc()['count'];

// Total books
$books_stmt = $conn->query("SELECT COUNT(*) as count FROM books");
$stats['books'] = $books_stmt->fetch_assoc()['count'];

// Total orders
$orders_stmt = $conn->query("SELECT COUNT(*) as count FROM orders");
$stats['orders'] = $orders_stmt->fetch_assoc()['count'];

// Total revenue
$revenue_stmt = $conn->query("SELECT SUM(total) as total FROM orders WHERE status IN ('completed', 'processing')");
$stats['revenue'] = $revenue_stmt->fetch_assoc()['total'] ?? 0;

// Recent orders
$recent_stmt = $conn->query("
    SELECT o.id, o.user_id, u.name, o.total, o.status, o.created_at
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 5
");
$recent_orders = $recent_stmt->fetch_all(MYSQLI_ASSOC);

include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-tachometer-alt"></i> Dashboard</h1>

<div class="row mb-4 g-3">
    <!-- Users Card -->
    <div class="col-md-6 col-lg-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white-50">Total Users</p>
                        <h3 class="mb-0"><?= $stats['users'] ?></h3>
                    </div>
                    <i class="fas fa-users" style="font-size: 2rem;"></i>
                </div>
                <a href="manage_users.php" class="btn btn-light btn-sm mt-3">Manage Users</a>
            </div>
        </div>
    </div>

    <!-- Books Card -->
    <div class="col-md-6 col-lg-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white-50">Total Books</p>
                        <h3 class="mb-0"><?= $stats['books'] ?></h3>
                    </div>
                    <i class="fas fa-book" style="font-size: 2rem;"></i>
                </div>
                <a href="manage_books.php" class="btn btn-light btn-sm mt-3">Manage Books</a>
            </div>
        </div>
    </div>

    <!-- Orders Card -->
    <div class="col-md-6 col-lg-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white-50">Total Orders</p>
                        <h3 class="mb-0"><?= $stats['orders'] ?></h3>
                    </div>
                    <i class="fas fa-shopping-cart" style="font-size: 2rem;"></i>
                </div>
                <a href="manage_orders.php" class="btn btn-light btn-sm mt-3">View Orders</a>
            </div>
        </div>
    </div>

    <!-- Revenue Card -->
    <div class="col-md-6 col-lg-3">
        <div class="card text-white bg-danger">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-white-50">Total Revenue</p>
                        <h3 class="mb-0">$<?= number_format($stats['revenue'], 2) ?></h3>
                    </div>
                    <i class="fas fa-dollar-sign" style="font-size: 2rem;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="card">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="fas fa-history"></i> Recent Orders</h5>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_orders as $order): ?>
                    <tr>
                        <td><strong>#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></strong></td>
                        <td><?= htmlspecialchars($order['name']) ?></td>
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
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>
