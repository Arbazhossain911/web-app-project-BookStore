<?php
session_start();
include '../Config/db.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] == 'admin' ? '../Admin/dashboard.php' : '../User/home.php'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if (empty($email) || empty($password)) {
        $error = "Email and password are required!";
    } else {
        // Use prepared statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            
            // Create cart for user if doesn't exist
            if ($user['role'] == 'user') {
                $cart_check = $conn->prepare("SELECT id FROM cart WHERE user_id = ?");
                $cart_check->bind_param("i", $user['id']);
                $cart_check->execute();
                if ($cart_check->get_result()->num_rows == 0) {
                    $cart_insert = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
                    $cart_insert->bind_param("i", $user['id']);
                    $cart_insert->execute();
                    $cart_insert->close();
                }
                $cart_check->close();
            }

            $redirect = $user['role'] == 'admin' ? '../Admin/dashboard.php' : '../User/home.php';
            header("Location: $redirect");
            exit();
        } else {
            $error = "Invalid email or password!";
        }
        $stmt->close();
    }
}

$page_title = "Login";
$is_admin = false;
include '../Includes/headers.php';
?>

<div class="row justify-content-center mt-5">
    <div class="col-md-5">
        <div class="card shadow">
            <div class="card-body p-5">
                <h2 class="text-center mb-4"><i class="fas fa-sign-in-alt"></i> Login</h2>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <hr>

                <p class="text-center mt-3">
                    Don't have an account? <a href="register.php" class="text-decoration-none">Register here</a>
                </p>

                <p class="text-center text-muted small mt-3">
                    <strong>Demo Admin:</strong> admin@bookstore.com / admin123
                </p>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>

