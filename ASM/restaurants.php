<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/RestaurantManager.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$restaurantManager = new RestaurantManager($db);

// Hiển thị thông báo lỗi nếu có
if (isset($_GET['error']) && $_GET['error'] === 'restaurant_not_found') {
    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <strong>Lỗi!</strong> Không tìm thấy nhà hàng phù hợp với món ăn trong giỏ hàng của bạn.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>';
}

$page_title = 'Nhà hàng - FoodX Delivery';
include 'includes/header.php';

// Xử lý tìm kiếm và lọc
$filters = [
    'search' => $_GET['search'] ?? '',
    'category' => $_GET['category'] ?? '',
    'sort' => $_GET['sort'] ?? 'rating'
];

// Lấy danh sách danh mục và nhà hàng
$categories = $restaurantManager->getCategoriesForFilter();
$restaurants = $restaurantManager->getRestaurants($filters);
?>

<!-- Search and Filter Section -->
<section class="mb-4">
    <div class="container">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <input type="text" class="form-control" name="search" 
                               placeholder="Tìm kiếm nhà hàng..." 
                               value="<?php echo htmlspecialchars($filters['search']); ?>">
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="category">
                            <option value="">Tất cả danh mục</option>
                            <?php foreach($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $filters['category'] == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select class="form-select" name="sort">
                            <option value="rating" <?php echo $filters['sort'] == 'rating' ? 'selected' : ''; ?>>Đánh giá cao nhất</option>
                            <option value="name" <?php echo $filters['sort'] == 'name' ? 'selected' : ''; ?>>Tên A-Z</option>
                            <option value="delivery_fee" <?php echo $filters['sort'] == 'delivery_fee' ? 'selected' : ''; ?>>Phí giao thấp nhất</option>
                            <option value="min_order" <?php echo $filters['sort'] == 'min_order' ? 'selected' : ''; ?>>Đơn tối thiểu thấp nhất</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-search"></i> Tìm kiếm
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Restaurants List -->
<section>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Danh sách nhà hàng</h2>
            <span class="text-muted"><?php echo count($restaurants); ?> nhà hàng</span>
        </div>
        
        <?php if(empty($restaurants)): ?>
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h4>Không tìm thấy nhà hàng</h4>
                <p class="text-muted">Thử thay đổi từ khóa tìm kiếm hoặc bộ lọc</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach($restaurants as $restaurant): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card restaurant-card h-100" data-lat="<?php echo isset($restaurant['latitude']) ? $restaurant['latitude'] : ''; ?>" data-lng="<?php echo isset($restaurant['longitude']) ? $restaurant['longitude'] : ''; ?>">
                        <img src="<?php echo $restaurant['image_url'] ?: 'assets/images/restaurant-default.jpg'; ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($restaurant['name']); ?>">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($restaurant['name']); ?></h5>
                            <p class="card-text text-muted"><?php echo htmlspecialchars($restaurant['description']); ?></p>
                            
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="rating">
                                        <?php echo RestaurantManager::displayRating($restaurant['avg_rating']); ?>
                                        <span class="ms-1"><?php echo number_format($restaurant['avg_rating'], 1); ?></span>
                                    </div>
                                    <span class="badge bg-success"><?php echo number_format($restaurant['order_count']); ?> đơn</span>
                                </div>
                                
                                <div class="d-flex justify-content-between text-muted small">
                                    <span><i class="fas fa-clock me-1"></i>30-45 phút</span>
                                    <span><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($restaurant['address']); ?></span>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <small class="text-muted">Phí giao: <strong><?php echo RestaurantManager::formatPrice($restaurant['delivery_fee']); ?></strong></small><br>
                                    <small class="text-muted">Tối thiểu: <strong><?php echo RestaurantManager::formatPrice($restaurant['min_order']); ?></strong></small>
                                </div>
                                <a href="restaurant.php?id=<?php echo $restaurant['id']; ?>" class="btn btn-success">
                                    Xem menu
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
<script>
function haversine(lat1, lon1, lat2, lon2) {
    function toRad(x) { return x * Math.PI / 180; }
    var R = 6371; // km
    var dLat = toRad(lat2-lat1);
    var dLon = toRad(lon2-lon1);
    var a = Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
            Math.sin(dLon/2) * Math.sin(dLon/2);
    var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    return (R * c).toFixed(1);
}

document.addEventListener('DOMContentLoaded', function() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(pos) {
            var userLat = pos.coords.latitude;
            var userLng = pos.coords.longitude;
            document.querySelectorAll('.restaurant-card').forEach(function(card) {
                var lat = card.getAttribute('data-lat');
                var lng = card.getAttribute('data-lng');
                if (lat && lng) {
                    var km = haversine(userLat, userLng, parseFloat(lat), parseFloat(lng));
                    var kmSpan = document.createElement('span');
                    kmSpan.className = 'badge bg-info ms-2';
                    kmSpan.innerText = km + ' km';
                    var title = card.querySelector('.card-title');
                    if (title) title.appendChild(kmSpan);
                }
            });
        });
    }
});
</script> 