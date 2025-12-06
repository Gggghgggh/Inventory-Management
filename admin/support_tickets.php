<?php
$page_title = "Support Tickets";
require_once '../includes/header.php';


// Get support tickets from database - FIXED QUERY
$query = "
    SELECT 
        st.ticket_id,
        st.subject,
        st.description,
        st.status,
        st.priority,
        st.created_at,
        u.name as created_by
    FROM support_tickets st
    JOIN users u ON st.user_id = u.id
    ORDER BY st.created_at DESC
";

$tickets = $conn->query($query);
?>

<div class="container">
    <div class="header">
        <h2>Support Tickets</h2>
        
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Subject</th>
                <th>Description</th>
                <th>Priority</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Created Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($tickets->num_rows > 0): ?>
                <?php while ($row = $tickets->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $row['ticket_id']; ?></td>
                    <td><?php echo htmlspecialchars($row['subject']); ?></td>
                    <td>
                        <?php 
                        $description = htmlspecialchars($row['description']);
                        echo strlen($description) > 50 ? substr($description, 0, 50) . '...' : $description;
                        ?>
                    </td>
                    <td>
                        <span class="priority <?php echo $row['priority']; ?>">
                            <?php echo ucfirst($row['priority']); ?>
                        </span>
                    </td>
                    <td>
                        <span class="status <?php echo $row['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($row['created_by']); ?></td>
                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                    <td>
                        <a href="view_ticket.php?id=<?php echo $row['ticket_id']; ?>" class="btn-sm">View</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px; color: #6c757d;">
                        <i class="fas fa-life-ring" style="font-size: 3rem; margin-bottom: 15px; display: block; opacity: 0.5;"></i>
                        No support tickets found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<style>
.container {
    max-width: 1200px;
    margin: 20px auto;
    padding: 20px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

h2 {
    margin: 0;
    color: #333;
}

.btn {
    background: #007bff;
    color: white;
    padding: 10px 20px;
    text-decoration: none;
    border-radius: 4px;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.btn:hover {
    background: #0056b3;
}

.btn-sm {
    background: #6c757d;
    color: white;
    padding: 5px 10px;
    text-decoration: none;
    border-radius: 3px;
    font-size: 0.9em;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}

.btn-sm:hover {
    background: #545b62;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #f8f9fa;
    font-weight: 600;
}

tr:hover {
    background: #f8f9fa;
}

.priority, .status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8em;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.priority.critical {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.priority.high {
    background: #ffeaa7;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.priority.medium {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.priority.low {
    background: #d1f7d1;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status.open {
    background: #cce7ff;
    color: #004085;
    border: 1px solid #b3d7ff;
}

.status.in_progress {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.status.resolved {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status.closed {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}
</style>

<?php require_once '../includes/footer.php'; ?>