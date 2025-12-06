<?php
require_once 'includes/header.php';

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$date_filter = isset($_GET['date']) ? $conn->real_escape_string($_GET['date']) : '';

$where_conditions = [];
if (!empty($search)) {
    $where_conditions[] = "(c.name LIKE '%$search%' OR u.name LIKE '%$search%')";
}
if (!empty($date_filter)) {
    $where_conditions[] = "DATE(s.created_at) = '$date_filter'";
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $where_conditions);
}

// Get total records for pagination
$total_records = $conn->query("
    SELECT COUNT(*) 
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    JOIN users u ON s.user_id = u.id
    $where_clause
")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get all sales
$sales = $conn->query("
    SELECT s.*, c.name as customer_name, u.name as sales_person
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.customer_id
    JOIN users u ON s.user_id = u.id
    $where_clause
    ORDER BY s.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Sales History</h3>
        <div class="header-actions">
            <!-- Search and Filter -->
            <form method="GET" class="search-filter-form">
                <input type="text" name="search" placeholder="Search customer or sales person..." value="<?php echo htmlspecialchars($search); ?>">
                <input type="date" name="date" value="<?php echo htmlspecialchars($date_filter); ?>">
                <button type="submit" class="btn btn-outline">
                    <i class="fas fa-search"></i> Filter
                </button>
                <?php if (!empty($search) || !empty($date_filter)): ?>
                <a href="sales_history.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Clear
                </a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <?php if ($sales->num_rows == 0): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> No sales records found.
        <?php if (!empty($search) || !empty($date_filter)): ?>
        Try adjusting your search filters.
        <?php endif; ?>
    </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Sale #</th>
                <th>Date</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Total</th>
                <th>Sales Person</th>
                <th>Payment Method</th>
                <th>Actions</th>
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
                <td><strong>S-<?php echo str_pad($sale['sale_id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                <td><?php echo date('M d, Y h:i A', strtotime($sale['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($sale['customer_name'] ?? 'Walk-in'); ?></td>
                <td><?php echo $item_count; ?></td>
                <td><strong>$<?php echo number_format($sale['total_amount'], 2); ?></strong></td>
                <td><?php echo htmlspecialchars($sale['sales_person']); ?></td>
                <td>
                    <span class="badge badge-info">
                        <?php echo ucfirst($sale['payment_method'] ?? 'cash'); ?>
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick="showSaleDetails(<?php echo $sale['sale_id']; ?>)">
                        <i class="fas fa-eye"></i> View Details
                    </button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>">
                <i class="fas fa-chevron-left"></i>
            </a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>" 
               <?php echo $i == $page ? 'class="active"' : ''; ?>>
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&date=<?php echo urlencode($date_filter); ?>">
                <i class="fas fa-chevron-right"></i>
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Sale Details Modal -->
<div class="modal" id="saleModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Sale Details</h3>
            <button class="close-modal" onclick="hideModal('saleModal')">&times;</button>
        </div>
        <div class="modal-body" id="saleDetails">
            <!-- Content will be loaded via AJAX -->
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('saleModal')">Close</button>
            <button class="btn btn-primary" onclick="printSaleDetails()">
                <i class="fas fa-print"></i> Print
            </button>
        </div>
    </div>
</div>

<style>
    .search-filter-form {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .search-filter-form input {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .header-actions {
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .btn-outline {
        background: transparent;
        border: 1px solid #ddd;
        color: #333;
    }
    
    .btn-outline:hover {
        background: #f8f9fa;
    }
    
    /* Modal */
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
        padding: 15px 20px;
        border-bottom: 1px solid var(--light-gray);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 15px 20px;
        border-top: 1px solid var(--light-gray);
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    
    .close-modal {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: var(--gray);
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
        transition: var(--transition);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
    }
    
    .btn i {
        margin-right: 8px;
    }
    
    .btn-sm {
        padding: 5px 10px;
        font-size: 0.8rem;
    }
    
    .btn-primary {
        background: var(--primary);
        color: white;
    }
    
    .btn-primary:hover {
        background: var(--primary-dark);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-secondary {
        background: var(--light-gray);
        color: var(--dark);
    }
    
    .btn-secondary:hover {
        background: #e2e6ea;
        color: var(--dark);
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }
    
    .badge-info {
        background: rgba(23, 162, 184, 0.1);
        color: #17a2b8;
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }
    
    .pagination a, .pagination span {
        padding: 8px 16px;
        margin: 0 4px;
        border-radius: 4px;
        text-decoration: none;
        color: var(--dark);
        border: 1px solid var(--light-gray);
    }
    
    .pagination a:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
    
    .pagination .active {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }
</style>

<script>
    function showSaleDetails(saleId) {
        // Show loading indicator
        document.getElementById('saleDetails').innerHTML = `
            <div class="text-center">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading sale details...</p>
            </div>
        `;
        document.getElementById('saleModal').style.display = 'flex';
        
        // Fetch sale details via AJAX
        fetch(`get_sale_details.php?id=${saleId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(data => {
                document.getElementById('saleDetails').innerHTML = data;
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('saleDetails').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> 
                        Error loading sale details. Please try again.
                    </div>
                `;
            });
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    function printSaleDetails() {
        const saleDetails = document.getElementById('saleDetails').innerHTML;
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Sale Receipt</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    .receipt-header { text-align: center; margin-bottom: 20px; }
                    .receipt-details { margin-bottom: 20px; }
                    .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                    .items-table th, .items-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    .items-table th { background-color: #f5f5f5; }
                    .total-row { font-weight: bold; }
                    @media print { body { margin: 0; } }
                </style>
            </head>
            <body>
                ${saleDetails}
            </body>
            </html>
        `);
        printWindow.document.close();
        printWindow.print();
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }
</script>

<?php require_once 'includes/footer.php'; ?>