<?php
// Initialize the session
session_start();
 
// Check if the user is already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: index.php");
    exit;
}
 
// Include config file
require_once "config.php";
 
// Define variables and initialize with empty values
$email = $password = "";
$email_err = $password_err = $login_err = "";
 
// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
 
    // Check if email is empty
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter your email.";
    } else{
        $email = trim($_POST["email"]);
    }
    
    // Check if password is empty
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Validate credentials
    if(empty($email_err) && empty($password_err)){
        // Prepare a select statement
        $sql = "SELECT user_id, username, email, password FROM users WHERE email = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the statement as parameters
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            
            // Set parameters
            $param_email = $email;
            
            // Execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Store result
                mysqli_stmt_store_result($stmt);
                
                // Check if email exists, if yes then verify password
                if(mysqli_stmt_num_rows($stmt) == 1){                    
                    // Bind result variables
                    mysqli_stmt_bind_result($stmt, $id, $username, $email, $hashed_password);
                    if(mysqli_stmt_fetch($stmt)){
                        if(password_verify($password, $hashed_password)){
                            // Password is correct, start a new session
                            session_start();
                            
                            // Store data in session variables
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["username"] = $username;
                            $_SESSION["email"] = $email;
                            
                            // Check if user is admin
                            $admin_stmt = $conn->prepare('SELECT * FROM admin WHERE email = ?');
                            $admin_stmt->bind_param('s', $email);
                            $admin_stmt->execute();
                            $admin_result = $admin_stmt->get_result();
                            if ($admin_result->num_rows > 0) {
                                // User is admin, redirect to admin panel
                                header("location: admin_panel.php");
                                exit;
                            }
                            // Redirect user to welcome page
                            header("location: index.php");
                            exit;
                        } else{
                            // Password is not valid
                            $login_err = "Invalid email or password.";
                        }
                    }
                } else{
                    // Email doesn't exist
                    $login_err = "Invalid email or password.";
                }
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
    <title>Login - ChocoDeluxe</title>
    <link rel="stylesheet" href="loginstyle.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
</head>
<body>
    <dialog open>
        <div class="brand-header">
            <div class="brand-logo">
                <svg width="48" height="48" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M50 5C53 25 75 35 95 40C75 45 53 55 50 95C47 55 25 45 5 40C25 35 47 25 50 5Z" fill="url(#goldGradient)" />
                    <circle cx="50" cy="40" r="12" fill="#1c1613" />
                    <path d="M42 40H58" stroke="url(#goldGradient)" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M50 32V48" stroke="url(#goldGradient)" stroke-width="2.5" stroke-linecap="round"/>
                    <defs>
                        <linearGradient id="goldGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#ffe3b3" />
                            <stop offset="50%" stop-color="#d4a35d" />
                            <stop offset="100%" stop-color="#a37432" />
                        </linearGradient>
                    </defs>
                </svg>
            </div>
            <h1 class="brand-title">ChocoDeluxe</h1>
        </div>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <h2>Welcome Back</h2>
            <p class="subtitle">Please enter your credentials to access your account</p>
            
            <?php 
            if(!empty($login_err)){
                echo '<div class="alert-danger"><i class="bx bx-error-circle"></i> ' . $login_err . '</div>';
            }        
            ?>
            
            <div class="form-group">
                <label>Email Address</label>
                <div class="input-wrapper">
                    <i class='bx bx-envelope input-icon'></i>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required placeholder="name@example.com">
                </div>
                <?php if(!empty($email_err)): ?>
                    <span class="error"><i class="bx bx-info-circle"></i> <?php echo $email_err; ?></span>
                <?php endif; ?>
            </div>    
            
            <div class="form-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <i class='bx bx-lock-alt input-icon'></i>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>
                <?php if(!empty($password_err)): ?>
                    <span class="error"><i class="bx bx-info-circle"></i> <?php echo $password_err; ?></span>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn-submit">Login</button>
            
            <p class="footer-text">Don't have an account? <a href="signup.php">Sign up now</a></p>
            <a href="index.php" class="btn-secondary">Back to Home</a>
        </form>
    </dialog>
</body>
</html>