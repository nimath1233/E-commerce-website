<?php
session_start();

// Optional: admin login check
// if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
//     die("Access denied.");
// }

$mysqli = new mysqli("localhost", "root", "", "chocodeluxe");
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];
        $mysqli->query("DELETE FROM cart_items WHERE id = $id");
    } elseif (isset($_POST['delete_all'])) {
        $mysqli->query("DELETE FROM cart_items WHERE product_id NOT IN (SELECT id FROM products)");
    }
}

// Find broken cart items
$result = $mysqli->query("SELECT ci.id, ci.user_id, ci.product_id, ci.created_at FROM cart_items ci LEFT JOIN products p ON ci.product_id = p.id WHERE p.id IS NULL");

?>
<!DOCTYPE html>
<html>
<head>
    <title>Invalid Cart Items Cleanup</title>
    <style>
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f4f4f4; }
    </style>
</head>
<body>
    <h2>Invalid Cart Items</h2>
    <form method="post">
        <button name="delete_all" onclick="return confirm('Are you sure you want to delete all invalid cart items?')">Delete All</button>
    </form>
    <table>
        <tr>
            <th>ID</th>
            <th>User ID</th>
            <th>Product ID</th>
            <th>Created At</th>
            <th>Action</th>
        </tr>
        <?php while($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $row['id'] ?></td>
            <td><?= $row['user_id'] ?></td>
            <td><?= $row['product_id'] ?></td>
            <td><?= $row['created_at'] ?></td>
            <td>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="delete_id" value="<?= $row['id'] ?>">
                    <button onclick="return confirm('Delete this cart item?')">Delete</button>
                </form>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>
