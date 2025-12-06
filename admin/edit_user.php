<?php
$page_title = "Edit User";
require_once '../includes/header.php';
require_once '../db_config.php';

// Check if user is admin
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['super_admin', 'admin'];
if (!in_array($user_role, $allowed_roles)) {
    header('Location: ../index.php');
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: manage_users.php");
    exit;
}

$id = (int)$_GET['id'];
$user = $conn->query("SELECT * FROM users WHERE id = $id")->fetch_assoc();

if (!$user) {
    header("Location: manage_users.php");
    exit;
}

// Store original data for comparison
$original_data = [
    'name' => $user['name'],
    'phone' => $user['phone'],
    'email' => $user['email'],
    'role' => $user['role']
];

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $conn->real_escape_string(trim($_POST['name']));
    $phone = $conn->real_escape_string(trim($_POST['phone']));
    $email = $conn->real_escape_string(trim($_POST['email']));
    $role = $conn->real_escape_string(trim($_POST['role']));
    
    // Track changes
    $changes = [];
    if ($name !== $original_data['name']) {
        $changes[] = "Name: {$original_data['name']} → {$name}";
    }
    if ($phone !== $original_data['phone']) {
        $changes[] = "Phone: {$original_data['phone']} → {$phone}";
    }
    if ($email !== $original_data['email']) {
        $changes[] = "Email: {$original_data['email']} → {$email}";
    }
    if ($role !== $original_data['role']) {
        $changes[] = "Role: {$original_data['role']} → {$role}";
    }
    
    // Check if email already exists for other users
    $check_email = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != $id");
    if ($check_email->num_rows > 0) {
        $error = "Email address already exists for another user!";
    } else {
        // Build update query
        $update_query = "UPDATE users SET name = '$name', phone = '$phone', email = '$email', role = '$role'";
        
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $update_query .= ", password = '$password'";
            $changes[] = "Password: [Updated]";
        }
        
        $update_query .= " WHERE id = $id";
        
        if ($conn->query($update_query)) {
            // Log the action with changes
            $admin_id = $_SESSION['user_id'];
            $change_summary = empty($changes) ? "No changes made" : implode(", ", $changes);
            $action = "Updated user: {$user['name']} (ID: $id) - Changes: $change_summary";
            $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ($admin_id, '$action')");
            
            $success = "User updated successfully!" . (empty($changes) ? " (No changes were made)" : "");
            
            // Refresh user data
            $user = $conn->query("SELECT * FROM users WHERE id = $id")->fetch_assoc();
            $original_data = [
                'name' => $user['name'],
                'phone' => $user['phone'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
        } else {
            $error = "Error updating user: " . $conn->error;
        }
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
    
    .user-avatar {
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
    
    .user-info {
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
    
    .password-reset-section {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 8px;
        padding: 20px;
        margin-top: 30px;
    }
    
    .password-reset-section h4 {
        margin: 0 0 10px;
        color: #856404;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .reset-warning {
        color: #856404;
        font-size: 0.9rem;
        margin-bottom: 15px;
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
    
    .change-indicator {
        color: #4361ee;
        font-size: 0.8rem;
        margin-top: 5px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .current-value {
        background: #e9ecef;
        padding: 8px 12px;
        border-radius: 4px;
        font-size: 0.9rem;
        margin-top: 5px;
        border-left: 3px solid #4361ee;
    }
</style>

<div class="form-container">
    <div class="form-header">
        <h2><i class="fas fa-user-edit"></i> Edit User</h2>
        <a href="manage_users.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Users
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

    <!-- User Information -->
    <div class="user-info">
        <div class="user-avatar">
            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
        </div>
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">User ID</span>
                <span class="info-value">#<?php echo $user['id']; ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Created</span>
                <span class="info-value"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Current Role</span>
                <span class="info-value"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span>
            </div>
        </div>
    </div>

    <!-- Edit User Form -->
    <form method="POST">
        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
        
        <div class="form-row">
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" class="form-control" id="name" name="name" 
                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                <div class="current-value">
                    <strong>Current:</strong> <?php echo htmlspecialchars($original_data['name']); ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" class="form-control" id="email" name="email" 
                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                <div class="current-value">
                    <strong>Current:</strong> <?php echo htmlspecialchars($original_data['email']); ?>
                </div>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="tel" class="form-control" id="phone" name="phone" 
                       value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                <div class="current-value">
                    <strong>Current:</strong> <?php echo htmlspecialchars($original_data['phone']); ?>
                </div>
            </div>
            
            <div class="form-group">
                <label for="role">User Role *</label>
                <select class="form-control" id="role" name="role" required>
                    <option value="super_admin" <?php echo $user['role'] == 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
                    <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="inventory_manager" <?php echo $user['role'] == 'inventory_manager' ? 'selected' : ''; ?>>Inventory Manager</option>
                    <option value="warehouse_staff" <?php echo $user['role'] == 'warehouse_staff' ? 'selected' : ''; ?>>Warehouse Staff</option>
                    <option value="sales" <?php echo $user['role'] == 'sales' ? 'selected' : ''; ?>>Sales</option>
                    <option value="support" <?php echo $user['role'] == 'support' ? 'selected' : ''; ?>>Support</option>
                </select>
                <div class="current-value">
                    <strong>Current:</strong> <?php echo ucfirst(str_replace('_', ' ', $original_data['role'])); ?>
                </div>
            </div>
        </div>
        
        <div class="form-group">
            <label for="password">New Password (leave blank to keep current)</label>
            <input type="password" class="form-control" id="password" name="password" 
                   placeholder="Enter new password">
            <div class="change-indicator">
                <i class="fas fa-info-circle"></i>
                Password will be hashed and updated if provided
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Update User
            </button>
            <a href="manage_users.php" class="btn btn-secondary">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
    </form>

    <!-- Password Reset Section -->
    <div class="password-reset-section">
        <h4><i class="fas fa-key"></i> Quick Password Reset</h4>
        <p class="reset-warning">
            <i class="fas fa-exclamation-triangle"></i> 
            Use the password field above to set a custom password, or use this to reset to default.
        </p>
        <form method="POST" onsubmit="return confirm('Are you sure you want to reset this user\\'s password to \"123456\"?')">
            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
            <input type="hidden" name="password" value="123456">
            <button type="submit" class="btn btn-danger">
                <i class="fas fa-redo"></i> Reset to Default Password (123456)
            </button>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Form validation
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                const phone = document.getElementById('phone').value.trim();
                
                if (!name || !email || !phone) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                    return false;
                }
                
                // Email validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    e.preventDefault();
                    alert('Please enter a valid email address.');
                    return false;
                }
                
                return true;
            });
        }
        
        // Real-time change detection
        const inputs = document.querySelectorAll('input, select');
        inputs.forEach(input => {
            input.addEventListener('input', function() {
                const currentValueDisplay = this.closest('.form-group').querySelector('.current-value');
                if (currentValueDisplay) {
                    const originalValue = currentValueDisplay.textContent.replace('Current:', '').trim();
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
                    value = value.match(/.{1,4}/g).join(' ');
                }
                e.target.value = value;
            });
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>