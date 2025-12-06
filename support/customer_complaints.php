<?php
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_complaint'])) {
        // Add new customer complaint
        $customer_name = $conn->real_escape_string($_POST['customer_name']);
        $customer_contact = $conn->real_escape_string($_POST['customer_contact']);
        $subject = $conn->real_escape_string($_POST['subject']);
        $description = $conn->real_escape_string($_POST['description']);
        $priority = $conn->real_escape_string($_POST['priority']);
        
        $sql = "INSERT INTO customer_complaints (customer_name, customer_contact, subject, description, priority) 
                VALUES ('$customer_name', '$customer_contact', '$subject', '$description', '$priority')";
        
        if ($conn->query($sql)) {
            $success = "Complaint registered successfully!";
        } else {
            $error = "Error registering complaint: " . $conn->error;
        }
    } elseif (isset($_POST['update_complaint'])) {
        // Update complaint status
        $complaint_id = intval($_POST['complaint_id']);
        $status = $conn->real_escape_string($_POST['status']);
        $priority = $conn->real_escape_string($_POST['priority']);
        $assigned_to = !empty($_POST['assigned_to']) ? intval($_POST['assigned_to']) : 'NULL';
        
        $sql = "UPDATE customer_complaints SET 
                status = '$status',
                priority = '$priority',
                assigned_to = $assigned_to,
                updated_at = NOW()
                WHERE complaint_id = $complaint_id";
        
        if ($conn->query($sql)) {
            $success = "Complaint updated successfully!";
        } else {
            $error = "Error updating complaint: " . $conn->error;
        }
    } elseif (isset($_POST['resolve_complaint'])) {
        // Resolve complaint
        $complaint_id = intval($_POST['complaint_id']);
        $resolution_notes = $conn->real_escape_string($_POST['resolution_notes'] ?? '');
        
        $sql = "UPDATE customer_complaints SET 
                status = 'resolved',
                resolved_at = NOW(),
                updated_at = NOW()
                WHERE complaint_id = $complaint_id";
        
        if ($conn->query($sql)) {
            $success = "Complaint marked as resolved!";
        } else {
            $error = "Error resolving complaint: " . $conn->error;
        }
    }
}

