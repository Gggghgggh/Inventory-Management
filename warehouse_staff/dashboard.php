<?php
require_once 'includes/header.php';

// Check if user is warehouse staff
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin', 'inventory_manager', 'warehouse_staff'];
if (!in_array($user_role, $allowed_roles)) {
    header('Location: index.php');
    exit();
}

// Get comprehensive stats for warehouse dashboard
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM purchase_orders WHERE status = 'approved') as pending_receiving,
        (SELECT COUNT(*) FROM inventory WHERE quantity < 10) as low_stock,
        (SELECT COUNT(*) FROM damages_returns WHERE type = 'damage' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as recent_damages,
        (SELECT COUNT(*) FROM damages_returns WHERE type = 'return' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as recent_returns,
        (SELECT COUNT(*) FROM purchase_orders WHERE status = 'received' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as weekly_receiving,
        (SELECT SUM(quantity * price) FROM purchase_order_items poi 
         JOIN purchase_orders po ON poi.po_id = po.po_id 
         WHERE po.status = 'received' AND po.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as weekly_value,
        (SELECT COUNT(*) FROM transactions WHERE type = 'stock_out' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as weekly_sales,
        (SELECT COUNT(*) FROM inventory WHERE quantity = 0) as out_of_stock
")->fetch_assoc();

// Get low stock items for quick view
$low_stock_items = $conn->query("
    SELECT item_name, quantity, unit_price 
    FROM inventory 
    WHERE quantity < 10 
    ORDER BY quantity ASC 
    LIMIT 5
");

// Get today's receiving activity
$today_receiving = $conn->query("
    SELECT po.po_id, po.created_at, s.name as supplier_name, 
           COUNT(poi.poi_id) as item_count, SUM(poi.quantity) as total_quantity
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.supplier_id
    JOIN purchase_order_items poi ON po.po_id = poi.po_id
    WHERE po.status = 'received' AND DATE(po.created_at) = CURDATE()
    GROUP BY po.po_id
    ORDER BY po.created_at DESC
    LIMIT 5
");

// Get urgent alerts
$alerts = [];
if ($stats['low_stock'] > 0) {
    $alerts[] = [
        'type' => 'warning',
        'message' => $stats['low_stock'] . ' items are low on stock',
        'link' => 'inventory.php?filter=low_stock'
    ];
}
if ($stats['out_of_stock'] > 0) {
    $alerts[] = [
        'type' => 'danger',
        'message' => $stats['out_of_stock'] . ' items are out of stock',
        'link' => 'inventory_check.php'
    ];
}
if ($stats['pending_receiving'] > 0) {
    $alerts[] = [
        'type' => 'info',
        'message' => $stats['pending_receiving'] . ' orders ready for receiving',
        'link' => 'purchase_orders.php?status=approved'
    ];
}
?>

<div class="dashboard-header">
    <h1><i class="fas fa-warehouse"></i> Warehouse Dashboard</h1>
    <div class="current-time">
        <i class="fas fa-clock"></i> <?php echo date('l, F j, Y - g:i A'); ?>
    </div>
</div>

<!-- Quick Stats -->
<div class="stats-grid">
    <div class="stat-card card-primary">
        <div class="card-content">
            <div class="stat-icon">
                <i class="fas fa-truck-loading"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['pending_receiving']; ?></h3>
                <p>Orders to Receive</p>
                <small>Ready for processing</small>
            </div>
        </div>
        <a href="purchase_orders.php?status=approved" class="card-action">
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    
    <div class="stat-card card-danger">
        <div class="card-content">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['low_stock']; ?></h3>
                <p>Low Stock Items</p>
                <small>Below 10 units</small>
            </div>
        </div>
        <a href="inventory_check.php" class="card-action">
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    
    <div class="stat-card card-warning">
        <div class="card-content">
            <div class="stat-icon">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['recent_damages']; ?></h3>
                <p>Recent Damages</p>
                <small>Last 7 days</small>
            </div>
        </div>
        <a href="damages_returns.php" class="card-action">
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    
    <div class="stat-card card-success">
        <div class="card-content">
            <div class="stat-icon">
                <i class="fas fa-undo-alt"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['recent_returns']; ?></h3>
                <p>Recent Returns</p>
                <small>Last 7 days</small>
            </div>
        </div>
        <a href="damages_returns.php" class="card-action">
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    
    <div class="stat-card card-info">
        <div class="card-content">
            <div class="stat-icon">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['weekly_receiving']; ?></h3>
                <p>Orders Received</p>
                <small>This week</small>
            </div>
        </div>
        <a href="purchase_orders.php?status=received" class="card-action">
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    
    <div class="stat-card card-secondary">
        <div class="card-content">
            <div class="stat-icon">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $stats['out_of_stock']; ?></h3>
                <p>Out of Stock</p>
                <small>Zero quantity items</small>
            </div>
        </div>
        <a href="inventory.php?filter=out_of_stock" class="card-action">
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>

<!-- Alerts Section -->
<?php if (!empty($alerts)): ?>
<div class="alerts-section">
    <h3><i class="fas fa-bell"></i> Urgent Alerts</h3>
    <div class="alerts-grid">
        <?php foreach ($alerts as $alert): ?>
        <div class="alert alert-<?php echo $alert['type']; ?>">
            <div class="alert-content">
                <i class="fas fa-<?php echo $alert['type'] === 'danger' ? 'exclamation-triangle' : 'info-circle'; ?>"></i>
                <span><?php echo $alert['message']; ?></span>
            </div>
            <a href="<?php echo $alert['link']; ?>" class="alert-action">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Quick Actions -->
<div class="quick-actions">
    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
    <div class="actions-grid">
        <a href="purchase_orders.php?status=approved" class="action-card">
            <div class="action-icon">
                <i class="fas fa-clipboard-check"></i>
            </div>
            <div class="action-info">
                <h4>Receive Orders</h4>
                <p>Process incoming shipments</p>
            </div>
        </a>
        
        <a href="inventory_check.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div class="action-info">
                <h4>Inventory Check</h4>
                <p>Update stock counts</p>
            </div>
        </a>
        
        <a href="damages_returns.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="action-info">
                <h4>Report Damage</h4>
                <p>Record damaged items</p>
            </div>
        </a>
        
        <a href="inventory.php" class="action-card">
            <div class="action-icon">
                <i class="fas fa-boxes"></i>
            </div>
            <div class="action-info">
                <h4>View Inventory</h4>
                <p>Browse all items</p>
            </div>
        </a>
    </div>
</div>

<!-- Main Content Grid -->
<div class="dashboard-grid">
    <!-- Today's Receiving -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-truck"></i> Today's Receiving</h3>
            <a href="purchase_orders.php?status=received">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="card-body">
            <?php if ($today_receiving->num_rows > 0): ?>
            <div class="data-list">
                <?php while ($row = $today_receiving->fetch_assoc()): ?>
                <div class="data-item">
                    <div class="item-main">
                        <strong>PO-<?php echo str_pad($row['po_id'], 5, '0', STR_PAD_LEFT); ?></strong>
                        <span><?php echo htmlspecialchars($row['supplier_name']); ?></span>
                    </div>
                    <div class="item-meta">
                        <span><?php echo $row['item_count']; ?> items</span>
                        <span><?php echo $row['total_quantity']; ?> units</span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="no-data">
                <i class="fas fa-clipboard-check"></i>
                <p>No receiving activity today</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Low Stock Items -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-exclamation-circle"></i> Critical Low Stock</h3>
            <a href="inventory_check.php">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="card-body">
            <?php if ($low_stock_items->num_rows > 0): ?>
            <div class="data-list">
                <?php while ($item = $low_stock_items->fetch_assoc()): ?>
                <div class="data-item critical-item">
                    <div class="item-main">
                        <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                        <span>USD <?php echo number_format($item['unit_price'], 2); ?></span>
                    </div>
                    <div class="item-meta">
                        <span class="stock-warning"><?php echo $item['quantity']; ?> left</span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="no-data">
                <i class="fas fa-check-circle"></i>
                <p>No critical low stock items</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Damages/Returns -->
    <div class="dashboard-card">
        <div class="card-header">
            <h3><i class="fas fa-times-circle"></i> Recent Issues</h3>
            <a href="damages_returns.php">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="card-body">
            <?php
            $recent_issues = $conn->query("
                SELECT dr.*, i.item_name, u.name as reported_by
                FROM damages_returns dr
                JOIN inventory i ON dr.item_id = i.item_id
                JOIN users u ON dr.user_id = u.id
                ORDER BY dr.created_at DESC
                LIMIT 5
            ");
            ?>
            <?php if ($recent_issues->num_rows > 0): ?>
            <div class="data-list">
                <?php while ($row = $recent_issues->fetch_assoc()): ?>
                <div class="data-item">
                    <div class="item-main">
                        <strong><?php echo htmlspecialchars($row['item_name']); ?></strong>
                        <span class="badge badge-<?php echo $row['type'] == 'damage' ? 'danger' : 'warning'; ?>">
                            <?php echo ucfirst($row['type']); ?>
                        </span>
                    </div>
                    <div class="item-meta">
                        <span><?php echo $row['quantity']; ?> units</span>
                        <span><?php echo htmlspecialchars($row['reported_by']); ?></span>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="no-data">
                <i class="fas fa-check"></i>
                <p>No recent damages or returns</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    /* Dashboard Header */
    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .dashboard-header h1 {
        margin: 0;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .current-time {
        color: #6c757d;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        border-left: 4px solid;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.5), transparent);
    }
    
    .card-primary { border-left-color: #4361ee; }
    .card-danger { border-left-color: #dc3545; }
    .card-warning { border-left-color: #ffc107; }
    .card-success { border-left-color: #28a745; }
    .card-info { border-left-color: #17a2b8; }
    .card-secondary { border-left-color: #6c757d; }
    
    .card-content {
        display: flex;
        align-items: center;
        gap: 15px;
        flex: 1;
    }
    
    .stat-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    
    .card-primary .stat-icon { background: rgba(67, 97, 238, 0.1); color: #4361ee; }
    .card-danger .stat-icon { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
    .card-warning .stat-icon { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
    .card-success .stat-icon { background: rgba(40, 167, 69, 0.1); color: #28a745; }
    .card-info .stat-icon { background: rgba(23, 162, 184, 0.1); color: #17a2b8; }
    .card-secondary .stat-icon { background: rgba(108, 117, 125, 0.1); color: #6c757d; }
    
    .stat-info h3 {
        font-size: 1.8rem;
        margin: 0;
        color: #2c3e50;
        font-weight: 700;
    }
    
    .stat-info p {
        margin: 5px 0 0;
        color: #495057;
        font-weight: 600;
    }
    
    .stat-info small {
        color: #6c757d;
        font-size: 0.8rem;
    }
    
    .card-action {
        color: #6c757d;
        text-decoration: none;
        padding: 8px;
        border-radius: 6px;
        transition: all 0.2s;
    }
    
    .card-action:hover {
        background: #f8f9fa;
        color: #4361ee;
    }
    
    /* Alerts Section */
    .alerts-section {
        margin-bottom: 30px;
    }
    
    .alerts-section h3 {
        margin-bottom: 15px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alerts-grid {
        display: grid;
        gap: 10px;
    }
    
    .alert {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 15px 20px;
        border-radius: 8px;
        border-left: 4px solid;
    }
    
    .alert-warning { background: rgba(255, 193, 7, 0.1); border-left-color: #ffc107; }
    .alert-danger { background: rgba(220, 53, 69, 0.1); border-left-color: #dc3545; }
    .alert-info { background: rgba(23, 162, 184, 0.1); border-left-color: #17a2b8; }
    
    .alert-content {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
    }
    
    .alert-action {
        color: inherit;
        text-decoration: none;
        padding: 5px;
        border-radius: 4px;
        transition: all 0.2s;
    }
    
    .alert-action:hover {
        background: rgba(255, 255, 255, 0.3);
    }
    
    /* Quick Actions */
    .quick-actions {
        margin-bottom: 30px;
    }
    
    .quick-actions h3 {
        margin-bottom: 15px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .action-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        text-decoration: none;
        color: inherit;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        transition: all 0.3s ease;
        border: 1px solid #e9ecef;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .action-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        border-color: #4361ee;
        text-decoration: none;
        color: inherit;
    }
    
    .action-icon {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        background: rgba(67, 97, 238, 0.1);
        color: #4361ee;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }
    
    .action-info h4 {
        margin: 0 0 5px;
        color: #2c3e50;
        font-size: 1rem;
    }
    
    .action-info p {
        margin: 0;
        color: #6c757d;
        font-size: 0.85rem;
    }
    
    /* Dashboard Grid */
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        gap: 20px;
    }
    
    .dashboard-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        overflow: hidden;
    }
    
    .card-header {
        padding: 20px 20px 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }
    
    .card-header h3 {
        margin: 0;
        color: #2c3e50;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .card-header a {
        color: #4361ee;
        text-decoration: none;
        font-size: 0.85rem;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .card-body {
        padding: 0 20px 20px;
    }
    
    .data-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    
    .data-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid #f8f9fa;
    }
    
    .data-item:last-child {
        border-bottom: none;
    }
    
    .critical-item {
        background: rgba(220, 53, 69, 0.03);
        margin: 0 -10px;
        padding: 12px 10px;
        border-radius: 6px;
        border: 1px solid rgba(220, 53, 69, 0.1);
    }
    
    .item-main {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    
    .item-main strong {
        color: #2c3e50;
        font-size: 0.9rem;
    }
    
    .item-main span {
        color: #6c757d;
        font-size: 0.8rem;
    }
    
    .item-meta {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .item-meta span {
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .stock-warning {
        color: #dc3545 !important;
        font-weight: 600;
    }
    
    .no-data {
        text-align: center;
        padding: 40px 20px;
        color: #6c757d;
    }
    
    .no-data i {
        font-size: 2rem;
        margin-bottom: 10px;
        opacity: 0.5;
    }
    
    .no-data p {
        margin: 0;
        font-size: 0.9rem;
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .badge-danger { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
    .badge-warning { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
    .badge-success { background: rgba(40, 167, 69, 0.1); color: #28a745; }
    
    /* Responsive */
    @media (max-width: 768px) {
        .dashboard-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
        
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
        
        .actions-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    
    @media (max-width: 576px) {
        .actions-grid {
            grid-template-columns: 1fr;
        }
        
        .stat-card {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }
        
        .card-content {
            flex-direction: column;
        }
    }
</style>

<script>
    // Update time every minute
    function updateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        };
        document.querySelector('.current-time').innerHTML = 
            `<i class="fas fa-clock"></i> ${now.toLocaleDateString('en-US', options)}`;
    }
    
    // Initial call and set interval
    updateTime();
    setInterval(updateTime, 60000);
    
    // Add animation to stats cards on load
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.stat-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            card.classList.add('fade-in');
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>