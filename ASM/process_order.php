<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Yêu cầu đăng nhập
$auth->requireLogin();

if($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: index.php");
    exit();
}

try {
    $db->beginTransaction();
    
    // Lấy dữ liệu từ form
    $restaurant_id = $_POST['restaurant_id'] ?? 0;
    $delivery_name = $_POST['delivery_name'] ?? '';
    $delivery_phone = $_POST['delivery_phone'] ?? '';
    $delivery_address = $_POST['delivery_address'] ?? '';
    $delivery_notes = $_POST['delivery_notes'] ?? '';
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $cart_data = $_POST['cart_data'] ?? '';
    
    // Validation
    if(empty($restaurant_id) || empty($delivery_name) || empty($delivery_phone) || empty($delivery_address)) {
        throw new Exception('Thiếu thông tin bắt buộc');
    }
    
    $cart_items = json_decode($cart_data, true);
    if(empty($cart_items)) {
        throw new Exception('Giỏ hàng trống');
    }
    
    // Lấy thông tin nhà hàng
    $query = "SELECT * FROM restaurants WHERE id = ? AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $restaurant_id);
    $stmt->execute();
    $restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if(!$restaurant) {
        throw new Exception('Nhà hàng không tồn tại');
    }
    
    // Tính tổng tiền
    $subtotal = 0;
    foreach($cart_items as $item) {
        // Lấy thông tin món ăn từ database
        $query = "SELECT * FROM menu_items WHERE id = ? AND is_available = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $item['id']);
        $stmt->execute();
        $menu_item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$menu_item) {
            throw new Exception('Món ăn không tồn tại hoặc đã ngừng bán');
        }
        
        // Kiểm tra tồn kho
        if (isset($menu_item['stock']) && $menu_item['stock'] < $item['quantity']) {
            throw new Exception('Sản phẩm "' . $menu_item['name'] . '" không đủ hàng trong kho.');
        }
        
        $subtotal += $menu_item['price'] * $item['quantity'];
    }
    
    $total_amount = $subtotal + $restaurant['delivery_fee'];
    
    // Kiểm tra đơn tối thiểu
    if($subtotal < $restaurant['min_order']) {
        throw new Exception('Đơn hàng chưa đạt mức tối thiểu ' . number_format($restaurant['min_order']) . 'đ');
    }
    
    // Tạo mã đơn hàng
    $order_number = 'FD' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Tạo đơn hàng
    $query = "INSERT INTO orders (user_id, restaurant_id, order_number, status, total_amount, delivery_fee, 
                                 delivery_address, delivery_phone, delivery_notes, payment_method, payment_status) 
              VALUES (?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, 'pending')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $_SESSION['user_id']);
    $stmt->bindParam(2, $restaurant_id);
    $stmt->bindParam(3, $order_number);
    $stmt->bindParam(4, $total_amount);
    $stmt->bindParam(5, $restaurant['delivery_fee']);
    $stmt->bindParam(6, $delivery_address);
    $stmt->bindParam(7, $delivery_phone);
    $stmt->bindParam(8, $delivery_notes);
    $stmt->bindParam(9, $payment_method);
    $stmt->execute();
    
    $order_id = $db->lastInsertId();
    
    // Thêm chi tiết đơn hàng
    foreach($cart_items as $item) {
        $query = "SELECT * FROM menu_items WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $item['id']);
        $stmt->execute();
        $menu_item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $query = "INSERT INTO order_items (order_id, menu_item_id, quantity, price, notes) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->bindValue(1, $order_id);
        $stmt->bindValue(2, $item['id']);
        $stmt->bindValue(3, $item['quantity']);
        $stmt->bindValue(4, $menu_item['price']);
        $stmt->bindValue(5, $item['notes'] ?? '');
        $stmt->execute();
    }
    
    // Trừ tồn kho
    foreach($cart_items as $item) {
        $query = "UPDATE menu_items SET stock = stock - ? WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->bindValue(1, $item['quantity']);
        $stmt->bindValue(2, $item['id']);
        $stmt->execute();
    }
    
    // Tạo bản ghi giao hàng
    $query = "INSERT INTO deliveries (order_id, status) VALUES (?, 'assigned')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $order_id);
    $stmt->execute();
    
    // Tạo bản ghi thanh toán
    $query = "INSERT INTO payments (order_id, amount, payment_method, status) 
              VALUES (?, ?, ?, 'pending')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(1, $order_id);
    $stmt->bindParam(2, $total_amount);
    $stmt->bindParam(3, $payment_method);
    $stmt->execute();
    
    $db->commit();
    
    // Xóa giỏ hàng
    echo "<script>localStorage.removeItem('cart');</script>";
    
    // Chuyển đến trang xác nhận đơn hàng
    header("Location: order_confirmation.php?order_id=" . $order_id);
    exit();
    
} catch(Exception $e) {
    $db->rollback();
    header("Location: checkout.php?restaurant_id=" . $restaurant_id . "&error=" . urlencode($e->getMessage()));
    exit();
}
?> 