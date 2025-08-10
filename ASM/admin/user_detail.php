<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Kiểm tra quyền adminss
$auth->requireAdmin();

if (!isset($_GET['id'])) {
    echo "Không tìm thấy người dùng!";
    exit();
}

$user_id = $_GET['id'];

// Lấy thông tin người dùng
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $user_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    echo "Không tìm thấy người dùng!";
    exit();
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Lấy thống kê đơn hàng
$query = "SELECT COUNT(*) as total_orders, SUM(total_amount) as total_spent 
          FROM orders WHERE user_id = ?";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $user_id);
$stmt->execute();
$order_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Lấy đơn hàng gần đây
$query = "SELECT o.*, r.name as restaurant_name 
          FROM orders o 
          JOIN restaurants r ON o.restaurant_id = r.id 
          WHERE o.user_id = ? 
          ORDER BY o.created_at DESC 
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $user_id);
$stmt->execute();
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy nhà hàng (nếu là chủ nhà hàng)
$restaurants = [];
if ($user['role'] == 'restaurant_owner') {
    $query = "SELECT * FROM restaurants WHERE owner_id = ?";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $user_id);
    $stmt->execute();
    $restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="row">
    <div class="col-md-6">
        <h6><i class="fas fa-user"></i> Thông tin cá nhân</h6>
        <table class="table table-borderless">
            <tr>
                <td><strong>ID:</strong></td>
                <td><?php echo $user['id']; ?></td>
            </tr>
            <tr>
                <td><strong>Họ tên:</strong></td>
                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
            </tr>
            <tr>
                <td><strong>Username:</strong></td>
                <td>@<?php echo htmlspecialchars($user['username']); ?></td>
            </tr>
            <tr>
                <td><strong>Email:</strong></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
            </tr>
            <tr>
                <td><strong>Số điện thoại:</strong></td>
                <td><?php echo $user['phone'] ? htmlspecialchars($user['phone']) : 'Chưa cập nhật'; ?></td>
            </tr>
            <tr>
                <td><strong>Địa chỉ:</strong></td>
                <td><?php echo $user['address'] ? htmlspecialchars($user['address']) : 'Chưa cập nhật'; ?></td>
            </tr>
            <tr>
                <td><strong>Vai trò:</strong></td>
                <td>
                    <?php
                    $role_text = [
                        'admin' => 'Quản trị viên',
                        'user' => 'Người dùng',
                        'restaurant_owner' => 'Chủ nhà hàng',
                        'delivery_person' => 'Nhân viên giao hàng'
                    ];
                    $role_class = [
                        'admin' => 'bg-danger',
                        'user' => 'bg-success',
                        'restaurant_owner' => 'bg-success',
                        'delivery_person' => 'bg-warning'
                    ];
                    ?>
                    <span class="badge <?php echo $role_class[$user['role']]; ?>">
                        <?php echo $role_text[$user['role']]; ?>
                    </span>
                </td>
            </tr>
            <tr>
                <td><strong>Ngày tạo:</strong></td>
                <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
            </tr>
            <tr>
                <td><strong>Cập nhật lần cuối:</strong></td>
                <td><?php echo date('d/m/Y H:i', strtotime($user['updated_at'])); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="col-md-6">
        <h6><i class="fas fa-chart-bar"></i> Thống kê hoạt động</h6>
        
        <!-- Thống kê đơn hàng -->
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="card-title">Đơn hàng</h6>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success"><?php echo $order_stats['total_orders']; ?></h4>
                        <small>Tổng đơn hàng</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success"><?php echo number_format($order_stats['total_spent'] ?? 0, 0, ',', '.'); ?>đ</h4>
                        <small>Tổng chi tiêu</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Nhà hàng (nếu là chủ nhà hàng) -->
        <?php if ($user['role'] == 'restaurant_owner' && !empty($restaurants)): ?>
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="card-title">Nhà hàng sở hữu</h6>
                <?php foreach ($restaurants as $restaurant): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <strong><?php echo htmlspecialchars($restaurant['name']); ?></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars($restaurant['address']); ?></small>
                    </div>
                    <span class="badge <?php echo $restaurant['is_active'] ? 'bg-success' : 'bg-secondary'; ?>">
                        <?php echo $restaurant['is_active'] ? 'Hoạt động' : 'Tạm dừng'; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Đơn hàng gần đây -->
<?php if (!empty($recent_orders)): ?>
<div class="mt-4">
    <h6><i class="fas fa-history"></i> Đơn hàng gần đây</h6>
    <div class="table-responsive">
        <table class="table table-sm">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Nhà hàng</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Ngày đặt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_orders as $order): ?>
                <tr>
                    <td>
                        <a href="../orders.php?order_id=<?php echo $order['id']; ?>" target="_blank">
                            <?php echo $order['order_number']; ?>
                        </a>
                    </td>
                    <td><?php echo htmlspecialchars($order['restaurant_name']); ?></td>
                    <td><?php echo number_format($order['total_amount'], 0, ',', '.'); ?>đ</td>
                    <td>
                        <?php
                        $status_class = [
                            'pending' => 'bg-warning',
                            'confirmed' => 'bg-success',
                            'preparing' => 'bg-success',
                            'ready' => 'bg-success',
                            'picked_up' => 'bg-success',
                            'delivered' => 'bg-success',
                            'cancelled' => 'bg-danger'
                        ];
                        $status_text = [
                            'pending' => 'Chờ xác nhận',
                            'confirmed' => 'Đã xác nhận',
                            'preparing' => 'Đang chuẩn bị',
                            'ready' => 'Sẵn sàng giao',
                            'picked_up' => 'Đang giao',
                            'delivered' => 'Đã giao',
                            'cancelled' => 'Đã hủy'
                        ];
                        ?>
                        <span class="badge <?php echo $status_class[$order['status']]; ?>">
                            <?php echo $status_text[$order['status']]; ?>
                        </span>
                    </td>
                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
    <a href="users.php?edit=<?php echo $user['id']; ?>" class="btn btn-success">
        <i class="fas fa-edit"></i> Chỉnh sửa
    </a>
</div> 