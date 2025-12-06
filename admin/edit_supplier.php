<?php
$page_title = "Edit Supplier";
require_once '../includes/header.php';
require_once '../db_config.php';

// Check if user has permission to edit suppliers
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin', 'inventory_manager'];
if (!in_array($user_role, $allowed_roles)) {
    $_SESSION['error'] = "You don't have permission to edit suppliers.";
    header('Location: ../index.php');
    exit();
}

if (!isset($_GET['id'])) {
    $_SESSION['error'] = "No supplier specified.";
    header("Location: manage_suppliers.php");
    exit;
}

$id = (int)$_GET['id'];

// Use prepared statement to prevent SQL injection
$stmt = $conn->prepare("SELECT * FROM suppliers WHERE supplier_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$supplier = $result->fetch_assoc();
$stmt->close();

if (!$supplier) {
    $_SESSION['error'] = "Supplier not found.";
    header("Location: manage_suppliers.php");
    exit;
}

// Store original data for audit logging
$original_data = [
    'name' => $supplier['name'],
    'contact_person' => $supplier['contact_person'],
    'phone' => $supplier['phone'],
    'email' => $supplier['email'],
    'address' => $supplier['address']
];

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate and sanitize inputs
    $name = trim($_POST['name']);
    $contact_person = trim($_POST['contact_person']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    
    // Input validation
    $validation_errors = [];
    
    if (empty($name)) {
        $validation_errors[] = "Supplier name is required.";
    } elseif (strlen($name) > 100) {
        $validation_errors[] = "Supplier name must be less than 100 characters.";
    }
    
    if (!empty($contact_person) && strlen($contact_person) > 100) {
        $validation_errors[] = "Contact person name must be less than 100 characters.";
    }
    
    // Phone validation
    $phone_clean = preg_replace('/\D/', '', $phone);
    if (empty($phone)) {
        $validation_errors[] = "Phone number is required.";
    } elseif (strlen($phone_clean) < 10) {
        $validation_errors[] = "Please enter a valid phone number (at least 10 digits).";
    }
    
    // Email validation
    if (!empty($email)) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $validation_errors[] = "Please enter a valid email address.";
        } elseif (strlen($email) > 100) {
            $validation_errors[] = "Email must be less than 100 characters.";
        }
    }
    
    if (!empty($address) && strlen($address) > 500) {
        $validation_errors[] = "Address must be less than 500 characters.";
    }
    
    // Check for duplicate supplier name (excluding current supplier)
    $check_stmt = $conn->prepare("SELECT supplier_id FROM suppliers WHERE name = ? AND supplier_id != ?");
    $check_stmt->bind_param("si", $name, $id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $validation_errors[] = "A supplier with this name already exists.";
    }
    $check_stmt->close();
    
    // Check for duplicate phone (excluding current supplier)
    $check_phone_stmt = $conn->prepare("SELECT supplier_id FROM suppliers WHERE phone = ? AND supplier_id != ?");
    $check_phone_stmt->bind_param("si", $phone, $id);
    $check_phone_stmt->execute();
    $check_phone_result = $check_phone_stmt->get_result();
    
    if ($check_phone_result->num_rows > 0) {
        $validation_errors[] = "A supplier with this phone number already exists.";
    }
    $check_phone_stmt->close();
    
    // Check for duplicate email (excluding current supplier)
    if (!empty($email)) {
        $check_email_stmt = $conn->prepare("SELECT supplier_id FROM suppliers WHERE email = ? AND supplier_id != ?");
        $check_email_stmt->bind_param("si", $email, $id);
        $check_email_stmt->execute();
        $check_email_result = $check_email_stmt->get_result();
        
        if ($check_email_result->num_rows > 0) {
            $validation_errors[] = "A supplier with this email address already exists.";
        }
        $check_email_stmt->close();
    }
    
    if (empty($validation_errors)) {
        // Track changes for audit log
        $changes = [];
        if ($name !== $original_data['name']) {
            $changes[] = "Name: {$original_data['name']} → {$name}";
        }
        if ($contact_person !== $original_data['contact_person']) {
            $changes[] = "Contact Person: {$original_data['contact_person']} → {$contact_person}";
        }
        if ($phone !== $original_data['phone']) {
            $changes[] = "Phone: {$original_data['phone']} → {$phone}";
        }
        if ($email !== $original_data['email']) {
            $old_email = $original_data['email'] ?: 'Not set';
            $new_email = $email ?: 'Not set';
            $changes[] = "Email: {$old_email} → {$new_email}";
        }
        if ($address !== $original_data['address']) {
            $old_address = $original_data['address'] ?: 'Not set';
            $new_address = $address ?: 'Not set';
            $changes[] = "Address: {$old_address} → {$new_address}";
        }
        
        // Update supplier using prepared statement
        $update_stmt = $conn->prepare("
            UPDATE suppliers 
            SET name = ?, 
                contact_person = ?, 
                phone = ?, 
                email = ?, 
                address = ?
            WHERE supplier_id = ?
        ");
        
        // Handle NULL values for optional fields
        $contact_person = empty($contact_person) ? null : $contact_person;
        $email = empty($email) ? null : $email;
        $address = empty($address) ? null : $address;
        
        $update_stmt->bind_param(
            "sssssi", 
            $name, 
            $contact_person, 
            $phone, 
            $email, 
            $address, 
            $id
        );
        
        if ($update_stmt->execute()) {
            // Log the action in audit logs
            $user_id = $_SESSION['user_id'];
            $change_summary = empty($changes) ? "No changes made" : implode(", ", $changes);
            $action = "Updated supplier: {$supplier['name']} (ID: $id) - Changes: $change_summary";
            
            $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action) VALUES (?, ?)");
            $log_stmt->bind_param("is", $user_id, $action);
            $log_stmt->execute();
            $log_stmt->close();
            
            $success = "Supplier updated successfully!" . (empty($changes) ? " (No changes were made)" : "");
            
            // Refresh supplier data
            $refresh_stmt = $conn->prepare("SELECT * FROM suppliers WHERE supplier_id = ?");
            $refresh_stmt->bind_param("i", $id);
            $refresh_stmt->execute();
            $result = $refresh_stmt->get_result();
            $supplier = $result->fetch_assoc();
            $refresh_stmt->close();
            
            // Update original data
            $original_data = [
                'name' => $supplier['name'],
                'contact_person' => $supplier['contact_person'],
                'phone' => $supplier['phone'],
                'email' => $supplier['email'],
                'address' => $supplier['address']
            ];
            
        } else {
            $error = "Error updating supplier: " . $conn->error;
        }
        
        $update_stmt->close();
    } else {
        $error = implode("<br>", $validation_errors);
    }
}
?>

