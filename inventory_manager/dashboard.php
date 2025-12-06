<?php
require_once 'includes/header.php';

// Get inventory stats
$low_stock = $conn->query("SELECT COUNT(*) FROM inventory WHERE quantity < 10")->fetch_row()[0];
$out_of_stock = $conn->query("SELECT COUNT(*) FROM inventory WHERE quantity = 0")->fetch_row()[0];
$pending_orders = $conn->query("SELECT COUNT(*) FROM purchase_orders WHERE status = 'pending'")->fetch_row()[0];
$total_inventory_value = $conn->query("SELECT SUM(quantity * unit_price) FROM inventory")->fetch_row()[0];
?>

<div class="stats">
    <div class="card card-warning">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $low_stock; ?></h3>
                <p>Low Stock Items</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
    </div>
    
    <div class="card card-danger">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $out_of_stock; ?></h3>
                <p>Out of Stock</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-times-circle"></i>
            </div>
        </div>
    </div>
    
    <div class="card card-info">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $pending_orders; ?></h3>
                <p>Pending Orders</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-clipboard-list"></i>
            </div>
        </div>
    </div>
    
    <div class="card card-success">
        <div class="card-header">
            <div class="card-content">
                <h3>$<?php echo number_format($total_inventory_value, 2); ?></h3>
                <p>Total Inventory Value</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h3>Recent Inventory Changes</h3>
        <a href="inventory_audit.php">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <?php
    $changes = $conn->query("
        SELECT t.*, i.item_name, u.name as user_name 
        FROM transactions t
        JOIN inventory i ON t.item_id = i.item_id
        JOIN users u ON t.user_id = u.id
        ORDER BY t.created_at DESC
        LIMIT 5
    ");
    ?>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>User</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $changes->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                <td>
                    <span class="badge <?php 
                        echo $row['type'] == 'stock_in' ? 'badge-success' : 
                             ($row['type'] == 'stock_out' ? 'badge-primary' : 'badge-warning');
                    ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $row['type'])); ?>
                    </span>
                </td>
                <td><?php echo $row['quantity']; ?></td>
                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="table-container mt-4">
    <div class="table-header">
        <h3>Recent Alerts</h3>
        <a href="#">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <?php
    $alerts = $conn->query("
        SELECT a.*, i.item_name 
        FROM alerts a
        JOIN inventory i ON a.item_id = i.item_id
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    ?>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Message</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $alerts->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                <td><?php echo htmlspecialchars($row['message']); ?></td>
                <td>
                    <span class="badge <?php echo $row['status'] == 'unread' ? 'badge-warning' : 'badge-success'; ?>">
                        <?php echo ucfirst($row['status']); ?>
                    </span>
                </td>
                <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<style>
    /* Stats Cards */
    .stats {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }
    
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
    }
    
    .card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
    }
    
    .card-warning::before {
        background: var(--warning);
    }
    
    .card-danger::before {
        background: var(--danger);
    }
    
    .card-info::before {
        background: var(--info);
    }
    
    .card-success::before {
        background: var(--success);
    }
    
    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 15px;
    }
    
    .card-icon {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    
    .card-warning .card-icon {
        background: rgba(248, 150, 30, 0.1);
        color: var(--warning);
    }
    
    .card-danger .card-icon {
        background: rgba(247, 37, 133, 0.1);
        color: var(--danger);
    }
    
    .card-info .card-icon {
        background: rgba(23, 162, 184, 0.1);
        color: var(--info);
    }
    
    .card-success .card-icon {
        background: rgba(76, 201, 240, 0.1);
        color: var(--success);
    }
    
    .card-content h3 {
        font-size: 1.8rem;
        margin: 0;
        color: var(--dark);
    }
    
    .card-content p {
        margin: 5px 0 0;
        color: var(--gray);
        font-size: 0.9rem;
    }
    
    /* Tables */
    .table-container {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }
    
    .table-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 15px;
    }
    
    .table-header h3 {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
        margin: 0;
    }
    
    .table-header a {
        color: var(--primary);
        text-decoration: none;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
    }
    
    .table-header a i {
        margin-left: 5px;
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
    
    .badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .badge-success {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
    }
    
    .badge-warning {
        background: rgba(255, 193, 7, 0.1);
        color: #ffc107;
    }
    
    .badge-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
    }
    
    .badge-info {
        background: rgba(23, 162, 184, 0.1);
        color: #17a2b8;
    }
    
    .badge-primary {
        background: rgba(67, 97, 238, 0.1);
        color: var(--primary);
    }
    
    .mt-4 {
        margin-top: 1.5rem;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .stats {
            grid-template-columns: 1fr 1fr;
        }
    }
    
    @media (max-width: 576px) {
        .stats {
            grid-template-columns: 1fr;
        }
    }
</style>

<script>
    // Toggle sidebar
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const main = document.getElementById('main');
        sidebar.classList.toggle('closed');
        main.classList.toggle('full');
        
        // Save state to localStorage
        const isClosed = sidebar.classList.contains('closed');
        localStorage.setItem('sidebarClosed', isClosed);
    }
    
    // Check saved state on page load
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarClosed = localStorage.getItem('sidebarClosed') === 'true';
        if (sidebarClosed) {
            document.getElementById('sidebar').classList.add('closed');
            document.getElementById('main').classList.add('full');
        }
    });
</script>

<?php require_once 'includes/footer.php'; ?>