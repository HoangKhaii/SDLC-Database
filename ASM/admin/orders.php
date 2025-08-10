<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Kiểm tra quyền admin
$auth->requireAdmin();

// Xử lý các action
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_status':
                if (isset($_POST['order_id']) && isset($_POST['status'])) {
                    $order_id = $_POST['order_id'];
                    $status = $_POST['status'];
                    $query = "UPDATE orders SET status = ? WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(1, $status);
                    $stmt->bindParam(2, $order_id);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Cập nhật trạng thái đơn hàng thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi cập nhật trạng thái!";
                    }
                }
                break;
                
            case 'assign_delivery':
                if (isset($_POST['order_id']) && isset($_POST['delivery_person_id'])) {
                    $order_id = $_POST['order_id'];
                    $delivery_person_id = $_POST['delivery_person_id'];
                    
                    // Cập nhật đơn hàng
                    $query = "UPDATE orders SET delivery_person_id = ? WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(1, $delivery_person_id);
                    $stmt->bindParam(2, $order_id);
                    $stmt->execute();
                    
                    // Cập nhật bảng deliveries
                    $query = "UPDATE deliveries SET delivery_person_id = ? WHERE order_id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(1, $delivery_person_id);
                    $stmt->bindParam(2, $order_id);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Phân công giao hàng thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi phân công giao hàng!";
                    }
                }
                break;
        }
        header("Location: orders.php");
        exit();
    }
}

// Lấy danh sách đơn hàng
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_filter = isset($_GET['date']) ? $_GET['date'] : '';

$query = "SELECT o.*, u.full_name as customer_name, u.phone as customer_phone,
          r.name as restaurant_name, r.phone as restaurant_phone,
          dp.full_name as delivery_person_name
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          JOIN restaurants r ON o.restaurant_id = r.id 
          LEFT JOIN users dp ON o.delivery_person_id = dp.id 
          WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (o.order_number LIKE ? OR u.full_name LIKE ? OR r.name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($status_filter) {
    $query .= " AND o.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    $query .= " AND DATE(o.created_at) = ?";
    $params[] = $date_filter;
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindParam($key + 1, $value);
}
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$query = "SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
            SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as avg_order_value
          FROM orders";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Lấy danh sách nhân viên giao hàng
$query = "SELECT id, full_name FROM users WHERE role = 'delivery_person'";
$stmt = $db->prepare($query);
$stmt->execute();
$delivery_persons = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-shopping-cart"></i> Quản lý đơn hàng</h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại Dashboard
                </a>
            </div>

            <!-- Thống kê -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['total_orders']; ?></h4>
                                    <p class="mb-0">Tổng đơn hàng</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-shopping-cart fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['pending_orders']; ?></h4>
                                    <p class="mb-0">Chờ xử lý</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['delivered_orders']; ?></h4>
                                    <p class="mb-0">Đã giao</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($stats['total_revenue'] ?? 0, 0, ',', '.'); ?>đ</h4>
                                    <p class="mb-0">Tổng doanh thu</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-money-bill-wave fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($stats['avg_order_value'] ?? 0, 0, ',', '.'); ?>đ</h4>
                                    <p class="mb-0">Giá trị TB/đơn</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-chart-line fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bộ lọc -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Tìm kiếm</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Mã đơn hàng, tên khách hàng...">
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Trạng thái</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Tất cả</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                <option value="preparing" <?php echo $status_filter == 'preparing' ? 'selected' : ''; ?>>Đang chuẩn bị</option>
                                <option value="ready" <?php echo $status_filter == 'ready' ? 'selected' : ''; ?>>Sẵn sàng giao</option>
                                <option value="picked_up" <?php echo $status_filter == 'picked_up' ? 'selected' : ''; ?>>Đang giao</option>
                                <option value="delivered" <?php echo $status_filter == 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="date" class="form-label">Ngày đặt</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?php echo htmlspecialchars($date_filter); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-success d-block w-100">
                                <i class="fas fa-search"></i> Tìm kiếm
                            </button>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <a href="orders.php" class="btn btn-outline-secondary d-block w-100">
                                <i class="fas fa-refresh"></i> Làm mới
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danh sách đơn hàng -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Danh sách đơn hàng (<?php echo count($orders); ?> đơn)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Khách hàng</th>
                                    <th>Nhà hàng</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th>Nhân viên giao</th>
                                    <th>Ngày đặt</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $order['order_number']; ?></strong><br>
                                        <small class="text-muted">ID: <?php echo $order['id']; ?></small>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong><br>
                                            <small class="text-muted">
                                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['customer_phone']); ?>
                                            </small><br>
                                            <small class="text-muted">
                                                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($order['delivery_address']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($order['restaurant_name']); ?></strong><br>
                                            <small class="text-muted">
                                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($order['restaurant_phone']); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo number_format($order['total_amount'], 0, ',', '.'); ?>đ</strong><br>
                                            <small class="text-muted">Phí giao: <?php echo number_format($order['delivery_fee'], 0, ',', '.'); ?>đ</small>
                                        </div>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline" onchange="this.submit()">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                                <option value="confirmed" <?php echo $order['status'] == 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                                <option value="preparing" <?php echo $order['status'] == 'preparing' ? 'selected' : ''; ?>>Đang chuẩn bị</option>
                                                <option value="ready" <?php echo $order['status'] == 'ready' ? 'selected' : ''; ?>>Sẵn sàng giao</option>
                                                <option value="picked_up" <?php echo $order['status'] == 'picked_up' ? 'selected' : ''; ?>>Đang giao</option>
                                                <option value="delivered" <?php echo $order['status'] == 'delivered' ? 'selected' : ''; ?>>Đã giao</option>
                                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <?php if ($order['delivery_person_name']): ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($order['delivery_person_name']); ?></strong><br>
                                            <small class="text-muted">ID: <?php echo $order['delivery_person_id']; ?></small>
                                        </div>
                                        <?php else: ?>
                                        <form method="POST" class="d-inline" onchange="this.submit()">
                                            <input type="hidden" name="action" value="assign_delivery">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <select name="delivery_person_id" class="form-select form-select-sm">
                                                <option value="">Chọn nhân viên</option>
                                                <?php foreach ($delivery_persons as $dp): ?>
                                                <option value="<?php echo $dp['id']; ?>"><?php echo htmlspecialchars($dp['full_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-success" 
                                                    onclick="viewOrder(<?php echo $order['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                                               class="btn btn-outline-primary">
                                                <i class="fas fa-edit"></i>
                                            </a>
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

<!-- Modal xem chi tiết đơn hàng -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Chi tiết đơn hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="orderModalBody">
                <!-- Nội dung sẽ được load bằng AJAX -->
            </div>
        </div>
    </div>
</div>

<script>
function viewOrder(orderId) {
    // Load thông tin đơn hàng bằng AJAX
    fetch(`order_detail.php?id=${orderId}`)
        .then(response => response.text())
        .then(data => {
            document.getElementById('orderModalBody').innerHTML = data;
            new bootstrap.Modal(document.getElementById('orderModal')).show();
        });
}
</script>

<?php include '../includes/footer.php'; ?> 