<?php
$page_title = "Audit Logs";
require_once '../includes/header.php';

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$search_condition = $search ? "WHERE u.name LIKE '%$search%' OR a.action LIKE '%$search%'" : '';

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM audit_logs a JOIN users u ON a.user_id = u.id $search_condition")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get audit logs data
$logs = $conn->query("
    SELECT a.*, u.name AS user_name 
    FROM audit_logs a
    JOIN users u ON a.user_id = u.id
    $search_condition
    ORDER BY a.created_at DESC
    LIMIT $limit OFFSET $offset
");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Audit Logs</h3>
        <form method="get" action="" style="display: inline-block;">
            <input type="text" name="search" placeholder="Search logs..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
        </form>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>User</th>
                <th>Action</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $logs->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                <td><?php echo htmlspecialchars($row['action']); ?></td>
                <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">&laquo;</a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">&raquo;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>