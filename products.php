<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
require_once "config.php";

// Fetch all categories from the database
$categories_result = mysqli_query($conn, "SELECT * FROM product_categories ORDER BY name");

// Check if a category is selected for filtering
$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Fetch products based on category selection
if ($selected_category > 0) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE category_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $selected_category);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $sql = "SELECT * FROM products ORDER BY created_at DESC";
    $result = mysqli_query($conn, $sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Products - ChocoDeluxe</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="style.css">
    <style>
        .products-container {
            margin-top: 120px;
            padding: 20px;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 2rem;
            padding: 2rem;
        }
        .product-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
        }
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .product-info {
            padding: 1rem;
        }
        .product-title {
            font-size: 1.2rem;
            color: #8B4513;
            margin-bottom: 0.5rem;
        }
        .product-price {
            font-size: 1.1rem;
            color: #654321;
            font-weight: bold;
        }
        .product-description {
            color: #666;
            margin: 0.5rem 0;
            font-size: 0.9rem;
        }
        .add-to-cart {
            background: var(--main-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            margin-top: 1rem;
            transition: background 0.3s;
        }
        .add-to-cart:hover {
            background: #654321;
        }
        .seller-info {
            font-size: 0.8rem;
            color: #888;
            margin-top: 0.5rem;
        }
        .category-filter-container {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 40px;
            padding: 10px 0;
        }
        .filter-btn {
            padding: 10px 22px;
            background-color: #ffffff;
            color: var(--accent-color);
            border: 1px solid rgba(94, 67, 52, 0.1);
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition);
            box-shadow: 0 4px 12px rgba(94, 67, 52, 0.02);
        }
        .filter-btn:hover {
            border-color: var(--main-color);
            color: var(--accent-color);
            transform: translateY(-1px);
        }
        .filter-btn.active {
            background-color: var(--accent-color);
            color: #ffffff;
            border-color: var(--accent-color);
            box-shadow: 0 6px 15px rgba(94, 67, 52, 0.15);
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="products-container">
        <!-- Category filter buttons -->
        <div class="category-filter-container">
            <a href="products.php" class="filter-btn <?php echo $selected_category === 0 ? 'active' : ''; ?>">All Products</a>
            <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                <a href="products.php?category=<?php echo $cat['category_id']; ?>" 
                   class="filter-btn <?php echo $selected_category == $cat['category_id'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['name']); ?>
                </a>
            <?php endwhile; ?>
        </div>

        <div class="products-grid">
            <?php
            if (mysqli_num_rows($result) > 0) {
                while($row = mysqli_fetch_assoc($result)) {
                    ?>
                    <div class="product-card">
                        <img src="<?php echo htmlspecialchars($row['image_url']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="product-image">
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($row['name']); ?></h3>
                            <p class="product-price">Rs. <?php echo htmlspecialchars($row['price']); ?></p>
                            <p class="product-description"><?php echo htmlspecialchars($row['description']); ?></p>
                            <div class="seller-info">
                                Seller: <?php echo isset($row['seller_name']) && $row['seller_name'] ? htmlspecialchars($row['seller_name']) : 'Admin'; ?>
                            </div>
                            <button class="add-to-cart" data-id="<?php echo $row['id']; ?>">
                                Add to Cart
                            </button>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo "<p>No products available at the moment.</p>";
            }
            ?>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html> 