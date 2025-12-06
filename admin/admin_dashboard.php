<?php
require '../db_config.php';
require_once '../includes/header.php';

// Check if user is admin
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin'];
if (!in_array($user_role, $allowed_roles)) {
    header('Location: ../index.php');
    exit();
}

// Set page title for header
$page_title = "Admin Dashboard";

// Fetch comprehensive stats
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM inventory) as total_items,
        (SELECT COUNT(*) FROM inventory WHERE quantity < 10) as low_stock,
        (SELECT COUNT(*) FROM suppliers) as total_suppliers,
        (SELECT COUNT(*) FROM customers) as total_customers,
        (SELECT COUNT(*) FROM purchase_orders WHERE status = 'approved') as pending_orders,
        (SELECT COUNT(*) FROM support_tickets WHERE status = 'open') as open_tickets,
        (SELECT COUNT(*) FROM customer_complaints WHERE status = 'open') as open_complaints,
        (SELECT SUM(total_amount) FROM sales WHERE DATE(created_at) = CURDATE()) as today_sales,
        (SELECT COUNT(*) FROM sales WHERE DATE(created_at) = CURDATE()) as today_orders,
        (SELECT SUM(quantity * unit_price) FROM inventory) as inventory_value,
        (SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at) = CURDATE()) as today_activities
")->fetch_assoc();

