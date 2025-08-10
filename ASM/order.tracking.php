<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireLogin();

$user = $auth->getCurrentUser();
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$order_id) {
    echo '<div class="alert alert-danger">Thiếu mã đơn hàng!</div>';
    exit;
}

// Lấy thông tin đơn hàng
$query = "SELECT o.*, r.name AS restaurant_name, r.address AS restaurant_address, r.phone AS restaurant_phone, d.current_latitude, d.current_longitude, d.status AS delivery_status, u.full_name AS shipper_name, u.phone AS shipper_phone
          FROM orders o
          JOIN restaurants r ON o.restaurant_id = r.id
          LEFT JOIN deliveries d ON o.id = d.order_id
          LEFT JOIN users u ON d.delivery_person_id = u.id
          WHERE o.id = ? AND o.user_id = ?";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $order_id);
$stmt->bindParam(2, $user['id']);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo '<div class="alert alert-danger">Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn này.</div>';
    exit;
}

// Lấy chi tiết món ăn
$query_items = "SELECT oi.*, m.name AS item_name, m.image_url FROM order_items oi JOIN menu_items m ON oi.menu_item_id = m.id WHERE oi.order_id = ?";
$stmt_items = $db->prepare($query_items);
$stmt_items->bindParam(1, $order_id);
$stmt_items->execute();
$order_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Theo dõi đơn hàng #' . htmlspecialchars($order['order_number']);
include 'includes/header.php';
?>
<div class="container my-4">
    <h2>Theo dõi đơn hàng #<?php echo htmlspecialchars($order['order_number']); ?></h2>
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Trạng thái đơn hàng: <span class="badge bg-info text-dark"><?php echo htmlspecialchars($order['status']); ?></span></h5>
            <p><b>Nhà hàng:</b> <?php echo htmlspecialchars($order['restaurant_name']); ?> (<?php echo htmlspecialchars($order['restaurant_address']); ?>)</p>
            <p><b>Thời gian đặt:</b> <?php echo htmlspecialchars($order['created_at']); ?></p>
            <p><b>Địa chỉ giao hàng:</b> <?php echo htmlspecialchars($order['delivery_address']); ?></p>
            <p><b>Ghi chú:</b> <?php echo htmlspecialchars($order['delivery_notes']); ?></p>
            <p><b>Phương thức thanh toán:</b> <?php echo htmlspecialchars($order['payment_method']); ?> (<?php echo htmlspecialchars($order['payment_status']); ?>)</p>
            <p><b>Phí giao hàng:</b> <?php echo number_format($order['delivery_fee']); ?>đ</p>
            <p><b>Tổng tiền:</b> <span class="fw-bold text-success"><?php echo number_format($order['total_amount']); ?>đ</span></p>
        </div>
    </div>
    <div class="card mb-4">
        <div class="card-header">Chi tiết món ăn</div>
        <div class="card-body">
            <ul class="list-group">
                <?php foreach($order_items as $item): ?>
                <li class="list-group-item d-flex align-items-center">
                    <?php if ($item['image_url']): ?>
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" style="width:48px;height:48px;object-fit:cover;" class="me-3 rounded">
                    <?php endif; ?>
                    <div style="flex:1;">
                        <div class="fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></div>
                        <div class="small text-muted">Số lượng: <?php echo $item['quantity']; ?> | Giá: <?php echo number_format($item['price']); ?>đ</div>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <div class="card mb-4">
        <div class="card-header">Thông tin giao hàng</div>
        <div class="card-body">
            <?php if ($order['shipper_name']): ?>
                <p><b>Shipper:</b> <?php echo htmlspecialchars($order['shipper_name']); ?> (<?php echo htmlspecialchars($order['shipper_phone']); ?>)</p>
                <p><b>Trạng thái giao hàng:</b> <span class="badge bg-warning text-dark"><?php echo htmlspecialchars($order['delivery_status']); ?></span></p>
                <?php if ($order['current_latitude'] && $order['current_longitude']): ?>
                    <div id="map" style="height:300px;"></div>
                    <script>
                        function initMap() {
                            var shipperPos = { lat: <?php echo $order['current_latitude']; ?>, lng: <?php echo $order['current_longitude']; ?> };
                            var map = new google.maps.Map(document.getElementById('map'), {
                                zoom: 15,
                                center: shipperPos
                            });
                            var marker = new google.maps.Marker({
                                position: shipperPos,
                                map: map,
                                title: 'Vị trí shipper'
                            });
                        }
                    </script>
                    <script src="https://maps.googleapis.com/maps/api/js?key=YOUR_GOOGLE_MAPS_API_KEY&callback=initMap" async defer></script>
                <?php endif; ?>
            <?php else: ?>
                <p>Đơn hàng chưa được gán cho shipper.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>