<?php
// Initialize the session
session_start();

// Include config file to connect to database
require_once "config.php";

// Fetch products from database
$sql = "SELECT * FROM products WHERE is_popular = 1";
$result = mysqli_query($conn, $sql);
// Initialize or access the cart session
function initCart() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

// Add item to cart
function addToCart($productId, $name, $price, $quantity = 1) {
    // Check if user is logged in
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        return ["status" => "error", "message" => "Please login to add items to cart"];
    }
    
    // Initialize cart if needed
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Check if product already in cart
    if (isset($_SESSION['cart'][$productId])) {
        // Update quantity
        $_SESSION['cart'][$productId]['quantity'] += $quantity;
    } else {
        // Add new item
        $_SESSION['cart'][$productId] = [
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity
        ];
    }
    
    return ["status" => "success", "message" => "$name added to cart!"];
}

// Remove item from cart
function removeFromCart($productId) {
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
        return ["status" => "success", "message" => "Item removed from cart"];
    }
    return ["status" => "error", "message" => "Item not found in cart"];
}

// Get cart contents
function getCart() {
    return isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

// Calculate cart total
function getCartTotal() {
    $total = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }
    }
    return $total;
}

// Clear cart
function clearCart() {
    $_SESSION['cart'] = [];
    return ["status" => "success", "message" => "Cart cleared"];
}

// Process AJAX cart requests
if (isset($_POST['cart_action'])) {
    $response = ["status" => "error", "message" => "Invalid action"];
    
    switch ($_POST['cart_action']) {
        case 'add':
            if (isset($_POST['product_id'], $_POST['name'], $_POST['price'])) {
                $response = addToCart(
                    $_POST['product_id'], 
                    $_POST['name'], 
                    $_POST['price'],
                    isset($_POST['quantity']) ? $_POST['quantity'] : 1
                );
            }
            break;
            
        case 'remove':
            if (isset($_POST['product_id'])) {
                $response = removeFromCart($_POST['product_id']);
            }
            break;
            
        case 'get':
            $response = [
                "status" => "success",
                "cart" => getCart(),
                "total" => getCartTotal()
            ];
            break;
            
        case 'clear':
            $response = clearCart();
            break;
    }
    
    // Return JSON response for AJAX requests
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChocoDeluxe - Chocolate Shop</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
</head>
<body>

<?php include 'header.php'; ?>

    <!--home-->
    <section class="home" id="home">
        <div class="home-text">
            <h1>ChocoDeluxe lk
            <br>A World of Chocolate Delights!</h1>
            <p>ChocoDeluxe.lk offers premium handcrafted chocolates, perfect for gifting or indulgence. With elegant packaging, secure shopping, and fast delivery, it's the ultimate destination for luxury chocolate lovers.</p>
            <a href="#product" class="btn">Shop Now</a>
        </div>
        <div class="home-img">
            <img src="img/home1.png" alt="">
        </div>
    </section>

    <!--about-->
    <section class="about" id="about">
        <div class="about-img">
            <img src="img/about.jpg" alt="A selection of luxury chocolates">
        </div>
        <div class="about-text">
            <h2>ABOUT US</h2>
            <p>ChocoDeluxe.lk was created with a passion for bringing the finest handcrafted chocolates to Sri Lanka. Inspired by the rich tradition of luxury chocolate-making, the platform offers a curated selection of premium treats crafted by expert chocolatiers. Dedicated to quality and indulgence, ChocoDeluxe.lk aims to provide a delightful experience for chocolate lovers, whether for personal enjoyment or special gifts.</p>
            <a href="#about" class="btn">Learn More</a>
        </div>
    </section>

    <!--slider-->
    <div class="slideshow-container">
        <div class="mySlides fade">
            <img src="slider/1.jpg" style="width:100%">
        </div>

        <div class="mySlides fade">
            <img src="slider/2.jpg" style="width:100%">
        </div>

        <div class="mySlides fade">
            <img src="slider/3.jpg" style="width:100%">
        </div>

        <div class="mySlides fade">
            <img src="slider/4.jpg" style="width:100%">
        </div>

        <!-- Next & Previous Buttons -->
        <a class="prev" onclick="plusSlides(-1)">&#10094;</a>
        <a class="next" onclick="plusSlides(1)">&#10095;</a>
    </div>

    <!-- Navigation dots -->
    <div style="text-align:center; margin-top: 15px; margin-bottom: 25px;">
        <span class="dot" onclick="currentSlide(1)"></span>
        <span class="dot" onclick="currentSlide(2)"></span>
        <span class="dot" onclick="currentSlide(3)"></span>
        <span class="dot" onclick="currentSlide(4)"></span>
    </div>

    <!--product-->
    <section class="product" id="product">
        <div class="heading">
            <h2>Our popular products</h2>
        </div>
        <!--container-->
        <div class="product-container">
            <?php
            if (mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)) {
                    echo '<div class="box">';
                    echo '<img src="' . htmlspecialchars($row["image_url"]) . '" alt="' . htmlspecialchars($row["name"]) . '" style="width:100%;height:200px;object-fit:cover;">';
                    echo '<h3>' . htmlspecialchars(strtoupper($row["name"])) . '</h3>';
                    echo '<div class="content">';
                    echo '<span class="product-price">Rs. ' . number_format($row["price"]) . '</span>';
                    
                    if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
                        echo '<a href="#" class="add-to-cart" data-id="' . $row["id"] . '">ADD TO CART</a>';
                    } else {
                        echo '<a href="login.php">ADD TO CART</a>';
                    }
                    
                    echo '</div>';
                    echo '</div>';
                }
            } else {
                echo "<p>No products found</p>";
            }
            ?>
        </div>
    </section>

<?php include 'footer.php'; ?>
<script src="script.js"></script>
</body>
</html>

<style>
/* Add these styles to your existing CSS */
.user-menu {
    position: relative;
    display: inline-block;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
    color: var(--main-color);
}

.profile-icon {
    width: 35px;
    height: 35px;
    background: var(--main-color);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.profile-icon i {
    font-size: 20px;
    color: var(--bg-color);
}

.username {
    font-weight: 500;
}

.dropdown-menu {
    display: none;
    position: absolute;
    right: 0;
    background: var(--bg-color);
    min-width: 200px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    border-radius: 4px;
    padding: 0.5rem 0;
    z-index: 1000;
    margin-top: 0.5rem;
}

.user-menu:hover .dropdown-menu {
    display: block;
}

.dropdown-menu a {
    color: var(--main-color);
    padding: 0.5rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    text-decoration: none;
}

.dropdown-menu a:hover {
    background: var(--second-color);
    color: var(--bg-color);
}

@media (max-width: 768px) {
    .username {
        display: none;
    }
}
</style>