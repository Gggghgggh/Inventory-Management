<?php


// Check if item ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid item ID!";
    header("Location: manage_inventory.php");
    exit();
}

$item_id = intval($_GET['id']);

// Get current item data
$item_query = $conn->query("SELECT * FROM inventory WHERE item_id = $item_id");
if ($item_query->num_rows == 0) {
    $_SESSION['error'] = "Item not found!";
    header("Location: manage_inventory.php");
    exit();
}

$item = $item_query->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_item'])) {
    $item_name = $conn->real_escape_string(trim($_POST['item_name']));
    $description = $conn->real_escape_string(trim($_POST['description']));
    $unit_price = floatval($_POST['unit_price']);
    $batch_number = $conn->real_escape_string(trim($_POST['batch_number']));
    $expiry_date = $conn->real_escape_string($_POST['expiry_date']);
    $barcode = $conn->real_escape_string(trim($_POST['barcode']));
    
    // Validate inputs
    $errors = [];
    
    if (empty($item_name)) {
        $errors[] = "Item name is required!";
    }
    
    if (empty($unit_price) || $unit_price <= 0) {
        $errors[] = "Unit price must be greater than 0!";
    }
    
    // Check for duplicate barcode
    if (!empty($barcode)) {
        $barcode_check = $conn->query("SELECT item_id FROM inventory WHERE barcode = '$barcode' AND item_id != $item_id");
        if ($barcode_check->num_rows > 0) {
            $errors[] = "Barcode already exists for another item!";
        }
    }
    
    if (empty($errors)) {
        // Update the item
        $sql = "UPDATE inventory SET 
                item_name = '$item_name',
                description = '$description',
                unit_price = $unit_price,
                batch_number = " . (empty($batch_number) ? "NULL" : "'$batch_number'") . ",
                expiry_date = " . (empty($expiry_date) ? "NULL" : "'$expiry_date'") . ",
                barcode = " . (empty($barcode) ? "NULL" : "'$barcode'") . "
                WHERE item_id = $item_id";
        
        if ($conn->query($sql)) {
            // Log the action
            $user_id = $_SESSION['user_id'];
            $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ($user_id, 'Updated item: $item_name (ID: $item_id)')");
            
            $_SESSION['message'] = "Item updated successfully!";
            header("Location: manage_inventory.php");
            exit();
        } else {
            $error = "Error updating item: " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<div class="container">
    <div class="page-header">
        <h1>
            <a href="manage_inventory.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
            </a>
            Edit Item
        </h1>
    </div>

    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <div class="form-container">
        <form method="POST" id="editItemForm">
            <div class="form-group">
                <label for="item_name">Item Name *</label>
                <input type="text" class="form-control" id="item_name" name="item_name" 
                       value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($item['description']); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="unit_price">Unit Price ($) *</label>
                    <input type="number" class="form-control" id="unit_price" name="unit_price" 
                           value="<?php echo number_format($item['unit_price'], 2); ?>" step="0.01" min="0.01" required>
                </div>

                <div class="form-group">
                    <label for="quantity">Current Quantity</label>
                    <input type="text" class="form-control" id="quantity" value="<?php echo $item['quantity']; ?>" readonly style="background-color: #f8f9fa;">
                    <small class="text-muted">Quantity can only be changed through stock transactions</small>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="batch_number">Batch Number</label>
                    <input type="text" class="form-control" id="batch_number" name="batch_number" 
                           value="<?php echo htmlspecialchars($item['batch_number'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label for="expiry_date">Expiry Date</label>
                    <input type="date" class="form-control" id="expiry_date" name="expiry_date" 
                           value="<?php echo $item['expiry_date'] ? htmlspecialchars($item['expiry_date']) : ''; ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="barcode">Barcode</label>
                <input type="text" class="form-control" id="barcode" name="barcode" 
                       value="<?php echo htmlspecialchars($item['barcode'] ?? ''); ?>">
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='manage_inventory.php'">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" name="update_item" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Item
                </button>
            </div>
        </form>
    </div>

    <!-- Item Information Card -->
    <div class="card">
        <div class="card-header">
            <h3>Item Information</h3>
        </div>
        <div class="card-body">
            <div class="info-grid">
                <div class="info-item">
                    <label>Item ID:</label>
                    <span>#<?php echo $item['item_id']; ?></span>
                </div>
                <div class="info-item">
                    <label>Created Date:</label>
                    <span><?php echo date('M d, Y h:i A', strtotime($item['created_at'])); ?></span>
                </div>
                <div class="info-item">
                    <label>Stock Status:</label>
                    <span class="badge <?php 
                        echo $item['quantity'] > 20 ? 'badge-success' : 
                             ($item['quantity'] > 10 ? 'badge-warning' : 'badge-danger'); 
                    ?>">
                        <?php echo $item['quantity'] > 20 ? 'In Stock' : 
                              ($item['quantity'] > 10 ? 'Low Stock' : 'Critical'); ?>
                        (<?php echo $item['quantity']; ?> units)
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
document.getElementById('editItemForm').addEventListener('submit', function(e) {
    const itemName = document.getElementById('item_name').value.trim();
    const unitPrice = document.getElementById('unit_price').value;
    
    if (!itemName) {
        e.preventDefault();
        alert('Please enter an item name!');
        document.getElementById('item_name').focus();
        return false;
    }
    
    if (!unitPrice || unitPrice <= 0) {
        e.preventDefault();
        alert('Please enter a valid unit price greater than 0!');
        document.getElementById('unit_price').focus();
        return false;
    }
});

// Auto-format price on blur
document.getElementById('unit_price').addEventListener('blur', function() {
    if (this.value) {
        this.value = parseFloat(this.value).toFixed(2);
    }
});

// Generate barcode if empty on focus
document.getElementById('barcode').addEventListener('focus', function() {
    if (!this.value.trim()) {
        const randomBarcode = 'BC' + Date.now().toString().slice(-8) + Math.random().toString(36).substr(2, 4).toUpperCase();
        this.value = randomBarcode;
    }
});
</script>

<style>
.container {
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
}

.page-header {
    margin-bottom: 30px;
    display: flex;
    align-items: center;
}

.back-btn {
    color: #4361ee;
    text-decoration: none;
    font-size: 1.2rem;
    margin-right: 15px;
    padding: 5px 10px;
    border-radius: 5px;
    transition: all 0.3s ease;
}

.back-btn:hover {
    background-color: #f8f9fa;
    color: #3a56d4;
}

.page-header h1 {
    margin: 0;
    color: #333;
    font-size: 1.8rem;
}

.form-container {
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}

.form-control {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-control:focus {
    border-color: #4361ee;
    outline: none;
    box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.2);
}

.form-control[readonly] {
    background-color: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
}

.form-row {
    display: flex;
    gap: 20px;
}

.form-row .form-group {
    flex: 1;
}

.form-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.btn {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: #4361ee;
    color: white;
}

.btn-primary:hover {
    background: #3a56d4;
    transform: translateY(-1px);
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
}

.card {
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.card-header {
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.card-header h3 {
    margin: 0;
    color: #333;
    font-size: 1.2rem;
}

.card-body {
    padding: 20px;
}

.info-grid {
    display: grid;
    gap: 15px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #f8f9fa;
}

.info-item:last-child {
    border-bottom: none;
}

.info-item label {
    font-weight: 600;
    color: #333;
    margin: 0;
}

.info-item span {
    color: #6c757d;
}

.text-muted {
    color: #6c757d !important;
    font-size: 12px;
}

.badge {
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
}

.badge-success {
    background: #d4edda;
    color: #155724;
}

.badge-warning {
    background: #fff3cd;
    color: #856404;
}

.badge-danger {
    background: #f8d7da;
    color: #721c24;
}

.alert {
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border-left: 4px solid #dc3545;
}

@media (max-width: 768px) {
    .container {
        padding: 15px;
    }
    
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .info-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .back-btn {
        align-self: flex-start;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>