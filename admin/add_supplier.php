<?php
require_once '../includes/header.php';

$page_title = "Add New Supplier";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $contact_person = $conn->real_escape_string($_POST['contact_person']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $email = $conn->real_escape_string($_POST['email']);
    $address = $conn->real_escape_string($_POST['address']);
    
    $conn->query("
        INSERT INTO suppliers (name, contact_person, phone, email, address)
        VALUES ('$name', '$contact_person', '$phone', '$email', '$address')
    ");
    
    // Log the action
    $conn->query("
        INSERT INTO audit_logs (user_id, action)
        VALUES ({$_SESSION['user_id']}, 'Added supplier: $name')
    ");
    
    $_SESSION['message'] = "Supplier added successfully";
    header("Location: manage_suppliers.php");
    exit;
}
?>

<div class="form-container">
    <h3>Add New Supplier</h3>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <form method="post">
        <div class="form-group">
            <label>Supplier Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label>Contact Person</label>
            <input type="text" name="contact_person" class="form-control" required>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Phone Number</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control">
            </div>
        </div>
        
        <div class="form-group">
            <label>Address</label>
            <textarea name="address" class="form-control" rows="3"></textarea>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Add Supplier</button>
            <a href="manage_suppliers.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>