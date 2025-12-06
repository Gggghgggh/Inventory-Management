<?php
$page_title = "Supplier Orders";
require_once '../includes/header.php';

// Check if supplier ID is provided
if (!isset($_GET['id'])) {
    header("Location: manage_suppliers.php");
    exit;
}

$supplier_id = (int)$_GET['id'];

// Get supplier details
$supplier = $conn->query("
    SELECT * FROM suppliers 
    WHERE supplier_id = $supplier_id
")->fetch_assoc();

if (!$supplier) {
    header("Location: manage_suppliers.php");
    exit;
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter by status
$status_filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';
$status_condition = $status_filter ? "AND po.status = '$status_filter'" : '';

// Get total records for pagination
$total_records = $conn->query("
    SELECT COUNT(*) 
    FROM purchase_orders po
    WHERE po.supplier_id = $supplier_id $status_condition
")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get purchase orders data
$orders = $conn->query("
    SELECT po.*, u.name AS user_name 
    FROM purchase_orders po
    JOIN users u ON po.user_id = u.id
    WHERE po.supplier_id = $supplier_id $status_condition
    ORDER BY po.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Purchase Orders for <?php echo htmlspecialchars($supplier['name']); ?></h3>
        <div>
            <form method="get" action="" style="display: inline-block;">
                <input type="hidden" name="id" value="<?php echo $supplier_id; ?>">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                    <option value="received" <?php echo $status_filter == 'received' ? 'selected' : ''; ?>>Received</option>
                    <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </form>
            <a href="create_order.php?supplier_id=<?php echo $supplier_id; ?>" class="btn btn-primary"><i class="fas fa-plus"></i> New Order</a>
        </div>
    </div>
    
    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
    </div>
    <?php endif; ?>
    
    <div class="supplier-info">
        <div class="form-row">
            <div class="form-group">
                <label>Contact Person</label>
                <p><?php echo htmlspecialchars($supplier['contact_person']); ?></p>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <p><?php echo htmlspecialchars($supplier['phone']); ?></p>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Email</label>
                <p><?php echo htmlspecialchars($supplier['email']); ?></p>
            </div>
            <div class="form-group">
                <label>Address</label>
                <p><?php echo htmlspecialchars($supplier['address']); ?></p>
            </div>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>PO #</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Date</th>
                <th>Total Items</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $orders->fetch_assoc()): 
                // Get item count for this order
                $item_count = $conn->query("
                    SELECT COUNT(*) 
                    FROM purchase_order_items 
                    WHERE po_id = {$row['po_id']}
                ")->fetch_row()[0];
            ?>
            <tr>
                <td><?php echo $row['po_id']; ?></td>
                <td>
                    <span class="badge <?php 
                        echo $row['status'] == 'received' ? 'badge-success' : 
                             ($row['status'] == 'approved' ? 'badge-primary' : 
                             ($row['status'] == 'pending' ? 'badge-warning' : 'badge-danger')); 
                    ?>">
                        <?php echo ucfirst($row['status']); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                <td><?php echo $item_count; ?></td>
                <td>
                    <a href="view_order.php?id=<?php echo $row['po_id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-eye"></i></a>
                    <?php if ($row['status'] == 'pending'): ?>
                        <a href="edit_order.php?id=<?php echo $row['po_id']; ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?id=<?php echo $supplier_id; ?>&page=<?php echo $page - 1; ?>&status=<?php echo urlencode($status_filter); ?>">&laquo;</a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?id=<?php echo $supplier_id; ?>&page=<?php echo $i; ?>&status=<?php echo urlencode($status_filter); ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?id=<?php echo $supplier_id; ?>&page=<?php echo $page + 1; ?>&status=<?php echo urlencode($status_filter); ?>">&raquo;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <div class="actions">
        <a href="manage_suppliers.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to Suppliers</a>
    </div>
</div>

<style>
.supplier-info {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}
.supplier-info .form-group {
    margin-bottom: 0;
}
.supplier-info p {
    margin: 0;
    padding: 5px 0;
    color: var(--dark);
}
</style>

<?php require_once '../includes/footer.php'; ?>