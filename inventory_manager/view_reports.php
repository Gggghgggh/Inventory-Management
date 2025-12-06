<?php
$page_title = "Reports";
require_once 'includes/header.php';

// Get inventory summary
$inventory_summary = $conn->query("
    SELECT 
        COUNT(*) AS total_items,
        SUM(quantity) AS total_quantity,
        SUM(quantity * unit_price) AS total_value
    FROM inventory
")->fetch_assoc();

// Get low stock items
$low_stock = $conn->query("
    SELECT item_name, quantity 
    FROM inventory 
    WHERE quantity < 10
    ORDER BY quantity ASC
    LIMIT 5
");

// Get recent transactions
$recent_transactions = $conn->query("
    SELECT t.type, COUNT(*) AS count
    FROM transactions t
    WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY t.type
");

// Get purchase order status
$po_status = $conn->query("
    SELECT status, COUNT(*) AS count
    FROM purchase_orders
    GROUP BY status
");
?>

<div class="stats">
    <div class="card card-inventory">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $inventory_summary['total_items']; ?></h3>
                <p>Total Items</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-boxes"></i>
            </div>
        </div>
    </div>
    
    <div class="card card-inventory">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $inventory_summary['total_quantity']; ?></h3>
                <p>Total Quantity</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-box"></i>
            </div>
        </div>
    </div>
    
    <div class="card card-inventory">
        <div class="card-header">
            <div class="card-content">
                <h3>$<?php echo number_format($inventory_summary['total_value'], 2); ?></h3>
                <p>Total Inventory Value</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="table-container">
            <div class="table-header">
                <h3>Low Stock Items</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $low_stock->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                        <td>
                            <span class="badge <?php echo $row['quantity'] > 5 ? 'badge-warning' : 'badge-danger'; ?>">
                                <?php echo $row['quantity']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="table-container">
            <div class="table-header">
                <h3>Recent Transactions (7 days)</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $recent_transactions->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo ucfirst(str_replace('_', ' ', $row['type'])); ?></td>
                        <td><?php echo $row['count']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h3>Purchase Order Status</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th>Count</th>
                <th>Percentage</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total_po = $po_status->num_rows;
            $po_status->data_seek(0); // Reset pointer
            while ($row = $po_status->fetch_assoc()): 
                $percentage = ($row['count'] / $total_po) * 100;
            ?>
            <tr>
                <td><?php echo ucfirst($row['status']); ?></td>
                <td><?php echo $row['count']; ?></td>
                <td>
                    <div style="background: #f1f2f6; height: 20px; border-radius: 4px;">
                        <div style="background: <?php 
                            echo $row['status'] == 'received' ? '#28a745' : 
                                 ($row['status'] == 'approved' ? '#007bff' : 
                                 ($row['status'] == 'pending' ? '#ffc107' : '#dc3545')); 
                        ?>; width: <?php echo $percentage; ?>%; height: 100%; border-radius: 4px;"></div>
                    </div>
                    <?php echo number_format($percentage, 1); ?>%
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>