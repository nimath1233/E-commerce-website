<?php
session_start();

// Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

require_once "config.php";

// Fetch user's order history
$user_id = $_SESSION["id"];
$sql = "SELECT o.order_id, o.order_date, o.total_amount, o.status, o.payment_method, o.payment_status,
        GROUP_CONCAT(CONCAT(p.name, ' (', od.quantity, ')') SEPARATOR ', ') as items
        FROM orders o
        LEFT JOIN order_items od ON o.order_id = od.order_id
        LEFT JOIN products p ON od.product_id = p.id
        WHERE o.user_id = ?
        GROUP BY o.order_id
        ORDER BY o.order_date DESC";

$orders = [];
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($result)){
            $orders[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History - ChocoDeluxe</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/boxicons@latest/css/boxicons.min.css">
    <style>
        .order-history-container {
            max-width: 700px;
            margin: 70px auto 40px auto;
            padding: 0;
        }
        .order-history-title {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #d9771a;
            font-size: 2rem;
            margin-bottom: 32px;
            padding-left: 18px;
        }
        .order-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.07);
            margin-bottom: 28px;
            padding: 28px 24px 20px 24px;
            transition: box-shadow 0.2s;
        }
        .order-card:hover {
            box-shadow: 0 4px 24px rgba(0,0,0,0.13);
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .order-id {
            font-weight: bold;
            color: #8B4513;
            font-size: 1.1rem;
        }
        .order-date {
            color: #666;
            font-size: 0.98rem;
            margin-left: 10px;
        }
        .order-status {
            padding: 6px 16px;
            border-radius: 16px;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        .status-completed {
            background: #d4edda;
            color: #155724;
            border: 1px solid #b7e4c7;
        }
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .order-items {
            margin: 18px 0 10px 0;
            color: #444;
            font-size: 1.05rem;
        }
        .order-total {
            font-weight: bold;
            color: #d9771a;
            text-align: right;
            font-size: 1.13rem;
        }
        .no-orders {
            text-align: center;
            padding: 60px 10px;
            color: #888;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.07);
        }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 24px;
            color: #8B4513;
            text-decoration: none;
            font-size: 1.05rem;
            font-weight: 500;
            transition: color 0.2s;
        }
        .back-link:hover {
            color: #d9771a;
            text-decoration: underline;
        }
        @media (max-width: 800px) {
            .order-history-container {
                max-width: 98vw;
                margin: 50px 2vw 20px 2vw;
            }
            .order-card {
                padding: 18px 4vw 16px 4vw;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="order-history-container">
        <a href="profile.php" class="back-link"><i class='bx bx-arrow-back'></i> Back to Profile</a>
        <div class="order-history-title"><i class='bx bx-receipt'></i> Order History</div>
        
        <?php if(empty($orders)): ?>
            <div class="no-orders">
                <i class='bx bx-shopping-bag' style="font-size: 48px; color: #ddd;"></i>
                <p>You haven't placed any orders yet.</p>
                <a href="index.php" class="btn">Start Shopping</a>
            </div>
        <?php else: ?>
            <?php foreach($orders as $order): ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <span class="order-id">Order #<?php echo $order['order_id']; ?></span>
                            <span class="order-date"><?php echo date('F j, Y', strtotime($order['order_date'])); ?></span>
                        </div>
                        <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                            <?php
                                $status = strtolower($order['status']);
                                if ($status === 'completed') {
                                    echo "<i class='bx bx-check-circle'></i> ";
                                } elseif ($status === 'pending') {
                                    echo "<i class='bx bx-time'></i> ";
                                } elseif ($status === 'cancelled') {
                                    echo "<i class='bx bx-x-circle'></i> ";
                                }
                                echo ucfirst($order['status']);
                            ?>
                        </span>
                    </div>
                    <div class="order-items">
                        <?php echo $order['items']; ?>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px; border-top: 1px dashed #eee; padding-top: 10px;">
                        <span style="font-size: 0.9rem; color: #777;">
                            <strong>Payment:</strong> <?php echo htmlspecialchars($order['payment_method']); ?> 
                            (<span style="color: <?php echo $order['payment_status'] === 'Paid' ? '#2ecc71' : '#e74c3c'; ?>; font-weight: 600;"><?php echo htmlspecialchars($order['payment_status']); ?></span>)
                        </span>
                        <div class="order-total">
                            Total: Rs. <?php echo number_format($order['total_amount'], 2); ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html> 