<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

$page_title = 'Trang chủ - FoodX Delivery';
include 'includes/header.php';

// Lấy danh sách nhà hàng nổi bật
$query = "SELECT r.*, AVG(rating) as avg_rating, COUNT(DISTINCT o.id) as order_count 
          FROM restaurants r 
          LEFT JOIN orders o ON r.id = o.restaurant_id 
          WHERE r.is_active = 1 
          GROUP BY r.id 
          ORDER BY avg_rating DESC, order_count DESC 
          LIMIT 6";
$stmt = $db->prepare($query);
$stmt->execute();
$featured_restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách món ăn phổ biến
$query = "SELECT mi.*, r.name as restaurant_name, COUNT(oi.id) as order_count 
          FROM menu_items mi 
          JOIN restaurants r ON mi.restaurant_id = r.id 
          LEFT JOIN order_items oi ON mi.id = oi.menu_item_id 
          WHERE mi.is_available = 1 
          GROUP BY mi.id 
          ORDER BY order_count DESC 
          LIMIT 8";
$stmt = $db->prepare($query);
$stmt->execute();
$popular_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Hero Section -->
<section class="hero-section text-center">
    <div class="container">
        <h1>Đặt đồ ăn ngon, giao hàng nhanh</h1>
        <p class="lead">Khám phá hàng nghìn món ăn từ các nhà hàng tốt nhất và được giao tận nơi trong 30 phút</p>
        <div class="row justify-content-center">
            <div class="col-md-6">
                <form action="restaurants.php" method="GET" class="d-flex">
                    <input type="text" name="search" class="form-control form-control-lg me-2" placeholder="Tìm kiếm món ăn, nhà hàng...">
                    <button type="submit" class="btn btn-light btn-lg">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Featured Restaurants -->
