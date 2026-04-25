<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../Auth/login.php");
    exit();
}

$page_title = "Manage Users";
$is_admin = true;

// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    
    // Don't allow deleting yourself
    if ($user_id != $_SESSION['user_id']) {
        $delete_stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
        $delete_stmt->bind_param("i", $user_id);
        
        if ($delete_stmt->execute()) {
            header("Location: manage_users.php?success=deleted");
            exit();
        }
        $delete_stmt->close();
    } else {
        header("Location: manage_users.php?error=cannot_delete_self");
        exit();
    }
}

// Get all users
$search = trim($_GET['search'] ?? '');

if ($search) {
    $search_param = "%$search%";
    $stmt = $conn->prepare("SELECT id, name, email, role, created_at FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC");
    $stmt->bind_param("ss", $search_param, $search_param);
} else {
    $stmt = $conn->prepare("SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC");
}

$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get statistics
$admin_count_result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$admin_count = $admin_count_result->fetch_assoc()['count'];

$customer_count_result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
$customer_count = $customer_count_result->fetch_assoc()['count'];

include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-users"></i> Manage Users</h1>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h6 class="text-white-50">Total Users</h6>
                <h3><?= $admin_count + $customer_count ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h6 class="text-white-50">Customers</h6>
                <h3><?= $customer_count ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h6 class="text-white-50">Admins</h6>
                <h3><?= $admin_count ?></h3>
            </div>
        </div>
    </div>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i>
        <?= $_GET['success'] == 'deleted' ? 'User deleted successfully!' : 'Operation completed!' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i>
        <?= $_GET['error'] == 'cannot_delete_self' ? 'You cannot delete your own account!' : 'An error occurred!' ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" class="form-control" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
            <a href="manage_users.php" class="btn btn-secondary"><i class="fas fa-times"></i></a>
        </form>
    </div>
</div>

<?php if (empty($users)): ?>
    <div class="alert alert-info text-center">
        <i class="fas fa-info-circle"></i> No users found.
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($user['name']) ?></strong>
                        </td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td>
                            <?php if ($user['role'] == 'admin'): ?>
                                <span class="badge bg-danger">Admin</span>
                            <?php else: ?>
                                <span class="badge bg-success">User</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('F d, Y', strtotime($user['created_at'])) ?></td>
                        <td>
                            <?php if ($user['role'] == 'user'): ?>
                                <a href="manage_users.php?delete=<?= $user['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            <?php else: ?>
                                <span class="text-muted small">N/A</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include '../Includes/footer.php'; ?>
