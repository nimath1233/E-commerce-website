<?php
// Initialize the session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Function to get cart count
function getCartCount() {
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        return 0;
    }
    
    require_once "config.php";
    $user_id = $_SESSION["id"];
    
    $sql = "SELECT SUM(quantity) as total FROM cart_items WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        return $row['total'] ?? 0;
    }
    
    return 0;
}

// For AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode(['cart_count' => getCartCount()]);
    exit;
}
?>