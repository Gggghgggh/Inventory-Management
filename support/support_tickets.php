<?php
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_ticket'])) {
        // Add new support ticket
        $subject = $conn->real_escape_string($_POST['subject']);
        $description = $conn->real_escape_string($_POST['description']);
        $priority = $conn->real_escape_string($_POST['priority']);
        $user_id = $_SESSION['user_id'];
        
        $sql = "INSERT INTO support_tickets (user_id, subject, description, priority) 
                VALUES ($user_id, '$subject', '$description', '$priority')";
        
        if ($conn->query($sql)) {
            $success = "Ticket created successfully!";
        } else {
            $error = "Error creating ticket: " . $conn->error;
        }
    } elseif (isset($_POST['update_ticket'])) {
        // Update ticket status
        $ticket_id = intval($_POST['ticket_id']);
        $status = $conn->real_escape_string($_POST['status']);
        $resolution = $conn->real_escape_string($_POST['resolution'] ?? '');
        
        $sql = "UPDATE support_tickets SET 
                status = '$status',
                resolution = '$resolution',
                resolved_at = " . ($status == 'resolved' ? "NOW()" : "NULL") . ",
                updated_at = NOW()
                WHERE ticket_id = $ticket_id";
        
        if ($conn->query($sql)) {
            $success = "Ticket updated successfully!";
        } else {
            $error = "Error updating ticket: " . $conn->error;
        }
    }
}

// Get all support tickets
$tickets = $conn->query("
    SELECT t.*, u.name as created_by 
    FROM support_tickets t
    JOIN users u ON t.user_id = u.id
    ORDER BY 
        CASE WHEN t.status = 'open' THEN 1
             WHEN t.status = 'in_progress' THEN 2
             WHEN t.status = 'resolved' THEN 3
             ELSE 4 END,
        CASE t.priority
            WHEN 'high' THEN 1
            WHEN 'medium' THEN 2
            ELSE 3 END,
        t.created_at DESC
");

// Get ticket details for the view modal if ticket_id is provided
$ticket_details = null;
if (isset($_GET['view_ticket_id'])) {
    $ticket_id = intval($_GET['view_ticket_id']);
    $result = $conn->query("
        SELECT t.*, u.name as created_by 
        FROM support_tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.ticket_id = $ticket_id
    ");
    $ticket_details = $result->fetch_assoc();
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Support Tickets</h3>
        <button class="btn btn-primary" onclick="showAddModal()">
            <i class="fas fa-plus"></i> New Ticket
        </button>
    </div>
    
    <?php if (isset($success)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <table>
        <thead>
            <tr>
                <th>Ticket #</th>
                <th>Subject</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Created By</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($ticket = $tickets->fetch_assoc()): ?>
            <tr>
                <td>T-<?php echo str_pad($ticket['ticket_id'], 5, '0', STR_PAD_LEFT); ?></td>
                <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                <td>
                    <span class="badge <?php 
                        switch($ticket['status']) {
                            case 'open': echo 'badge-warning'; break;
                            case 'in_progress': echo 'badge-info'; break;
                            case 'resolved': echo 'badge-success'; break;
                            case 'closed': echo 'badge-secondary'; break;
                        }
                    ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $ticket['status'])); ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?php 
                        switch($ticket['priority']) {
                            case 'low': echo 'badge-success'; break;
                            case 'medium': echo 'badge-warning'; break;
                            case 'high': echo 'badge-danger'; break;
                        }
                    ?>">
                        <?php echo ucfirst($ticket['priority']); ?>
                    </span>
                </td>
                <td><?php echo htmlspecialchars($ticket['created_by']); ?></td>
                <td><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick="showDetailsModal(<?php echo $ticket['ticket_id']; ?>)">
                        <i class="fas fa-eye"></i> View
                    </button>
                    <?php if ($ticket['status'] != 'resolved' && $ticket['status'] != 'closed'): ?>
                    <button class="btn btn-sm btn-info" onclick="showUpdateModal(<?php echo $ticket['ticket_id']; ?>, '<?php echo $ticket['status']; ?>')">
                        <i class="fas fa-edit"></i> Update
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add Ticket Modal -->
<div class="modal" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Create New Support Ticket</h3>
            <button class="close-modal" onclick="hideModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="addForm">
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" class="form-control" id="subject" name="subject" required>
                </div>
                <div class="form-group">
                    <label for="priority">Priority</label>
                    <select class="form-control" id="priority" name="priority" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="5" required></textarea>
                </div>
                <input type="hidden" name="add_ticket" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="addForm">Create Ticket</button>
        </div>
    </div>
</div>

<!-- Ticket Details Modal -->
<div class="modal" id="detailsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Ticket Details</h3>
            <button class="close-modal" onclick="hideModal('detailsModal')">&times;</button>
        </div>
        <div class="modal-body" id="ticketDetails">
            <?php if ($ticket_details): ?>
            <div class="ticket-details">
                <div class="detail-row">
                    <div class="detail-label">Ticket ID:</div>
                    <div class="detail-value">T-<?php echo str_pad($ticket_details['ticket_id'], 5, '0', STR_PAD_LEFT); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Subject:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($ticket_details['subject']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Description:</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($ticket_details['description'])); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Status:</div>
                    <div class="detail-value">
                        <span class="badge <?php 
                            switch($ticket_details['status']) {
                                case 'open': echo 'badge-warning'; break;
                                case 'in_progress': echo 'badge-info'; break;
                                case 'resolved': echo 'badge-success'; break;
                                case 'closed': echo 'badge-secondary'; break;
                            }
                        ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $ticket_details['status'])); ?>
                        </span>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Priority:</div>
                    <div class="detail-value">
                        <span class="badge <?php 
                            switch($ticket_details['priority']) {
                                case 'low': echo 'badge-success'; break;
                                case 'medium': echo 'badge-warning'; break;
                                case 'high': echo 'badge-danger'; break;
                            }
                        ?>">
                            <?php echo ucfirst($ticket_details['priority']); ?>
                        </span>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Created By:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($ticket_details['created_by']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Created Date:</div>
                    <div class="detail-value"><?php echo date('M d, Y g:i A', strtotime($ticket_details['created_at'])); ?></div>
                </div>
                <?php if ($ticket_details['updated_at']): ?>
                <div class="detail-row">
                    <div class="detail-label">Last Updated:</div>
                    <div class="detail-value"><?php echo date('M d, Y g:i A', strtotime($ticket_details['updated_at'])); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($ticket_details['resolved_at']): ?>
                <div class="detail-row">
                    <div class="detail-label">Resolved Date:</div>
                    <div class="detail-value"><?php echo date('M d, Y g:i A', strtotime($ticket_details['resolved_at'])); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($ticket_details['resolution']): ?>
                <div class="detail-row">
                    <div class="detail-label">Resolution Notes:</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($ticket_details['resolution'])); ?></div>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="text-center">
                <p>Loading ticket details...</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('detailsModal')">Close</button>
        </div>
    </div>
