<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config.php";

$username = $email = "";
$username_err = $email_err = "";
$success_msg = "";

// Fetch current user data
$user_id = $_SESSION["id"];
$sql = "SELECT username, email FROM users WHERE user_id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    if(mysqli_stmt_execute($stmt)){
        mysqli_stmt_bind_result($stmt, $username, $email);
        mysqli_stmt_fetch($stmt);
    }
    mysqli_stmt_close($stmt);
}

// Process form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
    // Validate username
    if(empty(trim($_POST["username"]))){
        $username_err = "Please enter a username.";
    } else{
        $username = trim($_POST["username"]);
    }
    
    // Validate email
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter an email.";
    } else{
        $email = trim($_POST["email"]);
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $email_err = "Please enter a valid email address.";
        }
    }
    
    // Check input errors before updating the database
    if(empty($username_err) && empty($email_err)){
        $sql = "UPDATE users SET username = ?, email = ? WHERE user_id = ?";
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "ssi", $username, $email, $user_id);
            if(mysqli_stmt_execute($stmt)){
                $success_msg = "Profile updated successfully!";
                $_SESSION["username"] = $username;
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-color);
        }
        .edit-profile-container {
            max-width: 500px;
            margin: 120px auto 40px auto;
            padding: 35px 25px;
            background: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid rgba(94, 67, 52, 0.05);
        }
        .edit-profile-container h2 {
            font-family: 'Playfair Display', serif;
            color: var(--accent-color);
            margin-bottom: 25px;
            font-size: 2rem;
            font-weight: 700;
        }
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--accent-color);
            font-size: 0.9rem;
        }
        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid rgba(94, 67, 52, 0.15);
            border-radius: 8px;
            background-color: var(--bg-color);
            color: var(--text-color);
            font-size: 0.95rem;
            outline: none;
            transition: var(--transition);
            box-sizing: border-box;
        }
        .form-group input:focus {
            border-color: var(--main-color);
            box-shadow: 0 0 0 3px rgba(212, 163, 93, 0.2);
        }
        .error {
            color: #ff6b6b;
            font-size: 0.85rem;
            margin-top: 5px;
        }
        .success {
            color: #2e7d32;
            font-size: 0.85rem;
            margin-top: 5px;
            padding: 10px;
            background-color: #e6f4ea;
            border-left: 4px solid #4CAF50;
            border-radius: 4px;
        }
        .btn {
            padding: 12px 24px;
            background: var(--accent-color);
            color: #fff;
            border: none;
            border-radius: 30px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(94, 67, 52, 0.1);
        }
        .btn:hover {
            background: var(--main-color);
            color: #2b2421;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 163, 93, 0.2);
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: var(--accent-color);
            text-decoration: none;
            font-size: 0.95rem;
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

    <div class="edit-profile-container">
        <h2>Edit Profile</h2>
        
        <?php if(!empty($success_msg)): ?>
            <div class="success"><?php echo $success_msg; ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>">
                <span class="error"><?php echo $username_err; ?></span>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>">
                <span class="error"><?php echo $email_err; ?></span>
            </div>

            <div class="form-group">
                <button type="submit" class="btn">Update Profile</button>
            </div>
        </form>

        <a href="profile.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Profile</a>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html> 