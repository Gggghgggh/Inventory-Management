<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

if (!isset($_GET['id'])) {
    die("Invalid request");
}

$complaint_id = intval($_GET['id']);
$complaint = $conn->query("
    SELECT c.*, cu.name as customer_name 
    FROM customer_complaints c
    LEFT JOIN customers cu ON c.customer_id = cu.customer_id
    WHERE c.complaint_id = $complaint_id
")->fetch_assoc();

if (!$complaint) {
    die("Complaint not found");
}

$status_badge = '';
switch($complaint['status']) {
    case 'pending': $status_badge = 'badge-warning'; break;
    case 'investigating': $status_badge = 'badge-info'; break;
    case 'resolved': $status_badge = 'badge-success'; break;
    case 'rejected': $status_badge = 'badge-danger'; break;
}
?>

<div class="complaint-details">
    <div class="detail-row">
        <div class="detail-label">Complaint #</div>
        <div class="detail-value">C-<?php echo str_pad($complaint['complaint_id'], 5, '0', STR_PAD_LEFT); ?></div>
    </div>
    <div class="detail-row">
        <div class="detail-label">Customer</div>
        <div class="detail-value"><?php echo htmlspecialchars($complaint['customer_name'] ?? 'Anonymous'); ?></div>
    </div>
    <div class="detail-row">
        <div class="detail-label">Subject</div>
        <div class="detail-value"><?php echo htmlspecialchars($complaint['subject']); ?></div>
    </div>
    <div class="detail-row">
        <div class="detail-label">Status</div>
        <div class="detail-value">
            <span class="badge <?php echo $status_badge; ?>">
                <?php echo ucfirst($complaint['status']); ?>
            </span>
        </div>
    </div>
    <div class="detail-row">
        <div class="detail-label">Created At</div>
        <div class="detail-value"><?php echo date('M d, Y h:i A', strtotime($complaint['created_at'])); ?></div>
    </div>
    <?php if ($complaint['resolved_at']): ?>
    <div class="detail-row">
        <div class="detail-label">Resolved At</div>
        <div class="detail-value"><?php echo date('M d, Y h:i A', strtotime($complaint['resolved_at'])); ?></div>
    </div>
    <?php endif; ?>
    <div class="detail-row full-width">
        <div class="detail-label">Description</div>
        <div class="detail-value"><?php echo nl2br(htmlspecialchars($complaint['description'])); ?></div>
    </div>
    <?php if ($complaint['resolution']): ?>
    <div class="detail-row full-width">
        <div class="detail-label">Resolution</div>
        <div class="detail-value"><?php echo nl2br(htmlspecialchars($complaint['resolution'])); ?></div>
    </div>
    <?php endif; ?>
</div>

<style>
    .complaint-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    
    .detail-row {
        display: flex;
        flex-direction: column;
    }
    
    .detail-row.full-width {
        grid-column: span 2;
    }
    
    .detail-label {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: 5px;
    }
    
    .detail-value {
        padding: 10px;
        background: #f8f9fa;
        border-radius: 6px;
        border-left: 3px solid var(--primary);
    }
</style>