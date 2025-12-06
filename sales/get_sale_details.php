<?php
session_start();
require_once '../db_config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid sale ID');
}

$sale_id = intval($_GET['id']);

// Get sale details
$sale = $conn->query("
    SELECT s.*, c.name as customer_name, c.email, c.phone, c.address, u.name as sales_person
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    JOIN users u ON s.user_id = u.id
    WHERE s.sale_id = $sale_id
")->fetch_assoc();

if (!$sale) {
    die('Sale not found');
}

// Get sale items
$items = $conn->query("
    SELECT si.*, i.item_name, i.description
    FROM sale_items si
    JOIN inventory i ON si.item_id = i.item_id
    WHERE si.sale_id = $sale_id
    ORDER BY si.sale_item_id
");
?>

<div class="sale-details">
    <div class="receipt-header">
        <h2>Sale Receipt</h2>
        <p><strong>Sale #:</strong> S-<?php echo str_pad($sale['sale_id'], 5, '0', STR_PAD_LEFT); ?></p>
    </div>
    
    <div class="receipt-details">
        <div class="detail-row">
            <div class="detail-column">
                <h4>Customer Information</h4>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer'); ?></p>
                <?php if ($sale['customer_name']): ?>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($sale['phone'] ?? 'N/A'); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($sale['email'] ?? 'N/A'); ?></p>
                <?php endif; ?>
            </div>
            <div class="detail-column">
                <h4>Sale Information</h4>
                <p><strong>Date:</strong> <?php echo date('M d, Y h:i A', strtotime($sale['created_at'])); ?></p>
                <p><strong>Sales Person:</strong> <?php echo htmlspecialchars($sale['sales_person']); ?></p>
                <p><strong>Payment Method:</strong> <?php echo ucfirst($sale['payment_method'] ?? 'cash'); ?></p>
            </div>
        </div>
    </div>
    
    <div class="items-section">
        <h4>Items Purchased</h4>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $subtotal = 0;
                while ($item = $items->fetch_assoc()): 
                    $item_total = $item['quantity'] * $item['price'];
                    $subtotal += $item_total;
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                    <td><?php echo htmlspecialchars($item['description'] ?? 'No description'); ?></td>
                    <td><?php echo $item['quantity']; ?></td>
                    <td>$<?php echo number_format($item['price'], 2); ?></td>
                    <td>$<?php echo number_format($item_total, 2); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="4" class="text-right"><strong>Total Amount:</strong></td>
                    <td><strong>$<?php echo number_format($sale['total_amount'], 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>
    </div>
    
    <div class="summary-section">
        <p><strong>Number of Items:</strong> <?php echo $items->num_rows; ?></p>
        <p><strong>Sale Status:</strong> <span class="badge badge-success"><?php echo ucfirst($sale['status'] ?? 'completed'); ?></span></p>
    </div>
</div>

<style>
.sale-details {
    font-family: Arial, sans-serif;
}

.receipt-header {
    text-align: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid #333;
}

.receipt-header h2 {
    margin: 0 0 10px 0;
    color: #333;
}

.detail-row {
    display: flex;
    gap: 30px;
    margin-bottom: 20px;
}

.detail-column {
    flex: 1;
}

.detail-column h4 {
    margin-bottom: 10px;
    color: #4361ee;
    border-bottom: 1px solid #eee;
    padding-bottom: 5px;
}

.items-section {
    margin-bottom: 20px;
}

.items-section h4 {
    margin-bottom: 10px;
    color: #4361ee;
}

.items-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 15px;
}

.items-table th,
.items-table td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}

.items-table th {
    background-color: #f8f9fa;
    font-weight: 600;
}

.items-table tfoot {
    background-color: #f8f9fa;
}

.total-row {
    font-weight: bold;
    background-color: #e9ecef;
}

.text-right {
    text-align: right;
}

.summary-section {
    background-color: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
}

.badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
}

.badge-success {
    background-color: #d4edda;
    color: #155724;
}

@media (max-width: 768px) {
    .detail-row {
        flex-direction: column;
        gap: 15px;
    }
    
    .items-table {
        font-size: 0.9rem;
    }
    
    .items-table th,
    .items-table td {
        padding: 6px;
    }
}
</style>