<section class="mb-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-star text-warning me-2"></i>Nhà hàng nổi bật</h2>
            <a href="restaurants.php" class="btn btn-outline-success">Xem tất cả</a>
        </div>
        
        <div class="row">
            <?php foreach($featured_restaurants as $restaurant): ?>
            <div class="col-md-4 mb-4">
                <div class="card restaurant-card h-100">
                    <img src="<?php echo $restaurant['image_url'] ?: 'assets/images/restaurant-default.jpg'; ?>" 
                         class="card-img-top" alt="<?php echo htmlspecialchars($restaurant['name']); ?>">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($restaurant['name']); ?></h5>
                        <p class="card-text text-muted"><?php echo htmlspecialchars($restaurant['description']); ?></p>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="rating">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $restaurant['avg_rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                                <span class="ms-1"><?php echo number_format($restaurant['avg_rating'], 1); ?></span>
                            </div>
                            <span class="badge bg-success"><?php echo number_format($restaurant['delivery_fee']); ?>đ phí giao</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>30-45 phút
                            </small>
                            <a href="restaurant.php?id=<?php echo $restaurant['id']; ?>" class="btn btn-success btn-sm">
                                Xem menu
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Popular Menu Items -->
<section class="mb-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-fire text-danger me-2"></i>Món ăn phổ biến</h2>
            <a href="all_menu.php" class="btn btn-outline-success">Xem tất cả</a>
        </div>
        
        <div class="row">
            <?php foreach($popular_items as $item): ?>
            <div class="col-md-3 mb-4">
                <div class="card menu-item-card h-100">
                    <img src="<?php echo $item['image_url'] ?: 'assets/images/food-default.jpg'; ?>" 
                         class="menu-item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h6>
                        <p class="card-text text-muted small"><?php echo htmlspecialchars($item['restaurant_name']); ?></p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="price"><?php echo number_format($item['price']); ?>đ</span>
                            <?php if($auth->isLoggedIn()): ?>
                            <button class="btn btn-success btn-sm add-to-cart" 
                                    data-item-id="<?php echo $item['id']; ?>"
                                    data-item-name="<?php echo htmlspecialchars($item['name']); ?>"
                                    data-item-price="<?php echo $item['price']; ?>"
                                    data-restaurant-id="<?php echo $item['restaurant_id']; ?>"
                                    data-restaurant-name="<?php echo htmlspecialchars($item['restaurant_name']); ?>">
                                <i class="fas fa-cart-plus"></i>
                            </button>
                            <?php endif; ?>
                            <a href="menu_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-success btn-sm ms-1">Xem chi tiết</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="mb-5">
    <div class="container">
        <div class="row text-center">
            <div class="col-md-4 mb-4">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <i class="fas fa-shipping-fast fa-3x text-success mb-3"></i>
                        <h5>Giao hàng nhanh</h5>
                        <p class="text-muted">Giao hàng trong 30 phút hoặc miễn phí</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <i class="fas fa-utensils fa-3x text-success mb-3"></i>
                        <h5>Món ăn ngon</h5>
                        <p class="text-muted">Hàng nghìn món ăn từ các nhà hàng tốt nhất</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <i class="fas fa-shield-alt fa-3x text-warning mb-3"></i>
                        <h5>An toàn</h5>
                        <p class="text-muted">Thanh toán an toàn và bảo mật thông tin</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How it works -->
<section class="mb-5">
    <div class="container">
        <h2 class="text-center mb-5">Cách thức hoạt động</h2>
        <div class="row">
            <div class="col-md-3 text-center">
                <div class="mb-3">
                    <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <span class="h4 mb-0">1</span>
                    </div>
                </div>
                <h5>Chọn món ăn</h5>
                <p class="text-muted">Tìm kiếm và chọn món ăn yêu thích từ menu</p>
            </div>
            <div class="col-md-3 text-center">
                <div class="mb-3">
                    <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <span class="h4 mb-0">2</span>
                    </div>
                </div>
                <h5>Đặt hàng</h5>
                <p class="text-muted">Thêm vào giỏ hàng và thanh toán an toàn</p>
            </div>
            <div class="col-md-3 text-center">
                <div class="mb-3">
                    <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <span class="h4 mb-0">3</span>
                    </div>
                </div>
                <h5>Chế biến</h5>
                <p class="text-muted">Nhà hàng chế biến món ăn theo yêu cầu</p>
            </div>
            <div class="col-md-3 text-center">
                <div class="mb-3">
                    <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                        <span class="h4 mb-0">4</span>
                    </div>
                </div>
                <h5>Giao hàng</h5>
                <p class="text-muted">Nhận món ăn nóng hổi tại nhà</p>
            </div>
        </div>
    </div>
</section>

<!-- Cart Bar (hiện ở góc phải dưới cùng khi có sản phẩm trong giỏ, hiển thị đầy đủ danh sách) -->
<div id="cart-bar" class="shadow rounded bg-white p-3 position-fixed" style="right: 16px; bottom: 16px; min-width: 320px; max-width: 420px; z-index: 10000; display: none; border: 1px solid #eee;">
    <div class="d-flex align-items-center mb-2">
        <i class="fas fa-shopping-cart fa-lg text-success me-2"></i>
        <span class="fw-bold">Giỏ hàng</span>
    </div>
    <div id="cart-bar-list"></div>
    <hr class="my-2">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="fw-bold">Tổng cộng:</span>
        <span class="fw-bold" id="cart-bar-total"></span>
    </div>
    <a href="#" id="checkout-btn" class="btn btn-success w-100"><i class="fas fa-credit-card me-2"></i>Thanh toán</a>
</div>
<script>
function updateCartBar() {
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    const bar = document.getElementById('cart-bar');
    const list = document.getElementById('cart-bar-list');
    if (!bar || !list) return;
    
    if (cart.length === 0) {
        bar.style.display = 'none';
        return;
    }
    
    // Hiển thị cart bar ngay lập tức khi có sản phẩm
    bar.style.display = 'block';
    let html = '';
    let total = 0;
    cart.forEach((item, idx) => {
        let itemTotal = item.price * item.quantity;
        total += itemTotal;
        html += `<div class='d-flex align-items-center justify-content-between mb-2'>
            <div>
                <div class='fw-bold'>${item.name}</div>
                <div class='small text-muted'>${item.restaurant_name || 'Nhà hàng'}</div>
                <div class='small text-muted'>${item.quantity} x ${item.price.toLocaleString()}đ</div>
            </div>
            <div class='d-flex align-items-center gap-1'>
                <span class='fw-bold me-2'>${itemTotal.toLocaleString()}đ</span>
                <button class='btn btn-sm btn-outline-danger cart-bar-remove' data-idx='${idx}'><i class='fas fa-trash'></i></button>
            </div>
        </div>`;
    });
    list.innerHTML = html;
    document.getElementById('cart-bar-total').textContent = total.toLocaleString() + 'đ';
    
    // Gán sự kiện xóa
    list.querySelectorAll('.cart-bar-remove').forEach(btn => {
        btn.addEventListener('click', function() {
            let idx = parseInt(this.dataset.idx);
            cart.splice(idx, 1);
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartBar();
            if (window.updateCartDisplay) window.updateCartDisplay();
        });
    });
}

// Đảm bảo cart bar được cập nhật ngay lập tức
window.updateCartBar = updateCartBar;
window.addEventListener('DOMContentLoaded', updateCartBar);
window.addEventListener('storage', updateCartBar);

// Cập nhật cart bar ngay khi có thay đổi
window.addEventListener('cartUpdated', updateCartBar);

// Override updateCartDisplay để đảm bảo cart bar luôn được cập nhật
const _updateCartDisplay = window.updateCartDisplay;
window.updateCartDisplay = function() {
    if (_updateCartDisplay) _updateCartDisplay();
    updateCartBar();
}

// Thêm event listener cho storage changes để cập nhật cart bar
window.addEventListener('storage', function(e) {
    if (e.key === 'cart') {
        updateCartBar();
    }
});

// Cập nhật cart bar ngay khi trang load
document.addEventListener('DOMContentLoaded', function() {
    updateCartBar();
    
    // Thêm event listener cho nút checkout
    document.getElementById('checkout-btn').addEventListener('click', function(e) {
        e.preventDefault();
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        if (cart.length === 0) {
            alert('Giỏ hàng trống!');
            return;
        }
        
        // Kiểm tra xem tất cả món ăn có cùng nhà hàng không
        let restaurantId = cart[0].restaurant_id;
        if (!restaurantId) {
            alert('Không tìm thấy thông tin nhà hàng trong giỏ hàng!');
            return;
        }
        
        // Kiểm tra xem tất cả món ăn có cùng restaurant_id không
        let allSameRestaurant = cart.every(item => item.restaurant_id == restaurantId);
        if (!allSameRestaurant) {
            alert('Giỏ hàng chỉ có thể chứa món ăn từ cùng một nhà hàng!');
            return;
        }
        
        // Chuyển đến trang checkout với restaurant_id
        window.location.href = 'checkout.php?restaurant_id=' + restaurantId;
    });
});

// Đảm bảo cart bar được cập nhật khi có thay đổi từ script.js
window.addEventListener('cartUpdated', function() {
    updateCartBar();
});

// Thêm event listener để cập nhật cart bar khi có thay đổi
window.addEventListener('storage', function(e) {
    if (e.key === 'cart') {
        setTimeout(updateCartBar, 100);
    }
});
</script>

<?php include 'includes/footer.php'; ?> 