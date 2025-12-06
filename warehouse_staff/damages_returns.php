<?php
require_once 'includes/header.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['report_damage_return'])) {
    $item_id = intval($_POST['item_id']);
    $type = $conn->real_escape_string($_POST['type']);
    $quantity = intval($_POST['quantity']);
    $reason = $conn->real_escape_string($_POST['reason']);
    $user_id = $_SESSION['user_id'];
    
    // Insert damage/return record
    $sql = "INSERT INTO damages_returns (item_id, user_id, type, quantity, reason) 
            VALUES ($item_id, $user_id, '$type', $quantity, '$reason')";
    
    if ($conn->query($sql)) {
        // Update inventory if type is damage
        if ($type == 'damage') {
            $conn->query("UPDATE inventory SET quantity = quantity - $quantity WHERE item_id = $item_id");
            
            // Record transaction
            $conn->query("INSERT INTO transactions (item_id, user_id, type, quantity, remarks) 
                         VALUES ($item_id, $user_id, 'damage', $quantity, '$reason')");
        }
        
        $success = "Report submitted successfully!";
    } else {
        $error = "Error submitting report: " . $conn->error;
    }
}

// Get all damages/returns
$reports = $conn->query("
    SELECT dr.*, i.item_name, u.name as reported_by
    FROM damages_returns dr
    JOIN inventory i ON dr.item_id = i.item_id
    JOIN users u ON dr.user_id = u.id
    ORDER BY dr.created_at DESC
");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Report Damage/Return</h3>
        <button class="btn btn-primary" onclick="showReportModal()">
            <i class="fas fa-plus"></i> New Report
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
                <th>Date</th>
                <th>Item</th>
                <th>Type</th>
                <th>Quantity</th>
                <th>Reason</th>
                <th>Reported By</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($report = $reports->fetch_assoc()): ?>
            <tr>
                <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                <td><?php echo htmlspecialchars($report['item_name']); ?></td>
                <td>
                    <span class="badge <?php echo $report['type'] == 'damage' ? 'badge-danger' : 'badge-warning'; ?>">
                        <?php echo ucfirst($report['type']); ?>
                    </span>
                </td>
                <td><?php echo $report['quantity']; ?></td>
                <td><?php echo htmlspecialchars($report['reason'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($report['reported_by']); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Report Modal -->
<div class="modal" id="reportModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Report Damage/Return</h3>
            <button class="close-modal" onclick="hideModal('reportModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="reportForm">
                <div class="form-group">
                    <label for="item_id">Item</label>
                    <select class="form-control" id="item_id" name="item_id" required>
                        <option value="">Select Item</option>
                        <?php
                        $items = $conn->query("SELECT * FROM inventory ORDER BY item_name");
                        while ($item = $items->fetch_assoc()): ?>
                        <option value="<?php echo $item['item_id']; ?>">
                            <?php echo htmlspecialchars($item['item_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="type">Type</label>
                    <select class="form-control" id="type" name="type" required>
                        <option value="damage">Damage</option>
                        <option value="return">Return</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="quantity">Quantity</label>
                    <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                </div>
                <div class="form-group">
                    <label for="reason">Reason</label>
                    <textarea class="form-control" id="reason" name="reason" rows="3" required></textarea>
                </div>
                <input type="hidden" name="report_damage_return" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('reportModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="reportForm">Submit Report</button>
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
        max-width: 600px;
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
    
    .badge-warning {
        background: rgba(255, 193, 7, 0.1);
        color: #ffc107;
    }
    
    .badge-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
    }
</style>

<script>
    function showReportModal() {
        document.getElementById('reportModal').style.display = 'flex';
    }
    
    function hideModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }
    
    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.className === 'modal') {
            event.target.style.display = 'none';
        }
    }
</script>

<?php require_once 'includes/footer.php'; ?>