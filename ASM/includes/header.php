<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : 'FoodX Delivery'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-utensils me-2"></i>FoodX Delivery
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Trang chủ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="restaurants.php">Nhà hàng</a>
                    </li>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">Đơn hàng</a>
                        </li>
                        <?php if($_SESSION['role'] == 'admin'): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                    Quản lý
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="/ASM/admin/users.php">Quản lý người dùng</a></li>
                                    <li><a class="dropdown-item" href="/ASM/admin/restaurants.php">Quản lý nhà hàng</a></li>
                                    <li><a class="dropdown-item" href="/ASM/admin/orders.php">Quản lý đơn hàng</a></li>
                                    <li><a class="dropdown-item" href="/ASM/admin/manage_product.php">Quản lý sản phẩm</a></li>
                                    <li><a class="dropdown-item" href="/ASM/admin/deliveries.php">Quản lý giao hàng</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>
                        <?php if($_SESSION['role'] == 'restaurant_owner'): ?>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="restaurantDropdown" role="button" data-bs-toggle="dropdown">
                                    Nhà hàng
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="restaurant/dashboard.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="restaurant/menu.php">Quản lý menu</a></li>
                                    <li><a class="dropdown-item" href="restaurant/orders.php">Đơn hàng</a></li>
                                </ul>
                            </li>
                        <?php endif; ?>
                        <?php if($_SESSION['role'] == 'delivery_person'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="delivery/dashboard.php">Giao hàng</a>
                            </li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                
                <ul class="navbar-nav align-items-center">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?php echo $_SESSION['full_name']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="profile.php">Hồ sơ</a></li>
                                <li><a class="dropdown-item" href="orders.php">Đơn hàng của tôi</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Đăng xuất</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Đăng nhập</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php">Đăng ký</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    
    <main class="container my-4">
        <?php if(isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php 
                $error = $_GET['error'];
                switch($error) {
                    case 'unauthorized':
                        echo 'Bạn không có quyền truy cập trang này.';
                        break;
                    case 'login_failed':
                        echo 'Tên đăng nhập hoặc mật khẩu không đúng.';
                        break;
                    default:
                        echo 'Có lỗi xảy ra.';
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php 
                $success = $_GET['success'];
                switch($success) {
                    case 'order_placed':
                        echo 'Đặt hàng thành công!';
                        break;
                    case 'profile_updated':
                        echo 'Cập nhật hồ sơ thành công!';
                        break;
                    default:
                        echo 'Thao tác thành công!';
                }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?> 