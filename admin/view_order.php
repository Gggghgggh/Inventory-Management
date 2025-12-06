<?php
$page_title = "View Purchase Order";
require_once '../includes/header.php';

if (!isset($_GET['id'])) {
    header("Location: purchase_orders.php");
    exit;
}

$id = (int)$_GET['id'];
$order = $conn->query("
    SELECT po.*, s.name AS supplier_name, s.contact_person, s.phone, s.email, u.name AS user_name
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.supplier_id
    JOIN users u ON po.user_id = u.id
    WHERE po.po_id = $id
")->fetch_assoc();

if (!$order) {
    header("Location: purchase_orders.php");
    exit;
}

$items = $conn->query("
    SELECT poi.*, i.item_name, i.unit_price
    FROM purchase_order_items poi
    JOIN inventory i ON poi.item_id = i.item_id
    WHERE poi.po_id = $id
");

// Calculate total
$total = 0;
while ($item = $items->fetch_assoc()) {
    $total += $item['quantity'] * $item['price'];
}
$items->data_seek(0); // Reset pointer
?>

<div class="table-container">
    <div class="table-header">
        <h3>Purchase Order #<?php echo $order['po_id']; ?></h3>
        <div>
            <span class="badge <?php 
                echo $order['status'] == 'received' ? 'badge-success' : 
                     ($order['status'] == 'approved' ? 'badge-primary' : 
                     ($order['status'] == 'pending' ? 'badge-warning' : 'badge-danger')); 
            ?>">
                <?php echo ucfirst($order['status']); ?>
            </span>
        </div>
    </div>
    
    <div class="form-container">
        <div class="form-row">
            <div class="form-group">
                <label>Supplier</label>
                <p><?php echo htmlspecialchars($order['supplier_name']); ?></p>
            </div>
            
            <div class="form-group">
                <label>Contact Person</label>
                <p><?php echo htmlspecialchars($order['contact_person']); ?></p>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Phone</label>
                <p><?php echo htmlspecialchars($order['phone']); ?></p>
            </div>
            
            <div class="form-group">
                <label>Email</label>
                <p><?php echo htmlspecialchars($order['email']); ?></p>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Created By</label>
                <p><?php echo htmlspecialchars($order['user_name']); ?></p>
            </div>
            
            <div class="form-group">
                <label>Date Created</label>
                <p><?php echo date('M d, Y h:i A', strtotime($order['created_at'])); ?></p>
            </div>
        </div>
    </div>
    
    <h4>Order Items</h4>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Price</th>
                <th>Current Price</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $items->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td>$<?php echo number_format($row['price'], 2); ?></td>
                <td>$<?php echo number_format($row['quantity'] * $row['price'], 2); ?></td>
                <td>$<?php echo number_format($row['unit_price'], 2); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Total</th>
                <th colspan="2">$<?php echo number_format($total, 2); ?></th>
            </tr>
        </tfoot>
    </table>
    
    <div class="actions">
        <a href="purchase_orders.php" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Back to Orders</a>
        <?php if ($order['status'] == 'pending'): ?>
            <a href="edit_order.php?id=<?php echo $order['po_id']; ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit Order</a>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>