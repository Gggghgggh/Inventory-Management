<?php
require_once 'includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_return'])) {
    $sale_id = intval($_POST['sale_id']);
    $item_id = intval($_POST['item_id']);
    $quantity = intval($_POST['quantity']);
    $reason = $conn->real_escape_string($_POST['reason']);
    $user_id = $_SESSION['user_id'];
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert return record
        $sql = "INSERT INTO damages_returns (item_id, user_id, type, quantity, reason) 
                VALUES ($item_id, $user_id, 'return', $quantity, '$reason')";
        $conn->query($sql);
        
        // Update inventory
        $conn->query("UPDATE inventory SET quantity = quantity + $quantity WHERE item_id = $item_id");
        
        // Record transaction
        $conn->query("INSERT INTO transactions (item_id, user_id, type, quantity, remarks) 
                     VALUES ($item_id, $user_id, 'return', $quantity, '$reason')");
        
        // Commit transaction
        $conn->commit();
        $success = "Return processed successfully!";
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error = "Error processing return: " . $e->getMessage();
    }
}

// Get all sales for return selection
$sales = $conn->query("
    SELECT s.sale_id, s.created_at, c.name as customer_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    ORDER BY s.created_at DESC
    LIMIT 100
");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Process Return</h3>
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
    
    <form method="POST" id="returnForm">
        <div class="form-row">
            <div class="form-group">
                <label for="sale_id">Sale</label>
                <select class="form-control" id="sale_id" name="sale_id" required>
                    <option value="">Select Sale</option>
                    <?php while ($sale = $sales->fetch_assoc()): ?>
                    <option value="<?php echo $sale['sale_id']; ?>">
                        S-<?php echo str_pad($sale['sale_id'], 5, '0', STR_PAD_LEFT); ?> - 
                        <?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?> - 
                        <?php echo date('M d, Y', strtotime($sale['created_at'])); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="item_id">Item</label>
                <select class="form-control" id="item_id" name="item_id" required disabled>
                    <option value="">Select Sale first</option>
                </select>
            </div>
            <div class="form-group">
                <label for="quantity">Quantity</label>
                <input type="number" class="form-control" id="quantity" name="quantity" min="1" required disabled>
            </div>
        </div>
        
        <div class="form-group">
            <label for="reason">Reason</label>
            <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
        </div>
        
        <input type="hidden" name="process_return" value="1">
        
        <div class="form-group mt-3">
            <button type="submit" class="btn btn-primary btn-lg btn-block" disabled id="submitBtn">
                <i class="fas fa-undo"></i> Process Return
            </button>
        </div>
    </form>
</div>

<div class="table-container mt-4">
    <div class="table-header">
        <h3>Recent Returns</h3>
    </div>
    <?php
    $returns = $conn->query("
        SELECT dr.*, i.item_name, u.name as processed_by
        FROM damages_returns dr
        JOIN inventory i ON dr.item_id = i.item_id
        JOIN users u ON dr.user_id = u.id
        WHERE dr.type = 'return'
        ORDER BY dr.created_at DESC
        LIMIT 10
    ");
    ?>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Item</th>
                <th>Quantity</th>
                <th>Reason</th>
                <th>Processed By</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($return = $returns->fetch_assoc()): ?>
            <tr>
                <td><?php echo date('M d, Y', strtotime($return['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($return['item_name']); ?></td>
                <td><?php echo $return['quantity']; ?></td>
                <td><?php echo htmlspecialchars($return['reason']); ?></td>
                <td><?php echo htmlspecialchars($return['processed_by']); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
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
    
    textarea.form-control {
        min-height: 100px;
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
    
    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 24px;
        border-radius: 6px;
        font-weight: 500;
        text-decoration: none;
        transition: var(--transition);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        border: none;
        cursor: pointer;
        font-size: 1.1rem;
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
    
    .mt-3 {
        margin-top: 1rem;
    }
    
    .mt-4 {
        margin-top: 1.5rem;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const saleSelect = document.getElementById('sale_id');
        const itemSelect = document.getElementById('item_id');
        const quantityInput = document.getElementById('quantity');
        const submitBtn = document.getElementById('submitBtn');
        const returnForm = document.getElementById('returnForm');
        
        // When sale is selected, load its items
        saleSelect.addEventListener('change', function() {
            const saleId = this.value;
            
            if (!saleId) {
                itemSelect.innerHTML = '<option value="">Select Sale first</option>';
                itemSelect.disabled = true;
                quantityInput.disabled = true;
                submitBtn.disabled = true;
                return;
            }
            
            // Fetch sale items via AJAX
            fetch(`get_sale_items.php?id=${saleId}`)
                .then(response => response.json())
                .then(items => {
                    itemSelect.innerHTML = '<option value="">Select Item</option>';
                    
                    items.forEach(item => {
                        const option = document.createElement('option');
                        option.value = item.item_id;
                        option.textContent = `${item.item_name} (Sold: ${item.quantity})`;
                        option.dataset.max = item.quantity;
                        itemSelect.appendChild(option);
                    });
                    
                    itemSelect.disabled = false;
                    quantityInput.disabled = false;
                    submitBtn.disabled = false;
                })
                .catch(error => {
                    console.error('Error:', error);
                    itemSelect.innerHTML = '<option value="">Error loading items</option>';
                });
        });
        
        // When item is selected, set max quantity
        itemSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                quantityInput.max = selectedOption.dataset.max;
                quantityInput.value = 1;
            } else {
                quantityInput.value = '';
            }
        });
        
        // Form validation
        returnForm.addEventListener('submit', function(e) {
            if (!saleSelect.value || !itemSelect.value || !quantityInput.value) {
                e.preventDefault();
                alert('Please fill all required fields');
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>