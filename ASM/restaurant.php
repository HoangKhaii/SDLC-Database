<?php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/RestaurantManager.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$restaurantManager = new RestaurantManager($db);

$restaurant_id = $_GET['id'] ?? 0;

// Lấy thông tin nhà hàng
$restaurant = $restaurantManager->getRestaurantById($restaurant_id);

if(!$restaurant) {
    header("Location: restaurants.php?error=not_found");
    exit();
}

// Lấy danh sách danh mục và menu
$categories = $restaurantManager->getRestaurantCategories($restaurant_id);
$menu_by_category = $restaurantManager->getMenuByCategory($restaurant_id);

$page_title = $restaurant['name'] . ' - FoodX Delivery';
include 'includes/header.php';
?>

<!-- Restaurant Header -->
<section class="mb-4">
    <div class="container">
        <div class="card">
            <div class="row g-0">
                <div class="col-md-4">
                    <img src="<?php echo $restaurant['image_url'] ?: 'assets/images/restaurant-default.jpg'; ?>" 
                         class="img-fluid rounded-start h-100" style="object-fit: cover;" 
                         alt="<?php echo htmlspecialchars($restaurant['name']); ?>">
                </div>
                <div class="col-md-8">
                    <div class="card-body">
                        <h2 class="card-title"><?php echo htmlspecialchars($restaurant['name']); ?></h2>
                        <p class="card-text text-muted"><?php echo htmlspecialchars($restaurant['description']); ?></p>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="rating me-2">
                                        <?php echo RestaurantManager::displayRating($restaurant['avg_rating']); ?>
                                    </div>
                                    <span class="fw-bold"><?php echo number_format($restaurant['avg_rating'], 1); ?></span>
                                    <span class="text-muted ms-2">(<?php echo number_format($restaurant['order_count']); ?> đơn hàng)</span>
                                </div>
                                
                                <div class="text-muted small">
                                    <div><i class="fas fa-clock me-1"></i>Thời gian giao: 30-45 phút</div>
                                    <div><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($restaurant['address']); ?></div>
                                    <div><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($restaurant['phone']); ?></div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Thông tin giao hàng</h6>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Phí giao hàng:</span>
                                            <strong><?php echo RestaurantManager::formatPrice($restaurant['delivery_fee']); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Đơn tối thiểu:</span>
                                            <strong><?php echo RestaurantManager::formatPrice($restaurant['min_order']); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span>Thời gian giao:</span>
                                            <strong>30-45 phút</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if($auth->isLoggedIn()): ?>
                            <button class="btn btn-success" onclick="scrollToMenu()">
                                <i class="fas fa-utensils me-2"></i>Xem menu
                            </button>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-success">
                                <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập để đặt hàng
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Menu Section -->
<?php if($auth->isLoggedIn()): ?>
<section id="menu-section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3><i class="fas fa-utensils me-2"></i>Menu</h3>
            <div class="d-flex gap-2">
                <input type="text" id="search-input" class="form-control" placeholder="Tìm kiếm món ăn...">
                <select id="category-filter" class="form-select">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach($categories as $category): ?>
                        <option value="<?php echo htmlspecialchars($category['name']); ?>">
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <?php if(empty($menu_by_category)): ?>
            <div class="text-center py-5">
                <i class="fas fa-utensils fa-3x text-muted mb-3"></i>
                <h4>Chưa có món ăn</h4>
                <p class="text-muted">Nhà hàng đang cập nhật menu</p>
            </div>
        <?php else: ?>
            <?php foreach($menu_by_category as $category_name => $menu_items): ?>
                <div class="mb-5">
                    <h4 class="mb-3"><?php echo htmlspecialchars($category_name); ?></h4>
                    <div class="row">
                        <?php foreach($menu_items as $item): ?>
                        <div class="col-md-6 col-lg-4 mb-4 menu-item-card" data-category="<?php echo htmlspecialchars($category_name); ?>">
                            <div class="card h-100">
                                <img src="<?php echo $item['image_url'] ?: 'assets/images/food-default.jpg'; ?>" 
                                     class="menu-item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <p class="card-text text-muted small"><?php echo htmlspecialchars($item['description']); ?></p>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="price"><?php echo RestaurantManager::formatPrice($item['price']); ?></span>
                                        <div class="d-flex align-items-center">
                                            <div class="quantity-control me-2" style="display: none;">
                                                <button class="btn btn-sm btn-outline-secondary quantity-minus">-</button>
                                                <input type="number" class="form-control form-control-sm quantity-input mx-1" 
                                                       value="1" min="1" style="width: 50px;" 
                                                       data-item-id="<?php echo $item['id']; ?>">
                                                <button class="btn btn-sm btn-outline-secondary quantity-plus">+</button>
                                            </div>
                                            <button class="btn btn-success btn-sm add-to-cart" 
                                                    data-item-id="<?php echo $item['id']; ?>"
                                                    data-item-name="<?php echo htmlspecialchars($item['name']); ?>"
                                                    data-item-price="<?php echo $item['price']; ?>"
                                                    data-restaurant-id="<?php echo $restaurant['id']; ?>"
                                                    data-restaurant-name="<?php echo htmlspecialchars($restaurant['name']); ?>">
                                                <i class="fas fa-plus"></i>
                                            </button>
                                            <a href="menu_detail.php?id=<?php echo $item['id']; ?>" class="btn btn-outline-success btn-sm ms-1">Xem chi tiết</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Cart Summary -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1000;">
    <div class="card shadow" id="cart-summary" style="display: none; min-width: 300px;">
        <div class="card-header">
            <h6 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Giỏ hàng</h6>
        </div>
        <div class="card-body">
            <div id="cart-items"></div>
            <hr>
            <div class="d-flex justify-content-between mb-2">
                <span>Tổng cộng:</span>
                <strong id="cart-total">0đ</strong>
            </div>
            <div class="d-grid">
                <button class="btn btn-success" onclick="checkout()">
                    <i class="fas fa-credit-card me-2"></i>Thanh toán
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function scrollToMenu() {
    document.getElementById('menu-section').scrollIntoView({ behavior: 'smooth' });
}

function checkout() {
    // Chuyển đến trang thanh toán
    window.location.href = 'checkout.php?restaurant_id=<?php echo $restaurant_id; ?>';
}

// Cart functionality
let cart = JSON.parse(localStorage.getItem('cart')) || [];

function updateCartDisplay() {
    const cartSummary = document.getElementById('cart-summary');
    const cartItems = document.getElementById('cart-items');
    const cartTotal = document.getElementById('cart-total');
    
    if (cart.length > 0) {
        cartSummary.style.display = 'block';
        
        let itemsHtml = '';
        let total = 0;
        
        cart.forEach(item => {
            const itemTotal = item.price * item.quantity;
            total += itemTotal;
            
            itemsHtml += `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <div class="fw-bold">${item.name}</div>
                        <div class="small text-muted">${item.restaurant_name || 'Nhà hàng'}</div>
                        <small class="text-muted">${item.quantity} x ${item.price.toLocaleString()}đ</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="me-2">${itemTotal.toLocaleString()}đ</span>
                        <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart(${item.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        
        cartItems.innerHTML = itemsHtml;
        cartTotal.textContent = total.toLocaleString() + 'đ';
    } else {
        cartSummary.style.display = 'none';
    }
}

function removeFromCart(itemId) {
    cart = cart.filter(item => String(item.id) !== String(itemId));
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartDisplay();
}

// Initialize cart display
updateCartDisplay();
</script>

<?php include 'includes/footer.php'; ?> 