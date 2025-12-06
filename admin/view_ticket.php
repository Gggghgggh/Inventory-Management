<?php
$page_title = "View Ticket";
require_once '../includes/header.php';

// Check if ticket ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid ticket ID";
    header('Location: support_tickets.php');
    exit();
}

$ticket_id = (int)$_GET['id'];

// Get ticket details
$query = "
    SELECT 
        st.ticket_id,
        st.subject,
        st.description,
        st.status,
        st.priority,
        st.created_at,
        st.updated_at,
        u.name as created_by,
        u.id as created_by_id
    FROM support_tickets st
    JOIN users u ON st.user_id = u.id
    WHERE st.ticket_id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $ticket_id);
$stmt->execute();
$result = $stmt->get_result();
$ticket = $result->fetch_assoc();
$stmt->close();

// Check if ticket exists
if (!$ticket) {
    $_SESSION['error'] = "Ticket not found";
    header('Location: support_tickets.php');
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    if (!in_array($_SESSION['role'], ['super_admin', 'admin', 'support'])) {
        $_SESSION['error'] = "You don't have permission to update tickets";
        header("Location: view_ticket.php?id=$ticket_id");
        exit();
    }

    $new_status = $_POST['status'];
    $allowed_statuses = ['open', 'in_progress', 'resolved', 'closed'];
    
    if (!in_array($new_status, $allowed_statuses)) {
        $_SESSION['error'] = "Invalid status";
        header("Location: view_ticket.php?id=$ticket_id");
        exit();
    }

    $update_query = "UPDATE support_tickets SET status = ?, updated_at = NOW() WHERE ticket_id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param('si', $new_status, $ticket_id);
    
    if ($update_stmt->execute()) {
        $_SESSION['success'] = "Ticket status updated successfully";
        
        // Log the action
        $action = "Updated ticket #$ticket_id status to $new_status";
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
        $log_stmt->bind_param('is', $_SESSION['user_id'], $action);
        $log_stmt->execute();
        $log_stmt->close();
        
        // Refresh ticket data
        header("Location: view_ticket.php?id=$ticket_id");
        exit();
    } else {
        $_SESSION['error'] = "Error updating ticket status";
    }
    
    $update_stmt->close();
}
?>

<div class="container">
    <!-- Header with ticket info -->
    <div class="ticket-header">
        <div class="header-main">
            <h1><?php echo htmlspecialchars($ticket['subject']); ?></h1>
            <div class="ticket-meta">
                <span class="ticket-id">#<?php echo $ticket['ticket_id']; ?></span>
                <span class="priority-badge <?php echo $ticket['priority']; ?>">
                    <?php echo ucfirst($ticket['priority']); ?>
                </span>
                <span class="status-badge <?php echo $ticket['status']; ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                </span>
            </div>
        </div>
        <div class="header-actions">
            <a href="support_tickets.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Tickets
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>

    <div class="ticket-content">
        <div class="ticket-details">
            <!-- Ticket Description -->
            <div class="detail-section">
                <h3>Description</h3>
                <div class="description-box">
                    <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                </div>
            </div>

            <!-- Ticket Information -->
            <div class="detail-section">
                <h3>Ticket Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <label>Created By:</label>
                        <span><?php echo htmlspecialchars($ticket['created_by']); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Created Date:</label>
                        <span><?php echo date('M d, Y \a\t h:i A', strtotime($ticket['created_at'])); ?></span>
                    </div>
                    <div class="info-item">
                        <label>Last Updated:</label>
                        <span>
                            <?php 
                            if ($ticket['updated_at']) {
                                echo date('M d, Y \a\t h:i A', strtotime($ticket['updated_at']));
                            } else {
                                echo 'Not updated yet';
                            }
                            ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <label>Priority:</label>
                        <span class="priority-badge <?php echo $ticket['priority']; ?>">
                            <?php echo ucfirst($ticket['priority']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Status Update Form -->
            
            <div class="detail-section">
                <h3>Update Status</h3>
                <form method="post" class="status-form">
                    <div class="form-group">
                        <select name="status" class="form-select" required>
                            <option value="open" <?php echo $ticket['status'] == 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="in_progress" <?php echo $ticket['status'] == 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="resolved" <?php echo $ticket['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                            <option value="closed" <?php echo $ticket['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                        </select>
                    </div>
                    <button type="submit" name="update_status" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </form>
            </div>
            
        </div>

        <!-- Sidebar with quick actions -->
        <div class="ticket-sidebar">
            <div class="sidebar-section">
                <h4>Quick Actions</h4>
                <div class="action-buttons">
                    <a href="support_tickets.php" class="btn btn-secondary btn-block">
                        <i class="fas fa-list"></i> All Tickets
                    </a>
                    <?php if ($_SESSION['user_id'] == $ticket['created_by_id'] || in_array($_SESSION['role'], ['super_admin', 'admin'])): ?>
                    <a href="edit_ticket.php?id=<?php echo $ticket_id; ?>" class="btn btn-warning btn-block">
                        <i class="fas fa-edit"></i> Edit Ticket
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="sidebar-section">
                <h4>Ticket Statistics</h4>
                <div class="stats">
                    <div class="stat-item">
                        <span class="stat-label">Days Open</span>
                        <span class="stat-value">
                            <?php
                            $created = new DateTime($ticket['created_at']);
                            $now = new DateTime();
                            $interval = $created->diff($now);
                            echo $interval->days;
                            ?>
                        </span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-label">Current Status</span>
                        <span class="stat-value status-badge <?php echo $ticket['status']; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.container {
    max-width: 1200px;
    margin: 20px auto;
    padding: 20px;
}

.ticket-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid #e9ecef;
}

