<?php
session_start();
include '../Config/db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../Auth/login.php");
    exit();
}

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $book_id = intval($_POST['book_id'] ?? 0);
    $qty = intval($_POST['qty'] ?? 1);
    $user_id = $_SESSION['user_id'];

    // Validate inputs
    if ($book_id <= 0 || $qty <= 0) {
        header("Location: home.php?error=invalid_data");
        exit();
    }

    // Get or create cart for user
    $cart_stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = ?");
    $cart_stmt->bind_param("i", $user_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();

    if ($cart_result->num_rows == 0) {
        // Create new cart
        $create_cart = $conn->prepare("INSERT INTO cart (user_id) VALUES ()");
        $create_cart->bind_param("i", $user_id);
        $create_cart->execute();
        $cart_id = $conn->insert_id;
        $create_cart->close();
    } else {
        $cart_row = $cart_result->fetch_assoc();
        $cart_id = $cart_row['id'];
    }
    $cart_stmt->close();

    // Check if book already in cart
    $check_stmt = $conn->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND book_id = ?");
    $check_stmt->bind_param("ii", $cart_id, $book_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        // Update quantity
        $row = $check_result->fetch_assoc();
        $new_qty = $row['quantity'] + $qty;
        $update_stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND book_id = ?");
        $update_stmt->bind_param("iii", $new_qty, $cart_id, $book_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // Insert new item
        $insert_stmt = $conn->prepare("INSERT INTO cart_items (cart_id, book_id, quantity) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("iii", $cart_id, $book_id, $qty);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    $check_stmt->close();

    // Redirect back with success message
    header("Location: cart.php?success=added");
    exit();
} else {
    header("Location: home.php");
    exit();
}
?>
