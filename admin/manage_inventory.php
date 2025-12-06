<?php
$page_title = "Manage Inventory";
require_once '../includes/header.php';

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$search_condition = $search ? "WHERE item_name LIKE '%$search%' OR description LIKE '%$search%' OR barcode = '$search'" : '';

// Get total records for pagination
$total_records = $conn->query("SELECT COUNT(*) FROM inventory $search_condition")->fetch_row()[0];
$total_pages = ceil($total_records / $limit);

// Get inventory data
$items = $conn->query("SELECT * FROM inventory $search_condition ORDER BY created_at DESC LIMIT $limit OFFSET $offset");

// Handle item deletion
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM inventory WHERE item_id = $id");
    $_SESSION['message'] = "Item deleted successfully";
    header("Location: manage_inventory.php");
    exit;
}
?>

<div class="table-container">
    <div class="table-header">
        <h3>Inventory Items</h3>
        <div>
            <form method="get" action="" style="display: inline-block;">
                <input type="text" name="search" placeholder="Search items..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
            </form>
            <a href="add_item.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Item</a>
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
                <th>Item</th>
                <th>Description</th>
                <th>Quantity</th>
                <th>Price</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $items->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['item_name']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td><?php echo $row['quantity']; ?></td>
                <td>$<?php echo number_format($row['unit_price'], 2); ?></td>
                <td>
                    <span class="badge <?php 
                        echo $row['quantity'] > 20 ? 'badge-success' : 
                             ($row['quantity'] > 10 ? 'badge-warning' : 'badge-danger'); 
                    ?>">
                        <?php echo $row['quantity'] > 20 ? 'In Stock' : 
                              ($row['quantity'] > 10 ? 'Low Stock' : 'Critical'); ?>
                    </span>
                </td>
                <td>
                    <a href="edit_item.php?id=<?php echo $row['item_id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i></a>
                    <a href="?delete=<?php echo $row['item_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirmDelete()"><i class="fas fa-trash"></i></a>
                    <a href="stock_movement.php?id=<?php echo $row['item_id']; ?>" class="btn btn-info btn-sm"><i class="fas fa-exchange-alt"></i></a>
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