</div>

<!-- Update Ticket Modal -->
<div class="modal" id="updateModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Update Ticket Status</h3>
            <button class="close-modal" onclick="hideModal('updateModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="updateForm">
                <input type="hidden" id="update_ticket_id" name="ticket_id">
                <div class="form-group">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status" required>
                        <option value="open">Open</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="resolution">Resolution Notes</label>
                    <textarea class="form-control" id="resolution" name="resolution" rows="5" placeholder="Enter resolution details..."></textarea>
                </div>
                <input type="hidden" name="update_ticket" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('updateModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="updateForm">Update Ticket</button>
        </div>
    </div>
</div>

<style>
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
    
    /* Ticket Details Styles */
    .ticket-details {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    
    .detail-row {
        display: flex;
        border-bottom: 1px solid var(--light-gray);
        padding: 10px 0;
    }
    
    .detail-label {
        flex: 0 0 150px;
        font-weight: 600;
        color: var(--dark);
    }
    
    .detail-value {
        flex: 1;
        color: var(--gray);
    }
    
    .text-center {
        text-align: center;
    }
    
    /* Forms */
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        color: var(--dark);
    }
    
    .form-control {
        width: 100%;
        padding: 10px 15px;
        border: 1px solid var(--light-gray);
        border-radius: 6px;
        font-size: 1rem;
        transition: var(--transition);
    }
    
    textarea.form-control {
        min-height: 100px;
        resize: vertical;
    }
    
    .form-control:focus {
        border-color: var(--primary);
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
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
    
    .btn-info {
        background: #17a2b8;
        color: white;
    }
    
    .btn-info:hover {
        background: #138496;
        color: white;
    }
    
    /* Alerts */
    .alert {
        padding: 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
    }
    
    .alert-success {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
        border-left: 4px solid #28a745;
    }
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left: 4px solid #dc3545;
    }
    
    /* Badges */
    .badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 20px;
        font-size: 0.75rem;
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
</style>

<script>
    // Modal functions
    function showAddModal() {
        document.getElementById('addModal').style.display = 'flex';
    }
    
    function showDetailsModal(ticketId) {
        // Redirect to same page with ticket ID parameter to load details
        window.location.href = 'support_tickets.php?view_ticket_id=' + ticketId;
    }
    
    function showUpdateModal(ticketId, currentStatus) {
        document.getElementById('update_ticket_id').value = ticketId;
        document.getElementById('status').value = currentStatus;
        document.getElementById('updateModal').style.display = 'flex';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        // If closing details modal, remove the URL parameter
        if (modalId === 'detailsModal') {
            if (window.location.href.includes('view_ticket_id')) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        }
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
            // If closing details modal, remove the URL parameter
            if (event.target.id === 'detailsModal' && window.location.href.includes('view_ticket_id')) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        }
    }
    
    // Auto-show details modal if ticket_id is in URL
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_GET['view_ticket_id']) && $ticket_details): ?>
            document.getElementById('detailsModal').style.display = 'flex';
        <?php endif; ?>
    });
</script>

<?php require_once 'includes/footer.php'; ?>