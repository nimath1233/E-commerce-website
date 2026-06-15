<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<header>
    <a href="index.php" class="logo">
        <img src="img/logo1.jpg" alt="ChocoDeluxe Logo">
    </a>
    <ul class="navbar">
        <li><a href="index.php#home">HOME</a></li>
        <li><a href="index.php#about">ABOUT US</a></li>
        <li class="products-menu">
            <a href="#" class="products-link">PRODUCTS</a>
            <div class="products-dropdown">
                <a href="products.php">Our Products</a>
                <a href="add_product.php">Sell Your Products</a>
            </div>
        </li>
        <li><a href="contact.php">CONTACT US</a></li>
        <?php
        // Show 'Back to Admin Panel' if user is admin
        if(isset($_SESSION['email'])) {
            // Ensure $conn is available and open
            if (!isset($conn) || !$conn || !@mysqli_ping($conn)) {
                require 'config.php';
            }
            $admin_email = $_SESSION['email'];
            if ($conn && @mysqli_ping($conn)) {
                $stmt = $conn->prepare('SELECT * FROM admin WHERE email = ?');
                $stmt->bind_param('s', $admin_email);
                $stmt->execute();
                $admin_result = $stmt->get_result();
                if ($admin_result && $admin_result->num_rows > 0) {
                    echo '<li><a href="admin_panel.php">Back to Admin Panel</a></li>';
                }
            }
        }
        ?>
        <?php if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true): ?>
            <li class="user-menu">
                <a href="#" class="user-profile">
                    <span class="profile-icon"><i class='bx bx-user'></i></span>
                    <span class="username"><?php echo htmlspecialchars($_SESSION["username"]); ?></span>
                </a>
                <div class="dropdown-menu">
                    <a href="profile.php"><i class='bx bx-user-circle'></i> My Profile</a>
                    <a href="order_history.php"><i class='bx bx-history'></i> Order History</a>
                    <a href="logout.php"><i class='bx bx-log-out'></i> Logout</a>
                </div>
            </li>
        <?php else: ?>
            <li><a href="login.php">LOGIN</a></li>
            <li><a href="signup.php">SIGN UP</a></li>
        <?php endif; ?>
    </ul>
    <div class="header-icon">
        <i class='bx bx-cart-alt'></i>
        <i class='bx bx-search-alt-2' id="search-icon"></i>
    </div>
    <!-- Cart Container (only one in the DOM) -->
    <div class="cart">
        <h2>Your Cart</h2>
        <ul class="cart-items"></ul>
        <div class="cart-total">
            <strong>Total:</strong> <span class="total-price">Rs. 0</span>
        </div>
        <button class="checkout-btn">Checkout</button>
    </div>

    <!-- Search Box (only one in the DOM) -->
    <div class="search-box">
        <input type="search" placeholder="Search Here........">
    </div>
</header>

<style>
header {
    position: fixed;
    width: 100%;
    top: 0;
    right: 0;
    z-index: 1000;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 100px;
    background: rgba(43, 36, 33, 0.95); /* Deep rich cocoa, slightly translucent */
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
    transition: var(--transition);
}
.logo img {
    width: 55px;
    border-radius: 50%;
}
.navbar {
    display: flex;
    align-items: center;
}
.navbar a, .user-profile, .username {
    padding: 8px 16px;
    color: rgba(255, 255, 255, 0.9);
    font-size: 0.95rem;
    font-weight: 500;
    background: none;
    border: none;
    outline: none;
    display: flex;
    align-items: center;
    cursor: pointer;
    transition: var(--transition);
    border-radius: 8px;
}
.navbar a:hover, .user-profile:hover {
    background-color: var(--main-color);
    color: #2b2421; /* Rich cocoa text on gold */
}
.user-menu {
    position: relative;
    display: flex;
    align-items: center;
}
.user-profile {
    gap: 0.5rem;
    text-decoration: none;
}
.profile-icon {
    width: 32px;
    height: 32px;
    background: var(--main-color);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    color: #2b2421;
}
.username {
    margin-left: 0.2rem;
    color: rgba(255, 255, 255, 0.9);
    font-size: 0.95rem;
    font-weight: 500;
}
.dropdown-menu {
    display: none;
    position: absolute;
    right: 0;
    top: 120%;
    background: rgba(255, 255, 255, 0.98);
    min-width: 200px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    border-radius: 12px;
    padding: 0.6rem 0;
    z-index: 1000;
    flex-direction: column;
    border: 1px solid rgba(0, 0, 0, 0.05);
}
.user-menu:hover .dropdown-menu,
.user-profile:focus + .dropdown-menu,
.user-profile:active + .dropdown-menu {
    display: flex;
}
.dropdown-menu a {
    color: #2b2421;
    padding: 0.6rem 1.2rem;
    display: flex;
    align-items: center;
    gap: 0.6rem;
    text-decoration: none;
    font-size: 0.95rem;
    border-radius: 6px;
    margin: 0 0.4rem;
    transition: var(--transition);
}
.dropdown-menu a:hover {
    background: var(--light-bg);
    color: var(--accent-color);
}
@media (max-width: 991px) {
    header {
        padding: 10px 30px;
    }
}
@media (max-width: 768px) {
    header {
        flex-direction: column;
        align-items: stretch;
        padding: 10px 10px;
    }
    .navbar {
        flex-wrap: wrap;
        gap: 0.7rem;
    }
    .logo img {
        width: 40px;
    }
    .profile-icon {
        width: 28px;
        height: 28px;
        font-size: 1rem;
    }
    .username {
        font-size: 0.95rem;
    }
}
.products-menu {
    position: relative;
}

.products-link {
    display: flex;
    align-items: center;
    gap: 0.3rem;
}

.products-link::after {
    content: '\25BC';
    font-size: 0.8em;
    margin-left: 0.3rem;
}

.products-dropdown {
    display: none;
    position: absolute;
    top: 120%;
    left: 0;
    background: rgba(255, 255, 255, 0.98);
    min-width: 200px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
    border-radius: 12px;
    padding: 0.6rem 0;
    z-index: 1000;
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.products-menu:hover .products-dropdown {
    display: block;
}

.products-dropdown a {
    display: block;
    color: #2b2421;
    padding: 0.6rem 1.2rem;
    text-decoration: none;
    font-size: 0.95rem;
    border-radius: 6px;
    margin: 0 0.4rem;
    transition: var(--transition);
}

.products-dropdown a:hover {
    background: var(--light-bg);
    color: var(--accent-color);
}

@media (max-width: 768px) {
    .products-dropdown {
        position: static;
        box-shadow: none;
        padding-left: 1rem;
    }
}
</style> 