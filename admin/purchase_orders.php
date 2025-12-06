<?php
$page_title = "Purchase Orders";
require_once '../includes/header.php';
require_once '../db_config.php';

// Check if user has permission to view purchase orders
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin', 'inventory_manager', 'warehouse_staff'];
if (!in_array($user_role, $allowed_roles)) {
    $_SESSION['error'] = "You don't have permission to view purchase orders.";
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
$allowed_statuses = ['pending', 'approved', 'received', 'cancelled'];
if (!empty($status_filter) && !in_array($status_filter, $allowed_statuses)) {
    $status_filter = '';
}

// Build WHERE condition with prepared statement
$where_conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $where_conditions[] = "po.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Get total records for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM purchase_orders po $where_clause");
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_records = $count_stmt->get_result()->fetch_row()[0];
$count_stmt->close();

$total_pages = ceil($total_records / $limit);

// Get purchase orders data
$query = "
    SELECT po.*, s.name AS supplier_name, u.name AS user_name,
           (SELECT COUNT(*) FROM purchase_order_items WHERE po_id = po.po_id) as item_count,
           (SELECT SUM(quantity * price) FROM purchase_order_items WHERE po_id = po.po_id) as total_value
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.supplier_id
    JOIN users u ON po.user_id = u.id
    $where_clause
    ORDER BY po.created_at DESC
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
$orders = $stmt->get_result();
$stmt->close();

