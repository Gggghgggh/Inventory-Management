<?php
$page_title = "Stock Movement";
require_once '../includes/header.php';

if (!isset($_GET['id'])) {
    header("Location: manage_inventory.php");
    exit;
}

$id = (int)$_GET['id'];
$item = $conn->query("SELECT * FROM inventory WHERE item_id = $id")->fetch_assoc();

if (!$item) {
    header("Location: manage_inventory.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $conn->real_escape_string($_POST['type']);
    $quantity = (int)$_POST['quantity'];
    $remarks = $conn->real_escape_string($_POST['remarks']);
    
    // Update inventory based on movement type
    if ($type == 'stock_in') {
        $conn->query("UPDATE inventory SET quantity = quantity + $quantity WHERE item_id = $id");
    } else {
        // Check if enough stock exists
        $current_stock = $conn->query("SELECT quantity FROM inventory WHERE item_id = $id")->fetch_assoc()['quantity'];
        if ($current_stock < $quantity) {
            $_SESSION['error'] = "Not enough stock available";
            header("Location: stock_movement.php?id=$id");
            exit;
        }
        $conn->query("UPDATE inventory SET quantity = quantity - $quantity WHERE item_id = $id");
    }
    
    // Record transaction
    $conn->query("
        INSERT INTO transactions (item_id, user_id, type, quantity, remarks)
        VALUES ($id, {$_SESSION['user_id']}, '$type', $quantity, '$remarks')
    ");
    
    $_SESSION['message'] = "Stock movement recorded successfully";
    header("Location: manage_inventory.php");
    exit;
}
?>

<div class="form-container">
    <h3>Stock Movement - <?php echo htmlspecialchars($item['item_name']); ?></h3>
    <p>Current Stock: <?php echo $item['quantity']; ?></p>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <form method="post">
        <div class="form-row">
            <div class="form-group">
                <label>Movement Type</label>
                <select name="type" class="form-control" required>
                    <option value="stock_in">Stock In</option>
                    <option value="stock_out">Stock Out</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" name="quantity" class="form-control" min="1" required>
            </div>
        </div>
        
        <div class="form-group">
            <label>Remarks</label>
            <textarea name="remarks" class="form-control" rows="3" required></textarea>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Record Movement</button>
            <a href="manage_inventory.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>