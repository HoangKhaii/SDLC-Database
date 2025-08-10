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
// Lấy danh sách đơn giao hàng của shipper
$stmt = $db->prepare('SELECT d.*, o.order_number, o.delivery_address, o.delivery_phone, o.status as order_status FROM deliveries d LEFT JOIN orders o ON d.order_id = o.id WHERE d.delivery_person_id = ? ORDER BY d.created_at DESC');
$stmt->execute([$_SESSION['user_id']]);
$deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Shipper Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .shipper-header {
            background: linear-gradient(90deg, #28a745 0%, #20c997 100%);
            color: #fff;
            border-radius: 12px;
            padding: 32px 24px 24px 24px;
            margin-bottom: 32px;
            box-shadow: 0 4px 24px rgba(40,167,69,0.08);
        }
        .order-card {
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(32,201,151,0.08);
            margin-bottom: 24px;
            border: none;
        }
        .order-badge {
            font-size: 0.95rem;
            padding: 6px 14px;
            border-radius: 20px;
        }
        .order-actions .btn {
            min-width: 110px;
        }
        @media (max-width: 600px) {
            .shipper-header { padding: 18px 8px; }
        }
    </style>
</head>
<body>
<div class="container my-4">
    <div class="shipper-header mb-4 text-center d-flex flex-column flex-md-row justify-content-between align-items-center">
        <div>
            <h2 class="mb-2"><i class="fas fa-motorcycle me-2"></i>Shipper Dashboard</h2>
            <div>Xin chào, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?></strong></div>
            <div class="mt-2 text-white-50">Quản lý và cập nhật trạng thái các đơn giao hàng của bạn</div>
        </div>
        <div class="mt-3 mt-md-0 dropdown">
    <a href="#" class="btn btn-light btn-sm fw-bold dropdown-toggle" id="shipperProfileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($_SESSION['full_name']); ?>
    </a>
    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="shipperProfileDropdown">
        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-2"></i>Thông tin cá nhân</a></li>
        <li><a class="dropdown-item" href="change_password.php"><i class="fas fa-key me-2"></i>Đổi mật khẩu</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item text-danger" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Đăng xuất</a></li>
    </ul>
</div>
    </div>
    <?php if (empty($deliveries)): ?>
        <div class="alert alert-info text-center">Bạn chưa có đơn giao hàng nào được phân công.</div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($deliveries as $d): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card order-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold">#<?php echo htmlspecialchars($d['order_number']); ?></span>
                            <span class="order-badge badge bg-<?php echo $d['status']==='delivered'?'success':($d['status']==='picked_up'?'warning':'info'); ?>">
                                <?php echo htmlspecialchars($d['status']); ?>
                            </span>
                        </div>
                        <div class="mb-2"><i class="fas fa-map-marker-alt me-1 text-danger"></i> <?php echo htmlspecialchars($d['delivery_address']); ?></div>
                        <div class="mb-2"><i class="fas fa-phone me-1 text-success"></i> <?php echo htmlspecialchars($d['delivery_phone']); ?></div>
                        <div class="mb-2"><i class="fas fa-clock me-1 text-secondary"></i> <?php echo htmlspecialchars($d['created_at']); ?></div>
                        <div class="mb-2"><i class="fas fa-location-arrow me-1 text-info"></i> GPS: <?php echo ($d['current_latitude'] && $d['current_longitude']) ? $d['current_latitude'] . ', ' . $d['current_longitude'] : '<span class="text-muted">Chưa có</span>'; ?></div>
                        <form method="POST" class="update-delivery-status-form order-actions mt-3">
                            <input type="hidden" name="delivery_id" value="<?php echo $d['id']; ?>">
                            <input type="hidden" name="latitude" class="driver-latitude">
                            <input type="hidden" name="longitude" class="driver-longitude">
                            <select name="status" class="form-select form-select-sm d-inline w-auto mb-2">
                                <option value="assigned" <?php if($d['status']==='assigned') echo 'selected'; ?>>Đang chờ</option>
                                <option value="picked_up" <?php if($d['status']==='picked_up') echo 'selected'; ?>>Đã nhận</option>
                                <option value="delivered" <?php if($d['status']==='delivered') echo 'selected'; ?>>Đã giao</option>
                            </select>
                            <button type="submit" class="btn btn-success btn-sm ms-2"><i class="fas fa-check"></i> Cập nhật</button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
// Xử lý cập nhật trạng thái giao hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delivery_id'], $_POST['status'])) {
    $id = intval($_POST['delivery_id']);
    $lat = isset($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $lng = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $status = $_POST['status'];
    $stmt = $db->prepare('UPDATE deliveries SET status=?, current_latitude=?, current_longitude=? WHERE id=?');
    $stmt->execute([$status, $lat, $lng, $id]);
    header('Location: dashboard.php');
    exit;
}
?>