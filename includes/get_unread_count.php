<?php
// get_unread_count.php - AJAX endpoint for unread notification count
require_once 'includes/db_connection.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT COUNT(*) as unread_count 
        FROM notifications 
        WHERE user_id = ? AND is_read = 0";
$stmt = $db->preparedQuery($sql, [$user_id]);
$result = $stmt->get_result()->fetch_assoc();

echo json_encode([
    'unread_count' => $result['unread_count'],
    'success' => true
]);
?>