<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Yêu cầu đăng nhập
$auth->requireLogin();

$restaurant_id = $_GET['restaurant_id'] ?? 0;

// Lấy thông tin nhà hàng
$query = "SELECT * FROM restaurants WHERE id = ? AND is_active = 1";
$stmt = $db->prepare($query);
$stmt->bindParam(1, $restaurant_id);
$stmt->execute();
$restaurant = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$restaurant) {
    header("Location: restaurants.php?error=restaurant_not_found");
    exit();
}

// Lấy thông tin người dùng
$user = $auth->getCurrentUser();

$page_title = 'Thanh toán - FoodX Delivery';
include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-shopping-cart me-2"></i>Thông tin đặt hàng</h5>
            </div>
            <div class="card-body">
                <form id="checkout-form" method="POST" action="process_order.php">
                    <input type="hidden" name="restaurant_id" value="<?php echo $restaurant_id; ?>">
                    <input type="hidden" name="cart_data" id="cart_data">
                    <input type="hidden" name="latitude" id="user-latitude">
                    <input type="hidden" name="longitude" id="user-longitude">
                    
                    <!-- Thông tin giao hàng -->
                    <div class="mb-4">
                        <h6>Thông tin giao hàng</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="delivery_name" class="form-label">Họ và tên *</label>
                                    <input type="text" class="form-control" id="delivery_name" name="delivery_name" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="delivery_phone" class="form-label">Số điện thoại *</label>
                                    <input type="tel" class="form-control" id="delivery_phone" name="delivery_phone" 
                                           value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="delivery_address" class="form-label">Địa chỉ giao hàng *</label>
                            <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3" required><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="delivery_notes" class="form-label">Ghi chú</label>
                            <textarea class="form-control" id="delivery_notes" name="delivery_notes" rows="2" 
                                      placeholder="Hướng dẫn giao hàng, yêu cầu đặc biệt..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Phương thức thanh toán -->
                    <div class="mb-4">
                        <h6>Phương thức thanh toán</h6>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="cash" value="cash" checked>
                            <label class="form-check-label" for="cash">
                                <i class="fas fa-money-bill-wave me-2"></i>Tiền mặt khi nhận hàng
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="card" value="card">
                            <label class="form-check-label" for="card">
                                <i class="fas fa-credit-card me-2"></i>Thẻ tín dụng/ghi nợ
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="momo" value="momo">
                            <label class="form-check-label" for="momo">
                                <i class="fas fa-mobile-alt me-2"></i>MoMo
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="zalopay" value="zalopay">
                            <label class="form-check-label" for="zalopay">
                                <i class="fas fa-wallet me-2"></i>ZaloPay
                            </label>
                        </div>
                    </div>
                    
                    <!-- Thông tin thẻ (ẩn mặc định) -->
                    <div id="card-payment" class="mb-4" style="display: none;">
                        <h6>Thông tin thẻ</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="card_number" class="form-label">Số thẻ *</label>
                                    <input type="text" class="form-control" id="card_number" name="card_number" 
                                           placeholder="1234 5678 9012 3456">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="expiry_date" class="form-label">Ngày hết hạn *</label>
                                    <input type="text" class="form-control" id="expiry_date" name="expiry_date" 
                                           placeholder="MM/YY">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="cvv" class="form-label">CVV *</label>
                                    <input type="text" class="form-control" id="cvv" name="cvv" 
                                           placeholder="123">
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-check me-2"></i>Đặt hàng
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Thông tin nhà hàng -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-store me-2"></i>Thông tin nhà hàng</h6>
            </div>
            <div class="card-body">
                <h6><?php echo htmlspecialchars($restaurant['name']); ?></h6>
                <p class="text-muted small mb-2"><?php echo htmlspecialchars($restaurant['address']); ?></p>
                <p class="text-muted small mb-0"><?php echo htmlspecialchars($restaurant['phone']); ?></p>
            </div>
        </div>
        
        <!-- Tóm tắt đơn hàng -->
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-receipt me-2"></i>Tóm tắt đơn hàng</h6>
            </div>
            <div class="card-body">
                <div id="order-summary">
                    <!-- Sẽ được cập nhật bằng JavaScript -->
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-2">
                    <span>Tạm tính:</span>
                    <span id="subtotal">0đ</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Phí giao hàng:</span>
                    <span><?php echo number_format($restaurant['delivery_fee']); ?>đ</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between fw-bold">
                    <span>Tổng cộng:</span>
                    <span id="total">0đ</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Lấy giỏ hàng từ localStorage
