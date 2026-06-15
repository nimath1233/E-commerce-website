<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config.php";

// Fetch user data
$user_id = $_SESSION["id"];
$sql = "SELECT username, email, created_at FROM users WHERE user_id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    if(mysqli_stmt_execute($stmt)){
        mysqli_stmt_bind_result($stmt, $username, $email, $created_at);
        mysqli_stmt_fetch($stmt);
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-color);
            margin: 0;
            padding: 0;
        }
        .profile-container {
            max-width: 500px;
            margin: 120px auto 40px auto;
            padding: 35px 25px;
            background: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 1px solid rgba(94, 67, 52, 0.05);
        }
        .profile-header {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
        }
        .profile-icon {
            width: 70px;
            height: 70px;
            background: var(--main-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 18px;
            color: #2b2421;
        }
        .profile-icon i {
            font-size: 36px;
        }
        .profile-info {
            flex-grow: 1;
            text-align: left;
        }
        .profile-info h1 {
            margin: 0;
            color: var(--accent-color);
            font-size: 2.1rem;
            font-family: 'Playfair Display', serif;
            font-weight: 700;
        }
        .profile-info p {
            margin: 0.3em 0 0 0;
            color: #666;
            font-size: 0.95rem;
        }
        .profile-details {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px dashed rgba(94, 67, 52, 0.1);
        }
        .profile-details p {
            margin: 12px 0;
            font-size: 16px;
            color: var(--text-color);
        }
        .profile-actions {
            margin-top: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .profile-actions a {
            padding: 10px 20px;
            background: var(--accent-color);
            color: #fff;
            text-decoration: none;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: 0 4px 10px rgba(94, 67, 52, 0.1);
        }
        .profile-actions a:hover {
            background: var(--main-color);
            color: #2b2421;
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(212, 163, 93, 0.2);
        }
        @media (max-width: 600px) {
            .profile-container {
                padding: 15px 5px;
                margin: 70px 5px 20px 5px;
            }
            .profile-header {
                flex-direction: column;
                align-items: center;
            }
            .profile-icon {
                margin-right: 0;
                margin-bottom: 10px;
            }
            .profile-info {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="profile-container">
        <div class="profile-header">
            <div class="profile-icon">
                <i class='bx bx-user'></i>
            </div>
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($username); ?></h1>
                <p>Member since: <?php echo date('F Y', strtotime($created_at)); ?></p>
            </div>
        </div>

        <div class="profile-details">
            <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
            <p><strong>Account ID:</strong> <?php echo $user_id; ?></p>
        </div>

        <div class="profile-actions">
            <a href="edit_profile.php"><i class='bx bx-edit'></i> Edit Profile</a>
            <a href="order_history.php"><i class='bx bx-history'></i> Order History</a>
            <a href="settings.php"><i class='bx bx-cog'></i> Settings</a>
            <a href="logout.php"><i class='bx bx-log-out'></i> Logout</a>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html> 