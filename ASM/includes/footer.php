    </main>
    
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-utensils me-2"></i>FoodX Delivery</h5>
                    <p>Nền tảng giao đồ ăn trực tuyến hàng đầu Việt Nam</p>
                </div>
                <div class="col-md-4">
                    <h5>Liên kết</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-light">Trang chủ</a></li>
                        <li><a href="restaurants.php" class="text-light">Nhà hàng</a></li>
                        <li><a href="about.php" class="text-light">Về chúng tôi</a></li>
                        <li><a href="contact.php" class="text-light">Liên hệ</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h5>Liên hệ</h5>
                    <p><i class="fas fa-phone me-2"></i>0123 456 789</p>
                    <p><i class="fas fa-envelope me-2"></i>info@fooddelivery.com</p>
                    <p><i class="fas fa-map-marker-alt me-2"></i>123 Đường ABC, TP.HCM</p>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p>&copy; 2024 FoodX Delivery. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Mini Cart Popup (ẩn mặc định) -->
    <div id="mini-cart-popup" class="shadow rounded bg-white p-3 position-fixed" style="right: 24px; bottom: 80px; min-width: 320px; z-index: 100000; display: none;">
        <div class="d-flex align-items-center mb-2">
            <i class="fas fa-shopping-cart fa-lg text-success me-2"></i>
            <span class="fw-bold">Giỏ hàng của bạn</span>
            <button type="button" class="btn-close ms-auto" id="close-mini-cart"></button>
        </div>
        <div id="mini-cart-body">
            <!-- Sản phẩm sẽ được render bằng JS -->
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html> 