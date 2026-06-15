<?php
// Initialize the session
session_start();

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Please log in to use the cart.']);
    exit;
}

// Include config file
require_once "config.php";

// Get the request method
$method = $_SERVER['REQUEST_METHOD'];

// Get user ID from session
$user_id = $_SESSION["id"];

// Handle different API requests
switch ($method) {
    case 'GET':
        getCartItems($conn, $user_id);
        break;
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['product_id'])) {
            $product_id = $data['product_id'];
            $quantity = isset($data['quantity']) ? $data['quantity'] : 1;
            addToCart($conn, $user_id, $product_id, $quantity);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product ID is required']);
        }
        break;
    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['cart_item_id']) && isset($data['quantity'])) {
            updateCartItem($conn, $user_id, $data['cart_item_id'], $data['quantity']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cart item ID and quantity are required']);
        }
        break;
    case 'DELETE':
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['cart_item_id'])) {
            removeFromCart($conn, $user_id, $data['cart_item_id']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Cart item ID is required']);
        }
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        break;
}

// Get all cart items for the user
function getCartItems($conn, $user_id) {
    $sql = "SELECT ci.id, ci.quantity, p.id as product_id, p.name, p.price, p.image_url 
            FROM cart_items ci 
            JOIN products p ON ci.product_id = p.id 
            WHERE ci.user_id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $cart_items = [];
        $total = 0;
        $quantity_sum = 0;
        
        while ($row = mysqli_fetch_assoc($result)) {
            $item = [
                'id' => $row['id'],
                'product_id' => $row['product_id'],
                'name' => $row['name'],
                'price' => $row['price'],
                'quantity' => $row['quantity'],
                'image_url' => $row['image_url'],
                'subtotal' => $row['price'] * $row['quantity']
            ];
            $cart_items[] = $item;
            $total += $item['subtotal'];
            $quantity_sum += $item['quantity'];
        }
        
        echo json_encode([
            'success' => true,
            'items' => $cart_items,
            'total' => $total,
            'count' => $quantity_sum
        ]);
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

// Add item to cart
function addToCart($conn, $user_id, $product_id, $quantity) {
    $sql = "SELECT id, quantity FROM cart_items WHERE user_id = ? AND product_id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $product_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $cart_item_id, $current_quantity);
            mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);
            
            $new_quantity = $current_quantity + $quantity;
            updateCartItem($conn, $user_id, $cart_item_id, $new_quantity);
            return; // Prevent running the INSERT below
        }
        mysqli_stmt_close($stmt);
    }

    $sql = "INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "iii", $user_id, $product_id, $quantity);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Item added to cart']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error adding item to cart']);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

// Update cart item quantity
function updateCartItem($conn, $user_id, $cart_item_id, $quantity) {
    $sql = "SELECT id FROM cart_items WHERE id = ? AND user_id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $cart_item_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        
        if (mysqli_stmt_num_rows($stmt) === 0) {
            mysqli_stmt_close($stmt);
            echo json_encode(['success' => false, 'message' => 'Cart item not found']);
            return;
        }
        mysqli_stmt_close($stmt);
    }

    if ($quantity <= 0) {
        removeFromCart($conn, $user_id, $cart_item_id);
    } else {
        $sql = "UPDATE cart_items SET quantity = ? WHERE id = ? AND user_id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "iii", $quantity, $cart_item_id, $user_id);
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => 'Cart updated']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error updating cart']);
            }
            mysqli_stmt_close($stmt);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    }
}

// Remove item from cart
function removeFromCart($conn, $user_id, $cart_item_id) {
    $sql = "DELETE FROM cart_items WHERE id = ? AND user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $cart_item_id, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error removing item from cart']);
        }
        mysqli_stmt_close($stmt);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}
?>
