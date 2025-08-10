<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$page_title = 'Chi tiết nhà hàng - Admin';
include '../includes/header.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireAdmin();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo '<div class="alert alert-danger">ID nhà hàng không hợp lệ!</div>';
    include '../includes/footer.php';
    exit;
}
// Lấy thông tin nhà hàng
$stmt = $db->prepare('SELECT * FROM restaurants WHERE id=?');
$stmt->execute([$id]);
$restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$restaurant) {
    echo '<div class="alert alert-danger">Không tìm thấy nhà hàng!</div>';
    include '../includes/footer.php';
    exit;
}
// Lấy danh sách món ăn của nhà hàng
$stmt = $db->prepare('SELECT * FROM menu_items WHERE restaurant_id=?');
$stmt->execute([$id]);
$menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="row g-0">
                    <div class="col-md-4">
                        <img src="../<?php echo $restaurant['image_url'] ?: 'assets/images/restaurant-default.jpg'; ?>" class="img-fluid rounded-start w-100" alt="<?php echo htmlspecialchars($restaurant['name']); ?>">
                    </div>
                    <div class="col-md-8">
                        <div class="card-body">
                            <h3 class="card-title mb-2"><?php echo htmlspecialchars($restaurant['name']); ?></h3>
                            <p class="mb-2"><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($restaurant['address']); ?></p>
                            <p class="mb-2"><strong>Số điện thoại:</strong> <?php echo htmlspecialchars($restaurant['phone']); ?></p>
                            <p class="mb-2"><strong>Mô tả:</strong> <?php echo nl2br(htmlspecialchars($restaurant['description'])); ?></p>
                            <p class="mb-2"><strong>Trạng thái:</strong> <span class="badge bg-<?php echo $restaurant['is_active'] ? 'success' : 'secondary'; ?>"><?php echo $restaurant['is_active'] ? 'Hoạt động' : 'Tạm dừng'; ?></span></p>
                            <p class="mb-2"><strong>Ngày tạo:</strong> <?php echo htmlspecialchars($restaurant['created_at']); ?></p>
                            <a href="manage_restaurants.php?edit=<?php echo $restaurant['id']; ?>" class="btn btn-outline-success btn-sm"><i class="fas fa-edit"></i> Sửa</a>
                            <a href="manage_restaurants.php?delete=<?php echo $restaurant['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Xóa nhà hàng này?');"><i class="fas fa-trash"></i> Xóa</a>
                            <a href="manage_restaurants.php" class="btn btn-secondary btn-sm ms-2">Quay lại</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Danh sách món ăn của nhà hàng</h5>
                </div>
                <div class="card-body">
                    <?php if (count($menu_items) === 0): ?>
                        <div class="alert alert-info">Nhà hàng chưa có món ăn nào.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Tên món</th>
                                        <th>Giá</th>
                                        <th>Trạng thái</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($menu_items as $item): ?>
                                    <tr>
                                        <td><?php echo $item['id']; ?></td>
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td><?php echo number_format($item['price']); ?>đ</td>
                                        <td><span class="badge bg-<?php echo $item['is_available'] ? 'success' : 'secondary'; ?>"><?php echo $item['is_available'] ? 'Đang bán' : 'Tạm dừng'; ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>