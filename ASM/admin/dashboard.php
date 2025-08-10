<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Yêu cầu quyền admin
$auth->requireAdmin();

$page_title = 'Admin Dashboard - FoodX Delivery';
include '../includes/header.php';

// Lấy thống kê
$stats = [];

// Tổng số người dùng
$query = "SELECT COUNT(*) as total FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Tổng số nhà hàng
$query = "SELECT COUNT(*) as total FROM restaurants";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['restaurants'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Tổng số đơn hàng
$query = "SELECT COUNT(*) as total FROM orders";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Tổng doanh thu
$query = "SELECT SUM(total_amount) as total FROM orders WHERE status = 'delivered'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Đơn hàng hôm nay
$query = "SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['today_orders'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Doanh thu hôm nay
$query = "SELECT SUM(total_amount) as total FROM orders WHERE DATE(created_at) = CURDATE() AND status = 'delivered'";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['today_revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Đơn hàng gần đây
$query = "SELECT o.*, r.name as restaurant_name, u.full_name as customer_name 
          FROM orders o 
          JOIN restaurants r ON o.restaurant_id = r.id 
          JOIN users u ON o.user_id = u.id 
          ORDER BY o.created_at DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top nhà hàng
$query = "SELECT r.name, COUNT(o.id) as order_count, SUM(o.total_amount) as revenue 
          FROM restaurants r 
          LEFT JOIN orders o ON r.id = o.restaurant_id AND o.status = 'delivered' 
          GROUP BY r.id 
          ORDER BY revenue DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$top_restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h2>
        <div class="d-flex gap-2">
            <a href="users.php" class="btn btn-outline-primary">
                <i class="fas fa-users me-1"></i>Quản lý người dùng
            </a>
            <a href="restaurants.php" class="btn btn-outline-primary">
                <i class="fas fa-store me-1"></i>Quản lý nhà hàng
            </a>
            <a href="orders.php" class="btn btn-outline-primary">
                <i class="fas fa-list me-1"></i>Quản lý đơn hàng
            </a>
            <a href="manage_product.php" class="btn btn-outline-warning">
                <i class="fas fa-box me-1"></i>Quản lý sản phẩm
            </a>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-center">
                <div class="card-body">
                    <i class="fas fa-users fa-2x text-primary mb-3"></i>
                    <h3 class="stat-number"><?php echo number_format($stats['users']); ?></h3>
                    <h6>Tổng người dùng</h6>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-center">
                <div class="card-body">
                    <i class="fas fa-store fa-2x text-success mb-3"></i>
                    <h3 class="stat-number"><?php echo number_format($stats['restaurants']); ?></h3>
                    <h6>Nhà hàng</h6>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-center">
                <div class="card-body">
                    <i class="fas fa-shopping-cart fa-2x text-warning mb-3"></i>
                    <h3 class="stat-number"><?php echo number_format($stats['orders']); ?></h3>
                    <h6>Tổng đơn hàng</h6>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card dashboard-card text-center">
                <div class="card-body">
                    <i class="fas fa-money-bill-wave fa-2x text-danger mb-3"></i>
                    <h3 class="stat-number"><?php echo number_format($stats['revenue']); ?>đ</h3>
                    <h6>Tổng doanh thu</h6>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Today's Statistics -->
    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Thống kê hôm nay</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-primary"><?php echo number_format($stats['today_orders']); ?></h4>
                            <p class="text-muted">Đơn hàng mới</p>
                        </div>
                        <div class="col-6">
                            <h4 class="text-success"><?php echo number_format($stats['today_revenue']); ?>đ</h4>
                            <p class="text-muted">Doanh thu</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>Top nhà hàng</h5>
                </div>
                <div class="card-body">
                    <?php foreach($top_restaurants as $restaurant): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><?php echo htmlspecialchars($restaurant['name']); ?></span>
                        <span class="fw-bold"><?php echo number_format($restaurant['revenue'] ?? 0); ?>đ</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-tools me-2"></i>Quản lý nhanh</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <a href="users.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-users fa-2x mb-2"></i><br>
                                Quản lý người dùng
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="restaurants.php" class="btn btn-outline-success w-100">
                                <i class="fas fa-utensils fa-2x mb-2"></i><br>
                                Quản lý nhà hàng
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="orders.php" class="btn btn-outline-info w-100">
                                <i class="fas fa-shopping-cart fa-2x mb-2"></i><br>
                                Quản lý đơn hàng
                            </a>
                        </div>
                        <div class="col-md-3 mb-3">
                            <a href="manage_product.php" class="btn btn-outline-warning w-100">
                                <i class="fas fa-box fa-2x mb-2"></i><br>
                                Quản lý sản phẩm
                            </a>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6 mb-3">
                            <a href="reports.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-chart-bar fa-2x mb-2"></i><br>
                                Báo cáo & Thống kê
                            </a>
                        </div>
                        <div class="col-md-6 mb-3">
                            <a href="../index.php" class="btn btn-outline-dark w-100">
                                <i class="fas fa-home fa-2x mb-2"></i><br>
                                Về trang chủ
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="card dashboard-card">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-clock me-2"></i>Đơn hàng gần đây</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Mã đơn hàng</th>
                            <th>Khách hàng</th>
                            <th>Nhà hàng</th>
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
                            <td><?php echo htmlspecialchars($order['restaurant_name']); ?></td>
                            <td><?php echo number_format($order['total_amount']); ?>đ</td>
                            <td>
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
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                            <td>
                                <a href="orders.php?search=<?php echo $order['order_number']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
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

<?php include '../includes/footer.php'; ?> 