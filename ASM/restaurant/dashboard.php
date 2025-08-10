<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireRestaurantOwner();

$page_title = 'Restaurant Dashboard - FoodX Delivery';
include '../includes/header.php';

// Lấy thông tin nhà hàng của chủ sở hữu
$stmt = $db->prepare('SELECT * FROM restaurants WHERE owner_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$restaurant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$restaurant) {
    echo '<div class="alert alert-warning">Bạn chưa có nhà hàng nào. Vui lòng liên hệ admin để được tạo nhà hàng.</div>';
    include '../includes/footer.php';
    exit;
}

// Lấy thống kê đơn hàng
$stmt = $db->prepare('SELECT COUNT(*) as total_orders FROM orders WHERE restaurant_id = ?');
$stmt->execute([$restaurant['id']]);
$total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'];

$stmt = $db->prepare('SELECT COUNT(*) as pending_orders FROM orders WHERE restaurant_id = ? AND status = "pending"');
$stmt->execute([$restaurant['id']]);
$pending_orders = $stmt->fetch(PDO::FETCH_ASSOC)['pending_orders'];

$stmt = $db->prepare('SELECT SUM(total_amount) as total_revenue FROM orders WHERE restaurant_id = ? AND status = "delivered"');
$stmt->execute([$restaurant['id']]);
$total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

// Lấy đơn hàng gần đây
$stmt = $db->prepare('SELECT o.*, u.full_name as customer_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.restaurant_id = ? ORDER BY o.created_at DESC LIMIT 10');
$stmt->execute([$restaurant['id']]);
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-store me-2"></i>
                        Dashboard - <?php echo htmlspecialchars($restaurant['name']); ?>
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-shopping-cart fa-3x text-primary mb-3"></i>
                                    <h3><?php echo number_format($total_orders); ?></h3>
                                    <p class="text-muted">Tổng đơn hàng</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-clock fa-3x text-warning mb-3"></i>
                                    <h3><?php echo number_format($pending_orders); ?></h3>
                                    <p class="text-muted">Đơn hàng chờ xử lý</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card text-center">
                                <div class="card-body">
                                    <i class="fas fa-money-bill-wave fa-3x text-success mb-3"></i>
                                    <h3><?php echo number_format($total_revenue); ?>đ</h3>
                                    <p class="text-muted">Tổng doanh thu</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Đơn hàng gần đây</h5>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Mã đơn</th>
                                                    <th>Khách hàng</th>
                                                    <th>Tổng tiền</th>
                                                    <th>Trạng thái</th>
                                                    <th>Ngày đặt</th>
                                                    <th>Thao tác</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($recent_orders as $order): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                                    <td><?php echo number_format($order['total_amount']); ?>đ</td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            echo $order['status'] == 'delivered' ? 'success' : 
                                                                ($order['status'] == 'pending' ? 'warning' : 'info'); 
                                                        ?>">
                                                            <?php echo htmlspecialchars($order['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                                    <td>
                                                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye"></i> Xem
                                                        </a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 