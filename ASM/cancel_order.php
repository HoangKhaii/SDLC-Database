<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireLogin();

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id <= 0) {
    header('Location: orders.php?error=invalid_id');
    exit;
}
// Kiểm tra quyền sở hữu đơn hàng
$stmt = $db->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    header('Location: orders.php?error=not_found');
    exit;
}
// Chỉ cho phép hủy nếu trạng thái là pending/confirmed
if (!in_array($order['status'], ['pending', 'confirmed'])) {
    header('Location: orders.php?error=cannot_cancel');
    exit;
}
// Cập nhật trạng thái
$stmt = $db->prepare('UPDATE orders SET status="cancelled" WHERE id=?');
if ($stmt->execute([$order_id])) {
    header('Location: orders.php?success=order_cancelled');
} else {
    header('Location: orders.php?error=cancel_failed');
}
exit;