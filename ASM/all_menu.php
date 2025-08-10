<?php
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$page_title = 'Tất cả món ăn - FoodX Delivery';
include 'includes/header.php';

// Lấy tất cả món ăn kèm tên nhà hàng
$query = "SELECT mi.*, r.name as restaurant_name FROM menu_items mi JOIN restaurants r ON mi.restaurant_id = r.id WHERE mi.is_available = 1 ORDER BY mi.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$all_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container mt-4 mb-5">
    <h2 class="mb-4"><i class="fas fa-list"></i> Tất cả món ăn</h2>
    <div class="row">
        <?php if (empty($all_items)): ?>
            <div class="col-12 text-center text-muted">Chưa có món ăn nào.</div>
        <?php else: ?>
            <?php foreach($all_items as $item): ?>
            <div class="col-md-3 mb-4">
                <div class="card menu-item-card h-100">
                    <img src="<?php echo $item['image_url'] ?: 'assets/images/food-default.jpg'; ?>" class="menu-item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h6>
                        <p class="card-text text-muted small"><?php echo htmlspecialchars($item['restaurant_name']); ?></p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="price"><?php echo number_format($item['price']); ?>đ</span>
                            <span class="badge bg-secondary ms-2">Còn lại: <?php echo (int)$item['stock']; ?></span>
                            <a href="menu_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-success btn-sm ms-1">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>