let cart = JSON.parse(localStorage.getItem('cart')) || [];

// Hiển thị tóm tắt đơn hàng
function updateOrderSummary() {
    const orderSummary = document.getElementById('order-summary');
    const subtotalElement = document.getElementById('subtotal');
    const totalElement = document.getElementById('total');
    
    let subtotal = 0;
    let summaryHtml = '';
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        
        summaryHtml += `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <div class="fw-bold">${item.name}</div>
                    <div class="small text-muted">${item.restaurant_name || 'Nhà hàng'}</div>
                    <small class="text-muted">Số lượng: ${item.quantity}</small>
                </div>
                <span>${itemTotal.toLocaleString()}đ</span>
            </div>
        `;
    });
    
    orderSummary.innerHTML = summaryHtml;
    subtotalElement.textContent = subtotal.toLocaleString() + 'đ';
    
    const deliveryFee = <?php echo $restaurant['delivery_fee']; ?>;
    const total = subtotal + deliveryFee;
    totalElement.textContent = total.toLocaleString() + 'đ';
}

// Hiển thị/ẩn thông tin thẻ
document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const cardPayment = document.getElementById('card-payment');
        if (this.value === 'card') {
            cardPayment.style.display = 'block';
        } else {
            cardPayment.style.display = 'none';
        }
    });
});

// Validation form
document.getElementById('checkout-form').addEventListener('submit', function(e) {
    if (cart.length === 0) {
        e.preventDefault();
        alert('Giỏ hàng trống!');
        return;
    }
    
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
    
    if (paymentMethod === 'card') {
        const cardNumber = document.getElementById('card_number').value;
        const expiryDate = document.getElementById('expiry_date').value;
        const cvv = document.getElementById('cvv').value;
        
        if (!cardNumber || !expiryDate || !cvv) {
            e.preventDefault();
            alert('Vui lòng nhập đầy đủ thông tin thẻ!');
            return;
        }
    }
    
    // Gán cart_data vào input hidden
    document.getElementById('cart_data').value = JSON.stringify(cart);
    // Lấy GPS trước khi submit
    if (navigator.geolocation) {
        e.preventDefault();
        navigator.geolocation.getCurrentPosition(function(pos) {
            document.getElementById('user-latitude').value = pos.coords.latitude;
            document.getElementById('user-longitude').value = pos.coords.longitude;
            e.target.submit();
        }, function() {
            alert('Không lấy được vị trí! Bạn cần cho phép truy cập vị trí để đặt hàng.');
        });
    }
});

// Format card number
document.getElementById('card_number').addEventListener('input', function() {
    let value = this.value.replace(/\s/g, '').replace(/\D/g, '');
    value = value.replace(/(\d{4})/g, '$1 ').trim();
    this.value = value.substring(0, 19);
});

// Format expiry date
document.getElementById('expiry_date').addEventListener('input', function() {
    let value = this.value.replace(/\D/g, '');
    if (value.length >= 2) {
        value = value.substring(0, 2) + '/' + value.substring(2, 4);
    }
    this.value = value.substring(0, 5);
});

// Format CVV
document.getElementById('cvv').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '').substring(0, 4);
});

// Initialize order summary
updateOrderSummary();
</script>

<?php include 'includes/footer.php'; ?> 