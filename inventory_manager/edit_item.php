<?php
session_start();
$page_title = "Edit Item";
require_once '../db_config.php';


// Check if item ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid item ID!";
    header("Location: manage_inventory.php");
    exit();
}

$item_id = intval($_GET['id']);

// Get current item data
$item_query = $conn->query("SELECT * FROM inventory WHERE item_id = $item_id");
if ($item_query->num_rows == 0) {
    $_SESSION['error'] = "Item not found!";
    header("Location: manage_inventory.php");
    exit();
}

$item = $item_query->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item_name = $conn->real_escape_string(trim($_POST['item_name']));
    $description = $conn->real_escape_string(trim($_POST['description']));
    $unit_price = floatval($_POST['unit_price']);
    $batch_number = $conn->real_escape_string(trim($_POST['batch_number']));
    $expiry_date = $conn->real_escape_string($_POST['expiry_date']);
    $barcode = $conn->real_escape_string(trim($_POST['barcode']));
    
    // Validate required fields
    if (empty($item_name) || empty($unit_price)) {
        $error = "Item name and unit price are required!";
    } elseif ($unit_price <= 0) {
        $error = "Unit price must be greater than 0!";
    } else {
        // Check if barcode already exists (excluding current item)
        if (!empty($barcode)) {
            $barcode_check = $conn->query("SELECT item_id FROM inventory WHERE barcode = '$barcode' AND item_id != $item_id");
            if ($barcode_check->num_rows > 0) {
                $error = "Barcode already exists for another item!";
            }
        }
        
        if (!isset($error)) {
            // Update item in database
            $sql = "UPDATE inventory SET 
                    item_name = '$item_name',
                    description = '$description',
                    unit_price = $unit_price,
                    batch_number = " . (empty($batch_number) ? "NULL" : "'$batch_number'") . ",
                    expiry_date = " . (empty($expiry_date) ? "NULL" : "'$expiry_date'") . ",
                    barcode = " . (empty($barcode) ? "NULL" : "'$barcode'") . "
                    WHERE item_id = $item_id";
            
            if ($conn->query($sql)) {
                // Log the action
                $user_id = $_SESSION['user_id'];
                $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ($user_id, 'Updated inventory item: {$item['item_name']} (ID: $item_id)')");
                
                $_SESSION['message'] = "Item updated successfully!";
                header("Location: manage_inventory.php");
                exit();
            } else {
                $error = "Error updating item: " . $conn->error;
            }
        }
    }
}

