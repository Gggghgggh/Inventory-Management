<?php
$page_title = "Edit Inventory Item";
require_once '../includes/header.php';
require_once '../db_config.php';

// Check if user has permission to edit inventory
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin', 'inventory_manager'];
if (!in_array($user_role, $allowed_roles)) {
    $_SESSION['error'] = "You don't have permission to edit inventory items.";
    header('Location: ../index.php');
    exit();
}

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "No item specified.";
    header("Location: manage_inventory.php");
    exit;
}

$id = (int)$_GET['id'];

// Use prepared statement to prevent SQL injection
$stmt = $conn->prepare("SELECT * FROM inventory WHERE item_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$item = $result->fetch_assoc();
$stmt->close();

if (!$item) {
    $_SESSION['error'] = "Item not found.";
    header("Location: manage_inventory.php");
    exit;
}

// Store original data for audit logging
$original_data = [
    'item_name' => $item['item_name'],
    'description' => $item['description'],
    'quantity' => $item['quantity'],
    'unit_price' => $item['unit_price'],
    'batch_number' => $item['batch_number'],
    'expiry_date' => $item['expiry_date'],
    'barcode' => $item['barcode']
];

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate and sanitize inputs
    $item_name = trim($_POST['item_name']);
    $description = trim($_POST['description']);
    $quantity = (int)$_POST['quantity'];
    $unit_price = (float)$_POST['unit_price'];
    $batch_number = trim($_POST['batch_number']);
    $expiry_date = $_POST['expiry_date'] ?: null;
    $barcode = trim($_POST['barcode']);
    
    // Input validation
    $validation_errors = [];
    
    if (empty($item_name)) {
        $validation_errors[] = "Item name is required.";
    } elseif (strlen($item_name) > 100) {
        $validation_errors[] = "Item name must be less than 100 characters.";
    }
    
    if ($quantity < 0) {
        $validation_errors[] = "Quantity cannot be negative.";
    }
    
    if ($unit_price < 0) {
        $validation_errors[] = "Unit price cannot be negative.";
    }
    
    if (!empty($barcode) && strlen($barcode) > 100) {
        $validation_errors[] = "Barcode must be less than 100 characters.";
    }
    
    // Check for duplicate barcode (excluding current item)
    if (!empty($barcode)) {
        $check_stmt = $conn->prepare("SELECT item_id FROM inventory WHERE barcode = ? AND item_id != ?");
        $check_stmt->bind_param("si", $barcode, $id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            $validation_errors[] = "Barcode already exists for another item.";
        }
        $check_stmt->close();
    }
    
    if (empty($validation_errors)) {
        // Track changes for audit log
        $changes = [];
        if ($item_name !== $original_data['item_name']) {
            $changes[] = "Item Name: {$original_data['item_name']} → {$item_name}";
        }
        if ($description !== $original_data['description']) {
            $changes[] = "Description updated";
        }
        if ($quantity != $original_data['quantity']) {
            $changes[] = "Quantity: {$original_data['quantity']} → {$quantity}";
        }
        if ($unit_price != $original_data['unit_price']) {
            $changes[] = "Unit Price: {$original_data['unit_price']} → {$unit_price}";
        }
        if ($batch_number !== $original_data['batch_number']) {
            $changes[] = "Batch Number: {$original_data['batch_number']} → {$batch_number}";
        }
        if ($expiry_date !== $original_data['expiry_date']) {
            $changes[] = "Expiry Date: {$original_data['expiry_date']} → {$expiry_date}";
        }
        if ($barcode !== $original_data['barcode']) {
            $changes[] = "Barcode: {$original_data['barcode']} → {$barcode}";
        }
        
        // Update item using prepared statement
        $update_stmt = $conn->prepare("
            UPDATE inventory 
            SET item_name = ?, 
                description = ?, 
                quantity = ?, 
                unit_price = ?, 
                batch_number = ?, 
                expiry_date = ?, 
                barcode = ?
            WHERE item_id = ?
        ");
        
        $update_stmt->bind_param(
            "ssidsssi", 
            $item_name, 
            $description, 
            $quantity, 
            $unit_price, 
            $batch_number, 
            $expiry_date, 
            $barcode, 
            $id
        );
        
        if ($update_stmt->execute()) {
            // Log the action in audit logs
            $user_id = $_SESSION['user_id'];
            $change_summary = empty($changes) ? "No changes made" : implode(", ", $changes);
            $action = "Updated inventory item: {$item['item_name']} (ID: $id) - Changes: $change_summary";
            
            $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
            $log_stmt->bind_param("is", $user_id, $action);
            $log_stmt->execute();
            $log_stmt->close();
            
            $success = "Item updated successfully!" . (empty($changes) ? " (No changes were made)" : "");
            
            // Refresh item data
            $refresh_stmt = $conn->prepare("SELECT * FROM inventory WHERE item_id = ?");
            $refresh_stmt->bind_param("i", $id);
            $refresh_stmt->execute();
            $result = $refresh_stmt->get_result();
            $item = $result->fetch_assoc();
            $refresh_stmt->close();
            
            // Update original data
            $original_data = [
                'item_name' => $item['item_name'],
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'batch_number' => $item['batch_number'],
                'expiry_date' => $item['expiry_date'],
                'barcode' => $item['barcode']
            ];
            
        } else {
            $error = "Error updating item: " . $conn->error;
        }
        
        $update_stmt->close();
    } else {
        $error = implode("<br>", $validation_errors);
    }
}
?>

<style>
    .form-container {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }
    
    .form-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .form-header h2 {
        margin: 0;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .back-link {
        color: #4361ee;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.9rem;
    }
    
    .back-link:hover {
        text-decoration: underline;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #2c3e50;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
        background: #fff;
    }
    
    .form-control:focus {
        border-color: #4361ee;
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 0.95rem;
        gap: 8px;
    }
    
    .btn-primary {
        background: #4361ee;
        color: white;
    }
    
    .btn-primary:hover {
        background: #3a56d4;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
    }
    
    .btn-secondary:hover {
        background: #5a6268;
        color: white;
    }
    
    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
    }
    
    .item-info {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .info-item {
        display: flex;
        flex-direction: column;
    }
    
    .info-label {
        font-size: 0.8rem;
        color: #6c757d;
        margin-bottom: 4px;
    }
    
    .info-value {
        font-weight: 600;
        color: #2c3e50;
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        border-left: 4px solid transparent;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border-left-color: #28a745;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left-color: #dc3545;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
    }
    
    .current-value {
        background: #e9ecef;
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 0.9rem;
        margin-top: 5px;
        border-left: 3px solid #4361ee;
    }
    
    .required::after {
        content: " *";
        color: #dc3545;
    }
</style>

<div class="form-container">
    <div class="form-header">
        <h2><i class="fas fa-edit"></i> Edit Inventory Item</h2>
        <a href="manage_inventory.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Inventory
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Item Information -->
    <div class="item-info">
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Item ID</span>
                <span class="info-value">#<?php echo $item['item_id']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Created</span>
                <span class="info-value"><?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Current Stock</span>
                <span class="info-value <?php echo $item['quantity'] <= 5 ? 'text-danger' : ''; ?>">
                    <?php echo $item['quantity']; ?> units
                </span>
            </div>
        </div>
    </div>

    <!-- Edit Item Form -->
    <form method="POST">
        <div class="form-group">
            <label for="item_name" class="required">Item Name</label>
            <input type="text" class="form-control" id="item_name" name="item_name" 
                   value="<?php echo htmlspecialchars($item['item_name']); ?>" required maxlength="100">
            <div class="current-value">
                <strong>Current:</strong> <?php echo htmlspecialchars($original_data['item_name']); ?>
            </div>
        </div>
        
        <div class="form-group">
            <label for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($item['description']); ?></textarea>
            <div class="current-value">
                <strong>Current:</strong> <?php echo htmlspecialchars($original_data['description'] ?: 'No description'); ?>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="quantity" class="required">Quantity</label>
                <input type="number" class="form-control" id="quantity" name="quantity" 
                       min="0" value="<?php echo $item['quantity']; ?>" required>
                <div class="current-value">
                    <strong>Current:</strong> <?php echo $original_data['quantity']; ?> units
                </div>
            </div>
            
            <div class="form-group">
                <label for="unit_price" class="required">Unit Price</label>
                <input type="number" class="form-control" id="unit_price" name="unit_price" 
                       min="0" step="0.01" value="<?php echo $item['unit_price']; ?>" required>
                <div class="current-value">
                    <strong>Current:</strong> USD <?php echo number_format($original_data['unit_price'], 2); ?>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="batch_number">Batch Number</label>
                <input type="text" class="form-control" id="batch_number" name="batch_number" 
                       value="<?php echo htmlspecialchars($item['batch_number']); ?>" maxlength="50">
                <div class="current-value">
                    <strong>Current:</strong> <?php echo htmlspecialchars($original_data['batch_number'] ?: 'Not set'); ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="expiry_date">Expiry Date</label>
                <input type="date" class="form-control" id="expiry_date" name="expiry_date" 
                       value="<?php echo $item['expiry_date']; ?>">
                <div class="current-value">
                    <strong>Current:</strong> <?php echo $original_data['expiry_date'] ? date('M d, Y', strtotime($original_data['expiry_date'])) : 'Not set'; ?>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="barcode">Barcode</label>
            <input type="text" class="form-control" id="barcode" name="barcode" 
                   value="<?php echo htmlspecialchars($item['barcode']); ?>" maxlength="100">
            <div class="current-value">
                <strong>Current:</strong> <?php echo htmlspecialchars($original_data['barcode'] ?: 'Not set'); ?>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Item
            </button>
            <a href="manage_inventory.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form validation
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const itemName = document.getElementById('item_name').value.trim();
                const quantity = document.getElementById('quantity').value;
                const unitPrice = document.getElementById('unit_price').value;
                
                if (!itemName) {
                    e.preventDefault();
                    alert('Item name is required.');
                    return false;
                }
                
                if (quantity < 0) {
                    e.preventDefault();
                    alert('Quantity cannot be negative.');
                    return false;
                }
                
                if (unitPrice < 0) {
                    e.preventDefault();
                    alert('Unit price cannot be negative.');
                    return false;
                }
                
                return true;
            });
        }
        
        // Real-time change detection
        const inputs = document.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const currentValueDisplay = this.closest('.form-group').querySelector('.current-value');
                if (currentValueDisplay) {
                    const originalText = currentValueDisplay.textContent.replace('Current:', '').trim();
                    const originalValue = originalText.includes('USD') ? 
                        originalText.replace('USD', '').trim() : originalText;
                    
                    if (this.value !== originalValue && this.value !== '') {
                        this.style.borderColor = '#28a745';
                        this.style.boxShadow = '0 0 0 3px rgba(40, 167, 69, 0.1)';
                    } else {
                        this.style.borderColor = '#e9ecef';
                        this.style.boxShadow = 'none';
                    }
                }
            });
        });
        
        // Expiry date validation - cannot be in the past
        const expiryDateInput = document.getElementById('expiry_date');
        if (expiryDateInput) {
            const today = new Date().toISOString().split('T')[0];
            expiryDateInput.min = today;
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>