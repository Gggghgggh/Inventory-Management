<?php
$page_title = "Reports & Analytics";
require_once '../includes/header.php';
require_once '../db_config.php';

// Check if user has permission to view reports
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin', 'inventory_manager'];
if (!in_array($user_role, $allowed_roles)) {
    $_SESSION['error'] = "You don't have permission to view reports.";
    header('Location: ../index.php');
    exit();
}

// Date range filter
$date_range = isset($_GET['date_range']) ? $_GET['date_range'] : '7days';
$date_condition_sales = '';
$date_condition_transactions = '';
$date_label = '';

switch ($date_range) {
    case 'today':
        $date_condition_sales = "WHERE DATE(s.created_at) = CURDATE()";
        $date_condition_transactions = "WHERE DATE(t.created_at) = CURDATE()";
        $date_label = 'Today';
        break;
    case 'yesterday':
        $date_condition_sales = "WHERE DATE(s.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $date_condition_transactions = "WHERE DATE(t.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
        $date_label = 'Yesterday';
        break;
    case '7days':
        $date_condition_sales = "WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $date_condition_transactions = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $date_label = 'Last 7 Days';
        break;
    case '30days':
        $date_condition_sales = "WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $date_condition_transactions = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        $date_label = 'Last 30 Days';
        break;
    case '90days':
        $date_condition_sales = "WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
        $date_condition_transactions = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
        $date_label = 'Last 90 Days';
        break;
    default:
        $date_condition_sales = "WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $date_condition_transactions = "WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $date_label = 'Last 7 Days';
}

// Get inventory summary
$inventory_summary = $conn->query("
    SELECT 
        COUNT(*) AS total_items,
        SUM(quantity) AS total_quantity,
        SUM(quantity * unit_price) AS total_value,
        SUM(CASE WHEN quantity < 10 THEN 1 ELSE 0 END) AS low_stock_items,
        SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock_items
    FROM inventory
")->fetch_assoc();

// Get sales summary for the selected period
$sales_summary = $conn->query("
    SELECT 
        COUNT(*) AS total_sales,
        SUM(total_amount) AS total_revenue,
        AVG(total_amount) AS avg_sale_value
    FROM sales s
    $date_condition_sales AND s.status = 'completed'
")->fetch_assoc();

// Get low stock items
$low_stock = $conn->query("
    SELECT item_name, quantity, unit_price, (quantity * unit_price) as stock_value
    FROM inventory 
    WHERE quantity < 10
    ORDER BY quantity ASC
    LIMIT 10
");

// Get recent transactions summary
$recent_transactions = $conn->query("
    SELECT 
        t.type, 
        COUNT(*) AS count,
        SUM(t.quantity) AS total_quantity
    FROM transactions t
    $date_condition_transactions
    GROUP BY t.type
    ORDER BY count DESC
");

// Get purchase order status
$po_status = $conn->query("
    SELECT status, COUNT(*) AS count
    FROM purchase_orders
    GROUP BY status
");

// Get top selling items
$top_selling = $conn->query("
    SELECT 
        i.item_name,
        SUM(si.quantity) AS total_sold,
        SUM(si.quantity * si.price) AS total_revenue
    FROM sale_items si
    JOIN sales s ON si.sale_id = s.sale_id
    JOIN inventory i ON si.item_id = i.item_id
    $date_condition_sales AND s.status = 'completed'
    GROUP BY i.item_id, i.item_name
    ORDER BY total_sold DESC
    LIMIT 5
");

// Get supplier performance
$supplier_performance = $conn->query("
    SELECT 
        s.name AS supplier_name,
        COUNT(po.po_id) AS total_orders,
        SUM(poi.quantity * poi.price) AS total_value
    FROM suppliers s
    LEFT JOIN purchase_orders po ON s.supplier_id = po.supplier_id
    LEFT JOIN purchase_order_items poi ON po.po_id = poi.po_id
    GROUP BY s.supplier_id, s.name
    ORDER BY total_value DESC
    LIMIT 5
");

// Calculate total POs for percentage
$total_po_result = $conn->query("SELECT COUNT(*) as total FROM purchase_orders");
$total_po = $total_po_result->fetch_assoc()['total'];
?>

<style>
    .stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .card {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        border-left: 4px solid #4361ee;
    }
    
    .card-inventory {
        border-left-color: #4361ee;
    }
    
    .card-sales {
        border-left-color: #28a745;
    }
    
    .card-warning {
        border-left-color: #ffc107;
    }
    
    .card-danger {
        border-left-color: #dc3545;
    }
    
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
    }
    
    .card-content h3 {
        margin: 0;
        font-size: 2rem;
        font-weight: 700;
        color: #2c3e50;
    }
    
    .card-content p {
        margin: 5px 0 0 0;
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .card-icon {
        background: #4361ee;
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }
    
    .card-sales .card-icon {
        background: #28a745;
    }
    
    .card-warning .card-icon {
        background: #ffc107;
    }
    
    .card-danger .card-icon {
        background: #dc3545;
    }
    
    .card-trend {
        font-size: 0.8rem;
        color: #28a745;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .card-trend.negative {
        color: #dc3545;
    }
    
    .table-container {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 25px;
    }
    
    .table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .table-header h3 {
        margin: 0;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .filter-form {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .form-control {
        padding: 8px 12px;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        font-size: 0.9rem;
        background: #fff;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
    }
    
    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #e9ecef;
    }
    
    th {
        background: #f8f9fa;
        font-weight: 600;
        color: #2c3e50;
    }
    
    tr:hover {
        background: #f8f9fa;
    }
    
    .badge {
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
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
    
    .badge-primary {
        background: #cce7ff;
        color: #004085;
    }
    
    .progress-container {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .progress-bar {
        flex: 1;
        background: #f1f2f6;
        height: 20px;
        border-radius: 4px;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        border-radius: 4px;
        transition: width 0.3s ease;
    }
    
    .currency {
        font-weight: 600;
        color: #28a745;
    }
    
    .row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
        margin-bottom: 25px;
    }
    
    @media (max-width: 1200px) {
        .row {
            grid-template-columns: 1fr;
        }
        
        .stats {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        }
    }
    
    @media (max-width: 768px) {
        .stats {
            grid-template-columns: 1fr;
        }
        
        .table-header {
            flex-direction: column;
            align-items: stretch;
            gap: 15px;
        }
        
        .filter-form {
            justify-content: flex-end;
        }
    }
    
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #6c757d;
    }
    
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
        opacity: 0.5;
        display: block;
    }
    
    .section-title {
        color: #2c3e50;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
</style>

<div class="table-container">
    <div class="table-header">
        <h2><i class="fas fa-chart-line"></i> Reports & Analytics</h2>
        <form method="get" action="" class="filter-form">
            <select name="date_range" class="form-control" onchange="this.form.submit()">
                <option value="today" <?php echo $date_range == 'today' ? 'selected' : ''; ?>>Today</option>
                <option value="yesterday" <?php echo $date_range == 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                <option value="7days" <?php echo $date_range == '7days' ? 'selected' : ''; ?>>Last 7 Days</option>
                <option value="30days" <?php echo $date_range == '30days' ? 'selected' : ''; ?>>Last 30 Days</option>
                <option value="90days" <?php echo $date_range == '90days' ? 'selected' : ''; ?>>Last 90 Days</option>
            </select>
        </form>
    </div>
    
    <p style="color: #6c757d; margin-bottom: 25px;">
        <i class="fas fa-info-circle"></i> Showing data for: <strong><?php echo $date_label; ?></strong>
    </p>

    <!-- Key Metrics -->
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
                    <h3><?php echo number_format($inventory_summary['total_quantity']); ?></h3>
                    <p>Total Quantity</p>
                </div>
                <div class="card-icon">
                    <i class="fas fa-box"></i>
                </div>
            </div>
        </div>
        
        <div class="card card-sales">
            <div class="card-header">
                <div class="card-content">
                    <h3>$<?php echo number_format($sales_summary['total_revenue'] ?? 0, 2); ?></h3>
                    <p>Total Revenue</p>
                </div>
                <div class="card-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
        </div>
        
        <div class="card card-warning">
            <div class="card-header">
                <div class="card-content">
                    <h3><?php echo $inventory_summary['low_stock_items']; ?></h3>
                    <p>Low Stock Items</p>
                </div>
                <div class="card-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Inventory & Sales Overview -->
    <div class="row">
        <div class="col-md-6">
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-exclamation-circle"></i> Low Stock Alert</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Quantity</th>
                            <th>Stock Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($low_stock->num_rows > 0): ?>
                            <?php while ($row = $low_stock->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['quantity'] > 5 ? 'badge-warning' : 'badge-danger'; ?>">
                                        <?php echo $row['quantity']; ?> units
                                    </span>
                                </td>
                                <td class="currency">$<?php echo number_format($row['stock_value'], 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="empty-state">
                                    <i class="fas fa-check-circle"></i>
                                    No low stock items
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-exchange-alt"></i> Recent Activity</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Transaction Type</th>
                            <th>Count</th>
                            <th>Total Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_transactions->num_rows > 0): ?>
                            <?php while ($row = $recent_transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo ucfirst(str_replace('_', ' ', $row['type'])); ?></td>
                                <td><?php echo $row['count']; ?></td>
                                <td><?php echo number_format($row['total_quantity']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    No recent activity
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Performers -->
    <div class="row">
        <div class="col-md-6">
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-star"></i> Top Selling Items</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($top_selling->num_rows > 0): ?>
                            <?php while ($row = $top_selling->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                                <td><?php echo number_format($row['total_sold']); ?></td>
                                <td class="currency">$<?php echo number_format($row['total_revenue'], 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="empty-state">
                                    <i class="fas fa-chart-bar"></i>
                                    No sales data available
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-truck"></i> Supplier Performance</h3>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Supplier</th>
                            <th>Orders</th>
                            <th>Total Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($supplier_performance->num_rows > 0): ?>
                            <?php while ($row = $supplier_performance->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                                <td><?php echo $row['total_orders']; ?></td>
                                <td class="currency">$<?php echo number_format($row['total_value'] ?? 0, 2); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="empty-state">
                                    <i class="fas fa-users"></i>
                                    No supplier data available
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Purchase Order Status -->
    <div class="table-container">
        <div class="table-header">
            <h3><i class="fas fa-clipboard-list"></i> Purchase Order Status</h3>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Count</th>
                    <th>Percentage</th>
                    <th>Progress</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($po_status->num_rows > 0): ?>
                    <?php $po_status->data_seek(0); // Reset pointer ?>
                    <?php while ($row = $po_status->fetch_assoc()): ?>
                        <?php $percentage = $total_po > 0 ? ($row['count'] / $total_po) * 100 : 0; ?>
                    <tr>
                        <td>
                            <span class="badge <?php 
                                echo $row['status'] == 'received' ? 'badge-success' : 
                                     ($row['status'] == 'approved' ? 'badge-primary' : 
                                     ($row['status'] == 'pending' ? 'badge-warning' : 'badge-danger')); 
                            ?>">
                                <?php echo ucfirst($row['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $row['count']; ?></td>
                        <td><?php echo number_format($percentage, 1); ?>%</td>
                        <td>
                            <div class="progress-container">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="
                                        width: <?php echo $percentage; ?>%;
                                        background: <?php 
                                            echo $row['status'] == 'received' ? '#28a745' : 
                                                 ($row['status'] == 'approved' ? '#007bff' : 
                                                 ($row['status'] == 'pending' ? '#ffc107' : '#dc3545')); 
                                        ?>;">
                                    </div>
                                </div>
                                <span style="font-size: 0.8rem; color: #6c757d; min-width: 40px;">
                                    <?php echo number_format($percentage, 1); ?>%
                                </span>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="empty-state">
                            <i class="fas fa-clipboard-list"></i>
                            No purchase orders found
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Add animation to progress bars
        const progressBars = document.querySelectorAll('.progress-fill');
        progressBars.forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0';
            setTimeout(() => {
                bar.style.width = width;
            }, 100);
        });
        
        // Auto-refresh data every 5 minutes
        setInterval(() => {
            // You can implement auto-refresh here if needed
            // location.reload(); // Simple refresh
        }, 300000); // 5 minutes
    });
</script>

<?php require_once '../includes/footer.php'; ?>