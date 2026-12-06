<?php
session_start();
require 'db.php';

// Kick out if not logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

$message = "";

// Handle adding a new item (Uses Stored Procedure sp_add_new_item)
if (isset($_POST['add_item'])) {
    $desc = $_POST['desc'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];

    $stmt = $conn->prepare("CALL sp_add_new_item(?, ?, ?)");
    $stmt->bind_param("ssi", $desc, $price, $stock);
    
    if ($stmt->execute()) {
        $message = "<div class='success'>Item added successfully!</div>";
    } else {
        $message = "<div class='error'>Error adding item.</div>";
    }
    
    // Clear the out of sync issue for the next query
    $conn->next_result();
}

// Handle updating stock (Uses Trigger trg_log_stock_change)
if (isset($_POST['update_stock'])) {
    $itemNO = $_POST['itemNO'];
    $new_stock = $_POST['new_stock'];
    
    $stmt = $conn->prepare("UPDATE item SET stock_quantity = ? WHERE itemNO = ?");
    $stmt->bind_param("ii", $new_stock, $itemNO);
    
    if ($stmt->execute()) {
        $message = "<div class='success'>Stock updated! (Check Database for Trigger Log)</div>";
    } else {
        $message = "<div class='error'>Error updating stock.</div>";
    }
}

// Fetch Total Revenue using the Function we created
$revenue_query = $conn->query("SELECT fn_calculate_total_revenue() as total");
$revenue = $revenue_query->fetch_assoc()['total'];

// Fetch all items
$items = $conn->query("SELECT * FROM item");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Jana's Boutique</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; background: #333; color: white; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .logout { background: #d9534f; color: white; padding: 8px 15px; text-decoration: none; border-radius: 5px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #4a6b7c; color: white; }
        input[type="text"], input[type="number"] { padding: 8px; margin-right: 10px; border: 1px solid #ccc; border-radius: 4px; }
        button { padding: 8px 15px; background: #4a6b7c; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #36515e; }
        .success { background: #dff0d8; color: #3c763d; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .error { background: #f2dede; color: #a94442; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .revenue-box { font-size: 24px; font-weight: bold; color: #28a745; }
    </style>
</head>
<body>

    <div class="header">
        <h1>Admin Dashboard</h1>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <?= $message ?>

    <!-- Report Section using Function -->
    <div class="card">
        <h2>Sales Report (Using Function)</h2>
        <p>Total Revenue: <span class="revenue-box">₱<?= number_format($revenue, 2) ?></span></p>
    </div>

    <!-- Add Item Form using Procedure -->
    <div class="card">
        <h2>Add New Item (Using Procedure)</h2>
        <form method="POST">
            <input type="text" name="desc" placeholder="Item Name" required>
            <input type="text" name="price" placeholder="Price (e.g. 1999)" required>
            <input type="number" name="stock" placeholder="Initial Stock" required>
            <button type="submit" name="add_item">Add Item</button>
        </form>
    </div>

    <!-- Inventory Table (With Trigger Demo) -->
    <div class="card">
        <h2>Inventory Management (Trigger Demo)</h2>
        <table>
            <tr>
                <th>Item No</th>
                <th>Description</th>
                <th>Price</th>
                <th>Current Stock</th>
                <th>Update Stock</th>
            </tr>
            <?php while($row = $items->fetch_assoc()): ?>
            <tr>
                <td><?= $row['itemNO'] ?></td>
                <td><?= htmlspecialchars($row['description']) ?></td>
                <td>₱<?= htmlspecialchars($row['price']) ?></td>
                <td><strong><?= $row['stock_quantity'] ?></strong></td>
                <td>
                    <!-- Quick form to trigger the stock update trigger -->
                    <form method="POST" style="display:flex;">
                        <input type="hidden" name="itemNO" value="<?= $row['itemNO'] ?>">
                        <input type="number" name="new_stock" placeholder="New Qty" required style="width: 80px;">
                        <button type="submit" name="update_stock">Update</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

</body>
</html>