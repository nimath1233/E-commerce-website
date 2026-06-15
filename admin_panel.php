<?php
session_start();
require_once 'config.php'; // Assumes this file sets up $conn for DB connection

// Check if user is logged in
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}

$email = $_SESSION['email'];

// Check if user is an admin
$stmt = $conn->prepare('SELECT * FROM admin WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    echo "<h2>Access Denied. You are not an admin.</h2>";
    exit();
}

// --- Add Product Logic ---
$name = $description = $price = $image_url = $stock = $is_popular = "";
$name_err = $description_err = $price_err = $image_err = $stock_err = "";
$add_success_message = "";

if(isset($_POST['add_product'])){
    // Validate name
    if(empty(trim($_POST["name"]))){
        $name_err = "Please enter the product name.";
    } else{
        $name = trim($_POST["name"]);
    }
    // Validate description
    if(empty(trim($_POST["description"]))){
        $description_err = "Please enter a product description.";
    } else{
        $description = trim($_POST["description"]);
    }
    // Validate price
    if(empty(trim($_POST["price"]))){
        $price_err = "Please enter the product price.";
    } elseif(!is_numeric($_POST["price"]) || $_POST["price"] <= 0){
        $price_err = "Please enter a valid price.";
    } else{
        $price = trim($_POST["price"]);
    }
    // Validate stock
    if(empty(trim($_POST["stock"]))){
        $stock_err = "Please enter the stock quantity.";
    } elseif(!is_numeric($_POST["stock"]) || $_POST["stock"] < 0){
        $stock_err = "Please enter a valid stock quantity.";
    } else{
        $stock = trim($_POST["stock"]);
    }
    // Handle image upload
    if(isset($_FILES["image"]) && $_FILES["image"]["error"] == 0){
        $allowed = ["jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png"];
        $filename = $_FILES["image"]["name"];
        $filetype = $_FILES["image"]["type"];
        $filesize = $_FILES["image"]["size"];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) {
            $image_err = "Please select a valid file format (JPG, JPEG, PNG, GIF).";
        }
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) {
            $image_err = "File size is larger than the allowed limit (5MB).";
        }
        if(in_array($filetype, $allowed)){
            $target_dir = "img/products/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $target_file = $target_dir . basename($filename);
            if(move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)){
                $image_url = $target_file;
            } else{
                $image_err = "There was an error uploading your file.";
            }
        } else{
            $image_err = "There was a problem with the uploaded file.";
        }
    } elseif(isset($_FILES["image"]["error"]) && $_FILES["image"]["error"] == 4) {
        $image_err = "Please select an image for the product.";
    } else if(isset($_FILES["image"]["error"])) {
        $image_err = "There was an error with the upload: " . $_FILES["image"]["error"];
    }
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    if(empty($name_err) && empty($description_err) && empty($price_err) && empty($stock_err) && empty($image_err)){
        $sql = "INSERT INTO products (name, description, price, image_url, stock, is_popular) VALUES (?, ?, ?, ?, ?, ?)";
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "ssdsii", $param_name, $param_description, $param_price, $param_image, $param_stock, $param_is_popular);
            $param_name = $name;
            $param_description = $description;
            $param_price = $price;
            $param_image = $image_url;
            $param_stock = $stock;
            $param_is_popular = $is_popular;
            if(mysqli_stmt_execute($stmt)){
                $add_success_message = "Product added successfully!";
                $name = $description = $price = $image_url = $stock = "";
            } else{
                $add_success_message = "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// --- Delete Product Logic ---
$delete_success_message = "";
if(isset($_GET["action"]) && $_GET["action"] == "delete" && isset($_GET["id"])) {
    $id = $_GET["id"];
    // Get image path before deleting
    $sql_image = "SELECT image_url FROM products WHERE id = ?";
    if($stmt_image = mysqli_prepare($conn, $sql_image)) {
        mysqli_stmt_bind_param($stmt_image, "i", $id);
        mysqli_stmt_execute($stmt_image);
        mysqli_stmt_bind_result($stmt_image, $image_url);
        if(mysqli_stmt_fetch($stmt_image)) {
            if(file_exists($image_url)) {
                unlink($image_url);
            }
        }
        mysqli_stmt_close($stmt_image);
    }
    // Delete product
    $sql = "DELETE FROM products WHERE id = ?";
    if($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $id);
        if(mysqli_stmt_execute($stmt)) {
            $delete_success_message = "Product deleted successfully!";
        } else {
            $delete_success_message = "Oops! Something went wrong. Please try again later.";
        }
        mysqli_stmt_close($stmt);
    }
}
// Fetch all products for delete section
$products = [];
$sql = "SELECT * FROM products ORDER BY name";
if($result = mysqli_query($conn, $sql)) {
    while($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
}

// --- Handle User Management Actions ---
$user_action_message = '';
if (isset($_POST['user_action'])) {
    $user_id = intval($_POST['user_id']);
    if ($_POST['user_action'] === 'edit') {
        $new_username = trim($_POST['username']);
        $new_email = trim($_POST['email']);
        if ($new_username && $new_email) {
            $stmt = $conn->prepare('UPDATE users SET username = ?, email = ? WHERE user_id = ?');
            $stmt->bind_param('ssi', $new_username, $new_email, $user_id);
            if ($stmt->execute()) {
                $user_action_message = 'User updated successfully!';
            } else {
                $user_action_message = 'Error updating user.';
            }
            $stmt->close();
        }
    } elseif ($_POST['user_action'] === 'toggle_status') {
        $current_status = $_POST['current_status'] === 'active' ? 'inactive' : 'active';
        $stmt = $conn->prepare('UPDATE users SET status = ? WHERE user_id = ?');
        $stmt->bind_param('si', $current_status, $user_id);
        if ($stmt->execute()) {
            $user_action_message = 'User status updated!';
        } else {
            $user_action_message = 'Error updating status.';
        }
        $stmt->close();
    } elseif ($_POST['user_action'] === 'delete') {
        $stmt = $conn->prepare('DELETE FROM users WHERE user_id = ?');
        $stmt->bind_param('i', $user_id);
        if ($stmt->execute()) {
            $user_action_message = 'User deleted!';
        } else {
            $user_action_message = 'Error deleting user.';
        }
        $stmt->close();
    }
}
// --- Update customer_profiles query to include status ---
$customer_profiles = [];
$sql = "SELECT user_id, username, email, status FROM users ORDER BY user_id DESC";
if($result = mysqli_query($conn, $sql)) {
    while($row = mysqli_fetch_assoc($result)) {
        $customer_profiles[] = $row;
    }
}

// --- View Orders Logic ---
$all_orders = [];
$sql = "SELECT o.order_id, o.order_date, o.total_amount, o.status, u.email FROM orders o JOIN users u ON o.user_id = u.user_id ORDER BY o.order_date DESC";
if($result = mysqli_query($conn, $sql)) {
    while($row = mysqli_fetch_assoc($result)) {
        $all_orders[] = $row;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - ChocoDeluxe</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');

        :root {
            --main-color: #d4a35d; /* Luxury Gold/Bronze */
            --secondary-color: #ffffff;
            --text-color: #2b2421; /* Deep Rich Cocoa */
            --bg-color: #ffffff;
            --accent-color: #5e4334; /* Dark Cocoa Accent */
            --light-bg: #FAF5EF; /* Warm Creamy White */
            --box-shadow: 0 10px 30px rgba(94, 67, 52, 0.08);
            --border-radius: 16px;
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin: 0;
            background-color: var(--light-bg);
            color: var(--text-color);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 260px;
            background: var(--text-color);
            color: var(--secondary-color);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            padding: 30px 0;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.15);
            z-index: 100;
        }
        
        .sidebar h2 {
            font-family: 'Playfair Display', serif;
            color: var(--main-color);
            text-align: center;
            font-size: 24px;
            margin-bottom: 40px;
            letter-spacing: 1px;
            font-weight: 700;
            border-bottom: 1px solid rgba(212, 163, 93, 0.2);
            padding-bottom: 20px;
            margin-top: 0;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            color: rgba(255, 255, 255, 0.85);
            padding: 14px 25px;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: var(--transition);
            border-left: 4px solid transparent;
        }

        .sidebar a i {
            margin-right: 12px;
            font-size: 1.2rem;
            color: var(--main-color);
        }

        .sidebar a:hover {
            background: rgba(94, 67, 52, 0.4);
            color: var(--main-color);
            border-left-color: var(--main-color);
        }

        .sidebar .logout-link {
            margin-top: auto;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 20px;
        }

        /* Main Area */
        .main {
            margin-left: 260px;
            padding: 40px 50px;
            width: calc(100% - 260px);
            box-sizing: border-box;
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            color: var(--accent-color);
            margin-top: 0;
            margin-bottom: 30px;
            font-weight: 700;
            border-bottom: 2px solid rgba(94, 67, 52, 0.1);
            padding-bottom: 15px;
        }

        h2 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: var(--accent-color);
            margin-top: 0;
            margin-bottom: 20px;
            font-weight: 700;
        }

        section {
            background: #ffffff;
            padding: 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 40px;
            border: 1px solid rgba(94, 67, 52, 0.05);
            scroll-margin-top: 20px;
        }

        /* Form Controls */
        form {
            display: grid;
            grid-gap: 20px;
            max-width: 600px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        label {
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--accent-color);
            font-size: 0.9rem;
        }

        input[type="text"],
        input[type="email"],
        textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid rgba(94, 67, 52, 0.15);
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 0.95rem;
            background-color: var(--light-bg);
            color: var(--text-color);
            transition: var(--transition);
            outline: none;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        textarea:focus {
            border-color: var(--main-color);
            background-color: #fff;
            box-shadow: 0 0 0 3px rgba(212, 163, 93, 0.2);
        }

        textarea {
            height: 120px;
            resize: vertical;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .checkbox-container input {
            margin-right: 10px;
            accent-color: var(--main-color);
            width: 18px;
            height: 18px;
        }

        button[type="submit"],
        .btn-submit {
            background-color: var(--accent-color);
            color: white;
            padding: 12px 28px;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(94, 67, 52, 0.15);
            justify-self: start;
        }

        button[type="submit"]:hover,
        .btn-submit:hover {
            background-color: var(--main-color);
            color: #2b2421;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 163, 93, 0.25);
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid rgba(94, 67, 52, 0.08);
        }

        th, td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid rgba(94, 67, 52, 0.08);
            font-size: 0.95rem;
            vertical-align: middle;
        }

        th {
            background-color: var(--accent-color);
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background-color: var(--light-bg);
        }

        tr:last-child td {
            border-bottom: none;
        }

        /* Action Buttons */
        .btn-action {
            padding: 6px 14px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            transition: var(--transition);
            margin-right: 5px;
            display: inline-block;
        }

        .btn-edit {
            background-color: var(--main-color);
            color: var(--text-color);
        }

        .btn-edit:hover {
            background-color: #c4924c;
            transform: translateY(-1px);
        }

        .btn-status {
            background-color: var(--accent-color);
            color: white;
        }

        .btn-status:hover {
            background-color: #4b3427;
            transform: translateY(-1px);
        }

        .btn-delete {
            background-color: #ff6b6b;
            color: white;
        }

        .btn-delete:hover {
            background-color: #fa5252;
            transform: translateY(-1px);
        }
        
        /* Table inputs */
        table input[type="text"],
        table input[type="email"] {
            padding: 8px 10px;
            font-size: 0.9rem;
            background-color: var(--light-bg);
            border: 1px solid rgba(94, 67, 52, 0.15);
            border-radius: 6px;
            width: 100%;
        }
        
        table input[type="text"]:focus,
        table input[type="email"]:focus {
            background-color: #fff;
            border-color: var(--main-color);
        }

        /* Alerts */
        .alert-success {
            color: #2e7d32;
            font-size: 0.9rem;
            margin-bottom: 20px;
            padding: 12px 15px;
            background-color: #e6f4ea;
            border-left: 4px solid #4CAF50;
            border-radius: 6px;
        }

        .error {
            color: #ff6b6b;
            font-size: 0.85rem;
            margin-top: 5px;
            display: block;
        }

        /* Custom confirmation style for href delete link */
        a.delete-link {
            color: #ff6b6b;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        
        a.delete-link:hover {
            color: #fa5252;
            text-decoration: underline;
        }

        .product-img-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        /* Responsive Layout */
        @media (max-width: 991px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 15px 0;
            }
            .sidebar h2 {
                margin-bottom: 15px;
                padding-bottom: 10px;
            }
            .sidebar a {
                padding: 10px 20px;
            }
            .sidebar .logout-link {
                margin-top: 0;
            }
            .main {
                margin-left: 0;
                width: 100%;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>Admin Dashboard</h2>
        <a href="#add"><i class="bx bx-plus-circle"></i> Add Product</a>
        <a href="#delete"><i class="bx bx-trash"></i> Delete Product</a>
        <a href="#customers"><i class="bx bx-group"></i> Customer Profiles</a>
        <a href="#orderhistory"><i class="bx bx-receipt"></i> Order History</a>
        <a href="index.php"><i class="bx bx-home"></i> Home Page</a>
        <a href="logout.php" class="logout-link"><i class="bx bx-log-out"></i> Logout</a>
    </div>
    
    <div class="main">
        <h1>Welcome, Admin!</h1>
        
        <section id="add">
            <h2>Add Product</h2>
            <?php if($add_success_message) echo '<div class="alert-success">'.$add_success_message.'</div>'; ?>
            <form action="#add" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>">
                    <span class="error"><?php echo $name_err; ?></span>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description"><?php echo htmlspecialchars($description); ?></textarea>
                    <span class="error"><?php echo $description_err; ?></span>
                </div>
                <div class="form-group">
                    <label>Price (Rs.)</label>
                    <input type="text" name="price" value="<?php echo htmlspecialchars($price); ?>">
                    <span class="error"><?php echo $price_err; ?></span>
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="text" name="stock" value="<?php echo htmlspecialchars($stock); ?>">
                    <span class="error"><?php echo $stock_err; ?></span>
                </div>
                <div class="form-group">
                    <label>Product Image</label>
                    <input type="file" name="image">
                    <span class="error"><?php echo $image_err; ?></span>
                </div>
                <div class="form-group">
                    <label class="checkbox-container">
                        <input type="checkbox" name="is_popular" <?php if(isset($is_popular) && $is_popular) echo 'checked'; ?>>
                        Popular Product
                    </label>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_product">Add Product</button>
                </div>
            </form>
        </section>
        
        <section id="delete">
            <h2>Delete Product</h2>
            <?php if($delete_success_message) echo '<div class="alert-success">'.$delete_success_message.'</div>'; ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Image</th>
                        <th>Price (Rs.)</th>
                        <th>Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($products as $product): ?>
                    <tr>
                        <td><?php echo $product['id']; ?></td>
                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                        <td><?php if($product['image_url']) echo '<img src="'.$product['image_url'].'" class="product-img-thumb">'; ?></td>
                        <td><?php echo number_format($product['price'], 2); ?></td>
                        <td><?php echo $product['stock']; ?></td>
                        <td><a href="?action=delete&id=<?php echo $product['id']; ?>#delete" class="delete-link" onclick="return confirm('Are you sure you want to delete this product?');"><i class="bx bx-trash"></i> Delete</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        
        <section id="customers">
            <h2>View Customer Profiles</h2>
            <?php if($user_action_message) echo '<div class="alert-success">'.$user_action_message.'</div>'; ?>
            <table>
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($customer_profiles as $user): ?>
                    <tr>
                        <form method="post" action="#customers">
                            <td><?php echo $user['user_id']; ?><input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>"></td>
                            <td><input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required></td>
                            <td><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required></td>
                            <td style="text-transform: capitalize; font-weight: 600; color: <?php echo $user['status'] === 'active' ? '#2e7d32' : '#ff6b6b'; ?>;"><?php echo htmlspecialchars($user['status']); ?></td>
                            <td>
                                <button type="submit" name="user_action" value="edit" class="btn-action btn-edit"><i class="bx bx-edit"></i> Edit</button>
                                <button type="submit" name="user_action" value="toggle_status" class="btn-action btn-status"><i class="bx bx-refresh"></i> <?php echo $user['status'] === 'active' ? 'Deactivate' : 'Reactivate'; ?></button>
                                <button type="submit" name="user_action" value="delete" class="btn-action btn-delete" onclick="return confirm('Are you sure you want to delete this user?');"><i class="bx bx-trash"></i> Delete</button>
                                <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                            </td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        
        <section id="orderhistory">
            <h2>View Order History</h2>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer Email</th>
                        <th>Order Date</th>
                        <th>Status</th>
                        <th>Total Amount (Rs.)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($all_orders as $order): ?>
                    <tr>
                        <td><?php echo $order['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($order['email']); ?></td>
                        <td><?php echo $order['order_date']; ?></td>
                        <td style="text-transform: capitalize; font-weight: 600; color: <?php echo $order['status'] === 'completed' ? '#2e7d32' : ($order['status'] === 'pending' ? '#d4a35d' : '#ff6b6b'); ?>;"><?php echo htmlspecialchars($order['status']); ?></td>
                        <td><?php echo number_format($order['total_amount'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>
</body>
</html> 