// Get all customer complaints
$complaints = $conn->query("
    SELECT c.*, u.name as assigned_to_name 
    FROM customer_complaints c
    LEFT JOIN users u ON c.assigned_to = u.id
    ORDER BY 
        CASE WHEN c.status = 'open' THEN 1
             WHEN c.status = 'investigating' THEN 2
             WHEN c.status = 'resolved' THEN 3
             ELSE 4 END,
        CASE c.priority
            WHEN 'critical' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            ELSE 4 END,
        c.created_at DESC
");

// Get support staff for assignment
$support_staff = $conn->query("
    SELECT id, name FROM users 
    WHERE role IN ('support', 'admin', 'super_admin') 
    ORDER BY name
");

// Get complaint details for the view modal if complaint_id is provided
$complaint_details = null;
if (isset($_GET['view_complaint_id'])) {
    $complaint_id = intval($_GET['view_complaint_id']);
    $result = $conn->query("
        SELECT c.*, u.name as assigned_to_name 
        FROM customer_complaints c 
        LEFT JOIN users u ON c.assigned_to = u.id 
        WHERE c.complaint_id = $complaint_id
    ");
    $complaint_details = $result->fetch_assoc();
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Customer Complaints</h3>
        <button class="btn btn-primary" onclick="showAddModal()">
            <i class="fas fa-plus"></i> Register Complaint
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
                <th>Complaint #</th>
                <th>Customer</th>
                <th>Subject</th>
                <th>Status</th>
                <th>Priority</th>
                <th>Assigned To</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($complaint = $complaints->fetch_assoc()): ?>
            <tr>
                <td>C-<?php echo str_pad($complaint['complaint_id'], 5, '0', STR_PAD_LEFT); ?></td>
                <td>
                    <div><strong><?php echo htmlspecialchars($complaint['customer_name']); ?></strong></div>
                    <small class="text-muted"><?php echo htmlspecialchars($complaint['customer_contact']); ?></small>
                </td>
                <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
                <td>
                    <span class="badge <?php 
                        switch($complaint['status']) {
                            case 'open': echo 'badge-warning'; break;
                            case 'investigating': echo 'badge-info'; break;
                            case 'resolved': echo 'badge-success'; break;
                            case 'closed': echo 'badge-secondary'; break;
                        }
                    ?>">
                        <?php echo ucfirst($complaint['status']); ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?php 
                        switch($complaint['priority']) {
                            case 'low': echo 'badge-success'; break;
                            case 'medium': echo 'badge-warning'; break;
                            case 'high': echo 'badge-danger'; break;
                            case 'critical': echo 'badge-critical'; break;
                        }
                    ?>">
                        <?php echo ucfirst($complaint['priority']); ?>
                    </span>
                </td>
                <td>
                    <?php if ($complaint['assigned_to_name']): ?>
                        <?php echo htmlspecialchars($complaint['assigned_to_name']); ?>
                    <?php else: ?>
                        <span class="text-muted">Not assigned</span>
                    <?php endif; ?>
                </td>
                <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick="showDetailsModal(<?php echo $complaint['complaint_id']; ?>)">
                        <i class="fas fa-eye"></i> View
                    </button>
                    <?php if ($complaint['status'] != 'resolved' && $complaint['status'] != 'closed'): ?>
                    <button class="btn btn-sm btn-info" onclick="showUpdateModal(<?php echo $complaint['complaint_id']; ?>, '<?php echo $complaint['status']; ?>', '<?php echo $complaint['priority']; ?>', <?php echo $complaint['assigned_to'] ?: 'null'; ?>)">
                        <i class="fas fa-edit"></i> Update
                    </button>
                    <?php endif; ?>
                    <?php if ($complaint['status'] != 'resolved' && $complaint['status'] != 'closed'): ?>
                    <button class="btn btn-sm btn-success" onclick="showResolveModal(<?php echo $complaint['complaint_id']; ?>)">
                        <i class="fas fa-check"></i> Resolve
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add Complaint Modal -->
<div class="modal" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Register New Complaint</h3>
            <button class="close-modal" onclick="hideModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="addForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="customer_name">Customer Name *</label>
                        <input type="text" class="form-control" id="customer_name" name="customer_name" required>
                    </div>
                    <div class="form-group">
                        <label for="customer_contact">Contact Info *</label>
                        <input type="text" class="form-control" id="customer_contact" name="customer_contact" placeholder="Email or Phone" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="subject">Subject *</label>
                    <input type="text" class="form-control" id="subject" name="subject" required>
                </div>
                <div class="form-group">
                    <label for="priority">Priority *</label>
                    <select class="form-control" id="priority" name="priority" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea class="form-control" id="description" name="description" rows="5" placeholder="Please provide detailed description of the complaint..." required></textarea>
                </div>
                <input type="hidden" name="add_complaint" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="addForm">Register Complaint</button>
        </div>
    </div>
</div>

<!-- Complaint Details Modal -->
<div class="modal" id="detailsModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Complaint Details</h3>
            <button class="close-modal" onclick="hideModal('detailsModal')">&times;</button>
        </div>
        <div class="modal-body" id="complaintDetails">
            <?php if ($complaint_details): ?>
            <div class="complaint-details">
                <div class="detail-row">
                    <div class="detail-label">Complaint ID:</div>
                    <div class="detail-value">C-<?php echo str_pad($complaint_details['complaint_id'], 5, '0', STR_PAD_LEFT); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Customer Name:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($complaint_details['customer_name']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Contact Info:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($complaint_details['customer_contact']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Subject:</div>
                    <div class="detail-value"><?php echo htmlspecialchars($complaint_details['subject']); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Description:</div>
                    <div class="detail-value"><?php echo nl2br(htmlspecialchars($complaint_details['description'])); ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Status:</div>
                    <div class="detail-value">
                        <span class="badge <?php 
                            switch($complaint_details['status']) {
                                case 'open': echo 'badge-warning'; break;
                                case 'investigating': echo 'badge-info'; break;
                                case 'resolved': echo 'badge-success'; break;
                                case 'closed': echo 'badge-secondary'; break;
                            }
                        ?>">
                            <?php echo ucfirst($complaint_details['status']); ?>
                        </span>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Priority:</div>
                    <div class="detail-value">
                        <span class="badge <?php 
                            switch($complaint_details['priority']) {
                                case 'low': echo 'badge-success'; break;
                                case 'medium': echo 'badge-warning'; break;
                                case 'high': echo 'badge-danger'; break;
                                case 'critical': echo 'badge-critical'; break;
                            }
                        ?>">
                            <?php echo ucfirst($complaint_details['priority']); ?>
                        </span>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Assigned To:</div>
                    <div class="detail-value">
                        <?php if ($complaint_details['assigned_to_name']): ?>
                            <?php echo htmlspecialchars($complaint_details['assigned_to_name']); ?>
                        <?php else: ?>
                            <span class="text-muted">Not assigned</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Created Date:</div>
                    <div class="detail-value"><?php echo date('M d, Y g:i A', strtotime($complaint_details['created_at'])); ?></div>
                </div>
                <?php if ($complaint_details['updated_at'] && $complaint_details['updated_at'] != '0000-00-00 00:00:00'): ?>
                <div class="detail-row">
                    <div class="detail-label">Last Updated:</div>
                    <div class="detail-value"><?php echo date('M d, Y g:i A', strtotime($complaint_details['updated_at'])); ?></div>
                </div>
                <?php endif; ?>
                <?php if ($complaint_details['resolved_at'] && $complaint_details['resolved_at'] != '0000-00-00 00:00:00'): ?>
                <div class="detail-row">
                    <div class="detail-label">Resolved Date:</div>
                    <div class="detail-value"><?php echo date('M d, Y g:i A', strtotime($complaint_details['resolved_at'])); ?></div>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div class="text-center">
                <p>Loading complaint details...</p>
            </div>
            <?php endif; ?>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('detailsModal')">Close</button>
        </div>
    </div>
</div>

<!-- Update Complaint Modal -->
<div class="modal" id="updateModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Update Complaint</h3>
            <button class="close-modal" onclick="hideModal('updateModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="updateForm">
                <input type="hidden" id="update_complaint_id" name="complaint_id">
                <div class="form-group">
                    <label for="status">Status</label>
                    <select class="form-control" id="status" name="status" required>
                        <option value="open">Open</option>
                        <option value="investigating">Investigating</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="priority">Priority</label>
                    <select class="form-control" id="update_priority" name="priority" required>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="assigned_to">Assign To</label>
                    <select class="form-control" id="assigned_to" name="assigned_to">
                        <option value="">Not Assigned</option>
                        <?php while ($staff = $support_staff->fetch_assoc()): ?>
                        <option value="<?php echo $staff['id']; ?>"><?php echo htmlspecialchars($staff['name']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <input type="hidden" name="update_complaint" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('updateModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="updateForm">Update Complaint</button>
        </div>
    </div>
</div>

<!-- Resolve Complaint Modal -->
<div class="modal" id="resolveModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Resolve Complaint</h3>
            <button class="close-modal" onclick="hideModal('resolveModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="resolveForm">
                <input type="hidden" id="resolve_complaint_id" name="complaint_id">
                <div class="form-group">
                    <label for="resolution_notes">Resolution Notes (Optional)</label>
                    <textarea class="form-control" id="resolution_notes" name="resolution_notes" rows="4" placeholder="Add any notes about how the complaint was resolved..."></textarea>
                </div>
                <input type="hidden" name="resolve_complaint" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('resolveModal')">Cancel</button>
            <button class="btn btn-success" type="submit" form="resolveForm">Mark as Resolved</button>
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
    
    /* Form Layout */
    .form-row {
        display: flex;
        gap: 15px;
    }
    
    .form-row .form-group {
        flex: 1;
    }
    
    /* Complaint Details Styles */
    .complaint-details {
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
    
    .text-muted {
        color: #6c757d;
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
    
    .btn-success {
        background: #28a745;
        color: white;
    }
    
    .btn-success:hover {
        background: #218838;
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
    
    .badge-critical {
        background: rgba(220, 53, 69, 0.3);
        color: #dc3545;
        border: 1px solid #dc3545;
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
    
    function showDetailsModal(complaintId) {
        // Redirect to same page with complaint ID parameter to load details
        window.location.href = 'customer_complaints.php?view_complaint_id=' + complaintId;
    }
    
    function showUpdateModal(complaintId, currentStatus, currentPriority, assignedTo) {
        document.getElementById('update_complaint_id').value = complaintId;
        document.getElementById('status').value = currentStatus;
        document.getElementById('update_priority').value = currentPriority;
        document.getElementById('assigned_to').value = assignedTo || '';
        document.getElementById('updateModal').style.display = 'flex';
    }
    
    function showResolveModal(complaintId) {
        document.getElementById('resolve_complaint_id').value = complaintId;
        document.getElementById('resolveModal').style.display = 'flex';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        // If closing details modal, remove the URL parameter
        if (modalId === 'detailsModal') {
            if (window.location.href.includes('view_complaint_id')) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        }
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
            // If closing details modal, remove the URL parameter
            if (event.target.id === 'detailsModal' && window.location.href.includes('view_complaint_id')) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        }
    }
    
    // Auto-show details modal if complaint_id is in URL
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (isset($_GET['view_complaint_id']) && $complaint_details): ?>
            document.getElementById('detailsModal').style.display = 'flex';
        <?php endif; ?>
    });
</script>

<?php require_once 'includes/footer.php'; ?>