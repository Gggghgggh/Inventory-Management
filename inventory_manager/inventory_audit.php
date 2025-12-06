<?php
require_once 'includes/header.php';

// Get all inventory transactions
$transactions = $conn->query("
    SELECT t.*, i.item_name, u.name as user_name 
    FROM transactions t
    JOIN inventory i ON t.item_id = i.item_id
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC
    LIMIT 100
");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Inventory Audit Trail</h3>
        <div>
            <button class="btn btn-primary" onclick="exportToExcel()">
                <i class="fas fa-file-excel"></i> Export
            </button>
        </div>
    </div>
    
    <table id="auditTable">
        <thead>
            <tr>
                <th>Date</th>
                <th>Item</th>
                <th>Transaction Type</th>
                <th>Quantity</th>
                <th>User</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $transactions->fetch_assoc()): ?>
            <tr>
                <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                <td>
                    <span class="badge <?php 
                        switch($row['type']) {
                            case 'stock_in': echo 'badge-success'; break;
                            case 'stock_out': echo 'badge-primary'; break;
                            case 'damage': echo 'badge-danger'; break;
                            case 'return': echo 'badge-warning'; break;
                        }
                    ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $row['type'])); ?>
                    </span>
                </td>
                <td><?php echo $row['quantity']; ?></td>
                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                <td><?php echo htmlspecialchars($row['remarks'] ?? 'N/A'); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
    function exportToExcel() {
        // Create a temporary table with just the data we want to export
        const table = document.getElementById('auditTable');
        const html = table.outerHTML;
        
        // Create a Blob with the table data
        const blob = new Blob([html], {type: 'application/vnd.ms-excel'});
        
        // Create a download link
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'inventory_audit_' + new Date().toISOString().slice(0, 10) + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }
</script>
<?php require_once 'includes/footer.php'; ?>