// Handle order status change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    // Check if user has permission to update status
    if (!in_array($user_role, ['super_admin', 'admin', 'inventory_manager'])) {
        $_SESSION['error'] = "You don't have permission to update purchase order status.";
        header("Location: purchase_orders.php");
        exit;
    }

    $po_id = (int)$_POST['po_id'];
    $status = $_POST['status'];
    
    // Validate status
    if (!in_array($status, $allowed_statuses)) {
        $_SESSION['error'] = "Invalid status selected.";
        header("Location: purchase_orders.php");
        exit;
    }

    // Get current status for logging
    $current_stmt = $conn->prepare("SELECT status FROM purchase_orders WHERE po_id = ?");
    $current_stmt->bind_param("i", $po_id);
    $current_stmt->execute();
    $current_result = $current_stmt->get_result();
    $current_order = $current_result->fetch_assoc();
    $current_stmt->close();

    if (!$current_order) {
        $_SESSION['error'] = "Purchase order not found.";
        header("Location: purchase_orders.php");
        exit;
    }

    $old_status = $current_order['status'];

    // Update status using prepared statement
    $update_stmt = $conn->prepare("UPDATE purchase_orders SET status = ? WHERE po_id = ?");
    $update_stmt->bind_param("si", $status, $po_id);
    
    if ($update_stmt->execute()) {
        // Log the action
        $user_id = $_SESSION['user_id'];
        $action = "Updated purchase order #$po_id status from $old_status to $status";
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
        $log_stmt->bind_param("is", $user_id, $action);
        $log_stmt->execute();
        $log_stmt->close();

        // If status is 'received', update inventory
        if ($status == 'received') {
            $items_stmt = $conn->prepare("SELECT * FROM purchase_order_items WHERE po_id = ?");
            $items_stmt->bind_param("i", $po_id);
            $items_stmt->execute();
            $items_result = $items_stmt->get_result();
            
            while ($item = $items_result->fetch_assoc()) {
                // Update inventory quantity
                $update_inv_stmt = $conn->prepare("UPDATE inventory SET quantity = quantity + ? WHERE item_id = ?");
                $update_inv_stmt->bind_param("ii", $item['quantity'], $item['item_id']);
                $update_inv_stmt->execute();
                $update_inv_stmt->close();
                
                // Record transaction
                $remarks = "Received from PO #$po_id";
                $trans_stmt = $conn->prepare("INSERT INTO transactions (item_id, user_id, type, quantity, remarks) VALUES (?, ?, 'stock_in', ?, ?)");
                $trans_stmt->bind_param("iiis", $item['item_id'], $_SESSION['user_id'], $item['quantity'], $remarks);
                $trans_stmt->execute();
                $trans_stmt->close();
            }
            $items_stmt->close();
        }

        $_SESSION['success'] = "Purchase order status updated successfully";
    } else {
        $_SESSION['error'] = "Error updating purchase order status: " . $conn->error;
    }
    
    $update_stmt->close();
    header("Location: purchase_orders.php");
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
        <h3><i class="fas fa-shopping-cart"></i> Purchase Orders</h3>
        <div class="header-actions">
            <form method="get" action="" class="filter-form">
                <select name="status" class="form-control" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="received" <?php echo $status_filter == 'received' ? 'selected' : ''; ?>>Received</option>
                    <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </form>
            <?php if (in_array($user_role, ['super_admin', 'admin', 'inventory_manager'])): ?>
            <a href="create_order.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create Order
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
    
    <!-- Order Statistics -->
    <div class="order-stats">
        <div class="stat-item">
            <span class="stat-number"><?php echo $total_records; ?></span>
            <span class="stat-label">Total Orders</span>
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
                <th>PO #</th>
                <th>Supplier</th>
                <th>Created By</th>
                <th>Items</th>
                <th>Total Value</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($orders->num_rows > 0): ?>
                <?php while ($row = $orders->fetch_assoc()): ?>
                <tr>
                    <td><strong>PO-<?php echo $row['po_id']; ?></strong></td>
                    <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                    <td><?php echo $row['item_count']; ?> items</td>
                    <td>USD <?php echo number_format($row['total_value'] ?? 0, 2); ?></td>
                    <td>
                        <span class="badge <?php 
                            echo $row['status'] == 'received' ? 'badge-success' : 
                                 ($row['status'] == 'approved' ? 'badge-primary' : 
                                 ($row['status'] == 'pending' ? 'badge-warning' : 'badge-danger')); 
                        ?>">
                            <?php echo ucfirst($row['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                    <td>
                        <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                            <a href="view_order.php?id=<?php echo $row['po_id']; ?>" class="btn btn-primary btn-sm" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <?php if (in_array($user_role, ['super_admin', 'admin', 'inventory_manager']) && $row['status'] == 'pending'): ?>
                                <button onclick="openModal('statusModal<?php echo $row['po_id']; ?>')" class="btn btn-warning btn-sm" title="Update Status">
                                    <i class="fas fa-edit"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                
                <!-- Status Update Modal -->
                <div id="statusModal<?php echo $row['po_id']; ?>" class="modal">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>Update Order Status</h3>
                            <button class="close-modal" onclick="closeModal('statusModal<?php echo $row['po_id']; ?>')">&times;</button>
                        </div>
                        <div class="modal-body">
                            <form method="post">
                                <input type="hidden" name="po_id" value="<?php echo $row['po_id']; ?>">
                                <div class="form-group">
                                    <label><strong>Current Status:</strong> 
                                        <span class="badge <?php 
                                            echo $row['status'] == 'received' ? 'badge-success' : 
                                                 ($row['status'] == 'approved' ? 'badge-primary' : 
                                                 ($row['status'] == 'pending' ? 'badge-warning' : 'badge-danger')); 
                                        ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </label>
                                    <select name="status" class="form-control" required>
                                        <option value="approved">Approved</option>
                                        <option value="received">Received</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                    <small style="color: #6c757d; margin-top: 5px; display: block;">
                                        <i class="fas fa-info-circle"></i> 
                                        Changing to "Received" will automatically update inventory stock levels.
                                    </small>
                                </div>
                                <div class="form-group" style="display: flex; gap: 10px;">
                                    <button type="submit" name="update_status" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Status
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal<?php echo $row['po_id']; ?>')">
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
                    <td colspan="8" style="text-align: center; padding: 40px; color: #6c757d;">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px; display: block; opacity: 0.5;"></i>
                        No purchase orders found.
                        <?php if (empty($status_filter)): ?>
                            <br><a href="create_order.php" class="btn btn-primary" style="margin-top: 15px;">Create Your First Order</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>">
                <i class="fas fa-chevron-left"></i>
            </a>
        <?php endif; ?>
        
        <?php 
        // Show page numbers with ellipsis for many pages
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        if ($start_page > 1) {
            echo '<a href="?page=1&status=' . urlencode($status_filter) . '">1</a>';
            if ($start_page > 2) echo '<span style="padding: 8px 12px;">...</span>';
        }
        
        for ($i = $start_page; $i <= $end_page; $i++): ?>
            <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>>
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        
        if ($end_page < $total_pages) {
            if ($end_page < $total_pages - 1) echo '<span style="padding: 8px 12px;">...</span>';
            echo '<a href="?page=' . $total_pages . '&status=' . urlencode($status_filter) . '">' . $total_pages . '</a>';
        }
        ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>">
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
                    if (!confirm('Are you sure you want to cancel this purchase order? This action cannot be undone.')) {
                        e.preventDefault();
                        return false;
                    }
                } else if (status === 'received') {
                    if (!confirm('Mark this order as received? This will update inventory stock levels automatically.')) {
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