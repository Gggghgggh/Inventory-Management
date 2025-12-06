<?php
require_once 'includes/header.php';

// Get support stats with error handling
try {
    $open_tickets = $conn->query("
        SELECT COUNT(*) as count 
        FROM support_tickets 
        WHERE status = 'open'
    ")->fetch_assoc()['count'] ?? 0;
    
    $pending_complaints = $conn->query("
        SELECT COUNT(*) as count 
        FROM customer_complaints 
        WHERE status = 'pending'
    ")->fetch_assoc()['count'] ?? 0;
    
    $resolved_this_week = $conn->query("
        SELECT COUNT(*) as count 
        FROM support_tickets 
        WHERE status = 'resolved' 
        AND resolved_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ")->fetch_assoc()['count'] ?? 0;
    
    // Get high priority tickets count
    $high_priority_tickets = $conn->query("
        SELECT COUNT(*) as count 
        FROM support_tickets 
        WHERE status IN ('open', 'in_progress') 
        AND priority = 'high'
    ")->fetch_assoc()['count'] ?? 0;

} catch (Exception $e) {
    $error = "Error loading dashboard statistics: " . $e->getMessage();
    $open_tickets = $pending_complaints = $resolved_this_week = $high_priority_tickets = 0;
}
?>

<div class="stats">
    <div class="card card-warning">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $open_tickets; ?></h3>
                <p>Open Tickets</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-ticket-alt"></i>
            </div>
        </div>
        <a href="support_tickets.php?status=open" class="card-link"></a>
    </div>
    
    <div class="card card-danger">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $pending_complaints; ?></h3>
                <p>Pending Complaints</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <a href="customer_complaints.php?status=pending" class="card-link"></a>
    </div>
    
    <div class="card card-info">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $high_priority_tickets; ?></h3>
                <p>High Priority</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
        </div>
        <a href="support_tickets.php?priority=high" class="card-link"></a>
    </div>
    
    <div class="card card-success">
        <div class="card-header">
            <div class="card-content">
                <h3><?php echo $resolved_this_week; ?></h3>
                <p>Resolved This Week</p>
            </div>
            <div class="card-icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <a href="support_tickets.php?status=resolved" class="card-link"></a>
    </div>
</div>

<?php if (isset($error)): ?>
<div class="alert alert-danger">
    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
</div>
<?php endif; ?>

<div class="dashboard-grid">
    <div class="dashboard-column">
        <div class="table-container">
            <div class="table-header">
                <h3>Recent Support Tickets</h3>
                <a href="support_tickets.php">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php
            try {
                $tickets = $conn->query("
                    SELECT t.*, u.name as created_by 
                    FROM support_tickets t
                    JOIN users u ON t.user_id = u.id
                    ORDER BY 
                        CASE WHEN t.status = 'open' THEN 1
                             WHEN t.status = 'in_progress' THEN 2
                             ELSE 3 END,
                        CASE t.priority
                            WHEN 'high' THEN 1
                            WHEN 'medium' THEN 2
                            ELSE 3 END,
                        t.created_at DESC
                    LIMIT 5
                ");
                
                if ($tickets->num_rows == 0): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No support tickets found.
                </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Created By</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($ticket = $tickets->fetch_assoc()): ?>
                        <tr onclick="window.location.href='support_tickets.php#ticket-<?php echo $ticket['ticket_id']; ?>'" style="cursor: pointer;">
                            <td><strong>T-<?php echo str_pad($ticket['ticket_id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                            <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                            <td>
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
                            </td>
                            <td>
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
                            </td>
                            <td><?php echo htmlspecialchars($ticket['created_by']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php endif;
                
            } catch (Exception $e) {
                echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error loading support tickets: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
    </div>
    
    <div class="dashboard-column">
        <div class="table-container">
            <div class="table-header">
                <h3>Recent Customer Complaints</h3>
                <a href="customer_complaints.php">View All <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php
            try {
                // Fixed query - using customer_name directly from customer_complaints table
                $complaints = $conn->query("
                    SELECT c.*, c.customer_name 
                    FROM customer_complaints c
                    ORDER BY 
                        CASE WHEN c.status = 'pending' THEN 1
                             WHEN c.status = 'investigating' THEN 2
                             ELSE 3 END,
                        CASE c.priority
                            WHEN 'critical' THEN 1
                            WHEN 'high' THEN 2
                            WHEN 'medium' THEN 3
                            ELSE 4 END,
                        c.created_at DESC
                    LIMIT 5
                ");
                
                if ($complaints->num_rows == 0): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No customer complaints found.
                </div>
                <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Complaint #</th>
                            <th>Customer</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($complaint = $complaints->fetch_assoc()): ?>
                        <tr onclick="window.location.href='customer_complaints.php#complaint-<?php echo $complaint['complaint_id']; ?>'" style="cursor: pointer;">
                            <td><strong>C-<?php echo str_pad($complaint['complaint_id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                            <td><?php echo htmlspecialchars($complaint['customer_name'] ?? 'Anonymous'); ?></td>
                            <td><?php echo htmlspecialchars($complaint['subject']); ?></td>
                            <td>
                                <span class="badge <?php 
                                    switch($complaint['status']) {
                                        case 'pending': echo 'badge-warning'; break;
                                        case 'investigating': echo 'badge-info'; break;
                                        case 'resolved': echo 'badge-success'; break;
                                        case 'closed': echo 'badge-secondary'; break;
                                        default: echo 'badge-secondary';
                                    }
                                ?>">
                                    <?php echo ucfirst($complaint['status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?php 
                                    switch($complaint['priority']) {
                                        case 'critical': echo 'badge-danger'; break;
                                        case 'high': echo 'badge-warning'; break;
                                        case 'medium': echo 'badge-info'; break;
                                        case 'low': echo 'badge-success'; break;
                                        default: echo 'badge-secondary';
                                    }
                                ?>">
                                    <?php echo ucfirst($complaint['priority']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($complaint['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php endif;
                
            } catch (Exception $e) {
                echo '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error loading customer complaints: ' . $e->getMessage() . '</div>';
            }
            ?>
        </div>
    </div>
</div>

<style>
    /* Stats Cards */
    .stats {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }
    
    .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
    }
    
    .card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
    }
    
    .card-warning::before {
        background: var(--warning);
    }
    
    .card-danger::before {
        background: var(--danger);
    }
    
    .card-success::before {
        background: var(--success);
    }
    
    .card-info::before {
        background: var(--info);
    }
    
    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 15px;
    }
    
    .card-icon {
        width: 50px;
        height: 50px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    
    .card-warning .card-icon {
        background: rgba(248, 150, 30, 0.1);
        color: var(--warning);
    }
    
    .card-danger .card-icon {
        background: rgba(247, 37, 133, 0.1);
        color: var(--danger);
    }
    
    .card-success .card-icon {
        background: rgba(76, 201, 240, 0.1);
        color: var(--success);
    }
    
    .card-info .card-icon {
        background: rgba(23, 162, 184, 0.1);
        color: var(--info);
    }
    
    .card-content h3 {
        font-size: 1.8rem;
        margin: 0;
        color: var(--dark);
    }
    
    .card-content p {
        margin: 5px 0 0;
        color: var(--gray);
        font-size: 0.9rem;
    }
    
    .card-link {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 1;
    }
    
    /* Dashboard Grid */
    .dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .dashboard-column {
        display: flex;
        flex-direction: column;
    }
    
    /* Tables */
    .table-container {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 0;
        flex: 1;
    }
    
    .table-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 15px;
    }
    
    .table-header h3 {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark);
        margin: 0;
    }
    
    .table-header a {
        color: var(--primary);
        text-decoration: none;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
    }
    
    .table-header a i {
        margin-left: 5px;
    }
    
    table {
        width: 100%;
        border-collapse: collapse;
    }
    
    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid var(--light-gray);
    }
    
    th {
        background-color: #f8f9fa;
        font-weight: 600;
        color: var(--gray);
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.5px;
    }
    
    tr:hover {
        background-color: #f8f9fa;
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
    
    .alert-info {
        background: rgba(23, 162, 184, 0.1);
        color: #17a2b8;
        border-left: 4px solid #17a2b8;
    }
    
    /* Responsive */
    @media (max-width: 1024px) {
        .dashboard-grid {
            grid-template-columns: 1fr;
        }
    }
    
    @media (max-width: 768px) {
        .stats {
            grid-template-columns: 1fr 1fr;
        }
        
        .table-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
    }
    
    @media (max-width: 576px) {
        .stats {
            grid-template-columns: 1fr;
        }
        
        table {
            font-size: 0.9rem;
        }
        
        th, td {
            padding: 8px 10px;
        }
    }
</style>

<script>
    // Toggle sidebar
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const main = document.getElementById('main');
        sidebar.classList.toggle('closed');
        main.classList.toggle('full');
        
        // Save state to localStorage
        const isClosed = sidebar.classList.contains('closed');
        localStorage.setItem('sidebarClosed', isClosed);
    }
    
    // Check saved state on page load
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarClosed = localStorage.getItem('sidebarClosed') === 'true';
        if (sidebarClosed) {
            document.getElementById('sidebar').classList.add('closed');
            document.getElementById('main').classList.add('full');
        }
        
        // Auto-refresh dashboard every 2 minutes
        setTimeout(function() {
            window.location.reload();
        }, 120000); // 2 minutes
    });
</script>

<?php require_once 'includes/footer.php'; ?>