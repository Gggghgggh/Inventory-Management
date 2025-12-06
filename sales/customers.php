<?php
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_customer'])) {
        // Add new customer
        $name = $conn->real_escape_string($_POST['name']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $address = $conn->real_escape_string($_POST['address']);
        
        $sql = "INSERT INTO customers (name, email, phone, address) 
                VALUES ('$name', '$email', '$phone', '$address')";
        
        if ($conn->query($sql)) {
            $success = "Customer added successfully!";
        } else {
            $error = "Error adding customer: " . $conn->error;
        }
    } elseif (isset($_POST['update_customer'])) {
        // Update existing customer
        $customer_id = intval($_POST['customer_id']);
        $name = $conn->real_escape_string($_POST['name']);
        $email = $conn->real_escape_string($_POST['email']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $address = $conn->real_escape_string($_POST['address']);
        
        $sql = "UPDATE customers SET 
                name = '$name',
                email = '$email',
                phone = '$phone',
                address = '$address'
                WHERE customer_id = $customer_id";
        
        if ($conn->query($sql)) {
            $success = "Customer updated successfully!";
        } else {
            $error = "Error updating customer: " . $conn->error;
        }
    } elseif (isset($_POST['delete_customer'])) {
        // Delete customer
        $customer_id = intval($_POST['customer_id']);
        
        $sql = "DELETE FROM customers WHERE customer_id = $customer_id";
        
        if ($conn->query($sql)) {
            $success = "Customer deleted successfully!";
        } else {
            $error = "Error deleting customer: " . $conn->error;
        }
    }
}

// Get all customers
$customers = $conn->query("SELECT * FROM customers ORDER BY name");
?>

<div class="table-container">
    <div class="table-header">
        <h3>Customers</h3>
        <button class="btn btn-primary" onclick="showAddModal()">
            <i class="fas fa-plus"></i> Add Customer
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
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Address</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($customer = $customers->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($customer['name']); ?></td>
                <td><?php echo htmlspecialchars($customer['email']); ?></td>
                <td><?php echo htmlspecialchars($customer['phone']); ?></td>
                <td><?php echo htmlspecialchars($customer['address']); ?></td>
                <td>
                    <button class="btn btn-sm btn-primary" onclick="showEditModal(<?php echo $customer['customer_id']; ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $customer['customer_id']; ?>)">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add Customer Modal -->
<div class="modal" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New Customer</h3>
            <button class="close-modal" onclick="hideModal('addModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="addForm">
                <div class="form-group">
                    <label for="name">Name</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" class="form-control" id="phone" name="phone">
                </div>
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea class="form-control" id="address" name="address" rows="3"></textarea>
                </div>
                <input type="hidden" name="add_customer" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('addModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="addForm">Add Customer</button>
        </div>
    </div>
</div>

<!-- Edit Customer Modal -->
<div class="modal" id="editModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Customer</h3>
            <button class="close-modal" onclick="hideModal('editModal')">&times;</button>
        </div>
        <div class="modal-body">
            <form method="POST" id="editForm">
                <input type="hidden" id="edit_customer_id" name="customer_id">
                <div class="form-group">
                    <label for="edit_name">Name</label>
                    <input type="text" class="form-control" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" class="form-control" id="edit_email" name="email">
                </div>
                <div class="form-group">
                    <label for="edit_phone">Phone</label>
                    <input type="text" class="form-control" id="edit_phone" name="phone">
                </div>
                <div class="form-group">
                    <label for="edit_address">Address</label>
                    <textarea class="form-control" id="edit_address" name="address" rows="3"></textarea>
                </div>
                <input type="hidden" name="update_customer" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('editModal')">Cancel</button>
            <button class="btn btn-primary" type="submit" form="editForm">Update Customer</button>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Confirm Delete</h3>
            <button class="close-modal" onclick="hideModal('deleteModal')">&times;</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to delete this customer? This action cannot be undone.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" id="delete_customer_id" name="customer_id">
                <input type="hidden" name="delete_customer" value="1">
            </form>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="hideModal('deleteModal')">Cancel</button>
            <button class="btn btn-danger" type="submit" form="deleteForm">Delete Customer</button>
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
    
    .btn-danger {
        background: #dc3545;
        color: white;
    }
    
    .btn-danger:hover {
        background: #c82333;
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
</style>

<script>
    // Modal functions
    function showAddModal() {
        document.getElementById('addModal').style.display = 'flex';
    }
    
    function showEditModal(customerId) {
        // Fetch customer data via AJAX
        fetch(`get_customer.php?id=${customerId}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('edit_customer_id').value = data.customer_id;
                document.getElementById('edit_name').value = data.name;
                document.getElementById('edit_email').value = data.email;
                document.getElementById('edit_phone').value = data.phone;
                document.getElementById('edit_address').value = data.address;
                
                document.getElementById('editModal').style.display = 'flex';
            })
            .catch(error => console.error('Error:', error));
    }
    
    function confirmDelete(customerId) {
        document.getElementById('delete_customer_id').value = customerId;
        document.getElementById('deleteModal').style.display = 'flex';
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