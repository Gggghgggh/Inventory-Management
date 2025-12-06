<?php
$page_title = "Stock Movement";
require_once 'includes/header.php';

// Check if specific item ID is provided
$item_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Date range filter
$start_date = isset($_GET['start_date']) ? $conn->real_escape_string($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? $conn->real_escape_string($_GET['end_date']) : '';
$type_filter = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : '';

// Build WHERE conditions
$where_conditions = [];
if ($item_id > 0) {
    $where_conditions[] = "t.item_id = $item_id";
}
if (!empty($start_date)) {
    $where_conditions[] = "DATE(t.created_at) >= '$start_date'";
}
if (!empty($end_date)) {
    $where_conditions[] = "DATE(t.created_at) <= '$end_date'";
}
if (!empty($type_filter)) {
    $where_conditions[] = "t.type = '$type_filter'";
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $where_conditions);
}

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM transactions t $where_clause")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get stock movement data
$movements = $conn->query("
    SELECT t.*, i.item_name, i.barcode, u.name as user_name 
    FROM transactions t 
    JOIN inventory i ON t.item_id = i.item_id 
    JOIN users u ON t.user_id = u.id 
    $where_clause 
    ORDER BY t.created_at DESC 
    LIMIT $limit OFFSET $offset
");

// Get item details if specific item is selected
$current_item = null;
if ($item_id > 0) {
    $current_item = $conn->query("SELECT * FROM inventory WHERE item_id = $item_id")->fetch_assoc();
}

// Get summary statistics
$summary = $conn->query("
    SELECT 
        COUNT(*) as total_transactions,
        SUM(CASE WHEN t.type = 'stock_in' THEN t.quantity ELSE 0 END) as total_in,
        SUM(CASE WHEN t.type = 'stock_out' THEN t.quantity ELSE 0 END) as total_out,
        SUM(CASE WHEN t.type = 'damage' THEN t.quantity ELSE 0 END) as total_damaged,
        SUM(CASE WHEN t.type = 'return' THEN t.quantity ELSE 0 END) as total_returns
    FROM transactions t 
    $where_clause
")->fetch_assoc();
?>

<div class="container">
    <div class="page-header">
        <div class="header-content">
            <h1>
                <?php if ($item_id > 0 && $current_item): ?>
                <a href="manage_inventory.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                </a>
                Stock Movement: <?php echo htmlspecialchars($current_item['item_name']); ?>
                <?php else: ?>
                Stock Movement History
                <?php endif; ?>
            </h1>
            <div class="header-actions">
                <a href="manage_inventory.php" class="btn btn-secondary">
                    <i class="fas fa-boxes"></i> Back to Inventory
                </a>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="stats">
        <div class="card card-stock-in">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-arrow-down"></i>
                </div>
                <div class="card-content">
                    <h3><?php echo $summary['total_in'] ?? 0; ?></h3>
                    <p>Stock In</p>
                </div>
            </div>
        </div>
        
        <div class="card card-stock-out">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-arrow-up"></i>
                </div>
                <div class="card-content">
                    <h3><?php echo $summary['total_out'] ?? 0; ?></h3>
                    <p>Stock Out</p>
                </div>
            </div>
        </div>
        
        <div class="card card-damaged">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="card-content">
                    <h3><?php echo $summary['total_damaged'] ?? 0; ?></h3>
                    <p>Damaged</p>
                </div>
            </div>
        </div>
        
        <div class="card card-returns">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-undo"></i>
                </div>
                <div class="card-content">
                    <h3><?php echo $summary['total_returns'] ?? 0; ?></h3>
                    <p>Returns</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card">
        <div class="card-header">
            <h3>Filters</h3>
        </div>
        <div class="card-body">
            <form method="GET" class="filter-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="item_id">Item</label>
                        <select class="form-control" id="item_id" name="id">
                            <option value="">All Items</option>
                            <?php
                            $items = $conn->query("SELECT item_id, item_name FROM inventory ORDER BY item_name");
                            while ($item = $items->fetch_assoc()): ?>
                            <option value="<?php echo $item['item_id']; ?>" 
                                <?php echo $item_id == $item['item_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($item['item_name']); ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="type">Transaction Type</label>
                        <select class="form-control" id="type" name="type">
                            <option value="">All Types</option>
                            <option value="stock_in" <?php echo $type_filter == 'stock_in' ? 'selected' : ''; ?>>Stock In</option>
                            <option value="stock_out" <?php echo $type_filter == 'stock_out' ? 'selected' : ''; ?>>Stock Out</option>
                            <option value="damage" <?php echo $type_filter == 'damage' ? 'selected' : ''; ?>>Damage</option>
                            <option value="return" <?php echo $type_filter == 'return' ? 'selected' : ''; ?>>Return</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" 
                               value="<?php echo htmlspecialchars($start_date); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" 
                               value="<?php echo htmlspecialchars($end_date); ?>">
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="stock_movement.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Movement Table -->
    <div class="table-container">
        <div class="table-header">
            <h3>Transaction History</h3>
            <div class="table-info">
                <span class="text-muted">
                    <?php echo $total_records; ?> transaction(s) found
                    <?php if ($item_id > 0 && $current_item): ?>
                    for <?php echo htmlspecialchars($current_item['item_name']); ?>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        
        <?php if ($movements->num_rows == 0): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No stock movement records found.
            <?php if (!empty($start_date) || !empty($end_date) || !empty($type_filter) || $item_id > 0): ?>
            Try adjusting your filters.
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Item</th>
                        <th>Type</th>
                        <th>Quantity</th>
                        <th>User</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($movement = $movements->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php echo date('M d, Y', strtotime($movement['created_at'])); ?>
                            <br>
                            <small class="text-muted"><?php echo date('h:i A', strtotime($movement['created_at'])); ?></small>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($movement['item_name']); ?></strong>
                            <?php if (!empty($movement['barcode'])): ?>
                            <br>
                            <small class="text-muted"><?php echo htmlspecialchars($movement['barcode']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge 
                                <?php 
                                    switch($movement['type']) {
                                        case 'stock_in': echo 'badge-success'; break;
                                        case 'stock_out': echo 'badge-danger'; break;
                                        case 'damage': echo 'badge-warning'; break;
                                        case 'return': echo 'badge-info'; break;
                                        default: echo 'badge-secondary';
                                    }
                                ?>
                            ">
                                <i class="fas 
                                    <?php 
                                        switch($movement['type']) {
                                            case 'stock_in': echo 'fa-arrow-down'; break;
                                            case 'stock_out': echo 'fa-arrow-up'; break;
                                            case 'damage': echo 'fa-times-circle'; break;
                                            case 'return': echo 'fa-undo'; break;
                                            default: echo 'fa-exchange-alt';
                                        }
                                    ?>
                                "></i>
                                <?php echo ucfirst(str_replace('_', ' ', $movement['type'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="<?php echo $movement['type'] == 'stock_in' || $movement['type'] == 'return' ? 'text-success' : 'text-danger'; ?>">
                                <strong>
                                    <?php echo ($movement['type'] == 'stock_in' || $movement['type'] == 'return' ? '+' : '-'); ?>
                                    <?php echo $movement['quantity']; ?>
                                </strong>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($movement['user_name']); ?></td>
                        <td><?php echo htmlspecialchars($movement['remarks'] ?? 'N/A'); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?php echo build_pagination_url($page - 1, $item_id, $start_date, $end_date, $type_filter); ?>">
                    <i class="fas fa-chevron-left"></i>
                </a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?<?php echo build_pagination_url($i, $item_id, $start_date, $end_date, $type_filter); ?>" 
                   <?php echo $i == $page ? 'class="active"' : ''; ?>>
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?<?php echo build_pagination_url($page + 1, $item_id, $start_date, $end_date, $type_filter); ?>">
                    <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php
// Helper function to build pagination URLs
function build_pagination_url($page, $item_id, $start_date, $end_date, $type_filter) {
    $params = ["page=$page"];
    if ($item_id > 0) $params[] = "id=$item_id";
    if (!empty($start_date)) $params[] = "start_date=" . urlencode($start_date);
    if (!empty($end_date)) $params[] = "end_date=" . urlencode($end_date);
    if (!empty($type_filter)) $params[] = "type=" . urlencode($type_filter);
    return implode('&', $params);
}
?>

<script>
// Set max date for end_date to today
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date().toISOString().split('T')[0];
    const endDateField = document.getElementById('end_date');
    if (endDateField && !endDateField.value) {
        endDateField.value = today;
    }
    
    // Set start_date to 30 days ago if empty
    const startDateField = document.getElementById('start_date');
    if (startDateField && !startDateField.value) {
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
        startDateField.value = thirtyDaysAgo.toISOString().split('T')[0];
    }
    
    // Auto-submit form when item is selected from item-specific pages
    const itemSelect = document.getElementById('item_id');
    if (itemSelect) {
        itemSelect.addEventListener('change', function() {
            if (this.value) {
                this.form.submit();
            }
        });
    }
});

// Export functionality
function exportToCSV() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    window.location.href = 'stock_movement.php?' + params.toString();
}
</script>

<style>
.page-header {
    margin-bottom: 20px;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.back-btn {
    color: #333;
    text-decoration: none;
    margin-right: 10px;
}

.back-btn:hover {
    color: #007bff;
}

.filter-form {
    margin-bottom: 0;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
}

.form-row .form-group {
    flex: 1;
}

.form-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px;
}

.table-info {
    font-size: 0.9rem;
}

.card-stock-in::before { background: #28a745; }
.card-stock-out::before { background: #dc3545; }
.card-damaged::before { background: #ffc107; }
.card-returns::before { background: #17a2b8; }

.card-stock-in .card-icon { background: rgba(40, 167, 69, 0.1); color: #28a745; }
.card-stock-out .card-icon { background: rgba(220, 53, 69, 0.1); color: #dc3545; }
.card-damaged .card-icon { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
.card-returns .card-icon { background: rgba(23, 162, 184, 0.1); color: #17a2b8; }

.text-success { color: #28a745 !important; }
.text-danger { color: #dc3545 !important; }
.text-muted { color: #6c757d !important; }

.table-responsive {
    overflow-x: auto;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .header-content {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .stats {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 576px) {
    .stats {
        grid-template-columns: 1fr;
    }
    
    .table-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>