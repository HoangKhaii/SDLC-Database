<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireLogin();
if ($_SESSION['role'] !== 'delivery_person') {
    header('Location: ../login.php');
    exit;
}
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id <= 0) {
    echo '<div class="alert alert-danger">ID đơn hàng không hợp lệ!</div>';
    exit;
}
// Lấy thông tin đơn hàng
$stmt = $db->prepare('SELECT o.*, d.status as delivery_status, d.current_latitude, d.current_longitude FROM orders o LEFT JOIN deliveries d ON o.id = d.order_id WHERE o.id = ?');
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    echo '<div class="alert alert-danger">Không tìm thấy đơn hàng!</div>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<div class="container my-5">
    <h3 class="mb-4">Chi tiết đơn hàng</h3>
    <div class="card mb-4">
        <div class="card-body">
            <p><strong>Mã đơn hàng:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
            <p><strong>Địa chỉ giao:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
            <p><strong>SĐT:</strong> <?php echo htmlspecialchars($order['delivery_phone']); ?></p>
            <p><strong>Ghi chú:</strong> <?php echo htmlspecialchars($order['delivery_notes']); ?></p>
            <p><strong>Trạng thái giao:</strong> <span class="badge bg-info"><?php echo htmlspecialchars($order['delivery_status']); ?></span></p>
            <p><strong>GPS hiện tại:</strong> <?php echo ($order['current_latitude'] && $order['current_longitude']) ? $order['current_latitude'] . ', ' . $order['current_longitude'] : '<span class="text-muted">Chưa có</span>'; ?></p>
            <form method="POST" class="update-delivery-status-form">
                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                <input type="hidden" name="latitude" class="driver-latitude">
                <input type="hidden" name="longitude" class="driver-longitude">
                <select name="status" class="form-select form-select-sm d-inline w-auto">
                    <option value="assigned" <?php if($order['delivery_status']==='assigned') echo 'selected'; ?>>Đang chờ</option>
                    <option value="picked_up" <?php if($order['delivery_status']==='picked_up') echo 'selected'; ?>>Đã nhận</option>
                    <option value="delivered" <?php if($order['delivery_status']==='delivered') echo 'selected'; ?>>Đã giao</option>
                </select>
                <button type="submit" class="btn btn-sm btn-success">Cập nhật</button>
            </form>
        </div>
    </div>
    <a href="dashboard.php" class="btn btn-outline-secondary">Quay lại danh sách đơn</a>
</div>
<script>
document.querySelectorAll('.update-delivery-status-form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        if (navigator.geolocation) {
            e.preventDefault();
            navigator.geolocation.getCurrentPosition(function(pos) {
                form.querySelector('.driver-latitude').value = pos.coords.latitude;
                form.querySelector('.driver-longitude').value = pos.coords.longitude;
                form.submit();
            }, function() {
                alert('Không lấy được vị trí!');
            });
        }
    });
});
</script>
</body>
</html>
<?php
// Xử lý cập nhật trạng thái giao hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $id = intval($_POST['order_id']);
    $lat = isset($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $lng = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $status = $_POST['status'];
    $stmt = $db->prepare('UPDATE deliveries SET status=?, current_latitude=?, current_longitude=? WHERE order_id=?');
    $stmt->execute([$status, $lat, $lng, $id]);
    header('Location: order_detail.php?id=' . $id);
    exit;
}
?>