<?php
$page_title = "Create Purchase Order";
require_once '../includes/header.php';

// Get suppliers for dropdown
$suppliers = $conn->query("SELECT * FROM suppliers ORDER BY name");

// Get inventory items for dropdown
$items = $conn->query("SELECT * FROM inventory ORDER BY item_name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $supplier_id = (int)$_POST['supplier_id'];
    $items_data = $_POST['items'];
    
    // Create purchase order
    $conn->query("
        INSERT INTO purchase_orders (supplier_id, user_id, status)
        VALUES ($supplier_id, {$_SESSION['user_id']}, 'pending')
    ");
    
    $po_id = $conn->insert_id;
    
    // Add items to purchase order
    foreach ($items_data as $item) {
        $item_id = (int)$item['item_id'];
        $quantity = (int)$item['quantity'];
        $price = (float)$item['price'];
        
        $conn->query("
            INSERT INTO purchase_order_items (po_id, item_id, quantity, price)
            VALUES ($po_id, $item_id, $quantity, $price)
        ");
    }
    
    $_SESSION['message'] = "Purchase order created successfully";
    header("Location: purchase_orders.php");
    exit;
}
?>

<div class="form-container">
    <h3>Create New Purchase Order</h3>
    
    <form method="post" id="poForm">
        <div class="form-group">
            <label>Supplier</label>
            <select name="supplier_id" class="form-control" required>
                <option value="">Select Supplier</option>
                <?php while ($row = $suppliers->fetch_assoc()): ?>
                <option value="<?php echo $row['supplier_id']; ?>"><?php echo htmlspecialchars($row['name']); ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Items</label>
            <div id="itemsContainer">
                <div class="form-row item-row">
                    <div class="form-group" style="flex: 2;">
                        <select name="items[0][item_id]" class="form-control item-select" required>
                            <option value="">Select Item</option>
                            <?php 
                            $items->data_seek(0); // Reset pointer
                            while ($row = $items->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $row['item_id']; ?>" data-price="<?php echo $row['unit_price']; ?>">
                                <?php echo htmlspecialchars($row['item_name']); ?> ($<?php echo number_format($row['unit_price'], 2); ?>)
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
            </div>
            <button type="button" id="addItem" class="btn btn-secondary mt-2"><i class="fas fa-plus"></i> Add Item</button>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Create Order</button>
            <a href="purchase_orders.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let itemCount = 1;
    
    // Add new item row
    document.getElementById('addItem').addEventListener('click', function() {
        const newRow = document.createElement('div');
        newRow.className = 'form-row item-row mt-2';
        newRow.innerHTML = `
            <div class="form-group" style="flex: 2;">
                <select name="items[${itemCount}][item_id]" class="form-control item-select" required>
                    <option value="">Select Item</option>
                    <?php 
                    $items->data_seek(0); // Reset pointer
                    while ($row = $items->fetch_assoc()): 
                    ?>
                    <option value="<?php echo $row['item_id']; ?>" data-price="<?php echo $row['unit_price']; ?>">
                        <?php echo htmlspecialchars($row['item_name']); ?> ($<?php echo number_format($row['unit_price'], 2); ?>)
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