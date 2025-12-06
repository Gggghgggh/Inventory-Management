<?php
$page_title = "Damages & Returns";
require_once '../includes/header.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter by type
$type_filter = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : '';
$type_condition = $type_filter ? "WHERE dr.type = '$type_filter'" : '';

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM damages_returns dr $type_condition")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get damages/returns data
$records = $conn->query("
    SELECT dr.*, i.item_name, u.name AS user_name 
    FROM damages_returns dr
    JOIN inventory i ON dr.item_id = i.item_id
    JOIN users u ON dr.user_id = u.id
    $type_condition
    ORDER BY dr.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Damages & Returns</h3>
        <div>
            <form method="get" action="" style="display: inline-block;">
                <select name="type" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <option value="damage" <?php echo $type_filter == 'damage' ? 'selected' : ''; ?>>Damages</option>
                    <option value="return" <?php echo $type_filter == 'return' ? 'selected' : ''; ?>>Returns</option>
                </select>
            </form>
            <a href="add_damage_return.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Record</a>
        </div>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>Reason</th>
                <th>Recorded By</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $records->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                <td>
                    <span class="badge <?php echo $row['type'] == 'damage' ? 'badge-danger' : 'badge-warning'; ?>">
                        <?php echo ucfirst($row['type']); ?>
                    </span>
                </td>
                <td><?php echo $row['quantity']; ?></td>
                <td><?php echo htmlspecialchars($row['reason']); ?></td>
                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&type=<?php echo urlencode($type_filter); ?>">&laquo;</a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&type=<?php echo urlencode($type_filter); ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&type=<?php echo urlencode($type_filter); ?>">&raquo;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>