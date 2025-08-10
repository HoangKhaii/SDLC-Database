<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$page_title = 'Hồ sơ cá nhân - FoodX Delivery';
include 'includes/header.php';

$user = $auth->getCurrentUser();
$success = '';
$error = '';
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'info';

// Xử lý upload avatar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_avatar'])) {
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION);
        $avatar_name = 'avatar_' . $user['id'] . '_' . time() . '.' . $ext;
        $target = 'assets/images/' . $avatar_name;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
            $stmt = $db->prepare('UPDATE users SET avatar = ? WHERE id = ?');
            $stmt->execute([$target, $user['id']]);
            $success = 'Cập nhật ảnh đại diện thành công!';
        } else {
            $error = 'Lỗi khi upload ảnh.';
        }
    } else {
        $error = 'Vui lòng chọn file ảnh.';
    }
}

// Cập nhật thông tin cá nhân
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_info'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $dob = trim($_POST['dob']);
    $address = trim($_POST['address']);
    if ($full_name === '' || $email === '') {
        $error = 'Vui lòng nhập đầy đủ họ tên và email.';
    } else {
        $stmt = $db->prepare('UPDATE users SET full_name=?, email=?, phone=?, dob=?, address=? WHERE id=?');
        if ($stmt->execute([$full_name, $email, $phone, $dob, $address, $user['id']])) {
            $success = 'Cập nhật thông tin thành công!';
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
        } else {
            $error = 'Có lỗi xảy ra, vui lòng thử lại!';
        }
    }
}

// Đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    if ($password === '' || $confirm_password === '') {
        $error = 'Vui lòng nhập đầy đủ mật khẩu mới.';
    } elseif ($password !== $confirm_password) {
        $error = 'Mật khẩu xác nhận không khớp!';
    } else {
        $stmt = $db->prepare('UPDATE users SET password=? WHERE id=?');
        if ($stmt->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']])) {
            $success = 'Đổi mật khẩu thành công!';
        } else {
            $error = 'Có lỗi xảy ra, vui lòng thử lại!';
        }
    }
}

// Lấy lại thông tin mới nhất
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$user['id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Lấy lịch sử đơn hàng
$stmt = $db->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header bg-success text-white d-flex align-items-center">
                    <i class="fas fa-user-circle fa-2x me-2"></i>
                    <h4 class="mb-0">Hồ sơ cá nhân</h4>
                </div>
                <div class="card-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success"> <?php echo $success; ?> </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"> <?php echo $error; ?> </div>
                    <?php endif; ?>
                    <ul class="nav nav-tabs mb-4" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $tab=='info'?'active':''; ?>" href="?tab=info"><i class="fas fa-user"></i> Thông tin cá nhân</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $tab=='password'?'active':''; ?>" href="?tab=password"><i class="fas fa-key"></i> Đổi mật khẩu</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $tab=='orders'?'active':''; ?>" href="?tab=orders"><i class="fas fa-history"></i> Lịch sử đơn hàng</a>
                        </li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane fade <?php echo $tab=='info'?'show active':''; ?>" id="info">
                            <div class="row mb-4">
                                <div class="col-md-4 text-center">
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="update_avatar" value="1">
                                        <img src="<?php echo $user['avatar'] ?: 'assets/images/default-avatar.png'; ?>" class="rounded-circle mb-2" width="120" height="120" style="object-fit:cover;">
                                        <div class="mb-2">
                                            <input type="file" name="avatar" accept="image/*" class="form-control form-control-sm">
                                        </div>
                                        <button type="submit" class="btn btn-outline-success btn-sm">Cập nhật ảnh</button>
                                    </form>
                                </div>
                                <div class="col-md-8">
                                    <form method="POST">
                                        <input type="hidden" name="update_info" value="1">
                                        <div class="mb-3">
                                            <label for="full_name" class="form-label">Họ tên</label>
                                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label for="phone" class="form-label">Số điện thoại</label>
                                            <input type="text" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label for="dob" class="form-label">Ngày sinh</label>
                                            <input type="date" class="form-control" id="dob" name="dob" value="<?php echo htmlspecialchars($user['dob'] ?? ''); ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label for="address" class="form-label">Địa chỉ</label>
                                            <input type="text" class="form-control" id="address" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Vai trò</label>
                                            <span class="badge bg-success"><?php echo htmlspecialchars($user['role']); ?></span>
                                        </div>
                                        <button type="submit" class="btn btn-success">Cập nhật</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade <?php echo $tab=='password'?'show active':''; ?>" id="password">
                            <form method="POST">
                                <input type="hidden" name="change_password" value="1">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Mật khẩu mới</label>
                                    <input type="password" class="form-control" id="password" name="password" autocomplete="new-password">
                                </div>
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Xác nhận mật khẩu mới</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" autocomplete="new-password">
                                </div>
                                <button type="submit" class="btn btn-success">Đổi mật khẩu</button>
                            </form>
                        </div>
                        <div class="tab-pane fade <?php echo $tab=='orders'?'show active':''; ?>" id="orders">
                            <h5 class="mb-3"><i class="fas fa-history"></i> Lịch sử đơn hàng gần đây</h5>
                            <?php if (count($orders) === 0): ?>
                                <div class="alert alert-info">Bạn chưa có đơn hàng nào.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Mã đơn</th>
                                                <th>Ngày đặt</th>
                                                <th>Trạng thái</th>
                                                <th>Tổng tiền</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($order['order_number']); ?></td>
                                                <td><?php echo htmlspecialchars($order['created_at']); ?></td>
                                                <td><span class="badge bg-<?php echo $order['status']==='delivered'?'success':'secondary'; ?>"><?php echo htmlspecialchars($order['status']); ?></span></td>
                                                <td><?php echo number_format($order['total_amount']); ?>đ</td>
                                                <td><a href="order_detail.php?id=<?php echo $order['id']; ?>" class="btn btn-outline-success btn-sm">Xem</a></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>