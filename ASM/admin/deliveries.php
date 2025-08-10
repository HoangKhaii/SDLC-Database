<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireAdmin();

$page_title = 'Quản lý giao hàng - Admin';
include '../includes/header.php';

// Lấy danh sách giao hàng
$stmt = $db->prepare('SELECT d.*, o.order_number, o.delivery_address, o.delivery_phone, o.status as order_status, u.full_name as driver_name FROM deliveries d LEFT JOIN orders o ON d.order_id = o.id LEFT JOIN users u ON d.delivery_person_id = u.id ORDER BY d.created_at DESC');
$stmt->execute();
$deliveries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container my-5">
    <div class="card">
        <div class="card-header bg-success text-white">
            <h4 class="mb-0">Quản lý giao hàng</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Địa chỉ giao</th>
                            <th>SĐT</th>
                            <th>Trạng thái đơn</th>
                            <th>Tài xế</th>
                            <th>Vị trí GPS</th>
                            <th>Trạng thái giao</th>
                            <th>Ngày tạo</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($deliveries as $d): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($d['order_number']); ?></td>
                            <td><?php echo htmlspecialchars($d['delivery_address']); ?></td>
                            <td><?php echo htmlspecialchars($d['delivery_phone']); ?></td>
                            <td><span class="badge bg-<?php echo $d['order_status']==='delivered'?'success':'secondary'; ?>"><?php echo htmlspecialchars($d['order_status']); ?></span></td>
                            <td><?php echo htmlspecialchars($d['driver_name'] ?? 'Chưa phân'); ?></td>
                            <td><?php echo ($d['current_latitude'] && $d['current_longitude']) ? $d['current_latitude'] . ', ' . $d['current_longitude'] : '<span class="text-muted">Chưa có</span>'; ?></td>
                            <td><span class="badge bg-info"><?php echo htmlspecialchars($d['status']); ?></span></td>
                            <td><?php echo htmlspecialchars($d['created_at']); ?></td>
                            <td>
                                <form method="POST" class="d-inline gps-form">
                                    <input type="hidden" name="update_gps" value="1">
                                    <input type="hidden" name="delivery_id" value="<?php echo $d['id']; ?>">
                                    <input type="text" name="latitude" value="<?php echo htmlspecialchars($d['current_latitude']); ?>" placeholder="Lat" style="width:80px;" required>
                                    <input type="text" name="longitude" value="<?php echo htmlspecialchars($d['current_longitude']); ?>" placeholder="Lng" style="width:80px;" required>
                                    <button type="button" class="btn btn-sm btn-outline-info get-gps">Lấy vị trí hiện tại</button>
                                    <button type="submit" class="btn btn-sm btn-outline-success">Lưu</button>
                                </form>
                            </td>
                        </tr>
                        <?php
                        // Xử lý cập nhật GPS
                        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_gps'])) {
                            $id = intval($_POST['delivery_id']);
                            $lat = floatval($_POST['latitude']);
                            $lng = floatval($_POST['longitude']);
                            $stmt = $db->prepare('UPDATE deliveries SET current_latitude=?, current_longitude=? WHERE id=?');
                            $stmt->execute([$lat, $lng, $id]);
                            header('Location: deliveries.php');
                            exit;
                        }
                        ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.get-gps').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var form = btn.closest('.gps-form');
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(pos) {
                    form.querySelector('input[name="latitude"]').value = pos.coords.latitude;
                    form.querySelector('input[name="longitude"]').value = pos.coords.longitude;
                }, function() {
                    alert('Không lấy được vị trí!');
                });
            } else {
                alert('Trình duyệt không hỗ trợ GPS!');
            }
        });
    });
});
</script>