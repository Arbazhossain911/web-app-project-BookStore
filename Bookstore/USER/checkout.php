<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = "Checkout";
$is_admin = false;

// Get cart items
$cart_stmt = $conn->prepare("
    SELECT ci.id, ci.quantity, b.id as book_id, b.title, b.price
    FROM cart_items ci
    JOIN cart c ON ci.cart_id = c.id
    JOIN books b ON ci.book_id = b.id
    WHERE c.user_id = ?
");
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();
$cart_items = $cart_result->fetch_all(MYSQLI_ASSOC);
$cart_stmt->close();

// If cart is empty, redirect
if (empty($cart_items)) {
    header("Location: cart.php");
    exit();
}

// Calculate total
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$tax = $subtotal * 0.1;
$shipping = $subtotal > 50 ? 0 : 5;
$total = $subtotal + $tax + $shipping;

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate form data
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';

    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || 
        empty($address) || empty($city) || empty($state) || empty($zip) || empty($payment_method)) {
        $error = "Please fill in all fields!";
    } else {
        // Start transaction
        $conn->begin_transaction();

        try {
            // Create order
            $insert_order = $conn->prepare("INSERT INTO orders (user_id, total, status) VALUES (?, ?, 'pending')");
            $insert_order->bind_param("id", $user_id, $total);
            $insert_order->execute();
            $order_id = $conn->insert_id;
            $insert_order->close();

            // Insert order items
            $insert_item = $conn->prepare("INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?, ?, ?, ?)");

            foreach ($cart_items as $item) {
                $insert_item->bind_param("iid", $order_id, $item['book_id'], $item['quantity'], $item['price']);
                $insert_item->execute();
            }
            $insert_item->close();

            // Clear cart
            $clear_cart = $conn->prepare("DELETE FROM cart_items WHERE cart_id IN (SELECT id FROM cart WHERE user_id = ?)");
            $clear_cart->bind_param("i", $user_id);
            $clear_cart->execute();
            $clear_cart->close();

            // Commit transaction
            $conn->commit();

            // Redirect to success page
            header("Location: order_success.php?order_id=$order_id");
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $error = "An error occurred while placing your order. Please try again.";
            error_log($e->getMessage());
        }
    }
}

include '../Includes/headers.php';
?>

<h1 class="mb-4"><i class="fas fa-credit-card"></i> Checkout</h1>

<?php if (isset($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <form method="POST" novalidate>
            <!-- Shipping Information -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-map-marker-alt"></i> Shipping Information</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Street Address</label>
                        <input type="text" class="form-control" name="address" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">State</label>
                            <input type="text" class="form-control" name="state" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">ZIP Code</label>
                            <input type="text" class="form-control" name="zip" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Method -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-wallet"></i> Payment Method</h5>
                </div>
                <div class="card-body">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" id="credit" value="credit_card" required>
                        <label class="form-check-label" for="credit">
                            <i class="fas fa-credit-card"></i> Credit Card
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                        <label class="form-check-label" for="paypal">
                            <i class="fab fa-paypal"></i> PayPal
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" id="bank" value="bank_transfer">
                        <label class="form-check-label" for="bank">
                            <i class="fas fa-university"></i> Bank Transfer
                        </label>
                    </div>

                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i> This is a demo. No actual payment will be processed.
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-success btn-lg w-100">
                <i class="fas fa-check-circle"></i> Place Order
            </button>
            <a href="cart.php" class="btn btn-secondary btn-lg w-100 mt-2">
                <i class="fas fa-arrow-left"></i> Back to Cart
            </a>
        </form>
    </div>

    <!-- Order Summary -->
    <div class="col-lg-4">
        <div class="card shadow sticky-top" style="top: 20px;">
            <div class="card-body">
                <h5 class="card-title mb-4">Order Summary</h5>

                <div class="mb-3">
                    <h6 class="mb-3">Items:</h6>
                    <?php foreach ($cart_items as $item): ?>
                        <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                            <span>
                                <?= htmlspecialchars($item['title']) ?>
                                <br>
                                <small class="text-muted">x<?= $item['quantity'] ?></small>
                            </span>
                            <span>$<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr>

                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal:</span>
                    <span>$<?= number_format($subtotal, 2) ?></span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span>Tax (10%):</span>
                    <span>$<?= number_format($tax, 2) ?></span>
                </div>

                <div class="d-flex justify-content-between mb-3">
                    <span>Shipping:</span>
                    <span><?= $shipping == 0 ? '<span class="text-success">FREE</span>' : '$' . number_format($shipping, 2) ?></span>
                </div>

                <hr>

                <div class="d-flex justify-content-between">
                    <strong>Total:</strong>
                    <strong class="price">$<?= number_format($total, 2) ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>

