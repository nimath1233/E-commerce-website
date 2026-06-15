<?php
// Initialize the session
session_start();

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Include config file
require_once "config.php";

// Get user ID from session
$user_id = $_SESSION["id"];

// Handle any direct cart actions (like remove item)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $item_id = (int)$_GET['id'];
    
    if ($action === 'remove') {
        $sql = "DELETE FROM cart_items WHERE id = ? AND user_id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "ii", $item_id, $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
    
    // Redirect to remove query params
    header("Location: cart.php");
    exit;
}

// Get cart items
$sql = "SELECT ci.id, ci.quantity, p.id as product_id, p.name, p.price, p.image_url 
        FROM cart_items ci 
        JOIN products p ON ci.product_id = p.id 
        WHERE ci.user_id = ?";

$cart_items = [];
$total = 0;

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $subtotal = $row['price'] * $row['quantity'];
        $row['subtotal'] = $subtotal;
        $cart_items[] = $row;
        $total += $subtotal;
    }
    
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        .cart-page {
            max-width: 1200px;
            margin: 120px auto 50px;
            padding: 20px;
        }
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .cart-table th, .cart-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .cart-table th {
            background-color: #f8f8f8;
        }
        .cart-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
        }
        .quantity-input {
            width: 60px;
            padding: 5px;
            text-align: center;
        }
        .update-btn, .remove-btn {
            padding: 5px 10px;
            background-color: #4CAF50;
            color: white;
            border: none;
            cursor: pointer;
            margin-left: 5px;
        }
        .remove-btn {
            background-color: #f44336;
        }
        .cart-summary {
            float: right;
            width: 300px;
            padding: 20px;
            background-color: #f8f8f8;
            border-radius: 5px;
        }
        .checkout-btn {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #4CAF50;
            color: white;
            border: none;
            font-size: 16px;
            cursor: pointer;
            margin-top: 15px;
            border-radius: 4px;
        }
        .continue-shopping {
            display: inline-block;
            margin-top: 20px;
            color: #333;
            text-decoration: none;
        }
        .continue-shopping:hover {
            text-decoration: underline;
        }
        .empty-cart {
            text-align: center;
            padding: 50px 0;
        }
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
            <li><a href="cart.php">MY CART</a></li>
            <?php if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
                <li><a href="#">Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></a></li>
                <li><a href="logout.php">LOGOUT</a></li>
            <?php else: ?>
                <li><a href="login.php">LOGIN</a></li>
                <li><a href="signup.php">SIGN UP</a></li>
            <?php endif; ?>
        </ul>
    </header>

    <div class="cart-page">
        <h1>Your Shopping Cart</h1>
        
        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any products to your cart yet.</p>
                <a href="index.php#product" class="continue-shopping">Continue Shopping</a>
            </div>
        <?php else: ?>
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Product Name</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                    <tr>
                        <td>
                            <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="cart-image">
                        </td>
                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                        <td>Rs.<?php echo number_format($item['price'], 2); ?></td>
                        <td>
                            <form action="cart_handler.php" method="POST" class="quantity-form">
                                <input type="hidden" name="_method" value="PUT">
                                <input type="hidden" name="cart_item_id" value="<?php echo $item['id']; ?>">
                                <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" class="quantity-input">
                                <button type="submit" class="update-btn">Update</button>
                            </form>
                        </td>
                        <td>Rs.<?php echo number_format($item['subtotal'], 2); ?></td>
                        <td>
                            <a href="cart.php?action=remove&id=<?php echo $item['id']; ?>" class="remove-btn" onclick="return confirm('Remove this item from cart?')">Remove</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="cart-summary">
                <h3>Order Summary</h3>
                <p><strong>Total Items:</strong> <?php echo count($cart_items); ?></p>
                <p><strong>Subtotal:</strong> Rs.<?php echo number_format($total, 2); ?></p>
                <p><strong>Shipping:</strong> Free</p>
                <hr>
                <h3>Total: Rs.<?php echo number_format($total, 2); ?></h3>
                <button id="checkout-btn" class="checkout-btn">Proceed to Checkout</button>
            </div>
            
            <div style="clear:both;"></div>
            <a href="index.php#product" class="continue-shopping">Continue Shopping</a>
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
        
        // Handle form submissions via AJAX
        document.addEventListener('DOMContentLoaded', function() {
            const quantityForms = document.querySelectorAll('.quantity-form');
            const checkoutBtn = document.getElementById('checkout-btn');
            
            // Handle checkout button
            if (checkoutBtn) {
                checkoutBtn.addEventListener('click', function() {
                    // Show loading or disable button
                    checkoutBtn.disabled = true;
                    checkoutBtn.textContent = 'Processing...';
                    
                    // Send checkout request
                    fetch('checkout.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({})
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Order placed successfully! Order ID: ' + data.order_id);
                            window.location.href = 'order_confirmation.php?order_id=' + data.order_id;
                        } else {
                            alert(data.message || 'Error during checkout');
                            checkoutBtn.disabled = false;
                            checkoutBtn.textContent = 'Proceed to Checkout';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred during checkout. Please try again.');
                        checkoutBtn.disabled = false;
                        checkoutBtn.textContent = 'Proceed to Checkout';
                    });
                });
            }
            
            // Handle quantity updates
            quantityForms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = {
                        cart_item_id: form.querySelector('input[name="cart_item_id"]').value,
                        quantity: form.querySelector('input[name="quantity"]').value
                    };
                    
                    fetch('cart_handler.php', {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(formData)
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.reload();
                        } else {
                            alert(data.message || 'Error updating cart');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred. Please try again.');
                    });
                });
            });
        });
    </script>
</body>
</html>