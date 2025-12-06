<?php
require_once 'includes/header.php';

// Check if user has permission to manage inventory
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin', 'inventory_manager', 'warehouse_staff'];
if (!in_array($user_role, $allowed_roles)) {
    header('Location: index.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_inventory'])) {
        $item_id = intval($_POST['item_id']);
        $quantity = intval($_POST['quantity']);
        $adjustment_reason = $conn->real_escape_string($_POST['adjustment_reason'] ?? 'Inventory adjustment');
        $user_id = $_SESSION['user_id'];
        
        // Validate quantity
        if ($quantity < 0) {
            $error = "Quantity cannot be negative!";
        } else {
            // Get current item details
            $current_result = $conn->query("SELECT quantity, item_name FROM inventory WHERE item_id = $item_id");
            if ($current_result->num_rows > 0) {
                $current = $current_result->fetch_assoc();
                $current_qty = $current['quantity'];
                $item_name = $current['item_name'];
                
                // Calculate adjustment
                $adjustment = $quantity - $current_qty;
                
                if ($adjustment != 0) {
                    // Update inventory
                    $update_sql = "UPDATE inventory SET quantity = $quantity WHERE item_id = $item_id";
                    if ($conn->query($update_sql)) {
                        // Record transaction
                        $type = $adjustment > 0 ? 'stock_in' : 'stock_out';
                        $abs_qty = abs($adjustment);
                        $remarks = "Inventory adjustment: " . ($adjustment > 0 ? "+" : "") . $adjustment . " units. Reason: " . $adjustment_reason;
                        
                        $conn->query("INSERT INTO transactions (item_id, user_id, type, quantity, remarks) 
                                     VALUES ($item_id, $user_id, '$type', $abs_qty, '$remarks')");
                        
                        // Log the action
                        $conn->query("INSERT INTO audit_logs (user_id, action) 
                                     VALUES ($user_id, 'Updated inventory item: $item_name (ID: $item_id) from $current_qty to $quantity')");
                        
                        $success = "Inventory updated successfully for " . htmlspecialchars($item_name) . "!";
                    } else {
                        $error = "Error updating inventory: " . $conn->error;
                    }
                } else {
                    $info = "No changes made to " . htmlspecialchars($item_name) . ".";
                }
            } else {
                $error = "Item not found!";
            }
        }
    } elseif (isset($_POST['bulk_update'])) {
        // Handle bulk update
        $user_id = $_SESSION['user_id'];
        $updated_count = 0;
        
        foreach ($_POST['items'] as $item_data) {
            $item_id = intval($item_data['item_id']);
            $quantity = intval($item_data['quantity']);
            $adjustment_reason = $conn->real_escape_string($item_data['adjustment_reason'] ?? 'Bulk inventory adjustment');
            
            if ($quantity >= 0) {
                // Get current quantity
                $current_result = $conn->query("SELECT quantity, item_name FROM inventory WHERE item_id = $item_id");
                if ($current_result->num_rows > 0) {
                    $current = $current_result->fetch_assoc();
                    $current_qty = $current['quantity'];
                    $item_name = $current['item_name'];
                    
                    $adjustment = $quantity - $current_qty;
                    
                    if ($adjustment != 0) {
                        // Update inventory
                        $conn->query("UPDATE inventory SET quantity = $quantity WHERE item_id = $item_id");
                        
                        // Record transaction
                        $type = $adjustment > 0 ? 'stock_in' : 'stock_out';
                        $abs_qty = abs($adjustment);
                        $remarks = "Bulk inventory adjustment: " . ($adjustment > 0 ? "+" : "") . $adjustment . " units. Reason: " . $adjustment_reason;
                        
                        $conn->query("INSERT INTO transactions (item_id, user_id, type, quantity, remarks) 
                                     VALUES ($item_id, $user_id, '$type', $abs_qty, '$remarks')");
                        
                        $updated_count++;
                    }
                }
            }
        }
        
        if ($updated_count > 0) {
            $success = "Bulk update completed! $updated_count items updated successfully.";
        } else {
            $info = "No changes made in bulk update.";
        }
    }
}

// Get all inventory items with additional details
$inventory = $conn->query("
    SELECT i.*, 
           (SELECT SUM(quantity) FROM transactions t WHERE t.item_id = i.item_id AND t.type = 'stock_in') as total_in,
           (SELECT SUM(quantity) FROM transactions t WHERE t.item_id = i.item_id AND t.type = 'stock_out') as total_out
    FROM inventory i 
    ORDER BY i.item_name
");

// Get low stock items (less than 10)
$low_stock = $conn->query("SELECT * FROM inventory WHERE quantity < 10 ORDER BY quantity ASC");
?>

<div class="table-container">
    <div class="table-header">
        <h3><i class="fas fa-clipboard-check"></i> Inventory Check</h3>
        <div class="header-actions">
            <button class="btn btn-warning" onclick="showBulkUpdateModal()">
                <i class="fas fa-edit"></i> Bulk Update
            </button>
            <button class="btn btn-info" onclick="showLowStockModal()">
                <i class="fas fa-exclamation-triangle"></i> Low Stock
                <?php if ($low_stock->num_rows > 0): ?>
                <span class="badge badge-danger"><?php echo $low_stock->num_rows; ?></span>
                <?php endif; ?>
            </button>
        </div>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($info)): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> <?php echo $info; ?>
    </div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th>Batch No.</th>
                    <th>Current Quantity</th>
                    <th>Actual Quantity</th>
                    <th>Difference</th>
                    <th>Adjustment Reason</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $inventory->fetch_assoc()): 
                    $is_low_stock = $item['quantity'] < 10;
                ?>
                <tr class="<?php echo $is_low_stock ? 'low-stock' : ''; ?>">
                    <td>
                        <div class="item-info">
                            <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                            <?php if ($item['description']): ?>
                            <small class="text-muted"><?php echo htmlspecialchars($item['description']); ?></small>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($item['batch_number'] ?? 'N/A'); ?></td>
                    <td>
                        <span class="quantity-display <?php echo $is_low_stock ? 'text-danger' : ''; ?>">
                            <?php echo $item['quantity']; ?>
                            <?php if ($is_low_stock): ?>
                            <i class="fas fa-exclamation-triangle ml-1"></i>
                            <?php endif; ?>
                        </span>
                    </td>
                    <form method="POST" class="inventory-form">
                        <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                        <td>
                            <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" 
                                   min="0" class="form-control quantity-input" 
                                   data-current="<?php echo $item['quantity']; ?>"
                                   required>
                        </td>
                        <td class="difference-cell" id="diff_<?php echo $item['item_id']; ?>">
                            <span class="diff-value">0</span>
                        </td>
                        <td>
                            <select name="adjustment_reason" class="form-control reason-select">
                                <option value="Inventory adjustment">Regular Adjustment</option>
                                <option value="Physical count discrepancy">Count Discrepancy</option>
                                <option value="Damaged goods">Damaged Goods</option>
                                <option value="Found stock">Found Stock</option>
                                <option value="Theft/Loss">Theft/Loss</option>
                                <option value="System error">System Error</option>
                                <option value="Other">Other</option>
                            </select>
                        </td>
                        <td>
                            <button type="submit" name="update_inventory" class="btn btn-sm btn-primary">
                                <i class="fas fa-save"></i> Update
                            </button>
                        </td>
                    </form>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($inventory->num_rows == 0): ?>
    <div class="no-data">
        <i class="fas fa-boxes fa-3x"></i>
        <h4>No Inventory Items</h4>
        <p>No inventory items found. Add some items to get started.</p>
        <a href="inventory.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Manage Inventory
        </a>
    </div>
    <?php endif; ?>
</div>

<!-- Bulk Update Modal -->
<div class="modal" id="bulkUpdateModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Bulk Inventory Update</h3>
            <button class="close-modal" onclick="hideModal('bulkUpdateModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="bulkUpdateForm">
                <div class="form-group">
                    <label for="bulk_adjustment_reason">Adjustment Reason</label>
                    <select class="form-control" id="bulk_adjustment_reason" name="bulk_adjustment_reason">
                        <option value="Bulk inventory adjustment">Bulk Adjustment</option>
                        <option value="Monthly stock take">Monthly Stock Take</option>
                        <option value="Year-end count">Year-end Count</option>
                        <option value="System migration">System Migration</option>
                    </select>
                </div>
                <div class="bulk-items-list" id="bulkItemsList">
                    <!-- Bulk items will be populated here -->
                </div>
                <input type="hidden" name="bulk_update" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('bulkUpdateModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="bulkUpdateForm">
                <i class="fas fa-save"></i> Update All
            </button>
        </div>
    </div>
</div>

<!-- Low Stock Modal -->
<div class="modal" id="lowStockModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Low Stock Alert</h3>
            <button class="close-modal" onclick="hideModal('lowStockModal')">&times;</button>
        </div>
        <div class="modal-body">
            <?php if ($low_stock->num_rows > 0): ?>
            <div class="low-stock-list">
                <?php 
                $low_stock_result = $conn->query("SELECT * FROM inventory WHERE quantity < 10 ORDER BY quantity ASC");
                while ($item = $low_stock_result->fetch_assoc()): 
                ?>
                <div class="low-stock-item">
                    <div class="item-name"><?php echo htmlspecialchars($item['item_name']); ?></div>
                    <div class="item-quantity">
                        <span class="badge badge-danger"><?php echo $item['quantity']; ?> left</span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center">
                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                <h4>All Good!</h4>
                <p>No low stock items at the moment.</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('lowStockModal')">Close</button>
        </div>
    </div>
</div>

<style>
    /* Table Styles */
    .table-responsive {
        overflow-x: auto;
    }
    
    .item-info {
        max-width: 200px;
    }
    
    .item-info small {
        display: block;
        margin-top: 4px;
        font-size: 0.8rem;
    }
    
    .quantity-display {
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 4px;
        background: #f8f9fa;
    }
    
    .low-stock {
        background: rgba(220, 53, 69, 0.05) !important;
    }
    
    .low-stock:hover {
        background: rgba(220, 53, 69, 0.1) !important;
    }
    
    .difference-cell {
        font-weight: 600;
        min-width: 80px;
    }
    
    .diff-positive {
        color: #28a745;
    }
    
    .diff-negative {
        color: #dc3545;
    }
    
    .diff-zero {
        color: #6c757d;
    }
    
    /* Header Actions */
    .header-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    /* Forms */
    .form-control {
        padding: 8px 12px;
        border: 1px solid #ced4da;
        border-radius: 6px;
        font-size: 0.9rem;
        transition: all 0.2s;
    }
    
    .quantity-input {
        width: 100px;
        text-align: center;
    }
    
    .reason-select {
        width: 150px;
        font-size: 0.8rem;
    }
    
    .form-control:focus {
        border-color: #4361ee;
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }
    
    /* Low Stock List */
    .low-stock-list {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .low-stock-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .low-stock-item:last-child {
        border-bottom: none;
    }
    
    .item-name {
        font-weight: 500;
    }
    
    /* No Data State */
    .no-data {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }
    
    .no-data i {
        margin-bottom: 20px;
        color: #dee2e6;
    }
    
    .no-data h4 {
        margin-bottom: 10px;
        color: #495057;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    
    .modal-content {
        background: white;
        border-radius: 10px;
        width: 90%;
        max-width: 700px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
    
    .modal-header {
        padding: 20px;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 20px;
        border-top: 1px solid #e9ecef;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6c757d;
    }
    
    /* Alerts */
    .alert {
        padding: 15px 20px;
        border-radius: 6px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        border-left: 4px solid transparent;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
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
    
    .alert-info {
        background: rgba(23, 162, 184, 0.1);
        color: #17a2b8;
        border-left-color: #17a2b8;
    }
    
    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 16px;
        border-radius: 6px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
        gap: 8px;
    }
    
    .btn-sm {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
    
    .btn-primary {
        background: #4361ee;
        color: white;
    }
    
    .btn-primary:hover {
        background: #3a56d4;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-warning {
        background: #ffc107;
        color: #212529;
    }
    
    .btn-warning:hover {
        background: #e0a800;
        color: #212529;
    }
    
    .btn-info {
        background: #17a2b8;
        color: white;
    }
    
    .btn-info:hover {
        background: #138496;
        color: white;
    }
    
    .btn-danger {
        background: #dc3545;
        color: white;
    }
    
    .btn-danger:hover {
        background: #c82333;
        color: white;
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .badge-danger {
        background: #dc3545;
        color: white;
    }
    
    .text-danger { color: #dc3545; }
    .text-success { color: #28a745; }
    .text-muted { color: #6c757d; }
    
    .ml-1 { margin-left: 0.25rem; }
    .mb-3 { margin-bottom: 1rem; }
</style>

<script>
    // Calculate and display difference when quantity changes
    document.addEventListener('DOMContentLoaded', function() {
        const quantityInputs = document.querySelectorAll('.quantity-input');
        
        quantityInputs.forEach(input => {
            const currentQty = parseInt(input.dataset.current);
            const form = input.closest('form');
            const itemId = form.querySelector('input[name="item_id"]').value;
            const diffCell = document.getElementById(`diff_${itemId}`);
            const diffValue = diffCell.querySelector('.diff-value');
            
            input.addEventListener('input', function() {
                const newQty = parseInt(this.value) || 0;
                const diff = newQty - currentQty;
                
                diffValue.textContent = diff > 0 ? `+${diff}` : diff;
                
                // Update styling
                diffCell.className = 'difference-cell';
                if (diff > 0) {
                    diffCell.classList.add('diff-positive');
                } else if (diff < 0) {
                    diffCell.classList.add('diff-negative');
                } else {
                    diffCell.classList.add('diff-zero');
                }
            });
            
            // Trigger initial calculation
            input.dispatchEvent(new Event('input'));
        });
    });
    
    // Modal functions
    function showBulkUpdateModal() {
        // Populate bulk items list
        const bulkItemsList = document.getElementById('bulkItemsList');
        bulkItemsList.innerHTML = '';
        
        document.querySelectorAll('.inventory-form').forEach(form => {
            const itemId = form.querySelector('input[name="item_id"]').value;
            const itemName = form.closest('tr').querySelector('.item-info strong').textContent;
            const currentQty = form.querySelector('.quantity-input').dataset.current;
            
            const itemHtml = `
                <div class="bulk-item">
                    <div class="form-row">
                        <div class="form-group">
                            <label>${itemName}</label>
                            <input type="number" name="items[${itemId}][quantity]" 
                                   value="${currentQty}" min="0" class="form-control" 
                                   placeholder="New quantity">
                            <input type="hidden" name="items[${itemId}][item_id]" value="${itemId}">
                        </div>
                    </div>
                </div>
            `;
            bulkItemsList.innerHTML += itemHtml;
        });
        
        document.getElementById('bulkUpdateModal').style.display = 'flex';
    }
    
    function showLowStockModal() {
        document.getElementById('lowStockModal').style.display = 'flex';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }
    
    // Form validation
    document.addEventListener('DOMContentLoaded', function() {
        const forms = document.querySelectorAll('.inventory-form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const quantityInput = this.querySelector('input[name="quantity"]');
                const quantity = parseInt(quantityInput.value);
                
                if (isNaN(quantity) || quantity < 0) {
                    e.preventDefault();
                    alert('Please enter a valid quantity (0 or greater)');
                    quantityInput.focus();
                }
            });
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>