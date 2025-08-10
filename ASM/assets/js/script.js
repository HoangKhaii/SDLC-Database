// Food Delivery JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Cart functionality
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    
    function updateCartDisplay() {
        // Cập nhật cart bar ngay lập tức
        if (typeof updateCartBar === 'function') {
            updateCartBar();
        }
        
        // Đảm bảo cart bar hiển thị/ẩn đúng
        const cartBar = document.getElementById('cart-bar');
        if (cartBar) {
            const cart = JSON.parse(localStorage.getItem('cart')) || [];
            if (cart.length > 0) {
                cartBar.style.display = 'block';
            } else {
                cartBar.style.display = 'none';
            }
        }
        
        // Trigger event để cập nhật cart bar
        window.dispatchEvent(new Event('cartUpdated'));
    }
    
    function showCartAddedPopup(item) {
        let oldPopup = document.getElementById('cart-added-popup');
        if (oldPopup) oldPopup.remove();
        // Lấy lại số lượng hiện tại của sản phẩm trong giỏ
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        let cartItem = cart.find(cartItem => cartItem.id === item.id);
        let quantity = cartItem ? cartItem.quantity : 1;
        const popup = document.createElement('div');
        popup.id = 'cart-added-popup';
        popup.className = 'shadow rounded bg-white text-dark p-3 position-fixed d-flex align-items-center border';
        popup.style.cssText = 'right: 24px; bottom: 24px; min-width: 320px; z-index: 99999; animation: fadeInUp .3s; box-shadow: 0 4px 16px rgba(0,0,0,0.15);';
        popup.innerHTML = `
            <i class="fas fa-shopping-cart fa-2x me-3 text-success"></i>
            <div style="flex:1;">
                <div class="fw-bold">${item.name}</div>
                <div class="small text-muted">${item.restaurant_name || 'Nhà hàng'}</div>
                <div class="small text-muted">Số lượng trong giỏ: <b>${quantity}</b></div>
                <div class="small">Giá: ${item.price.toLocaleString()}đ</div>
            </div>
            <a href="#" class="btn btn-success btn-sm ms-3 checkout-popup-btn">Thanh toán</a>
        `;
        document.body.appendChild(popup);
        
        // Thêm event listener cho nút checkout trong popup
        popup.querySelector('.checkout-popup-btn').addEventListener('click', function(e) {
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
        
        setTimeout(() => { popup.remove(); }, 3000);
    }

    // Sửa renderMiniCart để highlight sản phẩm vừa thêm nếu có id
    function renderMiniCart(highlightId) {
        const miniCart = document.getElementById('mini-cart-popup');
        const miniCartBody = document.getElementById('mini-cart-body');
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        if (cart.length === 0) {
            miniCartBody.innerHTML = '<div class="text-center text-muted py-3">Giỏ hàng trống</div>';
            return;
        }
        let html = '';
        let total = 0;
        cart.forEach((item, idx) => {
            let itemTotal = item.price * item.quantity;
            total += itemTotal;
            let highlight = (highlightId && String(item.id) === String(highlightId)) ? 'bg-warning bg-opacity-25' : '';
            html += `
                <div class="d-flex align-items-center justify-content-between border-bottom py-2 ${highlight}">
                    <div>
                        <div class="fw-bold">${item.name}</div>
                        <div class="small text-muted">${item.restaurant_name || 'Nhà hàng'}</div>
                        <div class="small text-muted">${item.price.toLocaleString()}đ x ${item.quantity}</div>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <span class="me-2">${itemTotal.toLocaleString()}đ</span>
                        <button class="btn btn-sm btn-outline-danger mini-cart-remove" data-idx="${idx}"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `;
        });
        html += `<div class="text-end fw-bold mt-2">Tổng: ${total.toLocaleString()}đ</div>`;
        miniCartBody.innerHTML = html;
        // Gán sự kiện xóa
        miniCartBody.querySelectorAll('.mini-cart-remove').forEach(btn => {
            btn.addEventListener('click', function(e) {
                let idx = parseInt(this.dataset.idx);
                cart.splice(idx, 1);
                localStorage.setItem('cart', JSON.stringify(cart));
                renderMiniCart();
                updateCartDisplay();
                
                // Cập nhật cart bar nếu có
                if (typeof updateCartBar === 'function') {
                    updateCartBar();
                }
            });
        });
    }

    // Đóng mini-cart
    document.addEventListener('DOMContentLoaded', function() {
        const closeMiniCart = document.getElementById('close-mini-cart');
        if (closeMiniCart) {
            closeMiniCart.addEventListener('click', function() {
                document.getElementById('mini-cart-popup').style.display = 'none';
            });
        }
    });
    
    function addToCart(item) {
        // Đảm bảo item có restaurant_id và restaurant_name
        if (!item.restaurant_id && typeof RESTAURANT_ID !== 'undefined') {
            item.restaurant_id = RESTAURANT_ID;
        }
        if (!item.restaurant_name && typeof RESTAURANT_NAME !== 'undefined') {
            item.restaurant_name = RESTAURANT_NAME;
        }
        
        let cart = JSON.parse(localStorage.getItem('cart')) || [];
        
        // Kiểm tra xem giỏ hàng đã có món ăn từ nhà hàng khác chưa
        if (cart.length > 0 && cart[0].restaurant_id != item.restaurant_id) {
            alert('Giỏ hàng chỉ có thể chứa món ăn từ cùng một nhà hàng! Vui lòng xóa món ăn hiện tại trước khi thêm món ăn từ nhà hàng khác.');
            return;
        }
        
        const existingItem = cart.find(cartItem => cartItem.id === item.id);
        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            cart.push({...item, quantity: 1});
        }
        localStorage.setItem('cart', JSON.stringify(cart));
        
        // Cập nhật cart bar ngay lập tức
        const cartBar = document.getElementById('cart-bar');
        if (cartBar && cart.length > 0) {
            cartBar.style.display = 'block';
            // Cập nhật nội dung cart bar ngay lập tức
            if (typeof updateCartBar === 'function') {
                updateCartBar();
            }
        }
        
        updateCartDisplay();
        showCartAddedPopup(item);
        
        // Cập nhật mini-cart popup nếu đang mở
        const miniCartPopup = document.getElementById('mini-cart-popup');
        if (miniCartPopup && miniCartPopup.style.display === 'block') {
            renderMiniCart(item.id);
        }
        
        // Trigger event để cập nhật cart bar
        window.dispatchEvent(new Event('cartUpdated'));
    }
    
    function removeFromCart(itemId) {
        cart = cart.filter(item => item.id !== itemId);
        localStorage.setItem('cart', JSON.stringify(cart));
        updateCartDisplay();
        showNotification('Đã xóa khỏi giỏ hàng!', 'info');
    }
    
    function updateQuantity(itemId, quantity) {
        const item = cart.find(item => item.id === itemId);
        if (item) {
            item.quantity = parseInt(quantity);
            if (item.quantity <= 0) {
                removeFromCart(itemId);
            } else {
                localStorage.setItem('cart', JSON.stringify(cart));
                updateCartDisplay();
            }
        }
    }
    
    // Add to cart buttons
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const itemId = this.dataset.itemId;
            const itemName = this.dataset.itemName;
            const itemPrice = parseFloat(this.dataset.itemPrice);
            const restaurantId = this.dataset.restaurantId;
            const restaurantName = this.dataset.restaurantName;
            
            addToCart({
                id: itemId,
                name: itemName,
                price: itemPrice,
                restaurant_id: restaurantId,
                restaurant_name: restaurantName
            });
            
            // Đảm bảo cart bar hiển thị ngay lập tức
            setTimeout(() => {
                if (typeof updateCartBar === 'function') {
                    updateCartBar();
                }
                // Đảm bảo cart bar hiển thị
                const cartBar = document.getElementById('cart-bar');
                if (cartBar) {
                    const cart = JSON.parse(localStorage.getItem('cart')) || [];
                    if (cart.length > 0) {
                        cartBar.style.display = 'block';
                    }
                }
            }, 10);
            
            // Gọi trực tiếp updateCartBar ngay lập tức
            if (typeof updateCartBar === 'function') {
                updateCartBar();
            }
        });
    });
    
    // Quantity controls
    document.querySelectorAll('.quantity-control').forEach(control => {
        const minusBtn = control.querySelector('.quantity-minus');
        const plusBtn = control.querySelector('.quantity-plus');
        const quantityInput = control.querySelector('.quantity-input');
        
        if (minusBtn && plusBtn && quantityInput) {
            minusBtn.addEventListener('click', function() {
                let quantity = parseInt(quantityInput.value);
                if (quantity > 1) {
                    quantityInput.value = quantity - 1;
                    updateQuantity(quantityInput.dataset.itemId, quantity - 1);
                }
            });
            
            plusBtn.addEventListener('click', function() {
                let quantity = parseInt(quantityInput.value);
                quantityInput.value = quantity + 1;
                updateQuantity(quantityInput.dataset.itemId, quantity + 1);
            });
            
            quantityInput.addEventListener('change', function() {
                updateQuantity(this.dataset.itemId, this.value);
            });
        }
    });
    
    // Search functionality
    const searchInput = document.getElementById('search-input');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const menuItems = document.querySelectorAll('.menu-item-card');
            
            menuItems.forEach(item => {
                const itemName = item.querySelector('.card-title').textContent.toLowerCase();
                const itemDesc = item.querySelector('.card-text').textContent.toLowerCase();
                
                if (itemName.includes(searchTerm) || itemDesc.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
    
    // Order tracking
    function updateOrderStatus(orderId) {
        fetch(`api/order-status.php?order_id=${orderId}`)
            .then(response => response.json())
            .then(data => {
                const statusElement = document.querySelector(`[data-order-id="${orderId}"] .order-status`);
                if (statusElement && data.status) {
                    statusElement.textContent = data.status;
                    statusElement.className = `order-status status-${data.status}`;
                }
            })
            .catch(error => console.error('Error updating order status:', error));
    }
    
    // Real-time order tracking
    const orderTrackingElements = document.querySelectorAll('[data-order-id]');
    orderTrackingElements.forEach(element => {
        const orderId = element.dataset.orderId;
        // Update status every 30 seconds
        setInterval(() => updateOrderStatus(orderId), 30000);
    });
    
    // Payment form validation
    const paymentForm = document.getElementById('payment-form');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            const cardNumber = document.getElementById('card-number');
            const expiryDate = document.getElementById('expiry-date');
            const cvv = document.getElementById('cvv');
            
            if (cardNumber && !isValidCardNumber(cardNumber.value)) {
                e.preventDefault();
                showNotification('Số thẻ không hợp lệ!', 'error');
                return;
            }
            
            if (expiryDate && !isValidExpiryDate(expiryDate.value)) {
                e.preventDefault();
                showNotification('Ngày hết hạn không hợp lệ!', 'error');
                return;
            }
            
            if (cvv && !isValidCVV(cvv.value)) {
                e.preventDefault();
                showNotification('CVV không hợp lệ!', 'error');
                return;
            }
        });
    }
    
    // Validation functions
    function isValidCardNumber(cardNumber) {
        return /^\d{16}$/.test(cardNumber.replace(/\s/g, ''));
    }
    
    function isValidExpiryDate(expiryDate) {
        const [month, year] = expiryDate.split('/');
        const currentDate = new Date();
        const currentYear = currentDate.getFullYear() % 100;
        const currentMonth = currentDate.getMonth() + 1;
        
        return parseInt(month) >= 1 && parseInt(month) <= 12 &&
               parseInt(year) >= currentYear &&
               (parseInt(year) > currentYear || parseInt(month) >= currentMonth);
    }
    
    function isValidCVV(cvv) {
        return /^\d{3,4}$/.test(cvv);
    }
    
    // Notification system
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
    
    // Initialize cart display
    updateCartDisplay();
    
    // Restaurant filter
    const categoryFilter = document.getElementById('category-filter');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            const selectedCategory = this.value;
            const menuItems = document.querySelectorAll('.menu-item-card');
            
            menuItems.forEach(item => {
                const itemCategory = item.dataset.category;
                if (selectedCategory === '' || itemCategory === selectedCategory) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    }
    
    // Rating system
    document.querySelectorAll('.rating-star').forEach(star => {
        star.addEventListener('click', function() {
            const rating = this.dataset.rating;
            const restaurantId = this.dataset.restaurantId;
            
            // Send rating to server
            fetch('api/rate-restaurant.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    restaurant_id: restaurantId,
                    rating: rating
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Cảm ơn bạn đã đánh giá!', 'success');
                    // Update displayed rating
                    const ratingDisplay = document.querySelector(`[data-restaurant-id="${restaurantId}"] .rating-display`);
                    if (ratingDisplay) {
                        ratingDisplay.textContent = data.new_rating;
                    }
                }
            })
            .catch(error => console.error('Error rating restaurant:', error));
        });
    });
    
    // Delivery tracking map (if available)
    if (typeof google !== 'undefined' && google.maps) {
        const trackingMap = document.getElementById('tracking-map');
        if (trackingMap) {
            const map = new google.maps.Map(trackingMap, {
                zoom: 15,
                center: { lat: 10.8231, lng: 106.6297 } // Ho Chi Minh City
            });
            
            // Add delivery person marker
            const deliveryMarker = new google.maps.Marker({
                position: { lat: 10.8231, lng: 106.6297 },
                map: map,
                title: 'Người giao hàng',
                icon: {
                    url: 'assets/images/delivery-icon.png',
                    scaledSize: new google.maps.Size(32, 32)
                }
            });
            
            // Update delivery person position
            function updateDeliveryPosition() {
                fetch('api/delivery-position.php')
                    .then(response => response.json())
                    .then(data => {
                        if (data.lat && data.lng) {
                            const newPosition = { lat: parseFloat(data.lat), lng: parseFloat(data.lng) };
                            deliveryMarker.setPosition(newPosition);
                            map.setCenter(newPosition);
                        }
                    })
                    .catch(error => console.error('Error updating delivery position:', error));
            }
            
            // Update position every 10 seconds
            setInterval(updateDeliveryPosition, 10000);
        }
    }


}); 