// Get recent transactions for this item
$transactions = $conn->query("
    SELECT t.*, u.name as user_name 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    WHERE t.item_id = $item_id 
    ORDER BY t.created_at DESC 
    LIMIT 10
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - InventoryPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --warning: #f8961e;
            --danger: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --sidebar-width: 260px;
            --sidebar-collapsed: 80px;
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: var(--dark);
            line-height: 1.6;
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(180deg, var(--primary), var(--secondary));
            color: white;
            min-height: 100vh;
            transition: var(--transition);
            position: fixed;
            z-index: 100;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar.closed {
            width: var(--sidebar-collapsed);
        }
        
        .sidebar-header {
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h2 {
            margin: 0;
            font-size: 1.3rem;
            white-space: nowrap;
        }
        
        .sidebar-menu {
            padding: 10px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: var(--transition);
            white-space: nowrap;
            position: relative;
            overflow: hidden;
        }
        
        .sidebar-menu a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }
        
        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.1rem;
            min-width: 24px;
            text-align: center;
        }
        
        .sidebar.closed .sidebar-menu a span {
            display: none;
        }
        
        .sidebar.closed .sidebar-header h2 {
            display: none;
        }
        
        /* Main Content */
        .main {
            flex: 1;
            margin-left: var(--sidebar-width);
            transition: var(--transition);
            padding: 20px;
        }
        
        .main.full {
            margin-left: var(--sidebar-collapsed);
        }
        
        /* Navbar */
        .navbar {
            background: white;
            color: var(--dark);
            padding: 15px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .navbar-left {
            display: flex;
            align-items: center;
        }
        
        .toggle-btn {
            cursor: pointer;
            font-size: 1.3rem;
            margin-right: 15px;
            color: var(--gray);
            transition: var(--transition);
        }
        
        .toggle-btn:hover {
            color: var(--primary);
        }
        
        .page-title h1 {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
            color: var(--dark);
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        
        .user-profile img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
        }
        
        /* Dashboard Cards */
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
        
        .card-users::before {
            background: var(--primary);
        }
        
        .card-inventory::before {
            background: var(--success);
        }
        
        .card-alerts::before {
            background: var(--warning);
        }
        
        .card-suppliers::before {
            background: var(--danger);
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
        
        .card-users .card-icon {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
        }
        
        .card-inventory .card-icon {
            background: rgba(76, 201, 240, 0.1);
            color: var(--success);
        }
        
        .card-alerts .card-icon {
            background: rgba(248, 150, 30, 0.1);
            color: var(--warning);
        }
        
        .card-suppliers .card-icon {
            background: rgba(247, 37, 133, 0.1);
            color: var(--danger);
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
        
        /* Tables */
        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
            margin-bottom: 20px;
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
        
        .badge-primary {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary);
        }
        
        /* Action Buttons */
        .actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-top: 30px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border: none;
            cursor: pointer;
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
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
            color: white;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #212529;
        }
        
        .btn-warning:hover {
            background: #e0a800;
            color: #212529;
        }
        
        /* Forms */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
            margin-bottom: 20px;
        }
        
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
        
        .form-control:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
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
        
        .alert-warning {
            background: rgba(255, 193, 7, 0.1);
            color: #ffc107;
            border-left: 4px solid #ffc107;
        }
        
        .alert-info {
            background: rgba(23, 162, 184, 0.1);
            color: #17a2b8;
            border-left: 4px solid #17a2b8;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }
        
        .pagination a, .pagination span {
            padding: 8px 16px;
            margin: 0 4px;
            border-radius: 4px;
            text-decoration: none;
            color: var(--dark);
            border: 1px solid var(--light-gray);
        }
        
        .pagination a:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .pagination .active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: var(--sidebar-collapsed);
            }
            
            .sidebar .sidebar-header h2,
            .sidebar .sidebar-menu a span {
                display: none;
            }
            
            .main {
                margin-left: var(--sidebar-collapsed);
            }
            
            .stats {
                grid-template-columns: 1fr 1fr;
            }
            
            .form-row {
                flex-direction: column;
                gap: 0;
            }
        }
        
        @media (max-width: 576px) {
            .stats {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2>InventoryPro</h2>
    </div>
    <div class="sidebar-menu">
        <a href="dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
        </a>
        <a href="manage_inventory.php" <?php echo basename($_SERVER['PHP_SELF']) == 'manage_inventory.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-boxes"></i> <span>Manage Inventory</span>
        </a>
        <a href="purchase_orders.php" <?php echo basename($_SERVER['PHP_SELF']) == 'purchase_orders.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-shopping-cart"></i> <span>Purchase Orders</span>
        </a>
        <a href="inventory_audit.php" <?php echo basename($_SERVER['PHP_SELF']) == 'inventory_audit.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-clipboard-check"></i> <span>Inventory Audit</span>
        </a>
        <a href="view_reports.php" <?php echo basename($_SERVER['PHP_SELF']) == 'view_reports.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-chart-bar"></i> <span>Reports</span>
        </a>
        <a href="alerts.php" <?php echo basename($_SERVER['PHP_SELF']) == 'alerts.php' ? 'class="active"' : ''; ?>>
            <i class="fas fa-bell"></i> <span>Alerts</span>
        </a>
        <a href="../logout.php">
            <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
        </a>
    </div>
</div>

<!-- Main -->
<div class="main" id="main">
    <!-- Navbar -->
    <div class="navbar">
        <div class="navbar-left">
            <span class="toggle-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></span>
            <div class="page-title">
                <h1><?php echo htmlspecialchars($page_title); ?></h1>
            </div>
        </div>
        <div class="user-profile">
            <?php $displayName = isset($_SESSION['name']) ? $_SESSION['name'] : 'Admin'; ?>
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($displayName); ?>&background=random" alt="<?php echo htmlspecialchars($displayName); ?>">
            <span><?php echo htmlspecialchars($displayName); ?></span>
        </div>
    </div>

    <div class="content">
<div class="container">
    <div class="page-header">
        <div class="header-content">
            <h1>
                <a href="manage_inventory.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i>
                </a>
                Edit Item: <?php echo htmlspecialchars($item['item_name']); ?>
            </h1>
            <div class="header-actions">
                <a href="manage_inventory.php" class="btn btn-secondary">
                    <i class="fas fa-list"></i> Back to Inventory
                </a>
            </div>
        </div>
    </div>
    
    <?php if (isset($error)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <div class="form-container">
        <form method="POST" id="editItemForm">
            <div class="form-row">
                <div class="form-group">
                    <label for="item_name">Item Name *</label>
                    <input type="text" class="form-control" id="item_name" name="item_name" 
                           value="<?php echo htmlspecialchars($item['item_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="unit_price">Unit Price ($) *</label>
                    <input type="number" class="form-control" id="unit_price" name="unit_price" 
                           value="<?php echo number_format($item['unit_price'], 2); ?>" step="0.01" min="0.01" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($item['description']); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="batch_number">Batch Number</label>
                    <input type="text" class="form-control" id="batch_number" name="batch_number" 
                           value="<?php echo htmlspecialchars($item['batch_number'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="expiry_date">Expiry Date</label>
                    <input type="date" class="form-control" id="expiry_date" name="expiry_date" 
                           value="<?php echo $item['expiry_date'] ? htmlspecialchars($item['expiry_date']) : ''; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="barcode">Barcode</label>
                <input type="text" class="form-control" id="barcode" name="barcode" 
                       value="<?php echo htmlspecialchars($item['barcode'] ?? ''); ?>">
                <small class="text-muted">Leave empty to auto-generate or enter custom barcode</small>
            </div>
            
            <div class="form-group">
                <label>Current Stock Level</label>
                <div class="stock-info">
                    <span class="stock-quantity <?php 
                        echo $item['quantity'] > 20 ? 'text-success' : 
                             ($item['quantity'] > 10 ? 'text-warning' : 'text-danger'); 
                    ?>">
                        <strong><?php echo $item['quantity']; ?> units</strong>
                    </span>
                    <span class="badge <?php 
                        echo $item['quantity'] > 20 ? 'badge-success' : 
                             ($item['quantity'] > 10 ? 'badge-warning' : 'badge-danger'); 
                    ?>">
                        <?php echo $item['quantity'] > 20 ? 'In Stock' : 
                              ($item['quantity'] > 10 ? 'Low Stock' : 'Critical'); ?>
                    </span>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="button" class="btn btn-secondary" onclick="window.location.href='manage_inventory.php'">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Item
                </button>
            </div>
        </form>
    </div>
    
    <!-- Recent Transactions Section -->
    <div class="table-container">
        <div class="table-header">
            <h3>Recent Stock Movements</h3>
            <a href="stock_movement.php?id=<?php echo $item_id; ?>" class="btn btn-info">
                <i class="fas fa-exchange-alt"></i> View All Transactions
            </a>
        </div>
        
        <?php if ($transactions->num_rows == 0): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No transaction history found for this item.
        </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>User</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($transaction = $transactions->fetch_assoc()): ?>
                <tr>
                    <td><?php echo date('M d, Y h:i A', strtotime($transaction['created_at'])); ?></td>
                    <td>
                        <span class="badge 
                            <?php 
                                switch($transaction['type']) {
                                    case 'stock_in': echo 'badge-success'; break;
                                    case 'stock_out': echo 'badge-danger'; break;
                                    case 'damage': echo 'badge-warning'; break;
                                    case 'return': echo 'badge-info'; break;
                                    default: echo 'badge-secondary';
                                }
                            ?>
                        ">
                            <?php echo ucfirst(str_replace('_', ' ', $transaction['type'])); ?>
                        </span>
                    </td>
                    <td><?php echo $transaction['quantity']; ?></td>
                    <td><?php echo htmlspecialchars($transaction['user_name']); ?></td>
                    <td><?php echo htmlspecialchars($transaction['remarks'] ?? 'N/A'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<script>
// Form validation
document.getElementById('editItemForm').addEventListener('submit', function(e) {
    const itemName = document.getElementById('item_name').value.trim();
    const unitPrice = document.getElementById('unit_price').value;
    
    if (!itemName) {
        e.preventDefault();
        alert('Item name is required!');
        document.getElementById('item_name').focus();
        return false;
    }
    
    if (!unitPrice || unitPrice <= 0) {
        e.preventDefault();
        alert('Unit price must be greater than 0!');
        document.getElementById('unit_price').focus();
        return false;
    }
});

// Auto-generate barcode if empty
document.getElementById('barcode').addEventListener('focus', function() {
    if (!this.value) {
        // Generate a simple barcode (you can enhance this)
        const timestamp = new Date().getTime().toString().slice(-8);
        const random = Math.random().toString(36).substring(2, 6).toUpperCase();
        this.value = 'BC-' + timestamp + random;
    }
});

// Format price on blur
document.getElementById('unit_price').addEventListener('blur', function() {
    if (this.value) {
        this.value = parseFloat(this.value).toFixed(2);
    }
});
</script>

<style>
.page-header {
    margin-bottom: 20px;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.back-btn {
    color: #333;
    text-decoration: none;
    margin-right: 10px;
}

.back-btn:hover {
    color: #007bff;
}

.form-container {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.03);
    margin-bottom: 20px;
}

.form-row {
    display: flex;
    gap: 20px;
}

.form-row .form-group {
    flex: 1;
}

.form-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.stock-info {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
}

.stock-quantity {
    font-size: 1.1rem;
}

.text-success {
    color: #28a745 !important;
}

.text-warning {
    color: #ffc107 !important;
}

.text-danger {
    color: #dc3545 !important;
}

.text-muted {
    color: #6c757d !important;
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .header-content {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .form-actions .btn {
        width: 100%;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>