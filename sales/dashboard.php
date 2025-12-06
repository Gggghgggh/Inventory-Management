<?php
require_once 'includes/header.php';

// Get sales stats
$today_sales = $conn->query("
    SELECT COUNT(*) as count, SUM(total_amount) as amount 
    FROM sales 
    WHERE DATE(created_at) = CURDATE()
")->fetch_assoc();

$month_sales = $conn->query("
    SELECT COUNT(*) as count, SUM(total_amount) as amount 
    FROM sales 
    WHERE MONTH(created_at) = MONTH(CURDATE()) 
    AND YEAR(created_at) = YEAR(CURDATE())
")->fetch_assoc();

$top_items = $conn->query("
    SELECT i.item_name, SUM(si.quantity) as total_quantity, SUM(si.quantity * si.price) as total_value
    FROM sale_items si
    JOIN inventory i ON si.item_id = i.item_id
    JOIN sales s ON si.sale_id = s.sale_id
    WHERE s.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY i.item_id
    ORDER BY total_quantity DESC
    LIMIT 5
");
?>

<div class="stats">
    <div class="card card-success">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $today_sales['count']; ?></h3>
                <p>Today's Sales</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-shopping-bag"></i>
            </div>
        </div>
    </div>
    
    <div class="card card-primary">
        <div class="card-header">
            <div class="card-content">
                <h3>$<?php echo number_format($today_sales['amount'] ?? 0, 2); ?></h3>
                <p>Today's Revenue</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-dollar-sign"></i>
            </div>
        </div>
    </div>
    
    <div class="card card-info">
        <div class="card-header">
            <div class="card-content">
                <h3>$<?php echo number_format($month_sales['amount'] ?? 0, 2); ?></h3>
                <p>Monthly Revenue</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
    </div>
</div>

<div class="table-container mt-4">
    <div class="table-header">
        <h3>Top Selling Items (Last 30 Days)</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Quantity Sold</th>
                <th>Total Revenue</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($item = $top_items->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                <td><?php echo $item['total_quantity']; ?></td>
                <td>$<?php echo number_format($item['total_value'], 2); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<div class="table-container mt-4">
    <div class="table-header">
        <h3>Recent Sales</h3>
        <a href="sales_history.php">View All <i class="fas fa-arrow-right"></i></a>
    </div>
    <?php
    $sales = $conn->query("
        SELECT s.*, c.name as customer_name, u.name as sales_person
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.customer_id
        JOIN users u ON s.user_id = u.id
        ORDER BY s.created_at DESC
        LIMIT 5
    ");
    ?>
    <table>
        <thead>
            <tr>
                <th>Sale #</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Total</th>
                <th>Sales Person</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($sale = $sales->fetch_assoc()): 
                $item_count = $conn->query("
                    SELECT COUNT(*) as count 
                    FROM sale_items 
                    WHERE sale_id = {$sale['sale_id']}
                ")->fetch_assoc()['count'];
            ?>
            <tr>
                <td>S-<?php echo str_pad($sale['sale_id'], 5, '0', STR_PAD_LEFT); ?></td>
                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                <td><?php echo $item_count; ?></td>
                <td>$<?php echo number_format($sale['total_amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($sale['sales_person']); ?></td>
                <td><?php echo date('M d, Y h:i A', strtotime($sale['created_at'])); ?></td>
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
    
    .card-success::before {
        background: var(--success);
    }
    
    .card-primary::before {
        background: var(--primary);
    }
    
    .card-info::before {
        background: var(--info);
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
    
    .card-success .card-icon {
        background: rgba(76, 201, 240, 0.1);
        color: var(--success);
    }
    
    .card-primary .card-icon {
        background: rgba(67, 97, 238, 0.1);
        color: var(--primary);
    }
    
    .card-info .card-icon {
        background: rgba(23, 162, 184, 0.1);
        color: var(--info);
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