<?php
$page_title = "Sales";
require_once '../includes/header.php';
require_once '../db_config.php';

// Check if user has permission to view sales
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin', 'sales', 'inventory_manager'];
if (!in_array($user_role, $allowed_roles)) {
    $_SESSION['error'] = "You don't have permission to view sales.";
    header('Location: ../index.php');
    exit();
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page); // Ensure page is at least 1
$offset = ($page - 1) * $limit;

// Filter by status
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$allowed_statuses = ['completed', 'pending', 'cancelled'];
if (!empty($status_filter) && !in_array($status_filter, $allowed_statuses)) {
    $status_filter = '';
}

// Filter by payment method
$payment_filter = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';
$allowed_payments = ['cash', 'card', 'transfer', 'other'];
if (!empty($payment_filter) && !in_array($payment_filter, $allowed_payments)) {
    $payment_filter = '';
}

// Build WHERE condition with prepared statement
$where_conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $where_conditions[] = "s.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($payment_filter)) {
    $where_conditions[] = "s.payment_method = ?";
    $params[] = $payment_filter;
    $types .= 's';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Get total records for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM sales s $where_clause");
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_row()[0];
$count_stmt->close();

$total_pages = ceil($total_records / $limit);

// Get sales data
$query = "
    SELECT 
        s.sale_id,
        s.total_amount,
        s.payment_method,
        s.status,
        s.created_at,
        c.name as customer_name,
        c.phone as customer_phone,
        u.name as sales_person,
        COUNT(si.sale_item_id) as item_count
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    JOIN users u ON s.user_id = u.id
    LEFT JOIN sale_items si ON s.sale_id = si.sale_id
    $where_clause
    GROUP BY s.sale_id
    ORDER BY s.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($query);
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$sales = $stmt->get_result();
$stmt->close();

// Handle sale status change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    // Check if user has permission to update status
    if (!in_array($user_role, ['super_admin', 'admin', 'sales'])) {
        $_SESSION['error'] = "You don't have permission to update sale status.";
        header("Location: sales.php");
        exit;
    }

    $sale_id = (int)$_POST['sale_id'];
    $status = $_POST['status'];
    
    // Validate status
    if (!in_array($status, $allowed_statuses)) {
        $_SESSION['error'] = "Invalid status selected.";
        header("Location: sales.php");
        exit;
    }

    // Get current status for logging
    $current_stmt = $conn->prepare("SELECT status FROM sales WHERE sale_id = ?");
    $current_stmt->bind_param("i", $sale_id);
    $current_stmt->execute();
    $current_result = $current_stmt->get_result();
    $current_sale = $current_result->fetch_assoc();
    $current_stmt->close();

    if (!$current_sale) {
        $_SESSION['error'] = "Sale not found.";
        header("Location: sales.php");
        exit;
    }

    $old_status = $current_sale['status'];

    // Update status using prepared statement
    $update_stmt = $conn->prepare("UPDATE sales SET status = ? WHERE sale_id = ?");
    $update_stmt->bind_param("si", $status, $sale_id);
    
    if ($update_stmt->execute()) {
        // Log the action
        $user_id = $_SESSION['user_id'];
        $action = "Updated sale #$sale_id status from $old_status to $status";
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
        $log_stmt->bind_param("is", $user_id, $action);
        $log_stmt->execute();
        $log_stmt->close();

        $_SESSION['success'] = "Sale status updated successfully";
    } else {
        $_SESSION['error'] = "Error updating sale status: " . $conn->error;
    }
    
    $update_stmt->close();
    header("Location: sales.php");
    exit;
}
?>

