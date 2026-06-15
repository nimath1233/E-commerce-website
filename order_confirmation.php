<?php
// Initialize the session
session_start();

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Check if order ID is set
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$order = null;

if ($order_id > 0) {
    // Include config file
    require_once "config.php";
    
    // Get order details
    $sql = "SELECT o.*, u.username 
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            WHERE o.order_id = ? AND o.user_id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $order_id, $_SESSION["id"]);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $order = mysqli_fetch_assoc($result);
            
            // Get order items
            $sql = "SELECT oi.*, p.name, p.image_url 
                    FROM order_items oi
                    JOIN products p ON oi.product_id = p.id
                    WHERE oi.order_id = ?";
            
            if ($stmt = mysqli_prepare($conn, $sql)) {
                mysqli_stmt_bind_param($stmt, "i", $order_id);
                mysqli_stmt_execute($stmt);
                $items_result = mysqli_stmt_get_result($stmt);
                
                $order_items = [];
                while ($item = mysqli_fetch_assoc($items_result)) {
                    $order_items[] = $item;
                }
                $order['items'] = $order_items;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        .confirmation-container {
            max-width: 800px;
            margin: 120px auto 50px;
            padding: 30px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        .order-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .order-details {
            margin-bottom: 30px;
        }
        .order-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .order-detail-card {
            padding: 15px;
            background-color: #f8f8f8;
            border-radius: 5px;
        }
        .order-items {
            margin-bottom: 30px;
        }
        .order-item {
            display: grid;
            grid-template-columns: 80px 1fr auto auto;
            gap: 15px;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
        }
        .success-icon {
            font-size: 48px;
            color: #4CAF50;
            margin-bottom: 15px;
        }
        .return-home {
            display: inline-block;
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-pending { background-color: #ffeaa7; color: #b7791f; }
        .payment-pending { background-color: #fab1a0; color: #c0392b; }
        .payment-paid { background-color: #55efc4; color: #00b894; }
    </style>
</head>
<body>

    <!--nav bar-->
    <header>
        <a href="index.php" class="logo">
            <img src="img/logo1.jpg" alt="">
        </a>
        <!--menu icon-->
        <i class='bx bx-menu' id="menu-icon"></i>
        <!--links-->
        <ul class="navbar">
            <li><a href="index.php#home">HOME</a></li>
            <li><a href="index.php#about">ABOUT US</a></li>
            <li><a href="index.php#product">PRODUCTS</a></li>
            <li><a href="contact.php">CONTACT US</a></li>
            <?php if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                <li><a href="#">Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></a></li>
                <li><a href="logout.php">LOGOUT</a></li>
            <?php else: ?>
                <li><a href="login.php">LOGIN</a></li>
                <li><a href="signup.php">SIGN UP</a></li>
            <?php endif; ?>
        </ul>
    </header>

    <div class="confirmation-container">
        <?php if ($order): ?>
            <div class="order-header">
                <i class='bx bx-check-circle success-icon'></i>
                <h1>Thank You for Your Order!</h1>
                <p>Your order has been successfully placed.</p>
                <p>Order #<?php echo $order_id; ?></p>
            </div>
            
            <div class="order-details">
                <h2>Order Details</h2>
                <div class="order-details-grid">
                    <div class="order-detail-card">
                        <h3>Order Information</h3>
                        <p><strong>Order ID:</strong> #<?php echo $order_id; ?></p>
                        <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($order['order_date'])); ?></p>
                        <p><strong>Order Status:</strong> <span class="status-badge status-<?php echo strtolower($order['status']); ?>"><?php echo ucfirst($order['status']); ?></span></p>
                        <p><strong>Payment Method:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                        <p><strong>Payment Status:</strong> <span class="status-badge payment-<?php echo strtolower($order['payment_status']); ?>"><?php echo ucfirst($order['payment_status']); ?></span></p>
                        <p><strong>Total Amount:</strong> Rs. <?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                    <div class="order-detail-card">
                        <h3>Shipping & Delivery</h3>
                        <p><strong>Recipient:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone_number']); ?></p>
                        <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></p>
                        <p><strong>City:</strong> <?php echo htmlspecialchars($order['shipping_city']); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="order-items">
                <h2>Order Items</h2>
                <?php foreach($order['items'] as $item): ?>
                <div class="order-item">
                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="item-image">
                    <div>
                        <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                    </div>
                    <div>
                        <p><?php echo $item['quantity']; ?> × Rs.<?php echo number_format($item['price'], 2); ?></p>
                    </div>
                    <div>
                        <p>Rs.<?php echo number_format($item['price'] * $item['quantity'], 2); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align: center;">
                <p>A confirmation email has been sent to your registered email address.</p>
                <a href="index.php" class="return-home">Continue Shopping</a>
            </div>
        <?php else: ?>
            <div class="order-header">
                <h1>Order Details</h1>
                <?php if ($order_id > 0): ?>
                    <p>Order #<?php echo $order_id; ?> not found or does not belong to your account.</p>
                <?php else: ?>
                    <p>Thank you for your order!</p>
                    <p>You can view your order details in your account.</p>
                <?php endif; ?>
                <a href="index.php" class="return-home">Continue Shopping</a>
            </div>
        <?php endif; ?>
    </div>

    <!--footer-->
    <footer class="footer">
        <div class="container">
            <div class="footer-section">
                <h3>ChocoDeluxe.lk</h3>
                <p>Your one-stop shop for the best chocolates at unbeatable prices!</p>
                <div class="social-links">
                    <a href="#"><i class='bx bxl-facebook-circle'></i></a>
                    <a href="#"><i class='bx bxl-twitter'></i></a>
                    <a href="#"><i class='bx bxl-instagram-alt'></i></a>
                    <a href="#"><i class='bx bxl-tiktok'></i></a>
                </div>
            </div>
            <div class="footer-section">
                <h3>Support</h3>
                <ul>
                    <li><a href="#">Products</a></li>
                    <li><a href="#">Help & Support</a></li>
                    <li><a href="#">Terms of Use</a></li>
                    <li><a href="#">Return Policy</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>View Guides</h3>
                <ul>
                    <li><a href="#">Features</a></li>
                    <li><a href="#">Blog Post</a></li>
                    <li><a href="#">Our Branches</a></li>
                    <li><a href="#">Careers</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Contact</h3>
                <ul class="contact-info">
                    <li><i class='bx bxs-map'></i> 516, Wijaya Road, Piliyandala</li>
                    <li><i class='bx bxs-phone-call'></i> 0720675162</li>
                    <li><i class='bx bxs-envelope'></i> tharujayawardane9@gmail.com</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <span id="year"></span> ChocoDeluxe.lk. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Set current year in footer
        document.getElementById('year').textContent = new Date().getFullYear();
    </script>
</body>
</html>