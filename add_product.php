<?php
// Initialize the session
session_start();
 
// Check if the user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Include config file
require_once "config.php";

// Define variables and initialize with empty values
$name = $description = $price = $image_url = $stock = $is_popular = "";
$name_err = $description_err = $price_err = $image_err = $stock_err = "";
$success_message = "";

// Check if the user's email exists in the admin table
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

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
    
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
    
        // Verify file extension
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) {
            $image_err = "Please select a valid file format (JPG, JPEG, PNG, GIF).";
        }
        
        // Verify file size - 5MB maximum
        $maxsize = 5 * 1024 * 1024;
        if($filesize > $maxsize) {
            $image_err = "File size is larger than the allowed limit (5MB).";
        }
        
        // Verify MIME type of the file
        if(in_array($filetype, $allowed)){
            // Check if file exists before uploading
            $target_dir = "img/products/";
            
            // Make sure the directory exists
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . basename($filename);
            
            // Move the uploaded file to target directory
            if(move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)){
                $image_url = $target_file;
            } else{
                $image_err = "There was an error uploading your file.";
            }
        } else{
            $image_err = "There was a problem with the uploaded file.";
        }
    } elseif($_FILES["image"]["error"] == 4) { // No file was uploaded
        $image_err = "Please select an image for the product.";
    } else {
        $image_err = "There was an error with the upload: " . $_FILES["image"]["error"];
    }
    
    // Add this variable initialization at the top with others
    $is_popular = 0;
    
    // In the POST handler, after other fields
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    
    // Check input errors before inserting in database
    if(empty($name_err) && empty($description_err) && empty($price_err) && empty($stock_err) && empty($image_err)){
        
        // Prepare an insert statement
        $sql = "INSERT INTO products (name, description, price, image_url, stock, is_popular) VALUES (?, ?, ?, ?, ?, ?)";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "ssdsii", $param_name, $param_description, $param_price, $param_image, $param_stock, $param_is_popular);
            
            // Set parameters
            $param_name = $name;
            $param_description = $description;
            $param_price = $price;
            $param_image = $image_url;
            $param_stock = $stock;
            $param_is_popular = $is_popular;
            
            // Attempt to execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Product added successfully
                $success_message = "Product added successfully!";
                // Clear form fields after successful submission
                $name = $description = $price = $image_url = $stock = "";
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }
    }
    
    // Close connection
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Product - ChocoDeluxe</title>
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
        max-width: 600px;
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
        font-size: 26px;
        color: var(--accent-color);
        font-weight: 700;
    }
    p {
        margin-bottom: 25px;
        color: #666;
        font-size: 0.95rem;
    }
    .form-group {
        margin-bottom: 20px;
        text-align: left;
    }
    label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--accent-color);
        font-size: 0.9rem;
    }
    input[type="text"],
    input[type="number"],
    textarea,
    input[type="file"] {
        width: 100%;
        padding: 12px 14px;
        border: 1px solid rgba(94, 67, 52, 0.15);
        border-radius: 8px;
        box-sizing: border-box;
        font-size: 0.95rem;
        background-color: var(--bg-color);
        color: var(--text-color);
        transition: var(--transition);
        outline: none;
    }
    input[type="text"]:focus,
    input[type="number"]:focus,
    textarea:focus {
        border-color: var(--main-color);
        box-shadow: 0 0 0 3px rgba(212, 163, 93, 0.2);
    }
    textarea {
        height: 120px;
        resize: vertical;
    }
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
        box-shadow: 0 4px 10px rgba(94, 67, 52, 0.1);
    }
    .btn-submit:hover {
        background-color: var(--main-color);
        color: #2b2421;
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(212, 163, 93, 0.2);
    }
    .error {
        color: #ff6b6b;
        font-size: 0.85rem;
        margin-top: 5px;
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
    .back-link {
        display: inline-block;
        margin-top: 20px;
        margin-right: 15px;
        color: var(--accent-color);
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s;
    }
    .back-link:hover {
        color: var(--main-color);
        text-decoration: underline;
    }
    </style>
</head>
<body>
<?php include 'header.php'; ?>
<div class="wrapper">
    <h2>Add New Product</h2>
    <p>Fill in the details to add a new chocolate product to the store.</p>
    <?php 
    if(!empty($success_message)){
        echo '<div class="success-message">' . $success_message . '</div>';
    }        
    ?>
    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="name" value="<?php echo $name; ?>">
            <span class="error"><?php echo $name_err; ?></span>
        </div>    
        <div class="form-group">
            <label>Description</label>
            <textarea name="description"><?php echo $description; ?></textarea>
            <span class="error"><?php echo $description_err; ?></span>
        </div>
        <div class="form-group">
            <label>Price (Rs.)</label>
            <input type="number" step="0.01" min="0" name="price" value="<?php echo $price; ?>">
            <span class="error"><?php echo $price_err; ?></span>
        </div>
        <div class="form-group">
            <label>Stock Quantity</label>
            <input type="number" min="0" name="stock" value="<?php echo $stock; ?>">
            <span class="error"><?php echo $stock_err; ?></span>
        </div>
        <div class="form-group">
            <label>Product Image</label>
            <input type="file" name="image">
            <span class="error"><?php echo $image_err; ?></span>
        </div>
        <div class="form-group">
            <label><input type="checkbox" name="is_popular" value="1" <?php if(isset($_POST['is_popular'])) echo 'checked'; ?>> Mark as Popular Product</label>
        </div>
        <div class="form-group">
            <input type="submit" class="btn-submit" value="Add Product">
        </div>
        <a href="index.php" class="back-link">← Back to Home</a>
    </form>
</div>
<?php include 'footer.php'; ?>
<script src="script.js"></script>
</body>
</html>