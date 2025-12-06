<?php
$page_title = "Manage Users";
require_once '../includes/header.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$search_condition = $search ? "WHERE name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%'" : '';

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM users $search_condition")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get users data
$users = $conn->query("SELECT * FROM users $search_condition ORDER BY created_at DESC LIMIT $limit OFFSET $offset");

// Handle user deletion
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($_SESSION['user_id'] != $id) { // Prevent self-deletion
        $conn->query("DELETE FROM users WHERE id = $id");
        $_SESSION['message'] = "User deleted successfully";
        header("Location: manage_users.php");
        exit;
    } else {
        $_SESSION['error'] = "You cannot delete your own account";
    }
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Users</h3>
        <div>
            <form method="get" action="" style="display: inline-block;">
                <input type="text" name="search" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="add_user.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add User</a>
        </div>
    </div>
    
    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
    </div>
    <?php endif; ?>
    
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Role</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $users->fetch_assoc()): ?>
            <tr>
                <td>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($row['name']); ?>&background=random" alt="<?php echo htmlspecialchars($row['name']); ?>" style="width: 30px; height: 30px; border-radius: 50%; margin-right: 10px;">
                    <?php echo htmlspecialchars($row['name']); ?>
                </td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td>
                    <span class="badge <?php 
                        echo $row['role'] === 'super_admin' ? 'badge-danger' : 
                             ($row['role'] === 'admin' ? 'badge-primary' : 'badge-info'); 
                    ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $row['role'])); ?>
                    </span>
                </td>
                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                <td>
                    <a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i></a>
                    <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete()"><i class="fas fa-trash"></i></a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">&laquo;</a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" <?php echo $i == $page ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">&raquo;</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>