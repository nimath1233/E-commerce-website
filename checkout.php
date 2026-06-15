<?php
session_start();
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Please log in to checkout.']);
    exit;
}

// Include config file
require_once "config.php";
if (!$conn) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Get user ID from session
$user_id = $_SESSION["id"];

// Check if the cart is empty
$check_cart_sql = "SELECT COUNT(*) as count FROM cart_items WHERE user_id = ?";
$check_stmt = mysqli_prepare($conn, $check_cart_sql);
mysqli_stmt_bind_param($check_stmt, "i", $user_id);
mysqli_stmt_execute($check_stmt);
$result = mysqli_stmt_get_result($check_stmt);
$count_row = mysqli_fetch_assoc($result);

if ($count_row['count'] == 0) {
    echo json_encode(['success' => false, 'message' => 'Your cart is empty']);
    exit;
}

// Start transaction
mysqli_begin_transaction($conn);

try {
    // Get cart items
    $sql = "SELECT ci.product_id, ci.quantity, p.price, p.name
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE ci.user_id = ?";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $cart_items = [];
    $total_amount = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        $item_total = $row['price'] * $row['quantity'];
        $row['subtotal'] = $item_total;
        $cart_items[] = $row;
        $total_amount += $item_total;
    }
    
    // Read details
    $data = json_decode(file_get_contents("php://input"), true);
    
    $shipping_address = isset($data['shipping_address']) ? trim($data['shipping_address']) : '';
    $shipping_city = isset($data['shipping_city']) ? trim($data['shipping_city']) : '';
    $phone_number = isset($data['phone_number']) ? trim($data['phone_number']) : '';
    $payment_method = isset($data['payment_method']) ? trim($data['payment_method']) : 'Cash on Delivery';
    
    $payment_status = 'Pending';
    if ($payment_method === 'Credit/Debit Card') {
        $payment_status = 'Paid';
    }

    // Create order
    $order_date = date('Y-m-d H:i:s');
    $status = 'pending';
    
    $sql = "INSERT INTO orders (user_id, total_amount, order_date, status, payment_method, payment_status, shipping_address, shipping_city, phone_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!$stmt) {
        throw new Exception("Error preparing statement: " . mysqli_error($conn));
    }
    
    mysqli_stmt_bind_param($stmt, "idsssssss", $user_id, $total_amount, $order_date, $status, $payment_method, $payment_status, $shipping_address, $shipping_city, $phone_number);
    $result = mysqli_stmt_execute($stmt);
    
    if (!$result) {
        throw new Exception("Error creating order: " . mysqli_stmt_error($stmt));
    }
    
    $order_id = mysqli_insert_id($conn);
    
    // Add order items
    $sql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!$stmt) {
        throw new Exception("Error preparing statement: " . mysqli_error($conn));
    }
    
    foreach ($cart_items as $item) {
        mysqli_stmt_bind_param($stmt, "iiid", $order_id, $item['product_id'], $item['quantity'], $item['price']);
        $result = mysqli_stmt_execute($stmt);
        
        if (!$result) {
            throw new Exception("Error adding order item: " . mysqli_stmt_error($stmt));
        }
    }
    
    // Clear cart
    $sql = "DELETE FROM cart_items WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    $result = mysqli_stmt_execute($stmt);
    
    if (!$result) {
        throw new Exception("Error clearing cart: " . mysqli_stmt_error($stmt));
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    // Return success
    echo json_encode([
        'success' => true, 
        'message' => 'Order placed successfully!',
        'order_id' => $order_id,
        'total' => $total_amount
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    mysqli_rollback($conn);
    echo json_encode([
        'success' => false, 
        'message' => 'Error processing your order: ' . $e->getMessage()
    ]);
}

// Close connection
mysqli_close($conn);
?>