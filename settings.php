<?php
session_start();
require_once "config.php";
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

$change_pass_msg = "";
$delete_account_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST["delete_account"])) {
        $user_id = $_SESSION["id"];
        // Delete user
        $sql = "DELETE FROM users WHERE user_id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION = array();
                session_destroy();
                header("location: signup.php");
                exit;
            } else {
                $delete_account_msg = "<span style='color:red;'>Error deleting account. Try again later.</span>";
            }
            mysqli_stmt_close($stmt);
        }
    } elseif (isset($_POST["current_password"], $_POST["new_password"], $_POST["confirm_password"])) {
    $user_id = $_SESSION["id"];
    $current_password = $_POST["current_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    // Fetch current hashed password from DB
    $sql = "SELECT password FROM users WHERE user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $hashed_password);
        if (mysqli_stmt_fetch($stmt)) {
            // Verify current password
            if (password_verify($current_password, $hashed_password)) {
                if ($new_password === $confirm_password) {
                    if (strlen($new_password) >= 6) {
                        // Hash new password and update
                        $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                        mysqli_stmt_close($stmt);
                        $stmt = null;
                        $update_sql = "UPDATE users SET password = ? WHERE user_id = ?";
                        if ($update_stmt = mysqli_prepare($conn, $update_sql)) {
                            mysqli_stmt_bind_param($update_stmt, "si", $new_hashed, $user_id);
                            if (mysqli_stmt_execute($update_stmt)) {
                                $change_pass_msg = "<span style='color:green;'>Password changed successfully!</span>";
                            } else {
                                $change_pass_msg = "<span style='color:red;'>Error updating password. Try again.</span>";
                            }
                            mysqli_stmt_close($update_stmt);
                        }
                    } else {
                        $change_pass_msg = "<span style='color:red;'>New password must be at least 6 characters.</span>";
                    }
                } else {
                    $change_pass_msg = "<span style='color:red;'>New passwords do not match.</span>";
                }
            } else {
                $change_pass_msg = "<span style='color:red;'>Current password is incorrect.</span>";
            }
        }
        if (isset($stmt) && $stmt) mysqli_stmt_close($stmt);
    }
}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5e6da;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .settings-container {
            max-width: 600px;
            margin: 80px auto 40px auto;
            padding: 0;
            background: transparent;
        }
        .settings-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #d9771a;
            font-size: 2rem;
            margin-bottom: 32px;
            padding-left: 18px;
        }
        .settings-section {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.07);
            margin-bottom: 28px;
            padding: 28px 24px 20px 24px;
            transition: box-shadow 0.2s;
        }
        .settings-section:hover {
            box-shadow: 0 4px 24px rgba(0,0,0,0.13);
        }
        .settings-section h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #8B4513;
            font-size: 1.2rem;
            margin-bottom: 18px;
        }
        .settings-section label {
            display: block;
            margin-bottom: 12px;
            font-size: 1rem;
            color: #333;
        }
        .settings-section input[type="text"],
        .settings-section input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
            margin-top: 4px;
            margin-bottom: 14px;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .settings-section input[type="text"]:focus,
        .settings-section input[type="password"]:focus {
            border-color: #d9771a;
            box-shadow: 0 0 0 2px #ffe5c2;
            outline: none;
        }
        .btn-submit {
            background-color: #8b4513;
            color: white;
            padding: 10px 28px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
            transition: background 0.2s, transform 0.15s;
            margin-top: 8px;
        }
        .btn-submit:hover {
            background: #d9771a;
            transform: translateY(-2px);
        }
        .btn-submit.delete {
            background: #d32f2f;
        }
        .btn-submit.delete:hover {
            background: #b71c1c;
        }
        .toggle-switch {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            margin-top: 8px;
        }
        .toggle-switch input[type="checkbox"] {
            width: 40px;
            height: 20px;
            appearance: none;
            background: #ccc;
            border-radius: 20px;
            position: relative;
            outline: none;
            transition: background 0.2s;
        }
        .toggle-switch input[type="checkbox"]:checked {
            background: #d9771a;
        }
        .toggle-switch input[type="checkbox"]::before {
            content: '';
            position: absolute;
            left: 3px;
            top: 3px;
            width: 14px;
            height: 14px;
            background: #fff;
            border-radius: 50%;
            transition: transform 0.2s;
        }
        .toggle-switch input[type="checkbox"]:checked::before {
            transform: translateX(20px);
        }
        @media (max-width: 700px) {
            .settings-container {
                max-width: 98vw;
                margin: 60px 2vw 20px 2vw;
            }
            .settings-section {
                padding: 18px 8vw 16px 8vw;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    <div class="settings-container">
        <div class="settings-title"><i class='bx bx-cog'></i> Settings</div>
        
        <!-- Change Password -->
        <section class="settings-section">
            <h3><i class='bx bx-lock'></i> Change Password</h3>
            <?php if (!empty($change_pass_msg)) echo '<div style="margin-bottom:10px;">'.$change_pass_msg.'</div>'; ?>
            <form method="post" action="#">
                <label>Current Password
                    <input type="password" name="current_password" required>
                </label>
                <label>New Password
                    <input type="password" name="new_password" required>
                </label>
                <label>Confirm New Password
                    <input type="password" name="confirm_password" required>
                </label>
                <button type="submit" class="btn-submit">Change Password</button>
            </form>
        </section>

        <!-- Notification Preferences -->
        <section class="settings-section">
            <h3><i class='bx bx-bell'></i> Notification Preferences</h3>
            <form method="post" action="#">
                <label class="toggle-switch"><input type="checkbox" name="email_notifications" checked> Email Notifications</label>
                <label class="toggle-switch"><input type="checkbox" name="sms_notifications"> SMS Notifications</label>
                <label class="toggle-switch"><input type="checkbox" name="promo_notifications"> Promotional Offers</label>
                <button type="submit" class="btn-submit">Save Preferences</button>
            </form>
        </section>

        <!-- Privacy Settings -->
        <section class="settings-section">
            <h3><i class='bx bx-shield'></i> Privacy Settings</h3>
            <form method="post" action="#">
                <label class="toggle-switch"><input type="checkbox" name="show_email"> Show my email to others</label>
                <label class="toggle-switch"><input type="checkbox" name="show_profile" checked> Make my profile public</label>
                <button type="submit" class="btn-submit">Save Privacy Settings</button>
            </form>
        </section>

        <!-- Delete Account -->
        <section class="settings-section">
            <h3><i class='bx bx-trash'></i> Delete Account</h3>
            <?php if (!empty($delete_account_msg)) echo '<div style="margin-bottom:10px;">'.$delete_account_msg.'</div>'; ?>
            <form method="post" action="#" onsubmit="return confirm('Are you sure you want to delete your account? This action cannot be undone.');">
                <button type="submit" name="delete_account" class="btn-submit delete">Delete My Account</button>
            </form>
        </section>

        <!-- Theme (Dark/Light Mode) -->
        <section class="settings-section">
            <h3><i class='bx bx-moon'></i> Theme</h3>
            <label class="toggle-switch">
                <input type="checkbox" id="theme-toggle"> Dark Mode
            </label>
        </section>
    </div>
    <script>
    // Persisted dark mode toggle via localStorage
    const themeToggle = document.getElementById('theme-toggle');
    
    // Check saved theme
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        themeToggle.checked = true;
        applyDarkTheme();
    } else {
        themeToggle.checked = false;
        applyLightTheme();
    }

    themeToggle.addEventListener('change', function() {
        if (this.checked) {
            applyDarkTheme();
            localStorage.setItem('theme', 'dark');
        } else {
            applyLightTheme();
            localStorage.setItem('theme', 'light');
        }
    });

    function applyDarkTheme() {
        document.body.classList.add('dark-theme');
        document.body.style.background = '#222';
        document.body.style.color = '#eee';
        const container = document.querySelector('.settings-container');
        if (container) container.style.background = '#333';
    }

    function applyLightTheme() {
        document.body.classList.remove('dark-theme');
        document.body.style.background = '#f5e6da';
        document.body.style.color = '#333';
        const container = document.querySelector('.settings-container');
        if (container) container.style.background = 'transparent';
    }
    </script>
    <?php include 'footer.php'; ?>
</body>
</html> 