<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$page_title = 'Quản lý nhà hàng - Admin';
include '../includes/header.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireAdmin();

$success = '';
$error = '';

// Thêm hoặc cập nhật nhà hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $address = trim($_POST['address']);
    $phone = trim($_POST['phone']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $image_name = 'restaurant_' . time() . '.' . $ext;
        $target = '../assets/images/' . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_url = 'assets/images/' . $image_name;
        }
    }
    if (isset($_POST['restaurant_id']) && $_POST['restaurant_id'] != '') {
        // Sửa
        $id = intval($_POST['restaurant_id']);
        $query = "UPDATE restaurants SET name=?, description=?, address=?, phone=?, is_active=?";
        $params = [$name, $description, $address, $phone, $is_active];
        if ($image_url) {
            $query .= ", image_url=?";
            $params[] = $image_url;
        }
        $query .= " WHERE id=?";
        $params[] = $id;
        $stmt = $db->prepare($query);
        if ($stmt->execute($params)) {
            $success = 'Cập nhật nhà hàng thành công!';
        } else {
            $error = 'Có lỗi khi cập nhật.';
        }
    } else {
        // Thêm mới
        $stmt = $db->prepare('INSERT INTO restaurants (name, description, address, phone, image_url, is_active) VALUES (?, ?, ?, ?, ?, ?)');
        if ($stmt->execute([$name, $description, $address, $phone, $image_url, $is_active])) {
            $success = 'Thêm nhà hàng thành công!';
        } else {
            $error = 'Có lỗi khi thêm nhà hàng.';
        }
    }
}
// Xóa nhà hàng
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $db->prepare('DELETE FROM restaurants WHERE id=?');
    if ($stmt->execute([$id])) {
        $success = 'Xóa nhà hàng thành công!';
    } else {
        $error = 'Có lỗi khi xóa nhà hàng.';
    }
}
// Lấy danh sách nhà hàng
$stmt = $db->prepare('SELECT * FROM restaurants ORDER BY created_at DESC');
$stmt->execute();
$restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Nếu sửa thì lấy thông tin nhà hàng
$edit_restaurant = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $db->prepare('SELECT * FROM restaurants WHERE id=?');
    $stmt->execute([$id]);
    $edit_restaurant = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><?php echo $edit_restaurant ? 'Sửa nhà hàng' : 'Thêm nhà hàng mới'; ?></h4>
                </div>
                <div class="card-body">
                    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
                    <form method="POST" enctype="multipart/form-data">
                        <?php if ($edit_restaurant): ?>
                            <input type="hidden" name="restaurant_id" value="<?php echo $edit_restaurant['id']; ?>">
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tên nhà hàng</label>
                                    <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($edit_restaurant['name'] ?? ''); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Mô tả</label>
                                    <textarea class="form-control" name="description" rows="2"><?php echo htmlspecialchars($edit_restaurant['description'] ?? ''); ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Địa chỉ</label>
                                    <input type="text" class="form-control" name="address" value="<?php echo htmlspecialchars($edit_restaurant['address'] ?? ''); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Số điện thoại</label>
                                    <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($edit_restaurant['phone'] ?? ''); ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Ảnh đại diện</label>
                                    <input type="file" class="form-control" name="image" accept="image/*">
                                    <?php if (!empty($edit_restaurant['image_url'])): ?>
                                        <img src="../<?php echo $edit_restaurant['image_url']; ?>" class="mt-2 rounded" width="100">
                                    <?php endif; ?>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" <?php echo (isset($edit_restaurant['is_active']) && $edit_restaurant['is_active']) ? 'checked' : ''; ?> <?php echo !$edit_restaurant ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="is_active">Đang hoạt động</label>
                                </div>
                                <button type="submit" class="btn btn-success"><?php echo $edit_restaurant ? 'Cập nhật' : 'Thêm mới'; ?></button>
                                <?php if ($edit_restaurant): ?>
                                    <a href="manage_restaurants.php" class="btn btn-secondary ms-2">Hủy</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">Danh sách nhà hàng</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Ảnh</th>
                                    <th>Tên nhà hàng</th>
                                    <th>Địa chỉ</th>
                                    <th>SĐT</th>
                                    <th>Trạng thái</th>
                                    <th>Ngày tạo</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($restaurants as $r): ?>
                                <tr>
                                    <td><?php echo $r['id']; ?></td>
                                    <td><img src="../<?php echo $r['image_url'] ?: 'assets/images/restaurant-default.jpg'; ?>" width="60" class="rounded"></td>
                                    <td><?php echo htmlspecialchars($r['name']); ?></td>
                                    <td><?php echo htmlspecialchars($r['address']); ?></td>
                                    <td><?php echo htmlspecialchars($r['phone']); ?></td>
                                    <td><span class="badge bg-<?php echo $r['is_active'] ? 'success' : 'secondary'; ?>"><?php echo $r['is_active'] ? 'Hoạt động' : 'Tạm dừng'; ?></span></td>
                                    <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                                    <td>
                                        <a href="restaurant_detail.php?id=<?php echo $r['id']; ?>" class="btn btn-outline-info btn-sm"><i class="fas fa-eye"></i> Xem chi tiết</a>
                                        <a href="manage_restaurants.php?edit=<?php echo $r['id']; ?>" class="btn btn-outline-success btn-sm"><i class="fas fa-edit"></i></a>
                                        <a href="manage_restaurants.php?delete=<?php echo $r['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Xóa nhà hàng này?');"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>