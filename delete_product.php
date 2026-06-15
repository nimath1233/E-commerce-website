<?php
// Initialize the session
session_start();
 
// Check if the user is logged in and is an admin
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Include config file
require_once "config.php";

// Check if user is an admin
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}
$email = $_SESSION['email'];
$stmt = $conn->prepare('SELECT * FROM admin WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo "<h2>Access Denied. You are not an admin.</h2>";
    exit();
}
$stmt->close();

// Define variables
$success_message = "";
$error_message = "";

// Process delete action
if(isset($_GET["action"]) && $_GET["action"] == "delete" && isset($_GET["id"])) {
    $id = $_GET["id"];
    
    // Prepare a delete statement
    $sql = "DELETE FROM products WHERE id = ?";
    
    if($stmt = mysqli_prepare($conn, $sql)) {
        // Bind variables to the prepared statement as parameters
        mysqli_stmt_bind_param($stmt, "i", $param_id);
        
        // Set parameters
        $param_id = $id;
        
        // Attempt to execute the prepared statement
        if(mysqli_stmt_execute($stmt)) {
            // Check if the product image exists and delete it
            $sql_image = "SELECT image_url FROM products WHERE id = ?";
            if($stmt_image = mysqli_prepare($conn, $sql_image)) {
                mysqli_stmt_bind_param($stmt_image, "i", $param_id);
                if(mysqli_stmt_execute($stmt_image)) {
                    mysqli_stmt_store_result($stmt_image);
                    if(mysqli_stmt_num_rows($stmt_image) == 1) {
                        mysqli_stmt_bind_result($stmt_image, $image_url);
                        if(mysqli_stmt_fetch($stmt_image)) {
                            if(file_exists($image_url)) {
                                unlink($image_url); // Delete the file
                            }
                        }
                    }
                }
                mysqli_stmt_close($stmt_image);
            }
            
            $success_message = "Product deleted successfully!";
        } else {
            $error_message = "Oops! Something went wrong. Please try again later.";
        }
        
        // Close statement
        mysqli_stmt_close($stmt);
    }
}

// Fetch all products
$products = [];
$sql = "SELECT * FROM products ORDER BY name";
if($result = mysqli_query($conn, $sql)) {
    while($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
}

// Close connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--light-bg); 
            color: var(--text-color);
            margin: 0;
            padding: 0;
        }
        .wrapper {
            width: 100%;
            max-width: 1100px;
            margin: 120px auto 40px auto;
            padding: 35px 25px;
            background-color: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid rgba(94, 67, 52, 0.05);
        }
        h2 {
            font-family: 'Playfair Display', serif;
            margin-bottom: 8px;
            font-size: 28px;
            color: var(--accent-color);
            font-weight: 700;
        }
        p {
            margin-bottom: 25px;
            color: #666;
            font-size: 0.95rem;
        }
        .success-message {
            color: #2e7d32;
            font-size: 0.9rem;
            margin-bottom: 25px;
            padding: 12px 15px;
            background-color: #e6f4ea;
            border-left: 4px solid #4CAF50;
            border-radius: 6px;
        }
        .error-message {
            color: #ff6b6b;
            font-size: 0.9rem;
            margin-bottom: 25px;
            padding: 12px 15px;
            background-color: #fdedeb;
            border-left: 4px solid #ff6b6b;
            border-radius: 6px;
        }
        .product-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid rgba(94, 67, 52, 0.08);
        }
        .product-table th, .product-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid rgba(94, 67, 52, 0.08);
            font-size: 0.95rem;
        }
        .product-table th {
            background-color: var(--accent-color);
            color: white;
            font-weight: 600;
        }
        .product-table tr:hover {
            background-color: var(--light-bg);
        }
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        .action-btn {
            padding: 8px 18px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 700;
            transition: var(--transition);
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .delete-btn {
            background-color: #e74c3c;
            color: white;
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.15);
        }
        .delete-btn:hover {
            background-color: #c0392b;
            transform: translateY(-1px);
        }
        .back-link {
            display: inline-block;
            margin-top: 25px;
            margin-right: 20px;
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        .back-link:hover {
            color: var(--main-color);
            text-decoration: underline;
        }
        
        .confirm-dialog {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            z-index: 1000;
            max-width: 400px;
            width: 100%;
            display: none;
        }
        
        .dialog-buttons {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }
        
        .dialog-buttons button {
            margin-left: 10px;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        
        .confirm-btn {
            background-color: #d32f2f;
            color: white;
        }
        
        .cancel-btn {
            background-color: #ccc;
            color: #333;
        }
        
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="wrapper">
        <h2>Manage Products</h2>
        <p>View and delete products from your store.</p>
        
        <?php 
        if(!empty($success_message)){
            echo '<div class="success-message">' . $success_message . '</div>';
        }
        if(!empty($error_message)){
            echo '<div class="error-message">' . $error_message . '</div>';
        }       
        ?>
        
        <?php if(count($products) > 0): ?>
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Price (Rs.)</th>
                        <th>Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $product): ?>
                        <tr>
                            <td>
                                <?php if(!empty($product['image_url'])): ?>
                                    <img src="<?php echo $product['image_url']; ?>" alt="<?php echo $product['name']; ?>" class="product-image">
                                <?php else: ?>
                                    No Image
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                            <td><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . (strlen($product['description']) > 100 ? '...' : ''); ?></td>
                            <td><?php echo number_format($product['price'], 2); ?></td>
                            <td><?php echo $product['stock']; ?></td>
                            <td>
                                <button class="action-btn delete-btn" onclick="confirmDelete(<?php echo $product['id']; ?>, '<?php echo addslashes($product['name']); ?>')">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No products found in the database.</p>
        <?php endif; ?>
        
        <a href="add_product.php" class="back-link">Add New Product →</a>
        <a href="index.php" class="back-link">← Back to Home</a>
    </div>
    
    <!-- Confirmation Dialog -->
    <div class="overlay" id="overlay"></div>
    <div class="confirm-dialog" id="confirmDialog">
        <h3>Confirm Deletion</h3>
        <p>Are you sure you want to delete "<span id="productName"></span>"?</p>
        <p>This action cannot be undone.</p>
        <div class="dialog-buttons">
            <button class="cancel-btn" onclick="cancelDelete()">Cancel</button>
            <button class="confirm-btn" id="confirmDeleteBtn">Delete</button>
        </div>
    </div>
    
    <script>
        // Function to show the confirmation dialog
        function confirmDelete(productId, productName) {
            document.getElementById('productName').textContent = productName;
            document.getElementById('confirmDeleteBtn').onclick = function() {
                window.location.href = 'delete_product.php?action=delete&id=' + productId;
            };
            document.getElementById('overlay').style.display = 'block';
            document.getElementById('confirmDialog').style.display = 'block';
        }
        
        // Function to hide the confirmation dialog
        function cancelDelete() {
            document.getElementById('overlay').style.display = 'none';
            document.getElementById('confirmDialog').style.display = 'none';
        }
    </script>

    <?php include 'footer.php'; ?>
    <script src="script.js"></script>
</body>
</html>