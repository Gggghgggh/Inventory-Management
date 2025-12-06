<?php
$page_title = "Alerts";
require_once '../includes/header.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter by status
$status_filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';
$status_condition = $status_filter ? "WHERE a.status = '$status_filter'" : '';

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM alerts a $status_condition")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get alerts data
$alerts = $conn->query("
    SELECT a.*, i.item_name 
    FROM alerts a
    JOIN inventory i ON a.item_id = i.item_id
    $status_condition
    ORDER BY a.created_at DESC
    LIMIT $limit OFFSET $offset
");

// Mark alert as read
if (isset($_GET['mark_read'])) {
    $id = (int)$_GET['mark_read'];
    $conn->query("UPDATE alerts SET status = 'read' WHERE alert_id = $id");
    $_SESSION['message'] = "Alert marked as read";
    header("Location: alerts.php");
    exit;
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Alerts</h3>
        <div>
            <form method="get" action="" style="display: inline-block;">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="unread" <?php echo $status_filter == 'unread' ? 'selected' : ''; ?>>Unread</option>
                    <option value="read" <?php echo $status_filter == 'read' ? 'selected' : ''; ?>>Read</option>
                </select>
            </form>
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
                <th>Item</th>
                <th>Message</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $alerts->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                <td><?php echo htmlspecialchars($row['message']); ?></td>
                <td>
                    <span class="badge <?php echo $row['status'] == 'unread' ? 'badge-danger' : 'badge-success'; ?>">
                        <?php echo ucfirst($row['status']); ?>
                    </span>
                </td>
                <td><?php echo date('M d, Y h:i A', strtotime($row['created_at'])); ?></td>
                <td>
                    <?php if ($row['status'] == 'unread'): ?>
                        <a href="?mark_read=<?php echo $row['alert_id']; ?>" class="btn btn-success btn-sm"><i class="fas fa-check"></i> Mark Read</a>
                    <?php endif; ?>
                </td>
            </tr>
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