// Fetch system health metrics (fixed queries)
$system_health = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM inventory WHERE quantity = 0) as out_of_stock,
        (SELECT COUNT(*) FROM purchase_orders WHERE status = 'pending') as pending_approvals,
        (SELECT COUNT(*) FROM damages_returns WHERE DATE(created_at) >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as recent_issues,
        (SELECT COUNT(*) FROM knowledge_base_articles) as knowledge_articles
")->fetch_assoc();

// Fetch today's sales value (handle NULL case)
$today_sales_value = $stats['today_sales'] ?: 0;

// Fetch latest users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");

// Fetch latest inventory items
$items = $conn->query("SELECT * FROM inventory ORDER BY created_at DESC LIMIT 5");

// Fetch latest transactions
$transactions = $conn->query("
    SELECT t.*, i.item_name, u.name AS user_name
    FROM transactions t
    JOIN inventory i ON t.item_id = i.item_id
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC
    LIMIT 5
");

// Fetch recent system activities
$activities = $conn->query("
    SELECT al.*, u.name as user_name
    FROM audit_logs al
    JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 5
");

// Get user role distribution
$role_distribution = $conn->query("
    SELECT role, COUNT(*) as count 
    FROM users 
    GROUP BY role
");
?>

<style>
    /* Dashboard Header */
    .dashboard-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding: 20px 0;
        border-bottom: 1px solid #e9ecef;
    }
    
    .dashboard-header h1 {
        margin: 0;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.8rem;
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
    .card-success { border-left-color: #28a745; }
    .card-warning { border-left-color: #ffc107; }
    .card-danger { border-left-color: #dc3545; }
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
    .card-success .stat-icon { background: rgba(40, 167, 69, 0.1); color: #28a745; }
    .card-warning .stat-icon { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
    .card-danger .stat-icon { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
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
    
    /* System Health */
    .system-health {
        margin-bottom: 30px;
    }
    
    .system-health h3 {
        margin-bottom: 15px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.3rem;
    }
    
    .health-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .health-item {
        background: white;
        padding: 15px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        text-align: center;
        border: 1px solid #e9ecef;
    }
    
    .health-item.critical {
        border-color: #dc3545;
        background: rgba(220, 53, 69, 0.02);
    }
    
    .health-value {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .health-label {
        font-size: 0.8rem;
        color: #6c757d;
    }
    
    .critical .health-value {
        color: #dc3545;
    }
    
    /* Dashboard Grid */
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .dashboard-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        overflow: hidden;
        height: fit-content;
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
        font-size: 1.3rem;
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
    
    /* Role Distribution */
    .role-distribution {
        margin-bottom: 30px;
    }
    
    .role-distribution h3 {
        margin-bottom: 15px;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.3rem;
    }
    
    .role-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
    }
    
    .role-item {
        background: white;
        padding: 15px;
        border-radius: 8px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
        text-align: center;
        border-left: 4px solid;
    }
    
    .role-super_admin { border-left-color: #4361ee; }
    .role-admin { border-left-color: #28a745; }
    .role-inventory_manager { border-left-color: #ffc107; }
    .role-warehouse_staff { border-left-color: #17a2b8; }
    .role-sales { border-left-color: #6c757d; }
    .role-support { border-left-color: #6610f2; }
    
    .role-value {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 5px;
    }
    
    .role-label {
        font-size: 0.8rem;
        color: #6c757d;
        text-transform: capitalize;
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
    
    .badge-success { background: rgba(40, 167, 69, 0.1); color: #28a745; }
    .badge-warning { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
    .badge-danger { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
    .badge-info { background: rgba(23, 162, 184, 0.1); color: #17a2b8; }
    .badge-primary { background: rgba(67, 97, 238, 0.1); color: #4361ee; }
    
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
        
        .health-grid {
            grid-template-columns: 1fr 1fr;
        }
        
        .role-grid {
            grid-template-columns: 1fr 1fr;
        }
    }
    
    @media (max-width: 576px) {
        .actions-grid {
            grid-template-columns: 1fr;
        }
        
        .health-grid {
            grid-template-columns: 1fr;
        }
        
        .role-grid {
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

    /* Animation for cards */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .fade-in {
        animation: fadeInUp 0.6s ease-out;
    }
</style>

<!-- Dashboard Content -->
<div class="dashboard-content">
    <div class="dashboard-header">
        <h1><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
        <div class="current-time">
            <i class="fas fa-clock"></i> <span id="currentTime"><?php echo date('l, F j, Y - g:i A'); ?></span>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="stats-grid">
        <div class="stat-card card-primary">
            <div class="card-content">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Total Users</p>
                    <small>System Users</small>
                </div>
            </div>
            <a href="manage_users.php" class="card-action">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="stat-card card-success">
            <div class="card-content">
                <div class="stat-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_items']; ?></h3>
                    <p>Inventory Items</p>
                    <small>Total Products</small>
                </div>
            </div>
            <a href="manage_inventory.php" class="card-action">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="stat-card card-warning">
            <div class="card-content">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['low_stock']; ?></h3>
                    <p>Low Stock Items</p>
                    <small>Need Reordering</small>
                </div>
            </div>
            <a href="manage_inventory.php?filter=low_stock" class="card-action">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="stat-card card-danger">
            <div class="card-content">
                <div class="stat-icon">
                    <i class="fas fa-truck-loading"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['pending_orders']; ?></h3>
                    <p>Pending Orders</p>
                    <small>Awaiting Receiving</small>
                </div>
            </div>
            <a href="purchase_orders.php?status=approved" class="card-action">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="stat-card card-info">
            <div class="card-content">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['today_orders']; ?></h3>
                    <p>Today's Orders</p>
                    <small>Sales Today</small>
                </div>
            </div>
            <a href="sales.php" class="card-action">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <div class="stat-card card-secondary">
            <div class="card-content">
                <div class="stat-icon">
                    <i class="fas fa-life-ring"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['open_tickets']; ?></h3>
                    <p>Open Tickets</p>
                    <small>Support Requests</small>
                </div>
            </div>
            <a href="support_tickets.php" class="card-action">
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>

    <!-- User Role Distribution -->
    <div class="role-distribution">
        <h3><i class="fas fa-user-friends"></i> User Role Distribution</h3>
        <div class="role-grid">
            <?php while ($role = $role_distribution->fetch_assoc()): ?>
            <div class="role-item role-<?php echo $role['role']; ?>">
                <div class="role-value"><?php echo $role['count']; ?></div>
                <div class="role-label"><?php echo str_replace('_', ' ', $role['role']); ?></div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- System Health -->
    <div class="system-health">
        <h3><i class="fas fa-heartbeat"></i> System Health</h3>
        <div class="health-grid">
            <div class="health-item <?php echo $system_health['out_of_stock'] > 0 ? 'critical' : ''; ?>">
                <div class="health-value"><?php echo $system_health['out_of_stock']; ?></div>
                <div class="health-label">Out of Stock</div>
            </div>
            <div class="health-item">
                <div class="health-value"><?php echo $system_health['pending_approvals']; ?></div>
                <div class="health-label">Pending Approvals</div>
            </div>
            <div class="health-item">
                <div class="health-value"><?php echo $system_health['recent_issues']; ?></div>
                <div class="health-label">Recent Issues</div>
            </div>
            <div class="health-item">
                <div class="health-value"><?php echo $system_health['knowledge_articles']; ?></div>
                <div class="health-label">Knowledge Articles</div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
        <div class="actions-grid">
            <a href="manage_users.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-user-cog"></i>
                </div>
                <div class="action-info">
                    <h4>Manage Users</h4>
                    <p>Add, edit, or remove users</p>
                </div>
            </a>
            
            <a href="manage_inventory.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="action-info">
                    <h4>Manage Inventory</h4>
                    <p>Update product information</p>
                </div>
            </a>
            
            <a href="purchase_orders.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="action-info">
                    <h4>Purchase Orders</h4>
                    <p>Approve or manage orders</p>
                </div>
            </a>
            
            <a href="view_reports.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="action-info">
                    <h4>View Reports</h4>
                    <p>Analytics and insights</p>
                </div>
            </a>
        </div>
    </div>

    <!-- Dashboard Grid -->
    <div class="dashboard-grid">
        <!-- Recent Users -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-users"></i> Recent Users</h3>
                <a href="manage_users.php">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <?php if ($users->num_rows > 0): ?>
                <div class="data-list">
                    <?php while ($row = $users->fetch_assoc()): ?>
                    <div class="data-item">
                        <div class="item-main">
                            <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                            <span><?php echo htmlspecialchars($row['email']); ?></span>
                        </div>
                        <div class="item-meta">
                            <span class="badge badge-<?php 
                                echo $row['role'] === 'admin' || $row['role'] === 'super_admin' ? 'success' : 
                                     ($row['role'] === 'inventory_manager' ? 'warning' : 'info'); 
                            ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $row['role'])); ?>
                            </span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-users"></i>
                    <p>No users found</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Inventory -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-box-open"></i> Recent Inventory</h3>
                <a href="manage_inventory.php">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <?php if ($items->num_rows > 0): ?>
                <div class="data-list">
                    <?php while ($row = $items->fetch_assoc()): ?>
                    <div class="data-item">
                        <div class="item-main">
                            <strong><?php echo htmlspecialchars($row['item_name']); ?></strong>
                            <span>USD <?php echo number_format($row['unit_price'], 2); ?></span>
                        </div>
                        <div class="item-meta">
                            <span><?php echo $row['quantity']; ?> units</span>
                            <span class="badge badge-<?php 
                                echo $row['quantity'] > 20 ? 'success' : 
                                     ($row['quantity'] > 10 ? 'warning' : 'danger'); 
                            ?>">
                                <?php echo $row['quantity'] > 20 ? 'In Stock' : 
                                      ($row['quantity'] > 10 ? 'Low' : 'Critical'); ?>
                            </span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-box-open"></i>
                    <p>No inventory items</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Recent Activities</h3>
                <a href="audit_logs.php">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <?php if ($activities->num_rows > 0): ?>
                <div class="data-list">
                    <?php while ($row = $activities->fetch_assoc()): ?>
                    <div class="data-item">
                        <div class="item-main">
                            <strong><?php echo htmlspecialchars($row['user_name']); ?></strong>
                            <span><?php echo substr($row['action'], 0, 50); ?><?php echo strlen($row['action']) > 50 ? '...' : ''; ?></span>
                        </div>
                        <div class="item-meta">
                            <span><?php echo date('H:i', strtotime($row['created_at'])); ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-history"></i>
                    <p>No recent activities</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-exchange-alt"></i> Recent Transactions</h3>
                <a href="transactions.php">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <?php if ($transactions->num_rows > 0): ?>
                <div class="data-list">
                    <?php while ($row = $transactions->fetch_assoc()): ?>
                    <div class="data-item">
                        <div class="item-main">
                            <strong><?php echo htmlspecialchars($row['item_name']); ?></strong>
                            <span><?php echo htmlspecialchars($row['user_name']); ?></span>
                        </div>
                        <div class="item-meta">
                            <span><?php echo $row['quantity']; ?></span>
                            <span class="badge badge-<?php echo $row['type'] === 'stock_in' ? 'success' : 'danger'; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $row['type'])); ?>
                            </span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-exchange-alt"></i>
                    <p>No recent transactions</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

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
        document.getElementById('currentTime').textContent = now.toLocaleDateString('en-US', options);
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

<?php require_once '../includes/footer.php'; ?>