.header-main h1 {
    margin: 0 0 10px 0;
    color: #2c3e50;
    font-size: 1.8rem;
}

.ticket-meta {
    display: flex;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
}

.ticket-id {
    background: #6c757d;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.9rem;
    font-weight: 500;
}

.priority-badge, .status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.priority-badge.critical, .status-badge.closed {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.priority-badge.high, .status-badge.in_progress {
    background: #ffeaa7;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.priority-badge.medium, .status-badge.open {
    background: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
}

.priority-badge.low {
    background: #d1f7d1;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-badge.resolved {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.btn {  
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
}

.btn-back {
    background: #6c757d;
    color: white;
}

.btn-back:hover {
    background: #545b62;
    color: white;
}

.btn-primary {
    background: #007bff;
    color: white;
}

.btn-primary:hover {
    background: #0056b3;
    color: white;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #545b62;
    color: white;
}

.btn-warning {
    background: #ffc107;
    color: #212529;
}

.btn-warning:hover {
    background: #e0a800;
    color: #212529;
}

.btn-block {
    width: 100%;
    justify-content: center;
    margin-bottom: 10px;
}

.alert {
    padding: 15px 20px;
    border-radius: 6px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    border-left: 4px solid transparent;
}

.alert-success {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
    border-left-color: #28a745;
}

.alert-error {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
    border-left-color: #dc3545;
}

.alert i {
    margin-right: 10px;
    font-size: 1.2rem;
}

.ticket-content {
    display: grid;
    grid-template-columns: 1fr 300px;
    gap: 30px;
}

.detail-section {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-bottom: 20px;
}

.detail-section h3 {
    margin: 0 0 20px 0;
    color: #2c3e50;
    font-size: 1.3rem;
}

.description-box {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 6px;
    border-left: 4px solid #007bff;
    line-height: 1.6;
    white-space: pre-wrap;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.info-item label {
    font-weight: 600;
    color: #6c757d;
    font-size: 0.9rem;
}

.status-form {
    display: flex;
    gap: 10px;
    align-items: flex-end;
}

.form-group {
    flex: 1;
}

.form-select {
    width: 100%;
    padding: 10px 15px;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    font-size: 1rem;
    background: white;
}

.ticket-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.sidebar-section {
    background: white;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.sidebar-section h4 {
    margin: 0 0 15px 0;
    color: #2c3e50;
    font-size: 1.1rem;
}

.action-buttons {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.stats {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.stat-item {
    display: flex;
    justify-content: between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #e9ecef;
}

.stat-item:last-child {
    border-bottom: none;
}

.stat-label {
    flex: 1;
    color: #6c757d;
    font-size: 0.9rem;
}

.stat-value {
    font-weight: 600;
    color: #2c3e50;
}

@media (max-width: 768px) {
    .ticket-content {
        grid-template-columns: 1fr;
    }
    
    .ticket-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .status-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
});
</script>

<?php require_once '../includes/footer.php'; ?>