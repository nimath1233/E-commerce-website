<?php
// Initialize the session
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Please log in to add items to cart']);
    exit;
}

// Include config file
require_once "config.php";

// Get user ID from session
$user_id = $_SESSION["id"];

// Get request body for PUT requests
if ($_SERVER['REQUEST_METHOD'] === 'PUT' || (isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
    // If we're using POST to simulate PUT
    if (isset($_POST['_method']) && $_POST['_method'] === 'PUT') {
        $data = [
            'cart_item_id' => $_POST['cart_item_id'],
            'quantity' => $_POST['quantity']
        ];
    } else {
        // Direct PUT request
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
    }
    
    if (!$data) {
        echo json_encode(['success' => false, 'message' => 'Invalid data provided']);
        exit;
    }
    
    // Update cart item quantity
    $sql = "UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "iii", $data['quantity'], $data['cart_item_id'], $user_id);
    $result = mysqli_stmt_execute($stmt);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Cart updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating cart: ' . mysqli_stmt_error($stmt)]);
    }
    
    mysqli_stmt_close($stmt);
    exit;
}

// Handle POST request to add item to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['_method'])) {
    // Validate input
    if (!isset($_POST['product_id']) || !is_numeric($_POST['product_id'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit;
    }
    
    $product_id = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    if ($quantity < 1) {
        $quantity = 1;
    }
    
    // Check if product exists
    $sql = "SELECT id, name, price FROM products WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
    
    $product = mysqli_fetch_assoc($result);
    
    // Check if product already in cart
    $sql = "SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        // Update quantity if product already in cart
        $cart_item = mysqli_fetch_assoc($result);
        $new_quantity = $cart_item['quantity'] + $quantity;
        
        $sql = "UPDATE cart_items SET quantity = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $new_quantity, $cart_item['id']);
        $result = mysqli_stmt_execute($stmt);
        
        if ($result) {
            echo json_encode([
                'success' => true, 
                'message' => $product['name'] . ' quantity updated in cart',
                'cart_count' => getCartCount($conn, $user_id)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating cart: ' . mysqli_stmt_error($stmt)]);
        }
    } else {
        // Add new item to cart
        $sql = "INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iii", $user_id, $product_id, $quantity);
        $result = mysqli_stmt_execute($stmt);
        
        if ($result) {
            echo json_encode([
                'success' => true, 
                'message' => $product['name'] . ' added to cart',
                'cart_count' => getCartCount($conn, $user_id)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding to cart: ' . mysqli_stmt_error($stmt)]);
        }
    }
    
    mysqli_stmt_close($stmt);
    exit;
}

// Function to get cart item count
function getCartCount($conn, $user_id) {
    $sql = "SELECT SUM(quantity) as total FROM cart_items WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['total'] ?? 0;
}

// If we get here, return 404
http_response_code(404);
echo json_encode(['success' => false, 'message' => 'Invalid request method']);
?>