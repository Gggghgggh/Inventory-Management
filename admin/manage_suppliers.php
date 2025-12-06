<?php
$page_title = "Manage Suppliers";
require_once '../includes/header.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$search_condition = $search ? "WHERE name LIKE '%$search%' OR contact_person LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%'" : '';

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM suppliers $search_condition")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get suppliers data
$suppliers = $conn->query("SELECT * FROM suppliers $search_condition ORDER BY created_at DESC LIMIT $limit OFFSET $offset");

// Handle supplier deletion
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM suppliers WHERE supplier_id = $id");
    $_SESSION['message'] = "Supplier deleted successfully";
    header("Location: manage_suppliers.php");
    exit;
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Suppliers</h3>
        <div>
            <form method="get" action="" style="display: inline-block;">
                <input type="text" name="search" placeholder="Search suppliers..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="add_supplier.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Supplier</a>
        </div>
    </div>
    
    <?php if (isset($_SESSION['message'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
    </div>
    <?php endif; ?>
    
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Contact Person</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $suppliers->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['contact_person']); ?></td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td>
                    <a href="edit_supplier.php?id=<?php echo $row['supplier_id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i></a>
                    <a href="?delete=<?php echo $row['supplier_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete()"><i class="fas fa-trash"></i></a>
                    <a href="supplier_orders.php?id=<?php echo $row['supplier_id']; ?>" class="btn btn-info btn-sm"><i class="fas fa-shopping-cart"></i></a>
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