<?php
$page_title = "Add Inventory Item";
require_once '../includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_name = $conn->real_escape_string($_POST['item_name']);
    $description = $conn->real_escape_string($_POST['description']);
    $quantity = (int)$_POST['quantity'];
    $unit_price = (float)$_POST['unit_price'];
    $batch_number = $conn->real_escape_string($_POST['batch_number']);
    $expiry_date = $conn->real_escape_string($_POST['expiry_date']);
    $barcode = $conn->real_escape_string($_POST['barcode']);
    
    $conn->query("
        INSERT INTO inventory (item_name, description, quantity, unit_price, batch_number, expiry_date, barcode)
        VALUES ('$item_name', '$description', $quantity, $unit_price, '$batch_number', '$expiry_date', '$barcode')
    ");
    
    // Record transaction
    $item_id = $conn->insert_id;
    $conn->query("
        INSERT INTO transactions (item_id, user_id, type, quantity, remarks)
        VALUES ($item_id, {$_SESSION['user_id']}, 'stock_in', $quantity, 'Initial stock entry')
    ");
    
    $_SESSION['message'] = "Item added successfully";
    header("Location: manage_inventory.php");
    exit;
}
?>

<div class="form-container">
    <h3>Add New Inventory Item</h3>
    
    <form method="post">
        <div class="form-group">
            <label>Item Name</label>
            <input type="text" name="item_name" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="3"></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Quantity</label>
                <input type="number" name="quantity" class="form-control" min="0" required>
            </div>
            
            <div class="form-group">
                <label>Unit Price</label>
                <input type="number" name="unit_price" class="form-control" min="0" step="0.01" required>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Batch Number</label>
                <input type="text" name="batch_number" class="form-control">
            </div>
            
            <div class="form-group">
                <label>Expiry Date</label>
                <input type="date" name="expiry_date" class="form-control">
            </div>
        </div>
        
        <div class="form-group">
            <label>Barcode</label>
            <input type="text" name="barcode" class="form-control">
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Add Item</button>
            <a href="manage_inventory.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>