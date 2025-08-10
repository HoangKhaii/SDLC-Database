<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Tạo tài khoản admin nếu chưa có
function createAdminAccount($db) {
    // Kiểm tra xem đã có admin chưa
    $query = "SELECT COUNT(*) as count FROM users WHERE role = 'admin'";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['count'] == 0) {
        // Tạo tài khoản admin
        $admin_password = password_hash('@Admin123', PASSWORD_DEFAULT);
        $username = 'admin';
        $email = 'admin@fooddelivery.com';
        $full_name = 'Administrator';
        $phone = '0123456789';
        $role = 'admin';
        
        $query = "INSERT INTO users (username, email, password, full_name, phone, role) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(1, $username);
        $stmt->bindParam(2, $email);
        $stmt->bindParam(3, $admin_password);
        $stmt->bindParam(4, $full_name);
        $stmt->bindParam(5, $phone);
        $stmt->bindParam(6, $role);
        
        if ($stmt->execute()) {
            return true;
        }
    }
    return false;
}

// Tạo admin account
$admin_created = createAdminAccount($db);

// Nếu đã đăng nhập thì chuyển về trang chủ
if($auth->isLoggedIn()) {
    if ($_SESSION['role'] == 'delivery_person') {
        header('Location: shipper/dashboard.php');
        exit;
    } else {
        header('Location: index.php');
        exit;
    }
}

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if(empty($username) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ thông tin';
    } else {
        if($auth->login($username, $password)) {
            if ($_SESSION['role'] == 'delivery_person') {
                header('Location: shipper/dashboard.php');
                exit;
            } else {
                header('Location: index.php');
                exit;
            }
        } else {
            $error = 'Tên đăng nhập hoặc mật khẩu không đúng';
        }
    }
}

$page_title = 'Đăng nhập - FoodX Delivery';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <h3 class="mb-3">Đăng nhập</h3>
                    <p class="text-muted">Đăng nhập để đặt món ăn ngon</p>
                </div>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if($admin_created): ?>
                    <div class="alert alert-success">
                        <strong>Tài khoản admin đã được tạo!</strong><br>
                        Username: <strong>admin</strong><br>
                        Password: <strong>@Admin123</strong>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="username" class="form-label">Tên đăng nhập hoặc Email</label>
                        <input type="text" class="form-control" id="username" name="username" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Mật khẩu</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
                    </div>
                    
                    <button type="submit" class="btn btn-success w-100 mb-3">Đăng nhập</button>
                </form>
                
                <div class="text-center">
                    <p class="mb-0">Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></p>
                </div>
                
                <hr class="my-4">
                
                <div class="text-center">
                    <p class="text-muted mb-3">Hoặc đăng nhập với</p>
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-success">
                            <i class="fab fa-facebook me-2"></i>Facebook
                        </button>
                        <button class="btn btn-outline-danger">
                            <i class="fab fa-google me-2"></i>Google
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?> 