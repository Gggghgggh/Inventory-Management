<?php
require_once 'includes/header.php';

// Check if user is warehouse staff
$user_role = $_SESSION['user_role'] ?? '';
if ($user_role !== 'warehouse_staff') {
    header('Location: ../index.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['receive_order'])) {
        $po_id = intval($_POST['po_id']);
        $user_id = $_SESSION['user_id'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update order status to received
            $update_sql = "UPDATE purchase_orders SET status = 'received' WHERE po_id = $po_id";
            if (!$conn->query($update_sql)) {
                throw new Exception("Error updating order status: " . $conn->error);
            }
            
            // Update inventory for each item in the order
            $items = $conn->query("SELECT poi.*, i.item_name, i.quantity as current_stock 
                                  FROM purchase_order_items poi 
                                  JOIN inventory i ON poi.item_id = i.item_id 
                                  WHERE poi.po_id = $po_id");
            
            $received_items = [];
            while ($item = $items->fetch_assoc()) {
                $item_id = $item['item_id'];
                $quantity = $item['quantity'];
                $price = $item['price'];
                
                // Update inventory quantity
                $update_inventory = "UPDATE inventory SET quantity = quantity + $quantity WHERE item_id = $item_id";
                if (!$conn->query($update_inventory)) {
                    throw new Exception("Error updating inventory: " . $conn->error);
                }
                
                // Record transaction
                $remarks = "Received from PO-" . str_pad($po_id, 5, '0', STR_PAD_LEFT);
                $transaction_sql = "INSERT INTO transactions (item_id, user_id, type, quantity, remarks) 
                                   VALUES ($item_id, $user_id, 'stock_in', $quantity, '$remarks')";
                if (!$conn->query($transaction_sql)) {
                    throw new Exception("Error recording transaction: " . $conn->error);
                }
                
                $received_items[] = [
                    'name' => $item['item_name'],
                    'quantity' => $quantity,
                    'price' => $price,
                    'previous_stock' => $item['current_stock'],
                    'new_stock' => $item['current_stock'] + $quantity
                ];
            }
            
            // Log the action
            $conn->query("INSERT INTO audit_logs (user_id, action) 
                         VALUES ($user_id, 'Received purchase order #$po_id')");
            
            $conn->commit();
            
            // Store success data for display
            $_SESSION['receipt_data'] = [
                'po_id' => $po_id,
                'items' => $received_items,
                'timestamp' => date('Y-m-d H:i:s')
            ];
            
            $success = "Order received and inventory updated successfully!";
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}

// Get counts for different statuses
$counts = $conn->query("
    SELECT 
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as received,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        COUNT(*) as total
    FROM purchase_orders
")->fetch_assoc();

// Get filter parameter
$status_filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : 'approved';

// Build query based on filter
$where_conditions = [];
if ($status_filter !== 'all') {
    $where_conditions[] = "po.status = '$status_filter'";
}

$where_clause = empty($where_conditions) ? '' : 'WHERE ' . implode(' AND ', $where_conditions);

// Get purchase orders
$orders = $conn->query("
    SELECT po.*, s.name as supplier_name, s.contact_person, s.phone as supplier_phone,
           COUNT(poi.poi_id) as item_count,
           SUM(poi.quantity * poi.price) as total_value,
           u.name as created_by
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.supplier_id
    LEFT JOIN purchase_order_items poi ON po.po_id = poi.po_id
    LEFT JOIN users u ON po.user_id = u.id
    $where_clause
    GROUP BY po.po_id
    ORDER BY 
        CASE 
            WHEN po.status = 'approved' THEN 1
            WHEN po.status = 'pending' THEN 2
            ELSE 3 
        END,
        po.created_at DESC
");

// Get order details for modal if order_id is provided
$order_details = null;
if (isset($_GET['view_order_id'])) {
    $order_id = intval($_GET['view_order_id']);
    $result = $conn->query("
        SELECT po.*, s.name as supplier_name, s.contact_person, s.phone, s.email, s.address,
               u.name as created_by
        FROM purchase_orders po
        JOIN suppliers s ON po.supplier_id = s.supplier_id
        LEFT JOIN users u ON po.user_id = u.id
        WHERE po.po_id = $order_id
    ");
    $order_details = $result->fetch_assoc();
}
?>

<div class="table-container">
    <div class="table-header">
        <h3><i class="fas fa-clipboard-list"></i> Purchase Orders</h3>
        <div class="header-stats">
            <div class="stat-card">
                <div class="stat-value"><?php echo $counts['approved']; ?></div>
                <div class="stat-label">Ready to Receive</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $counts['received']; ?></div>
                <div class="stat-label">Received</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $counts['pending']; ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
        <?php if (isset($_SESSION['receipt_data'])): ?>
        <a href="javascript:void(0)" onclick="showReceiptModal()" class="btn btn-sm btn-outline-success ml-3">
            <i class="fas fa-receipt"></i> View Receipt
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Status Filter -->
    <div class="filter-section">
        <div class="filter-tabs">
            <a href="?status=approved" class="filter-tab <?php echo $status_filter === 'approved' ? 'active' : ''; ?>">
                <i class="fas fa-check-circle"></i> Ready to Receive
                <span class="badge badge-primary"><?php echo $counts['approved']; ?></span>
            </a>
            <a href="?status=received" class="filter-tab <?php echo $status_filter === 'received' ? 'active' : ''; ?>">
                <i class="fas fa-clipboard-check"></i> Received
                <span class="badge badge-success"><?php echo $counts['received']; ?></span>
            </a>
            <a href="?status=pending" class="filter-tab <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">
                <i class="fas fa-clock"></i> Pending
                <span class="badge badge-warning"><?php echo $counts['pending']; ?></span>
            </a>
            <a href="?status=all" class="filter-tab <?php echo $status_filter === 'all' ? 'active' : ''; ?>">
                <i class="fas fa-list"></i> All Orders
                <span class="badge badge-info"><?php echo $counts['total']; ?></span>
            </a>
        </div>
    </div>
    
    <?php if ($orders->num_rows == 0): ?>
    <div class="no-data">
        <i class="fas fa-clipboard-list fa-3x"></i>
        <h4>No Purchase Orders</h4>
        <p>
            <?php if ($status_filter === 'approved'): ?>
            No orders are ready to be received at the moment.
            <?php elseif ($status_filter === 'received'): ?>
            No orders have been received yet.
            <?php elseif ($status_filter === 'pending'): ?>
            No pending orders found.
            <?php else: ?>
            No purchase orders found.
            <?php endif; ?>
        </p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>PO Number</th>
                    <th>Supplier</th>
                    <th>Items</th>
                    <th>Total Value</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Order Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $orders->fetch_assoc()): ?>
                <tr>
                    <td>
                        <strong>PO-<?php echo str_pad($order['po_id'], 5, '0', STR_PAD_LEFT); ?></strong>
                    </td>
                    <td>
                        <div class="supplier-info">
                            <strong><?php echo htmlspecialchars($order['supplier_name']); ?></strong>
                            <?php if ($order['contact_person']): ?>
                            <small class="text-muted">Contact: <?php echo htmlspecialchars($order['contact_person']); ?></small>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-info"><?php echo $order['item_count']; ?> items</span>
                    </td>
                    <td>
                        <strong>USD <?php echo number_format($order['total_value'] ?? 0, 2); ?></strong>
                    </td>
                    <td>
                        <span class="badge badge-<?php 
                            switch($order['status']) {
                                case 'approved': echo 'success'; break;
                                case 'pending': echo 'warning'; break;
                                case 'received': echo 'info'; break;
                                case 'cancelled': echo 'danger'; break;
                                default: echo 'secondary';
                            }
                        ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($order['created_by']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                    <td>
                        <div class="action-buttons">
                            <button class="btn btn-sm btn-primary" onclick="showOrderDetails(<?php echo $order['po_id']; ?>)">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <?php if ($order['status'] === 'approved'): ?>
                            <form method="POST" class="receive-form">
                                <input type="hidden" name="po_id" value="<?php echo $order['po_id']; ?>">
                                <button type="submit" name="receive_order" class="btn btn-sm btn-success" 
                                        onclick="return confirmReceive(<?php echo $order['po_id']; ?>)">
                                    <i class="fas fa-check"></i> Receive
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Order Details Modal -->
<div class="modal" id="orderModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-file-invoice"></i> Purchase Order Details</h3>
            <button class="close-modal" onclick="hideModal('orderModal')">&times;</button>
        </div>
        <div class="modal-body" id="orderDetails">
            <?php if ($order_details): ?>
            <div class="order-details">
                <div class="order-header">
                    <div class="row">
                        <div class="col">
                            <h4>PO-<?php echo str_pad($order_details['po_id'], 5, '0', STR_PAD_LEFT); ?></h4>
                            <p class="text-muted">Created: <?php echo date('F j, Y g:i A', strtotime($order_details['created_at'])); ?></p>
                        </div>
                        <div class="col text-right">
                            <span class="badge badge-<?php 
                                switch($order_details['status']) {
                                    case 'approved': echo 'success'; break;
                                    case 'pending': echo 'warning'; break;
                                    case 'received': echo 'info'; break;
                                    case 'cancelled': echo 'danger'; break;
                                    default: echo 'secondary';
                                }
                            ?>">
                                <?php echo ucfirst($order_details['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="supplier-info">
                    <h5>Supplier Information</h5>
                    <p><strong><?php echo htmlspecialchars($order_details['supplier_name']); ?></strong></p>
                    <?php if ($order_details['contact_person']): ?>
                    <p>Contact: <?php echo htmlspecialchars($order_details['contact_person']); ?></p>
                    <?php endif; ?>
                    <?php if ($order_details['phone']): ?>
                    <p>Phone: <?php echo htmlspecialchars($order_details['phone']); ?></p>
                    <?php endif; ?>
                    <?php if ($order_details['email']): ?>
                    <p>Email: <?php echo htmlspecialchars($order_details['email']); ?></p>
                    <?php endif; ?>
                    <?php if ($order_details['address']): ?>
                    <p>Address: <?php echo htmlspecialchars($order_details['address']); ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="order-items">
                    <h5>Order Items</h5>
                    <?php
                    $items = $conn->query("
                        SELECT poi.*, i.item_name, i.unit_price as current_price, i.quantity as current_stock
                        FROM purchase_order_items poi 
                        JOIN inventory i ON poi.item_id = i.item_id 
                        WHERE poi.po_id = {$order_details['po_id']}
                    ");
                    ?>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Total</th>
                                <?php if ($order_details['status'] === 'received'): ?>
                                <th>Current Stock</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $grand_total = 0;
                            while ($item = $items->fetch_assoc()): 
                                $item_total = $item['quantity'] * $item['price'];
                                $grand_total += $item_total;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>USD <?php echo number_format($item['price'], 2); ?></td>
                                <td>USD <?php echo number_format($item_total, 2); ?></td>
                                <?php if ($order_details['status'] === 'received'): ?>
                                <td><?php echo $item['current_stock']; ?></td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="<?php echo $order_details['status'] === 'received' ? '4' : '3'; ?>" class="text-right"><strong>Grand Total:</strong></td>
                                <td><strong>USD <?php echo number_format($grand_total, 2); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <?php if ($order_details['status'] === 'approved'): ?>
                <div class="order-actions">
                    <form method="POST">
                        <input type="hidden" name="po_id" value="<?php echo $order_details['po_id']; ?>">
                        <button type="submit" name="receive_order" class="btn btn-success btn-block" 
                                onclick="return confirmReceive(<?php echo $order_details['po_id']; ?>)">
                            <i class="fas fa-check"></i> Receive This Order
                        </button>
                    </form>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="text-center">
                <p>Loading order details...</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('orderModal')">Close</button>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal" id="receiptModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-receipt"></i> Receipt Confirmation</h3>
            <button class="close-modal" onclick="hideModal('receiptModal')">&times;</button>
        </div>
        <div class="modal-body">
            <?php if (isset($_SESSION['receipt_data'])): 
                $receipt = $_SESSION['receipt_data'];
            ?>
            <div class="receipt">
                <div class="receipt-header text-center">
                    <h4>STOCK RECEIPT</h4>
                    <p class="text-muted">Receipt Date: <?php echo date('F j, Y g:i A', strtotime($receipt['timestamp'])); ?></p>
                </div>
                
                <div class="receipt-info">
                    <p><strong>Purchase Order:</strong> PO-<?php echo str_pad($receipt['po_id'], 5, '0', STR_PAD_LEFT); ?></p>
                    <p><strong>Received By:</strong> <?php echo $_SESSION['user_name'] ?? 'Warehouse Staff'; ?></p>
                </div>
                
                <div class="received-items">
                    <h5>Received Items</h5>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Qty Received</th>
                                <th>Previous Stock</th>
                                <th>New Stock</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($receipt['items'] as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td><?php echo $item['previous_stock']; ?></td>
                                <td><?php echo $item['new_stock']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="receipt-footer">
                    <p class="text-success"><i class="fas fa-check-circle"></i> All items have been added to inventory successfully.</p>
                </div>
            </div>
            <?php 
                // Clear receipt data after display
                unset($_SESSION['receipt_data']);
            endif; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('receiptModal')">Close</button>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print Receipt
            </button>
        </div>
    </div>
</div>

<style>
    /* Header Stats */
    .header-stats {
        display: flex;
        gap: 20px;
    }
    
    .stat-card {
        background: #f8f9fa;
        padding: 15px 20px;
        border-radius: 8px;
        text-align: center;
        border-left: 4px solid #4361ee;
    }
    
    .stat-value {
        font-size: 1.5rem;
        font-weight: bold;
        color: #4361ee;
    }
    
    .stat-label {
        font-size: 0.8rem;
        color: #6c757d;
        margin-top: 5px;
    }
    
    /* Filter Tabs */
    .filter-section {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .filter-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .filter-tab {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 15px;
        background: white;
        border-radius: 6px;
        text-decoration: none;
        color: #495057;
        border: 1px solid #dee2e6;
        transition: all 0.2s;
    }
    
    .filter-tab:hover {
        background: #e9ecef;
        color: #495057;
        text-decoration: none;
    }
    
    .filter-tab.active {
        background: #4361ee;
        color: white;
        border-color: #4361ee;
    }
    
    /* Table Styles */
    .table-responsive {
        overflow-x: auto;
    }
    
    .supplier-info {
        max-width: 200px;
    }
    
    .supplier-info small {
        display: block;
        margin-top: 2px;
    }
    
    .action-buttons {
        display: flex;
        gap: 5px;
    }
    
    .receive-form {
        display: inline;
    }
    
    /* Order Details */
    .order-details {
        line-height: 1.6;
    }
    
    .order-header {
        padding-bottom: 15px;
        border-bottom: 1px solid #e9ecef;
        margin-bottom: 20px;
    }
    
    .supplier-info, .order-items {
        margin-bottom: 25px;
    }
    
    .items-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .items-table th,
    .items-table td {
        padding: 8px 12px;
        border-bottom: 1px solid #e9ecef;
        text-align: left;
    }
    
    .items-table th {
        background: #f8f9fa;
        font-weight: 600;
    }
    
    .items-table tfoot {
        border-top: 2px solid #dee2e6;
    }
    
    .order-actions {
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
    }
    
    /* Receipt Styles */
    .receipt {
        border: 1px solid #e9ecef;
        border-radius: 8px;
        padding: 20px;
        background: #f8f9fa;
    }
    
    .receipt-header {
        border-bottom: 2px solid #dee2e6;
        padding-bottom: 15px;
        margin-bottom: 20px;
    }
    
    .received-items {
        margin: 20px 0;
    }
    
    .receipt-footer {
        border-top: 1px solid #dee2e6;
        padding-top: 15px;
        margin-top: 20px;
    }
    
    /* No Data State */
    .no-data {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }
    
    .no-data i {
        margin-bottom: 20px;
        color: #dee2e6;
    }
    
    .no-data h4 {
        margin-bottom: 10px;
        color: #495057;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        justify-content: center;
        align-items: center;
    }
    
    .modal-content {
        background: white;
        border-radius: 10px;
        width: 90%;
        max-width: 800px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
    
    .modal-header {
        padding: 20px;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 20px;
        border-top: 1px solid #e9ecef;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6c757d;
    }
    
    /* Alerts */
    .alert {
        padding: 15px 20px;
        border-radius: 6px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        border-left: 4px solid transparent;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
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
    
    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 16px;
        border-radius: 6px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.2s;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
        gap: 8px;
    }
    
    .btn-sm {
        padding: 6px 12px;
        font-size: 0.8rem;
    }
    
    .btn-primary {
        background: #4361ee;
        color: white;
    }
    
    .btn-primary:hover {
        background: #3a56d4;
        color: white;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-success {
        background: #28a745;
        color: white;
    }
    
    .btn-success:hover {
        background: #218838;
        color: white;
    }
    
    .btn-outline-success {
        background: transparent;
        color: #28a745;
        border: 1px solid #28a745;
    }
    
    .btn-outline-success:hover {
        background: #28a745;
        color: white;
    }
    
    .btn-block {
        display: block;
        width: 100%;
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .badge-primary { background: #4361ee; color: white; }
    .badge-success { background: #28a745; color: white; }
    .badge-warning { background: #ffc107; color: #212529; }
    .badge-info { background: #17a2b8; color: white; }
    .badge-danger { background: #dc3545; color: white; }
    .badge-secondary { background: #6c757d; color: white; }
    
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .text-muted { color: #6c757d; }
    .ml-3 { margin-left: 1rem; }
    
    .row {
        display: flex;
        flex-wrap: wrap;
        margin-right: -15px;
        margin-left: -15px;
    }
    
    .col {
        flex: 1;
        padding: 0 15px;
    }
</style>

<script>
    function showOrderDetails(poId) {
        window.location.href = 'purchase_orders.php?view_order_id=' + poId;
    }
    
    function showReceiptModal() {
        document.getElementById('receiptModal').style.display = 'flex';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    function confirmReceive(poId) {
        return confirm(`Are you sure you want to receive PO-${String(poId).padStart(5, '0')}?\n\nThis will update inventory quantities and cannot be undone.`);
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }
    
    // Auto-show modals based on URL parameters
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_GET['view_order_id']) && $order_details): ?>
            document.getElementById('orderModal').style.display = 'flex';
        <?php endif; ?>
        
        <?php if (isset($_SESSION['receipt_data'])): ?>
            document.getElementById('receiptModal').style.display = 'flex';
        <?php endif; ?>
    });
</script>

<?php require_once '../includes/footer.php'; ?>