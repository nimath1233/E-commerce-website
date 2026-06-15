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
$username = $email = $password = $confirm_password = "";
$username_err = $email_err = $password_err = $confirm_password_err = "";

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
 
    // Validate username
    if(empty(trim($_POST["username"]))){
        $username_err = "Please enter a username.";
    } else{
        // Prepare a select statement
        $sql = "SELECT user_id FROM users WHERE username = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the statement as parameters
            mysqli_stmt_bind_param($stmt, "s", $param_username);
            
            // Set parameters
            $param_username = trim($_POST["username"]);
            
            // Execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Store result
                mysqli_stmt_store_result($stmt);
                
                if(mysqli_stmt_num_rows($stmt) == 1){
                    $username_err = "This username is already taken.";
                } else{
                    $username = trim($_POST["username"]);
                }
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }
    }
    
    // Validate email
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter an email.";
    } else{
        // Prepare a select statement
        $sql = "SELECT user_id FROM users WHERE email = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the statement as parameters
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            
            // Set parameters
            $param_email = trim($_POST["email"]);
            
            // Execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Store result
                mysqli_stmt_store_result($stmt);
                
                if(mysqli_stmt_num_rows($stmt) == 1){
                    $email_err = "This email is already registered.";
                } else{
                    $email = trim($_POST["email"]);
                }
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }
    }
    
    // Validate password
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter a password.";     
    } elseif(strlen(trim($_POST["password"])) < 6){
        $password_err = "Password must have at least 6 characters.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Validate confirm password
    if(empty(trim($_POST["confirm-password"]))){
        $confirm_password_err = "Please confirm password.";     
    } else{
        $confirm_password = trim($_POST["confirm-password"]);
        if(empty($password_err) && ($password != $confirm_password)){
            $confirm_password_err = "Password did not match.";
        }
    }
    
    // Check input errors before inserting into database
    if(empty($username_err) && empty($email_err) && empty($password_err) && empty($confirm_password_err)){
        
        // Prepare an insert statement
        $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the statement as parameters
            mysqli_stmt_bind_param($stmt, "sss", $param_username, $param_email, $param_password);
            
            // Set parameters
            $param_username = $username;
            $param_email = $email;
            $param_password = password_hash($password, PASSWORD_DEFAULT); // Creates a password hash
            
            // Execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Redirect to login page
                header("location: login.php");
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
    <title>Sign Up - ChocoDeluxe</title>
    <link rel="stylesheet" href="signstyle.css">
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
            <h2>Create Account</h2>
            <p class="subtitle">Join us and experience the finest chocolates</p>
            
            <div class="form-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <i class='bx bx-user input-icon'></i>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($username); ?>" required placeholder="chocolate_lover">
                </div>
                <?php if(!empty($username_err)): ?>
                    <span class="error"><i class="bx bx-info-circle"></i> <?php echo $username_err; ?></span>
                <?php endif; ?>
            </div>
            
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
                    <input type="password" name="password" required placeholder="At least 6 characters">
                </div>
                <?php if(!empty($password_err)): ?>
                    <span class="error"><i class="bx bx-info-circle"></i> <?php echo $password_err; ?></span>
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label>Confirm Password</label>
                <div class="input-wrapper">
                    <i class='bx bx-check-shield input-icon'></i>
                    <input type="password" name="confirm-password" required placeholder="Repeat your password">
                </div>
                <?php if(!empty($confirm_password_err)): ?>
                    <span class="error"><i class="bx bx-info-circle"></i> <?php echo $confirm_password_err; ?></span>
                <?php endif; ?>
            </div>
            
            <button type="submit" class="btn-submit">Sign Up</button>
            
            <p class="footer-text">Already have an account? <a href="login.php">Login here</a></p>
            <a href="index.php" class="btn-secondary">Back to Home</a>
        </form>
    </dialog>
</body>
</html>