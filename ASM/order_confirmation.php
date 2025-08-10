<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$page_title = 'Xác nhận đơn hàng - FoodX Delivery';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
if ($order_id <= 0) {
    echo '<div class="alert alert-danger">ID đơn hàng không hợp lệ!</div>';
    include 'includes/footer.php';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: index.php');
    exit;
}
// Lấy thông tin đơn hàng
$stmt = $db->prepare('SELECT o.*, r.name as restaurant_name FROM orders o JOIN restaurants r ON o.restaurant_id = r.id WHERE o.id = ?');
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    echo '<div class="alert alert-danger">Không tìm thấy đơn hàng!</div>';
    include 'includes/footer.php';
    exit;
}
?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow">
                <div class="card-body text-center">
                    <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                    <h3 class="mb-3 text-success">Đặt hàng thành công!</h3>
                    <p>Cảm ơn bạn đã đặt hàng tại <strong>FoodX Delivery</strong>.<br>Đơn hàng của bạn đã được ghi nhận và sẽ được xử lý trong thời gian sớm nhất.</p>
                    <hr>
                    <h5 class="mb-3">Thông tin đơn hàng</h5>
                    <div class="text-start mb-3">
                        <p><strong>Mã đơn hàng:</strong> <?php echo htmlspecialchars($order['order_number']); ?></p>
                        <p><strong>Nhà hàng:</strong> <?php echo htmlspecialchars($order['restaurant_name']); ?></p>
                        <p><strong>Trạng thái:</strong> <span class="badge bg-<?php echo $order['status']==='delivered'?'success':'secondary'; ?>"><?php echo htmlspecialchars($order['status']); ?></span></p>
                        <p><strong>Tổng tiền:</strong> <?php echo number_format($order['total_amount']); ?>đ</p>
                        <p><strong>Địa chỉ giao hàng:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
                        <p><strong>Số điện thoại:</strong> <?php echo htmlspecialchars($order['delivery_phone']); ?></p>
                        <p><strong>Phương thức thanh toán:</strong> <?php echo htmlspecialchars($order['payment_method']); ?></p>
                    </div>
                    <a href="index.php" class="btn btn-outline-success me-2"><i class="fas fa-home me-1"></i>Về trang chủ</a>
                    <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn btn-success"><i class="fas fa-receipt me-1"></i>Xem chi tiết đơn hàng</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>