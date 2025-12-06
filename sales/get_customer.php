<?php
session_start();
require_once '../db_config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Invalid customer ID']);
    exit();
}

$customer_id = intval($_GET['id']);

$customer = $conn->query("SELECT * FROM customers WHERE customer_id = $customer_id")->fetch_assoc();

if (!$customer) {
    header('HTTP/1.1 404 Not Found');
    echo json_encode(['error' => 'Customer not found']);
    exit();
}

header('Content-Type: application/json');
echo json_encode($customer);
?>