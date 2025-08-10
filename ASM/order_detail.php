<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$page_title = 'Chi tiết đơn hàng - FoodX Delivery';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($order_id <= 0) {
    echo '<div class="alert alert-danger">ID đơn hàng không hợp lệ!</div>';
    include 'includes/footer.php';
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
// Lấy danh sách món ăn trong đơn hàng
$stmt = $db->prepare('SELECT oi.*, mi.name, mi.image_url FROM order_items oi JOIN menu_items mi ON oi.menu_item_id = mi.id WHERE oi.order_id = ?');
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">Chi tiết đơn hàng</h4>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Mã đơn hàng:</strong> <?php echo htmlspecialchars($order['order_number']); ?><br>
                        <strong>Nhà hàng:</strong> <?php echo htmlspecialchars($order['restaurant_name']); ?><br>
                        <strong>Trạng thái:</strong> <span class="badge bg-<?php echo $order['status']==='delivered'?'success':'secondary'; ?>"><?php echo htmlspecialchars($order['status']); ?></span><br>
                        <strong>Ngày đặt:</strong> <?php echo htmlspecialchars($order['created_at']); ?><br>
                        <strong>Địa chỉ giao hàng:</strong> <?php echo htmlspecialchars($order['delivery_address']); ?><br>
                        <strong>Số điện thoại:</strong> <?php echo htmlspecialchars($order['delivery_phone']); ?><br>
                        <strong>Phương thức thanh toán:</strong> <?php echo htmlspecialchars($order['payment_method']); ?><br>
                        <strong>Ghi chú:</strong> <?php echo htmlspecialchars($order['delivery_notes']); ?><br>
                    </div>
                    <hr>
                    <h5>Danh sách món ăn</h5>
                    <?php if (count($items) === 0): ?>
                        <div class="alert alert-info">Không có món ăn nào trong đơn hàng này.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>Ảnh</th>
                                        <th>Tên món</th>
                                        <th>Số lượng</th>
                                        <th>Đơn giá</th>
                                        <th>Thành tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><img src="<?php echo $item['image_url'] ?: 'assets/images/food-default.jpg'; ?>" width="60" class="rounded"></td>
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td><?php echo number_format($item['price']); ?>đ</td>
                                        <td><?php echo number_format($item['price'] * $item['quantity']); ?>đ</td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    <div class="text-end mt-3">
                        <strong>Phí giao hàng:</strong> <?php echo number_format($order['delivery_fee']); ?>đ<br>
                        <strong>Tổng cộng:</strong> <span class="text-success fs-5"><?php echo number_format($order['total_amount']); ?>đ</span>
                    </div>
                    <a href="orders.php" class="btn btn-outline-success mt-4"><i class="fas fa-arrow-left me-1"></i>Quay lại đơn hàng của tôi</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>