<style>
    .table-container {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }
    
    .table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #e9ecef;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .table-header h3 {
        margin: 0;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .header-actions {
        display: flex;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }
    
    .filter-form {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .form-control {
        padding: 10px 15px;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        font-size: 0.95rem;
        transition: all 0.3s ease;
        background: #fff;
    }
    
    .form-control:focus {
        border-color: #4361ee;
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
        gap: 8px;
    }
    
    .btn-primary {
        background: #4361ee;
        color: white;
    }
    
    .btn-primary:hover {
        background: #3a56d4;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-sm {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
    
    .btn-warning {
        background: #ffc107;
        color: #212529;
    }
    
    .btn-warning:hover {
        background: #e0a800;
        color: #212529;
    }
    
    .btn-success {
        background: #28a745;
        color: white;
    }
    
    .btn-success:hover {
        background: #218838;
        color: white;
    }
    
    .btn-danger {
        background: #dc3545;
        color: white;
    }
    
    .btn-danger:hover {
        background: #c82333;
        color: white;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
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
        position: sticky;
        top: 0;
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
        letter-spacing: 0.5px;
    }
    
    .badge-success {
        background: #d4edda;
        color: #155724;
    }
    
    .badge-primary {
        background: #cce7ff;
        color: #004085;
    }
    
    .badge-warning {
        background: #fff3cd;
        color: #856404;
    }
    
    .badge-danger {
        background: #f8d7da;
        color: #721c24;
    }
    
    .badge-info {
        background: #d1ecf1;
        color: #0c5460;
    }
    
    .payment-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 500;
    }
    
    .payment-cash {
        background: #e8f5e8;
        color: #2e7d32;
    }
    
    .payment-card {
        background: #e3f2fd;
        color: #1565c0;
    }
    
    .payment-transfer {
        background: #f3e5f5;
        color: #7b1fa2;
    }
    
    .payment-other {
        background: #fff3e0;
        color: #ef6c00;
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        border-left: 4px solid transparent;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border-left-color: #28a745;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left-color: #dc3545;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
    }
    
    .pagination {
        display: flex;
        justify-content: center;
        gap: 5px;
        margin-top: 20px;
    }
    
    .pagination a {
        padding: 8px 12px;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        text-decoration: none;
        color: #4361ee;
        transition: all 0.3s ease;
    }
    
    .pagination a:hover {
        background: #4361ee;
        color: white;
    }
    
    .pagination a.active {
        background: #4361ee;
        color: white;
        border-color: #4361ee;
    }
    
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
    }
    
    .modal-content {
        background: white;
        margin: 5% auto;
        padding: 0;
        border-radius: 12px;
        width: 90%;
        max-width: 500px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }
    
    .modal-header {
        padding: 20px 25px;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
        color: #2c3e50;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6c757d;
    }
    
    .close-modal:hover {
        color: #2c3e50;
    }
    
    .modal-body {
        padding: 25px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #2c3e50;
    }
    
    .order-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
        gap: 10px;
        margin-bottom: 20px;
    }
    
    .stat-item {
        text-align: center;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    
    .stat-number {
        font-size: 1.2rem;
        font-weight: 700;
        color: #4361ee;
        display: block;
    }
    
    .stat-label {
        font-size: 0.8rem;
        color: #6c757d;
        margin-top: 5px;
    }
    
    @media (max-width: 768px) {
        .table-header {
            flex-direction: column;
            align-items: stretch;
        }
        
        .header-actions {
            justify-content: space-between;
        }
        
        table {
            font-size: 0.9rem;
        }
        
        th, td {
            padding: 8px 10px;
        }
    }
</style>

<div class="table-container">
    <div class="table-header">
        <h3><i class="fas fa-shopping-cart"></i> Sales</h3>
        <div class="header-actions">
            <form method="get" action="" class="filter-form">
                <select name="status" class="form-control" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
                <select name="payment_method" class="form-control" onchange="this.form.submit()">
                    <option value="">All Payments</option>
                    <option value="cash" <?php echo $payment_filter == 'cash' ? 'selected' : ''; ?>>Cash</option>
                    <option value="card" <?php echo $payment_filter == 'card' ? 'selected' : ''; ?>>Card</option>
                    <option value="transfer" <?php echo $payment_filter == 'transfer' ? 'selected' : ''; ?>>Transfer</option>
                    <option value="other" <?php echo $payment_filter == 'other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </form>
            <?php if (in_array($user_role, ['super_admin', 'admin', 'sales'])): ?>
            <a href="create_sale.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> New Sale
            </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <!-- Sales Statistics -->
    <div class="order-stats">
        <div class="stat-item">
            <span class="stat-number"><?php echo $total_records; ?></span>
            <span class="stat-label">Total Sales</span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo $limit; ?></span>
            <span class="stat-label">Per Page</span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo $page; ?></span>
            <span class="stat-label">Current Page</span>
        </div>
        <div class="stat-item">
            <span class="stat-number"><?php echo $total_pages; ?></span>
            <span class="stat-label">Total Pages</span>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Sale #</th>
                <th>Customer</th>
                <th>Sales Person</th>
                <th>Items</th>
                <th>Total Amount</th>
                <th>Payment Method</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($sales->num_rows > 0): ?>
                <?php while ($row = $sales->fetch_assoc()): ?>
                <tr>
                    <td><strong>#<?php echo $row['sale_id']; ?></strong></td>
                    <td>
                        <div>
                            <div style="font-weight: 500;"><?php echo htmlspecialchars($row['customer_name'] ?: 'Walk-in Customer'); ?></div>
                            <?php if ($row['customer_phone']): ?>
                            <div style="font-size: 0.8rem; color: #6c757d;"><?php echo $row['customer_phone']; ?></div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($row['sales_person']); ?></td>
                    <td><?php echo $row['item_count']; ?> items</td>
                    <td><strong>USD <?php echo number_format($row['total_amount'], 2); ?></strong></td>
                    <td>
                        <span class="payment-badge payment-<?php echo $row['payment_method']; ?>">
                            <i class="fas fa-<?php 
                                echo $row['payment_method'] == 'cash' ? 'money-bill' : 
                                     ($row['payment_method'] == 'card' ? 'credit-card' : 
                                     ($row['payment_method'] == 'transfer' ? 'exchange-alt' : 'shopping-bag')); 
                            ?>"></i>
                            <?php echo ucfirst($row['payment_method']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?php 
                            echo $row['status'] == 'completed' ? 'badge-success' : 
                                 ($row['status'] == 'pending' ? 'badge-warning' : 'badge-danger'); 
                        ?>">
                            <?php echo ucfirst($row['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                    <td>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <a href="view_sale.php?id=<?php echo $row['sale_id']; ?>" class="btn btn-primary btn-sm" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="print_receipt.php?id=<?php echo $row['sale_id']; ?>" class="btn btn-info btn-sm" title="Print Receipt" target="_blank">
                                <i class="fas fa-print"></i>
                            </a>
                            <?php if (in_array($user_role, ['super_admin', 'admin', 'sales']) && $row['status'] == 'pending'): ?>
                                <button onclick="openModal('statusModal<?php echo $row['sale_id']; ?>')" class="btn btn-warning btn-sm" title="Update Status">
                                    <i class="fas fa-edit"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                
                <!-- Status Update Modal -->
                <div id="statusModal<?php echo $row['sale_id']; ?>" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>Update Sale Status</h3>
                            <button class="close-modal" onclick="closeModal('statusModal<?php echo $row['sale_id']; ?>')">&times;</button>
                        </div>
                        <div class="modal-body">
                            <form method="post">
                                <input type="hidden" name="sale_id" value="<?php echo $row['sale_id']; ?>">
                                <div class="form-group">
                                    <label><strong>Current Status:</strong> 
                                        <span class="badge <?php 
                                            echo $row['status'] == 'completed' ? 'badge-success' : 
                                                 ($row['status'] == 'pending' ? 'badge-warning' : 'badge-danger'); 
                                        ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </label>
                                    <select name="status" class="form-control" required>
                                        <option value="completed">Completed</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                    <small style="color: #6c757d; margin-top: 5px; display: block;">
                                        <i class="fas fa-info-circle"></i> 
                                        Changing to "Completed" will finalize the sale. Changing to "Cancelled" will reverse inventory changes.
                                    </small>
                                </div>
                                <div class="form-group" style="display: flex; gap: 10px;">
                                    <button type="submit" name="update_status" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Status
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal<?php echo $row['sale_id']; ?>')">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" style="text-align: center; padding: 40px; color: #6c757d;">
                        <i class="fas fa-shopping-cart" style="font-size: 3rem; margin-bottom: 15px; display: block; opacity: 0.5;"></i>
                        No sales found.
                        <?php if (empty($status_filter) && empty($payment_filter)): ?>
                            <br><a href="create_sale.php" class="btn btn-primary" style="margin-top: 15px;">Create Your First Sale</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>&payment_method=<?php echo urlencode($payment_filter); ?>">
                <i class="fas fa-chevron-left"></i>
            </a>
        <?php endif; ?>
        
        <?php 
        // Show page numbers with ellipsis for many pages
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1) {
            echo '<a href="?page=1&status=' . urlencode($status_filter) . '&payment_method=' . urlencode($payment_filter) . '">1</a>';
            if ($start_page > 2) echo '<span style="padding: 8px 12px;">...</span>';
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): ?>
            <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>&payment_method=<?php echo urlencode($payment_filter); ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>>
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        
        <?php if ($end_page < $total_pages): ?>
            <?php if ($end_page < $total_pages - 1) echo '<span style="padding: 8px 12px;">...</span>'; ?>
            <a href="?page=<?php echo $total_pages; ?>&status=<?php echo urlencode($status_filter); ?>&payment_method=<?php echo urlencode($payment_filter); ?>"><?php echo $total_pages; ?></a>
        <?php endif; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>&payment_method=<?php echo urlencode($payment_filter); ?>">
                <i class="fas fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<script>
    // Modal functions
    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
        document.body.style.overflow = 'hidden';
    }
    
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        document.body.style.overflow = 'auto';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        const modals = document.getElementsByClassName('modal');
        for (let modal of modals) {
            if (event.target === modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        }
    }
    
    // Keyboard shortcuts
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const modals = document.getElementsByClassName('modal');
            for (let modal of modals) {
                if (modal.style.display === 'block') {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            }
        }
    });
    
    // Confirm status changes
    document.addEventListener('DOMContentLoaded', function() {
        const statusForms = document.querySelectorAll('form[method="post"]');
        statusForms.forEach(form => {
            form.addEventListener('submit', function(e) {
                const status = this.querySelector('select[name="status"]').value;
                if (status === 'cancelled') {
                    if (!confirm('Are you sure you want to cancel this sale? This action will reverse inventory changes and cannot be undone.')) {
                        e.preventDefault();
                        return false;
                    }
                }
                return true;
            });
        });
    });
</script>

<?php require_once '../includes/footer.php'; ?>