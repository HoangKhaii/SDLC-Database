<?php
require_once 'config/database.php';

$page_title = 'Chi tiết món ăn - FoodX Delivery';
include 'includes/header.php';

$database = new Database();
$db = $database->getConnection();

$menu_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($menu_id <= 0) {
    echo '<div class="alert alert-danger">ID sản phẩm không hợp lệ!</div>';
    include 'includes/footer.php';
    exit;
}

$query = "SELECT mi.*, r.name as restaurant_name, c.name as category_name
          FROM menu_items mi
          JOIN restaurants r ON mi.restaurant_id = r.id
          LEFT JOIN categories c ON mi.category_id = c.id
          WHERE mi.id = ?";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $menu_id);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    echo '<div class="alert alert-danger">Không tìm thấy sản phẩm!</div>';
    include 'includes/footer.php';
    exit;
}
?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="row g-0">
                    <div class="col-md-5">
                        <img src="<?php echo $item['image_url'] ?: 'assets/images/food-default.jpg'; ?>" class="img-fluid rounded-start w-100" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    </div>
                    <div class="col-md-7">
                        <div class="card-body">
                            <h3 class="card-title mb-3"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <h5 class="text-success mb-3"><?php echo number_format($item['price']); ?>đ</h5>
                            <p class="card-text mb-2"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                            <p class="mb-1"><strong>Nhà hàng:</strong> <?php echo htmlspecialchars($item['restaurant_name']); ?></p>
                            <p class="mb-1"><strong>Danh mục:</strong> <?php echo $item['category_name'] ? htmlspecialchars($item['category_name']) : '<span class="text-muted">Chưa phân loại</span>'; ?></p>
                            <p class="mb-3"><strong>Trạng thái:</strong> <?php echo $item['is_available'] ? '<span class="badge bg-success">Đang bán</span>' : '<span class="badge bg-secondary">Tạm dừng</span>'; ?></p>
                            <a href="index.php" class="btn btn-outline-success"><i class="fas fa-arrow-left me-1"></i>Quay lại trang chủ</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>