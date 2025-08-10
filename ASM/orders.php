<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Yêu cầu đăng nhập
$auth->requireLogin();

$page_title = 'Đơn hàng của tôi - FoodX Delivery';
include 'includes/header.php';

// Lấy danh sách đơn hàng của người dùng
$query = "SELECT o.*, r.name as restaurant_name, r.address as restaurant_address,
                 COUNT(oi.id) as item_count
          FROM orders o 
          JOIN restaurants r ON o.restaurant_id = r.id 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          WHERE o.user_id = ? 
          GROUP BY o.id 
          ORDER BY o.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $_SESSION['user_id']);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-list me-2"></i>Đơn hàng của tôi</h2>
        <a href="index.php" class="btn btn-success">
            <i class="fas fa-plus me-2"></i>Đặt hàng mới
        </a>
    </div>
    
    <?php if(empty($orders)): ?>
        <div class="text-center py-5">
            <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
            <h4>Bạn chưa có đơn hàng nào</h4>
            <p class="text-muted">Hãy khám phá các nhà hàng và đặt món ăn ngon!</p>
            <a href="restaurants.php" class="btn btn-success">
                <i class="fas fa-utensils me-2"></i>Xem nhà hàng
            </a>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach($orders as $order): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="mb-0"><?php echo htmlspecialchars($order['order_number']); ?></h6>
                            <span class="order-status status-<?php echo $order['status']; ?>">
                                <?php 
                                $status_labels = [
                                    'pending' => 'Chờ xác nhận',
                                    'confirmed' => 'Đã xác nhận',
                                    'preparing' => 'Đang chế biến',
                                    'ready' => 'Sẵn sàng giao',
                                    'picked_up' => 'Đã nhận hàng',
                                    'delivered' => 'Đã giao hàng',
                                    'cancelled' => 'Đã hủy'
                                ];
                                echo $status_labels[$order['status']] ?? $order['status'];
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($order['restaurant_name']); ?></h6>
                        <p class="text-muted small mb-2"><?php echo htmlspecialchars($order['restaurant_address']); ?></p>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between text-muted small">
                                <span><i class="fas fa-calendar me-1"></i><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></span>
                                <span><i class="fas fa-clock me-1"></i><?php echo date('H:i', strtotime($order['created_at'])); ?></span>
                            </div>
                            <div class="d-flex justify-content-between text-muted small">
                                <span><i class="fas fa-utensils me-1"></i><?php echo $order['item_count']; ?> món</span>
                                <span class="fw-bold"><?php echo number_format($order['total_amount']); ?>đ</span>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-success btn-sm flex-fill">
                                <i class="fas fa-eye me-1"></i>Chi tiết
                            </a>
                            <?php if($order['status'] == 'pending'): ?>
                                <a href="cancel_order.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-danger btn-sm" 
                                   onclick="return confirm('Bạn có chắc muốn hủy đơn hàng này?')">
                                    <i class="fas fa-times me-1"></i>Hủy
                                </a>
                            <?php endif; ?>
                            <?php if(in_array($order['status'], ['confirmed', 'preparing', 'ready', 'picked_up'])): ?>
                                <a href="order_tracking.php?order_id=<?php echo $order['id']; ?>" class="btn btn-success btn-sm">
                                    <i class="fas fa-map-marker-alt me-1"></i>Theo dõi
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?> 