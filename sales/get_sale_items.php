<?php
session_start();
require_once '../db_config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Invalid sale ID']);
    exit();
}

$sale_id = intval($_GET['id']);

// Get items from the sale
$items = $conn->query("
    SELECT si.item_id, si.quantity, i.item_name, i.item_id
    FROM sale_items si
    JOIN inventory i ON si.item_id = i.item_id
    WHERE si.sale_id = $sale_id
");

$result = [];
while ($item = $items->fetch_assoc()) {
    $result[] = [
        'item_id' => $item['item_id'],
        'item_name' => $item['item_name'],
        'quantity' => $item['quantity']
    ];
}

header('Content-Type: application/json');
echo json_encode($result);
?>