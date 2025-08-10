<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireRestaurantOwner();

$page_title = 'Quản lý đơn hàng - Restaurant';
include '../includes/header.php';

// Lấy thông tin nhà hàng
$stmt = $db->prepare('SELECT * FROM restaurants WHERE owner_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$restaurant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$restaurant) {
    echo '<div class="alert alert-warning">Bạn chưa có nhà hàng nào.</div>';
    include '../includes/footer.php';
    exit;
}

// Xử lý cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    
    $stmt = $db->prepare('UPDATE orders SET status = ? WHERE id = ? AND restaurant_id = ?');
    $stmt->execute([$status, $order_id, $restaurant['id']]);
    
    $success = 'Cập nhật trạng thái đơn hàng thành công!';
}

// Lấy danh sách đơn hàng
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$query = 'SELECT o.*, u.full_name as customer_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.restaurant_id = ?';
$params = [$restaurant['id']];

if ($status_filter) {
    $query .= ' AND o.status = ?';
    $params[] = $status_filter;
}

if ($search) {
    $query .= ' AND (o.order_number LIKE ? OR u.full_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= ' ORDER BY o.created_at DESC';

$stmt = $db->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-shopping-cart me-2"></i>
                        Quản lý đơn hàng - <?php echo htmlspecialchars($restaurant['name']); ?>
                    </h4>
                </div>
                <div class="card-body">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <!-- Bộ lọc -->
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <form method="GET" class="d-flex">
                                <input type="text" name="search" class="form-control me-2" 
                                       placeholder="Tìm kiếm theo mã đơn hoặc tên khách hàng..."
                                       value="<?php echo htmlspecialchars($search); ?>">
                                <button type="submit" class="btn btn-outline-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <form method="GET" class="d-flex">
                                <select name="status" class="form-select me-2">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                    <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                    <option value="preparing" <?php echo $status_filter === 'preparing' ? 'selected' : ''; ?>>Đang chế biến</option>
                                    <option value="ready" <?php echo $status_filter === 'ready' ? 'selected' : ''; ?>>Sẵn sàng giao</option>
                                    <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Đã giao hàng</option>
                                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                                </select>
                                <button type="submit" class="btn btn-outline-secondary">
                                    <i class="fas fa-filter"></i>
                                </button>
                            </form>
                        </div>
                    </div>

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
                                <?php foreach($orders as $order): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td><?php echo number_format($order['total_amount']); ?>đ</td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $order['status'] == 'delivered' ? 'success' : 
                                                ($order['status'] == 'pending' ? 'warning' : 
                                                ($order['status'] == 'cancelled' ? 'danger' : 'info')); 
                                        ?>">
                                            <?php 
                                            $status_labels = [
                                                'pending' => 'Chờ xác nhận',
                                                'confirmed' => 'Đã xác nhận',
                                                'preparing' => 'Đang chế biến',
                                                'ready' => 'Sẵn sàng giao',
                                                'delivered' => 'Đã giao hàng',
                                                'cancelled' => 'Đã hủy'
                                            ];
                                            echo $status_labels[$order['status']] ?? $order['status'];
                                            ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                                    data-bs-toggle="dropdown">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><a class="dropdown-item" href="order_detail.php?id=<?php echo $order['id']; ?>">
                                                    <i class="fas fa-eye me-2"></i>Xem chi tiết
                                                </a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $order['id']; ?>, 'confirmed')">
                                                    <i class="fas fa-check me-2"></i>Xác nhận
                                                </a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $order['id']; ?>, 'preparing')">
                                                    <i class="fas fa-fire me-2"></i>Đang chế biến
                                                </a></li>
                                                <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $order['id']; ?>, 'ready')">
                                                    <i class="fas fa-check-double me-2"></i>Sẵn sàng giao
                                                </a></li>
                                            </ul>
                                        </div>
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

<form id="statusForm" method="POST" style="display: none;">
    <input type="hidden" name="order_id" id="order_id">
    <input type="hidden" name="status" id="status">
</form>

<script>
function updateStatus(orderId, status) {
    if (confirm('Bạn có chắc muốn cập nhật trạng thái đơn hàng này?')) {
        document.getElementById('order_id').value = orderId;
        document.getElementById('status').value = status;
        document.getElementById('statusForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?> 