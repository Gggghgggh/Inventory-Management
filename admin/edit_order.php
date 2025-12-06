<?php
require_once '../includes/header.php';

// Check if order ID is provided
if (!isset($_GET['id'])) {
    header("Location: purchase_orders.php");
    exit;
}

$po_id = (int)$_GET['id'];

// Get order details
$order = $conn->query("
    SELECT po.*, s.name AS supplier_name 
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.supplier_id
    WHERE po.po_id = $po_id
")->fetch_assoc();

// Verify order exists and is pending
if (!$order || $order['status'] != 'pending') {
    $_SESSION['error'] = "Order cannot be edited (either doesn't exist or isn't pending)";
    header("Location: purchase_orders.php");
    exit;
}

// Get current order items
$current_items = $conn->query("
    SELECT poi.*, i.item_name 
    FROM purchase_order_items poi
    JOIN inventory i ON poi.item_id = i.item_id
    WHERE poi.po_id = $po_id
");

// Get all inventory items for dropdown
$all_items = $conn->query("SELECT * FROM inventory ORDER BY item_name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Delete all current items
    $conn->query("DELETE FROM purchase_order_items WHERE po_id = $po_id");
    
    // Add new items
    foreach ($_POST['items'] as $item) {
        $item_id = (int)$item['item_id'];
        $quantity = (int)$item['quantity'];
        $price = (float)$item['price'];
        
        $conn->query("
            INSERT INTO purchase_order_items (po_id, item_id, quantity, price)
            VALUES ($po_id, $item_id, $quantity, $price)
        ");
    }
    
    // Log the action
    $conn->query("
        INSERT INTO audit_logs (user_id, action)
        VALUES ({$_SESSION['user_id']}, 'Edited purchase order #$po_id')
    ");
    
    $_SESSION['message'] = "Purchase order updated successfully";
    header("Location: view_order.php?id=$po_id");
    exit;
}

$page_title = "Edit Purchase Order #$po_id";
?>

<div class="form-container">
    <h3>Edit Purchase Order #<?php echo $po_id; ?></h3>
    <p><strong>Supplier:</strong> <?php echo htmlspecialchars($order['supplier_name']); ?></p>
    <p><strong>Status:</strong> <span class="badge badge-warning">Pending</span></p>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <form method="post" id="poForm">
        <div class="form-group">
            <label>Items</label>
            <div id="itemsContainer">
                <?php if ($current_items->num_rows > 0): ?>
                    <?php $i = 0; while ($row = $current_items->fetch_assoc()): ?>
                    <div class="form-row item-row mt-2">
                        <div class="form-group" style="flex: 2;">
                            <select name="items[<?php echo $i; ?>][item_id]" class="form-control item-select" required>
                                <option value="">Select Item</option>
                                <?php 
                                $all_items->data_seek(0);
                                while ($item = $all_items->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $item['item_id']; ?>" 
                                    data-price="<?php echo $item['unit_price']; ?>"
                                    <?php echo $item['item_id'] == $row['item_id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($item['item_name']); ?> ($<?php echo number_format($item['unit_price'], 2); ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <input type="number" name="items[<?php echo $i; ?>][quantity]" class="form-control" 
                                placeholder="Qty" min="1" value="<?php echo $row['quantity']; ?>" required>
                        </div>
                        <div class="form-group">
                            <input type="number" name="items[<?php echo $i; ?>][price]" class="form-control price" 
                                placeholder="Price" min="0" step="0.01" value="<?php echo $row['price']; ?>" required>
                        </div>
                        <div class="form-group">
                            <button type="button" class="btn btn-danger remove-item"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                    <?php $i++; endwhile; ?>
                <?php else: ?>
                    <div class="form-row item-row">
                        <div class="form-group" style="flex: 2;">
                            <select name="items[0][item_id]" class="form-control item-select" required>
                                <option value="">Select Item</option>
                                <?php 
                                $all_items->data_seek(0);
                                while ($item = $all_items->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $item['item_id']; ?>" data-price="<?php echo $item['unit_price']; ?>">
                                    <?php echo htmlspecialchars($item['item_name']); ?> ($<?php echo number_format($item['unit_price'], 2); ?>)
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <input type="number" name="items[0][quantity]" class="form-control" placeholder="Qty" min="1" required>
                        </div>
                        <div class="form-group">
                            <input type="number" name="items[0][price]" class="form-control price" placeholder="Price" min="0" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <button type="button" class="btn btn-danger remove-item"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <button type="button" id="addItem" class="btn btn-secondary mt-2"><i class="fas fa-plus"></i> Add Item</button>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Update Order</button>
            <a href="view_order.php?id=<?php echo $po_id; ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let itemCount = <?php echo $current_items->num_rows > 0 ? $current_items->num_rows : 1; ?>;
    
    // Add new item row
    document.getElementById('addItem').addEventListener('click', function() {
        const newRow = document.createElement('div');
        newRow.className = 'form-row item-row mt-2';
        newRow.innerHTML = `
            <div class="form-group" style="flex: 2;">
                <select name="items[${itemCount}][item_id]" class="form-control item-select" required>
                    <option value="">Select Item</option>
                    <?php 
                    $all_items->data_seek(0);
                    while ($item = $all_items->fetch_assoc()): 
                    ?>
                    <option value="<?php echo $item['item_id']; ?>" data-price="<?php echo $item['unit_price']; ?>">
                        <?php echo htmlspecialchars($item['item_name']); ?> ($<?php echo number_format($item['unit_price'], 2); ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <input type="number" name="items[${itemCount}][quantity]" class="form-control" placeholder="Qty" min="1" required>
            </div>
            <div class="form-group">
                <input type="number" name="items[${itemCount}][price]" class="form-control price" placeholder="Price" min="0" step="0.01" required>
            </div>
            <div class="form-group">
                <button type="button" class="btn btn-danger remove-item"><i class="fas fa-times"></i></button>
            </div>
        `;
        document.getElementById('itemsContainer').appendChild(newRow);
        itemCount++;
    });
    
    // Remove item row
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-item')) {
            e.target.closest('.item-row').remove();
        }
    });
    
    // Set price when item is selected
    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('item-select')) {
            const selectedOption = e.target.options[e.target.selectedIndex];
            const priceInput = e.target.closest('.item-row').querySelector('.price');
            if (selectedOption.value) {
                priceInput.value = selectedOption.getAttribute('data-price');
            } else {
                priceInput.value = '';
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>