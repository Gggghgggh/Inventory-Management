<?php
session_start();
require_once '../db_config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Invalid ticket ID');
}

$ticket_id = intval($_GET['id']);

// Get ticket details
$ticket = $conn->query("
    SELECT t.*, u.name as created_by 
    FROM support_tickets t
    JOIN users u ON t.user_id = u.id
    WHERE t.ticket_id = $ticket_id
")->fetch_assoc();

if (!$ticket) {
    die('Ticket not found');
}

// Get ticket updates/comments if you have a separate table
$updates = $conn->query("
    SELECT * FROM ticket_updates 
    WHERE ticket_id = $ticket_id 
    ORDER BY created_at DESC
");
?>

<div class="ticket-details">
    <div class="detail-section">
        <h3>Ticket Information</h3>
        <div class="detail-grid">
            <div class="detail-item">
                <label>Ticket ID:</label>
                <span>T-<?php echo str_pad($ticket['ticket_id'], 5, '0', STR_PAD_LEFT); ?></span>
            </div>
            <div class="detail-item">
                <label>Status:</label>
                <span class="badge <?php 
                    switch($ticket['status']) {
                        case 'open': echo 'badge-warning'; break;
                        case 'in_progress': echo 'badge-info'; break;
                        case 'resolved': echo 'badge-success'; break;
                        case 'closed': echo 'badge-secondary'; break;
                        default: echo 'badge-secondary';
                    }
                ?>">
                    <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                </span>
            </div>
            <div class="detail-item">
                <label>Priority:</label>
                <span class="badge <?php 
                    switch($ticket['priority']) {
                        case 'low': echo 'badge-success'; break;
                        case 'medium': echo 'badge-warning'; break;
                        case 'high': echo 'badge-danger'; break;
                        default: echo 'badge-secondary';
                    }
                ?>">
                    <?php echo ucfirst($ticket['priority']); ?>
                </span>
            </div>
            <div class="detail-item">
                <label>Created By:</label>
                <span><?php echo htmlspecialchars($ticket['created_by']); ?></span>
            </div>
            <div class="detail-item">
                <label>Created Date:</label>
                <span><?php echo date('M d, Y h:i A', strtotime($ticket['created_at'])); ?></span>
            </div>
            <?php if ($ticket['resolved_at']): ?>
            <div class="detail-item">
                <label>Resolved Date:</label>
                <span><?php echo date('M d, Y h:i A', strtotime($ticket['resolved_at'])); ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="detail-section">
        <h3>Subject</h3>
        <div class="subject-box">
            <?php echo htmlspecialchars($ticket['subject']); ?>
        </div>
    </div>

    <div class="detail-section">
        <h3>Description</h3>
        <div class="description-box">
            <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
        </div>
    </div>

    <?php if (!empty($ticket['resolution'])): ?>
    <div class="detail-section">
        <h3>Resolution</h3>
        <div class="resolution-box">
            <?php echo nl2br(htmlspecialchars($ticket['resolution'])); ?>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($updates && $updates->num_rows > 0): ?>
    <div class="detail-section">
        <h3>Updates & Comments</h3>
        <div class="updates-list">
            <?php while ($update = $updates->fetch_assoc()): ?>
            <div class="update-item">
                <div class="update-header">
                    <strong><?php echo htmlspecialchars($update['updated_by']); ?></strong>
                    <span class="update-date"><?php echo date('M d, Y h:i A', strtotime($update['created_at'])); ?></span>
                </div>
                <div class="update-content">
                    <?php echo nl2br(htmlspecialchars($update['comment'])); ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.ticket-details {
    font-family: Arial, sans-serif;
}

.detail-section {
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.detail-section:last-child {
    border-bottom: none;
}

.detail-section h3 {
    margin-bottom: 15px;
    color: #4361ee;
    font-size: 1.2rem;
    border-bottom: 2px solid #4361ee;
    padding-bottom: 5px;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #f8f9fa;
}

.detail-item:last-child {
    border-bottom: none;
}

.detail-item label {
    font-weight: 600;
    color: #333;
    margin: 0;
}

.detail-item span {
    color: #666;
}

.subject-box {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    border-left: 4px solid #4361ee;
    font-weight: 600;
    font-size: 1.1rem;
}

.description-box,
.resolution-box {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 6px;
    border-left: 4px solid #28a745;
    line-height: 1.6;
}

.resolution-box {
    border-left-color: #17a2b8;
    background: #e8f4f8;
}

.updates-list {
    max-height: 300px;
    overflow-y: auto;
}

.update-item {
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    padding: 15px;
    margin-bottom: 10px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.update-item:last-child {
    margin-bottom: 0;
}

.update-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid #f8f9fa;
}

.update-header strong {
    color: #333;
}

.update-date {
    color: #6c757d;
    font-size: 0.9rem;
}

.update-content {
    color: #555;
    line-height: 1.5;
}

/* Badges */
.badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.8rem;
    font-weight: 600;
}

.badge-success {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
}

.badge-warning {
    background: rgba(255, 193, 7, 0.1);
    color: #ffc107;
}

.badge-danger {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
}

.badge-info {
    background: rgba(23, 162, 184, 0.1);
    color: #17a2b8;
}

.badge-secondary {
    background: rgba(108, 117, 125, 0.1);
    color: #6c757d;
}

@media (max-width: 768px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
    
    .detail-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
    
    .update-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 5px;
    }
}
</style>