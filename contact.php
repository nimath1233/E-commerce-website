<?php
// Initialize the session
session_start();

// Include config file to connect to database
require_once "config.php";

// Define variables and initialize with empty values
$name = $email = $subject = $message = "";
$name_err = $email_err = $subject_err = $message_err = $success_msg = "";

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
    
    // Validate name
    if(empty(trim($_POST["name"]))){
        $name_err = "Please enter your name.";
    } else{
        $name = trim($_POST["name"]);
    }
    
    // Validate email
    if(empty(trim($_POST["email"]))){
        $email_err = "Please enter your email.";
    } else{
        $email = trim($_POST["email"]);
        // Check if email format is valid
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
            $email_err = "Please enter a valid email address.";
        }
    }
    
    // Validate subject
    if(empty(trim($_POST["subject"]))){
        $subject_err = "Please enter a subject.";
    } else{
        $subject = trim($_POST["subject"]);
    }
    
    // Validate message
    if(empty(trim($_POST["message"]))){
        $message_err = "Please enter your message.";
    } else{
        $message = trim($_POST["message"]);
    }
    
    // Check input errors before inserting in database
    if(empty($name_err) && empty($email_err) && empty($subject_err) && empty($message_err)){
        
        // Prepare an insert statement
        $sql = "INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)";
         
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "ssss", $param_name, $param_email, $param_subject, $param_message);
            
            // Set parameters
            $param_name = $name;
            $param_email = $email;
            $param_subject = $subject;
            $param_message = $message;
            
            // Attempt to execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Message saved successfully. Show success message.
                $success_msg = "Thank you for contacting us. We will get back to you soon!";
                
                // Clear form fields
                $name = $email = $subject = $message = "";
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }
    }
    
    // Close connection (if not needed for rest of page)
    // mysqli_close($conn);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="contact-style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
</head>
<body>

<?php include 'header.php'; ?>

    <!--contact section-->
    <section class="contact-section">
        <div class="container">
            <div class="heading">
                <h2>Contact Us</h2>
                <p>Have questions about our products or services? We'd love to hear from you!</p>
            </div>

            <div class="contact-container">
                <div class="contact-info">
                    <div class="info-item">
                        <i class='bx bxs-map'></i>
                        <div>
                            <h3>Our Location</h3>
                            <p>516, Wijaya Road, Piliyandala</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class='bx bxs-phone-call'></i>
                        <div>
                            <h3>Phone Number</h3>
                            <p>0720675162</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class='bx bxs-envelope'></i>
                        <div>
                            <h3>Email Address</h3>
                            <p>tharujayawardane9@gmail.com</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class='bx bxs-time'></i>
                        <div>
                            <h3>Working Hours</h3>
                            <p>Monday - Saturday: 9:00 AM - 7:00 PM</p>
                            <p>Sunday: 10:00 AM - 6:00 PM</p>
                        </div>
                    </div>
                </div>

                <div class="contact-form">
                    <?php 
                    if(!empty($success_msg)){
                        echo '<div class="success-message">' . $success_msg . '</div>';
                    }        
                    ?>

                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                        <div class="form-group">
                            <label for="name">Your Name</label>
                            <input type="text" id="name" name="name" value="<?php echo $name; ?>" required>
                            <span class="error"><?php echo $name_err; ?></span>
                        </div>
                        <div class="form-group">
                            <label for="email">Your Email</label>
                            <input type="email" id="email" name="email" value="<?php echo $email; ?>" required>
                            <span class="error"><?php echo $email_err; ?></span>
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" value="<?php echo $subject; ?>" required>
                            <span class="error"><?php echo $subject_err; ?></span>
                        </div>
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" rows="6" required><?php echo $message; ?></textarea>
                            <span class="error"><?php echo $message_err; ?></span>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn">Send Message</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="map-container">
                <h3>Find Us On The Map</h3>
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.9821868989654!2d79.9240683!3d6.7901204!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ae25a268e8b2c05%3A0x8b3e531c7c3d1e1a!2sWijaya%20Rd%2C%20Piliyandala!5e0!3m2!1sen!2slk!4v1713958387231!5m2!1sen!2slk" 
                width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
            </div>
        </div>
    </section>

<?php include 'footer.php'; ?>
<script src="script.js"></script>
</body>
</html>