<style>
    .form-container {
        background: white;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
        max-width: 800px;
        margin: 0 auto;
    }
    
    .form-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 1px solid #e9ecef;
    }
    
    .form-header h2 {
        margin: 0;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .back-link {
        color: #4361ee;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.9rem;
    }
    
    .back-link:hover {
        text-decoration: underline;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #2c3e50;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 15px;
        border: 1px solid #e9ecef;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
        background: #fff;
    }
    
    .form-control:focus {
        border-color: #4361ee;
        outline: none;
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
    }
    
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 500;
        text-decoration: none;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 0.95rem;
        gap: 8px;
    }
    
    .btn-primary {
        background: #4361ee;
        color: white;
    }
    
    .btn-primary:hover {
        background: #3a56d4;
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
    }
    
    .btn-secondary:hover {
        background: #5a6268;
        color: white;
    }
    
    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
    }
    
    .supplier-info {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .info-item {
        display: flex;
        flex-direction: column;
    }
    
    .info-label {
        font-size: 0.8rem;
        color: #6c757d;
        margin-bottom: 4px;
    }
    
    .info-value {
        font-weight: 600;
        color: #2c3e50;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 15px;
        margin-top: 15px;
    }
    
    .stat-item {
        text-align: center;
        padding: 15px;
        background: white;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }
    
    .stat-number {
        font-size: 1.5rem;
        font-weight: 700;
        color: #4361ee;
        display: block;
    }
    
    .stat-label {
        font-size: 0.8rem;
        color: #6c757d;
        margin-top: 5px;
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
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
    
    .alert-danger {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
        border-left-color: #dc3545;
    }
    
    .alert i {
        margin-right: 10px;
        font-size: 1.2rem;
    }
    
    .current-value {
        background: #e9ecef;
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 0.9rem;
        margin-top: 5px;
        border-left: 3px solid #4361ee;
    }
    
    .required::after {
        content: " *";
        color: #dc3545;
    }
    
    .supplier-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4361ee, #3a56d4);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 2rem;
        font-weight: 600;
        margin-bottom: 20px;
    }
</style>

<div class="form-container">
    <div class="form-header">
        <h2><i class="fas fa-truck"></i> Edit Supplier</h2>
        <a href="manage_suppliers.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Suppliers
        </a>
    </div>

    <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <!-- Supplier Information -->
    <div class="supplier-info">
        <div class="supplier-avatar">
            <?php echo strtoupper(substr($supplier['name'], 0, 1)); ?>
        </div>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Supplier ID</span>
                <span class="info-value">#<?php echo $supplier['supplier_id']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Created</span>
                <span class="info-value"><?php echo date('M d, Y', strtotime($supplier['created_at'])); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Status</span>
                <span class="info-value text-success">Active</span>
            </div>
        </div>
        
        <!-- Supplier Statistics -->
        <?php
        // Get supplier statistics
        $stats_stmt = $conn->prepare("
            SELECT 
                COUNT(po_id) as total_orders,
                SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as completed_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders
            FROM purchase_orders 
            WHERE supplier_id = ?
        ");
        $stats_stmt->bind_param("i", $id);
        $stats_stmt->execute();
        $stats_result = $stats_stmt->get_result();
        $stats = $stats_result->fetch_assoc();
        $stats_stmt->close();
        ?>
        
        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['total_orders'] ?? 0; ?></span>
                <span class="stat-label">Total Orders</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['completed_orders'] ?? 0; ?></span>
                <span class="stat-label">Completed</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['pending_orders'] ?? 0; ?></span>
                <span class="stat-label">Pending</span>
            </div>
        </div>
    </div>

    <!-- Edit Supplier Form -->
    <form method="POST">
        <div class="form-group">
            <label for="name" class="required">Supplier Name</label>
            <input type="text" class="form-control" id="name" name="name" 
                   value="<?php echo htmlspecialchars($supplier['name']); ?>" required maxlength="100">
            <div class="current-value">
                <strong>Current:</strong> <?php echo htmlspecialchars($original_data['name']); ?>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="contact_person">Contact Person</label>
                <input type="text" class="form-control" id="contact_person" name="contact_person" 
                       value="<?php echo htmlspecialchars($supplier['contact_person']); ?>" maxlength="100">
                <div class="current-value">
                    <strong>Current:</strong> <?php echo htmlspecialchars($original_data['contact_person'] ?: 'Not set'); ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="phone" class="required">Phone Number</label>
                <input type="tel" class="form-control" id="phone" name="phone" 
                       value="<?php echo htmlspecialchars($supplier['phone']); ?>" required>
                <div class="current-value">
                    <strong>Current:</strong> <?php echo htmlspecialchars($original_data['phone']); ?>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?php echo htmlspecialchars($supplier['email']); ?>" maxlength="100">
                <div class="current-value">
                    <strong>Current:</strong> <?php echo htmlspecialchars($original_data['email'] ?: 'Not set'); ?>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="address">Address</label>
            <textarea class="form-control" id="address" name="address" rows="3" maxlength="500"><?php echo htmlspecialchars($supplier['address']); ?></textarea>
            <div class="current-value">
                <strong>Current:</strong> <?php echo htmlspecialchars($original_data['address'] ?: 'Not set'); ?>
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update Supplier
            </button>
            <a href="manage_suppliers.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form validation
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const name = document.getElementById('name').value.trim();
                const phone = document.getElementById('phone').value.trim();
                const email = document.getElementById('email').value.trim();
                
                if (!name) {
                    e.preventDefault();
                    alert('Supplier name is required.');
                    return false;
                }
                
                if (!phone) {
                    e.preventDefault();
                    alert('Phone number is required.');
                    return false;
                }
                
                // Basic phone validation
                const phoneClean = phone.replace(/\D/g, '');
                if (phoneClean.length < 10) {
                    e.preventDefault();
                    alert('Please enter a valid phone number (at least 10 digits).');
                    return false;
                }
                
                // Email validation
                if (email && !isValidEmail(email)) {
                    e.preventDefault();
                    alert('Please enter a valid email address.');
                    return false;
                }
                
                return true;
            });
        }
        
        // Email validation function
        function isValidEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
        
        // Real-time change detection
        const inputs = document.querySelectorAll('input, textarea');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const currentValueDisplay = this.closest('.form-group').querySelector('.current-value');
                if (currentValueDisplay) {
                    const originalText = currentValueDisplay.textContent.replace('Current:', '').trim();
                    const originalValue = originalText === 'Not set' ? '' : originalText;
                    
                    if (this.value !== originalValue && this.value !== '') {
                        this.style.borderColor = '#28a745';
                        this.style.boxShadow = '0 0 0 3px rgba(40, 167, 69, 0.1)';
                    } else {
                        this.style.borderColor = '#e9ecef';
                        this.style.boxShadow = 'none';
                    }
                }
            });
        });
        
        // Phone number formatting
        const phoneInput = document.getElementById('phone');
        if (phoneInput) {
            phoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 0) {
                    // Format as 0712 345 678
                    if (value.length <= 4) {
                        value = value;
                    } else if (value.length <= 7) {
                        value = value.substring(0, 4) + ' ' + value.substring(4);
                    } else {
                        value = value.substring(0, 4) + ' ' + value.substring(4, 7) + ' ' + value.substring(7, 10);
                    }
                }
                e.target.value = value;
            });
        }
        
        // Character counters
        const nameInput = document.getElementById('name');
        const contactInput = document.getElementById('contact_person');
        const emailInput = document.getElementById('email');
        const addressInput = document.getElementById('address');
        
        [nameInput, contactInput, emailInput].forEach(input => {
            if (input) {
                input.addEventListener('input', function() {
                    const maxLength = this.getAttribute('maxlength');
                    const currentLength = this.value.length;
                    if (currentLength > maxLength * 0.8) {
                        this.style.borderColor = '#ffc107';
                    }
                });
            }
        });
        
        if (addressInput) {
            addressInput.addEventListener('input', function() {
                const maxLength = 500;
                const currentLength = this.value.length;
                const counter = this.parentNode.querySelector('.char-counter') || 
                               (function() {
                                   const counter = document.createElement('div');
                                   counter.className = 'char-counter';
                                   counter.style.fontSize = '0.8rem';
                                   counter.style.color = '#6c757d';
                                   counter.style.marginTop = '5px';
                                   this.parentNode.appendChild(counter);
                                   return counter;
                               }).call(this);
                
                counter.textContent = `${currentLength}/${maxLength} characters`;
                
                if (currentLength > maxLength * 0.9) {
                    counter.style.color = '#dc3545';
                    this.style.borderColor = '#dc3545';
                } else if (currentLength > maxLength * 0.8) {
                    counter.style.color = '#ffc107';
                    this.style.borderColor = '#ffc107';
                } else {
                    counter.style.color = '#6c757d';
                    this.style.borderColor = '#e9ecef';
                }
            });
            
            // Trigger input event to show initial counter
            addressInput.dispatchEvent(new Event('input'));
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>