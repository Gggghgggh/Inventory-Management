<?php
$page_title = "Add Damage/Return Record";
require_once '../includes/header.php';

// Get inventory items for dropdown
$items = $conn->query("SELECT * FROM inventory ORDER BY item_name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_id = (int)$_POST['item_id'];
    $type = $conn->real_escape_string($_POST['type']);
    $quantity = (int)$_POST['quantity'];
    $reason = $conn->real_escape_string($_POST['reason']);
    
    // Insert into damages_returns table
    $conn->query("
        INSERT INTO damages_returns (item_id, user_id, type, quantity, reason)
        VALUES ($item_id, {$_SESSION['user_id']}, '$type', $quantity, '$reason')
    ");
    
    // Update inventory if damage
    if ($type == 'damage') {
        $conn->query("UPDATE inventory SET quantity = quantity - $quantity WHERE item_id = $item_id");
        
        // Record transaction
        $conn->query("
            INSERT INTO transactions (item_id, user_id, type, quantity, remarks)
            VALUES ($item_id, {$_SESSION['user_id']}, 'damage', $quantity, '$reason')
        ");
    } else {
        // For returns, we increase inventory
        $conn->query("UPDATE inventory SET quantity = quantity + $quantity WHERE item_id = $item_id");
        
        // Record transaction
        $conn->query("
            INSERT INTO transactions (item_id, user_id, type, quantity, remarks)
            VALUES ($item_id, {$_SESSION['user_id']}, 'return', $quantity, '$reason')
        ");
    }
    
    $_SESSION['message'] = "Record added successfully";
    header("Location: damages_returns.php");
    exit;
}
?>

<div class="form-container">
    <h3>Add Damage/Return Record</h3>
    
    <form method="post">
        <div class="form-row">
            <div class="form-group" style="flex: 2;">
                <label>Item</label>
                <select name="item_id" class="form-control" required>
                    <option value="">Select Item</option>
                    <?php while ($row = $items->fetch_assoc()): ?>
                    <option value="<?php echo $row['item_id']; ?>">
                        <?php echo htmlspecialchars($row['item_name']); ?> (Current Stock: <?php echo $row['quantity']; ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Type</label>
                <select name="type" class="form-control" required>
                    <option value="damage">Damage</option>
                    <option value="return">Return</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" min="1" required>
        </div>
        
        <div class="form-group">
            <label>Reason</label>
            <textarea name="reason" class="form-control" rows="3" required></textarea>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Add Record</button>
            <a href="damages_returns.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>