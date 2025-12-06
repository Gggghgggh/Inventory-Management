<?php
require_once 'includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['complete_sale'])) {
    // Handle customer_id properly - set to NULL for walk-in customers
    $customer_id = NULL;
    if (isset($_POST['customer_id']) && !empty($_POST['customer_id'])) {
        $customer_id = intval($_POST['customer_id']);
        // Verify customer exists
        $customer_check = $conn->query("SELECT customer_id FROM customers WHERE customer_id = $customer_id");
        if ($customer_check->num_rows == 0) {
            $customer_id = NULL; // Customer doesn't exist, treat as walk-in
        }
    }
    
    $user_id = $_SESSION['user_id'];
    $items = json_decode($_POST['items'], true);
    $total_amount = floatval($_POST['total_amount']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert sale record with proper NULL handling
        if ($customer_id) {
            $sql = "INSERT INTO sales (customer_id, user_id, total_amount) 
                    VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iid", $customer_id, $user_id, $total_amount);
        } else {
            $sql = "INSERT INTO sales (customer_id, user_id, total_amount) 
                    VALUES (NULL, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("id", $user_id, $total_amount);
        }
        $stmt->execute();
        $sale_id = $conn->insert_id;
        
        // Insert sale items and update inventory
        foreach ($items as $item) {
            $item_id = intval($item['id']);
            $quantity = intval($item['quantity']);
            $price = floatval($item['price']);
            
            // Check if sufficient stock exists
            $stock_check = $conn->query("SELECT quantity FROM inventory WHERE item_id = $item_id");
            $stock = $stock_check->fetch_assoc()['quantity'];
            
            if ($stock < $quantity) {
                throw new Exception("Insufficient stock for item: " . $item['name'] . ". Available: $stock, Requested: $quantity");
            }
            
            // Insert sale item
            $sql = "INSERT INTO sale_items (sale_id, item_id, quantity, price) 
                    VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiid", $sale_id, $item_id, $quantity, $price);
            $stmt->execute();
            
            // Update inventory
            $update_result = $conn->query("UPDATE inventory SET quantity = quantity - $quantity WHERE item_id = $item_id");
            if (!$update_result) {
                throw new Exception("Failed to update inventory for item ID: $item_id");
            }
            
            // Record transaction
            $conn->query("INSERT INTO transactions (item_id, user_id, type, quantity, remarks) 
                         VALUES ($item_id, $user_id, 'stock_out', $quantity, 'Sale #$sale_id')");
        }
        
        // Commit transaction
        $conn->commit();
        $success = "Sale completed successfully! Sale ID: S-" . str_pad($sale_id, 5, '0', STR_PAD_LEFT);
        
        // Clear the form by redirecting to avoid resubmission
        echo "<script>setTimeout(function() { window.location.href = 'sales.php'; }, 3000);</script>";
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error = "Error completing sale: " . $e->getMessage();
    }
}

// Get all inventory items
$inventory = $conn->query("SELECT * FROM inventory WHERE quantity > 0 ORDER BY item_name");

// Get all customers
$customers = $conn->query("SELECT * FROM customers ORDER BY name");
?>

<div class="form-container">
    <div class="form-header">
        <h3>New Sale</h3>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        <br><small>Redirecting back to sales form in 3 seconds...</small>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <form id="saleForm" method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="customer_id">Customer</label>
                <select class="form-control" id="customer_id" name="customer_id">
                    <option value="">Walk-in Customer</option>
                    <?php while ($customer = $customers->fetch_assoc()): ?>
                    <option value="<?php echo $customer['customer_id']; ?>">
                        <?php echo htmlspecialchars($customer['name']); ?> - <?php echo htmlspecialchars($customer['phone']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="sale_date">Date</label>
                <input type="text" class="form-control" id="sale_date" value="<?php echo date('M d, Y'); ?>" readonly>
            </div>
        </div>
        
        <div class="form-group">
            <label for="item_search">Add Item</label>
            <div class="input-group">
                <select class="form-control" id="item_search">
                    <option value="">Select Item</option>
                    <?php 
                    // Reset pointer and loop through inventory again
                    $inventory->data_seek(0);
                    while ($item = $inventory->fetch_assoc()): ?>
                    <option value="<?php echo $item['item_id']; ?>" 
                            data-name="<?php echo htmlspecialchars($item['item_name']); ?>"
                            data-price="<?php echo $item['unit_price']; ?>"
                            data-stock="<?php echo $item['quantity']; ?>">
                        <?php echo htmlspecialchars($item['item_name']); ?> - $<?php echo number_format($item['unit_price'], 2); ?> (Stock: <?php echo $item['quantity']; ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
                <div class="input-group-append">
                    <button type="button" class="btn btn-primary" id="addItemBtn">
                        <i class="fas fa-plus"></i> Add
                    </button>
                </div>
            </div>
        </div>
        
        <div class="table-container mt-3">
            <table id="itemsTable">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Items will be added here dynamically -->
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right"><strong>Total:</strong></td>
                        <td><strong id="grandTotal">$0.00</strong></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        
        <input type="hidden" name="items" id="itemsInput">
        <input type="hidden" name="total_amount" id="totalAmountInput">
        <input type="hidden" name="complete_sale" value="1">
        
        <div class="form-group mt-3">
            <button type="submit" class="btn btn-success btn-lg btn-block">
                <i class="fas fa-check-circle"></i> Complete Sale
            </button>
        </div>
    </form>
</div>

<style>
    /* Forms */
    .form-container {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }
    
    .form-header {
        margin-bottom: 20px;
    }
    
    .form-header h3 {
        font-size: 1.5rem;
        color: var(--dark);
        margin: 0;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: var(--dark);
    }
    
    .form-control {
        width: 100%;
        padding: 10px 15px;
        border: 1px solid var(--light-gray);
        border-radius: 6px;
        font-size: 1rem;
        transition: var(--transition);
    }
    
    .form-control:focus {
        border-color: var(--primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
    }
    
    .form-row {
        display: flex;
        gap: 20px;
    }
    
    .form-row .form-group {
        flex: 1;
    }
    
    /* Input Group */
    .input-group {
        display: flex;
    }
    
    .input-group .form-control {
        flex: 1;
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }
    
    .input-group-append {
        display: flex;
    }
    
    .input-group-append .btn {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
    }
    
    /* Tables */
    .table-container {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
    }
    
    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid var(--light-gray);
    }
    
    th {
        background-color: #f8f9fa;
        font-weight: 600;
        color: var(--gray);
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
    }
    
    tr:hover {
        background-color: #f8f9fa;
    }
    
    .text-right {
        text-align: right;
    }
    
    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 20px;
        border-radius: 6px;
        font-weight: 500;
        text-decoration: none;
        transition: var(--transition);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        border: none;
        cursor: pointer;
        font-size: 1rem;
    }
    
    .btn i {
        margin-right: 8px;
    }
    
    .btn-lg {
        padding: 12px 24px;
        font-size: 1.1rem;
    }
    
    .btn-block {
        display: block;
        width: 100%;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-success {
        background: #28a745;
        color: white;
    }
    
    .btn-success:hover {
        background: #218838;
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
    
    /* Alerts */
    .alert {
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border-left: 4px solid #28a745;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left: 4px solid #dc3545;
    }
    
    /* Quantity Input */
    .quantity-input {
        width: 70px;
        text-align: center;
    }
    
    .mt-3 {
        margin-top: 1rem;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const itemSearch = document.getElementById('item_search');
        const addItemBtn = document.getElementById('addItemBtn');
        const itemsTable = document.getElementById('itemsTable').getElementsByTagName('tbody')[0];
        const grandTotal = document.getElementById('grandTotal');
        const itemsInput = document.getElementById('itemsInput');
        const totalAmountInput = document.getElementById('totalAmountInput');
        const saleForm = document.getElementById('saleForm');
        
        let items = [];
        let totalAmount = 0;
        
        // Add item to sale
        addItemBtn.addEventListener('click', function() {
            const selectedOption = itemSearch.options[itemSearch.selectedIndex];
            if (!selectedOption.value) {
                alert('Please select an item first');
                return;
            }
            
            const itemId = selectedOption.value;
            const itemName = selectedOption.dataset.name;
            const itemPrice = parseFloat(selectedOption.dataset.price);
            const itemStock = parseInt(selectedOption.dataset.stock);
            
            // Check if item already exists in the list
            const existingItem = items.find(item => item.id == itemId);
            if (existingItem) {
                if (existingItem.quantity >= itemStock) {
                    alert('Cannot add more than available stock');
                    return;
                }
                existingItem.quantity += 1;
                existingItem.total = existingItem.quantity * existingItem.price;
            } else {
                items.push({
                    id: itemId,
                    name: itemName,
                    price: itemPrice,
                    quantity: 1,
                    total: itemPrice
                });
            }
            
            updateItemsTable();
            itemSearch.selectedIndex = 0;
        });
        
        // Update items table
        function updateItemsTable() {
            itemsTable.innerHTML = '';
            totalAmount = 0;
            
            items.forEach((item, index) => {
                totalAmount += item.total;
                
                const row = itemsTable.insertRow();
                
                // Item name
                const nameCell = row.insertCell(0);
                nameCell.textContent = item.name;
                
                // Price
                const priceCell = row.insertCell(1);
                priceCell.textContent = '$' + item.price.toFixed(2);
                
                // Quantity
                const qtyCell = row.insertCell(2);
                const qtyInput = document.createElement('input');
                qtyInput.type = 'number';
                qtyInput.className = 'form-control quantity-input';
                qtyInput.value = item.quantity;
                qtyInput.min = 1;
                qtyInput.addEventListener('change', function() {
                    const newQty = parseInt(this.value);
                    if (newQty < 1) {
                        this.value = 1;
                        item.quantity = 1;
                    } else {
                        item.quantity = newQty;
                    }
                    item.total = item.quantity * item.price;
                    updateItemsTable();
                });
                qtyCell.appendChild(qtyInput);
                
                // Total
                const totalCell = row.insertCell(3);
                totalCell.textContent = '$' + item.total.toFixed(2);
                
                // Action
                const actionCell = row.insertCell(4);
                const removeBtn = document.createElement('button');
                removeBtn.className = 'btn btn-sm btn-danger';
                removeBtn.innerHTML = '<i class="fas fa-trash"></i>';
                removeBtn.addEventListener('click', function() {
                    items.splice(index, 1);
                    updateItemsTable();
                });
                actionCell.appendChild(removeBtn);
            });
            
            // Update grand total
            grandTotal.textContent = '$' + totalAmount.toFixed(2);
            
            // Update hidden inputs
            itemsInput.value = JSON.stringify(items);
            totalAmountInput.value = totalAmount;
        }
        
        // Form submission
        saleForm.addEventListener('submit', function(e) {
            if (items.length === 0) {
                e.preventDefault();
                alert('Please add at least one item to the sale');
                return;
            }
            
            // Additional validation
            let hasErrors = false;
            items.forEach(item => {
                if (item.quantity < 1) {
                    hasErrors = true;
                    alert('Quantity must be at least 1 for all items');
                }
            });
            
            if (hasErrors) {
                e.preventDefault();
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>