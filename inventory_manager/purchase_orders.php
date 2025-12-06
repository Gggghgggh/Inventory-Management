<?php
require_once 'includes/header.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter by status
$status_filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';
$status_condition = $status_filter ? "WHERE po.status = '$status_filter'" : '';

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM purchase_orders po $status_condition")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get purchase orders data
$orders = $conn->query("
    SELECT po.*, s.name AS supplier_name, u.name AS user_name 
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.supplier_id
    JOIN users u ON po.user_id = u.id
    $status_condition
    ORDER BY po.created_at DESC
    LIMIT $limit OFFSET $offset
");

// Handle order status change
if (isset($_POST['update_status'])) {
    $po_id = (int)$_POST['po_id'];
    $status = $conn->real_escape_string($_POST['status']);
    
    $conn->query("UPDATE purchase_orders SET status = '$status' WHERE po_id = $po_id");
    
    // If status is 'received', update inventory
    if ($status == 'received') {
        $items = $conn->query("SELECT * FROM purchase_order_items WHERE po_id = $po_id");
        while ($item = $items->fetch_assoc()) {
            $conn->query("UPDATE inventory SET quantity = quantity + {$item['quantity']} WHERE item_id = {$item['item_id']}");
            
            // Record transaction
            $conn->query("
                INSERT INTO transactions (item_id, user_id, type, quantity, remarks)
                VALUES ({$item['item_id']}, {$_SESSION['user_id']}, 'stock_in', {$item['quantity']}, 'Received from PO #$po_id')
            ");
        }
    }
    
    $_SESSION['message'] = "Purchase order status updated successfully";
    header("Location: purchase_orders.php");
    exit;
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Purchase Orders</h3>
        <div>
            <form method="get" action="" style="display: inline-block; margin-right: 10px;">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="received" <?php echo $status_filter == 'received' ? 'selected' : ''; ?>>Received</option>
                    <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </form>
            <a href="create_order.php" class="btn btn-primary"><i class="fas fa-plus"></i> Create Order</a>
        </div>
    </div>
    
    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
    </div>
    <?php endif; ?>
    
    <table>
        <thead>
            <tr>
                <th>PO #</th>
                <th>Supplier</th>
                <th>Created By</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $orders->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['po_id']; ?></td>
                <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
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
                    <a href="view_order.php?id=<?php echo $row['po_id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-eye"></i></a>
                    <?php if ($row['status'] == 'pending'): ?>
                        <button onclick="openModal('statusModal<?php echo $row['po_id']; ?>')" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></button>
                    <?php endif; ?>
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
                                <label>Current Status: <?php echo ucfirst($row['status']); ?></label>
                                <select name="status" class="form-control" required>
                                    <option value="approved">Approved</option>
                                    <option value="received">Received</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>">&laquo;</a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>">&raquo;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>