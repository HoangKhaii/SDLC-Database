<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireAdmin();

// Xử lý thêm/sửa sản phẩm
$error = '';
$success = '';
$upload_dir = '../assets/images/products/';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    // Xử lý upload ảnh nếu có
    $image_url = '';
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION);
        $filename = 'product_' . time() . '_' . rand(1000,9999) . '.' . $ext;
        $target = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target)) {
            $image_url = 'assets/images/products/' . $filename;
        } else {
            $error = 'Lỗi upload ảnh!';
        }
    }
    if ($action == 'add') {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $restaurant_id = $_POST['restaurant_id'] ?? '';
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
        if ($name && $price && $restaurant_id) {
            $img = $image_url;
            $stmt = $db->prepare("INSERT INTO menu_items (name, description, price, restaurant_id, is_available, image_url, stock) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $restaurant_id, $is_available, $img, $stock]);
            $success = "Thêm sản phẩm thành công!";
        } else {
            $error = "Vui lòng nhập đầy đủ thông tin bắt buộc!";
        }
    }
    if ($action == 'edit' && isset($_POST['id'])) {
        $id = $_POST['id'];
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = $_POST['price'] ?? 0;
        $restaurant_id = $_POST['restaurant_id'] ?? '';
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
        // Lấy ảnh cũ nếu không upload mới
        $img = $image_url;
        if (!$img) {
            $stmt = $db->prepare("SELECT image_url FROM menu_items WHERE id=?");
            $stmt->execute([$id]);
            $img = $stmt->fetchColumn();
        }
        if ($name && $price && $restaurant_id) {
            $stmt = $db->prepare("UPDATE menu_items SET name=?, description=?, price=?, restaurant_id=?, is_available=?, image_url=?, stock=? WHERE id=?");
            $stmt->execute([$name, $description, $price, $restaurant_id, $is_available, $img, $stock, $id]);
            $success = "Cập nhật sản phẩm thành công!";
        } else {
            $error = "Vui lòng nhập đầy đủ thông tin bắt buộc!";
        }
    }
    if ($action == 'delete' && isset($_POST['id'])) {
        $id = $_POST['id'];
        $stmt = $db->prepare("DELETE FROM menu_items WHERE id=?");
        $stmt->execute([$id]);
        $success = "Xóa sản phẩm thành công!";
    }
}

// Lấy danh sách sản phẩm
$stmt = $db->prepare("SELECT mi.*, r.name as restaurant_name FROM menu_items mi JOIN restaurants r ON mi.restaurant_id = r.id ORDER BY mi.created_at DESC");
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Lấy danh sách nhà hàng
$stmt = $db->prepare("SELECT id, name FROM restaurants WHERE is_active = 1 ORDER BY name");
$stmt->execute();
$restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Nếu sửa, lấy thông tin sản phẩm
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $stmt = $db->prepare("SELECT * FROM menu_items WHERE id=?");
    $stmt->execute([$edit_id]);
    $edit_product = $stmt->fetch(PDO::FETCH_ASSOC);
}

include '../includes/header.php';
?>
<div class="container mt-4">
    <h2><i class="fas fa-box"></i> Quản lý sản phẩm</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <div class="row">
        <div class="col-md-5">
            <div class="card mb-4">
                <div class="card-header">
                    <?= $edit_product ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?= $edit_product ? 'edit' : 'add' ?>">
                        <?php if ($edit_product): ?>
                            <input type="hidden" name="id" value="<?= $edit_product['id'] ?>">
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label">Tên sản phẩm *</label>
                            <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($edit_product['name'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mô tả</label>
                            <textarea name="description" class="form-control"><?= htmlspecialchars($edit_product['description'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Giá *</label>
                            <input type="number" name="price" class="form-control" required min="0" value="<?= $edit_product['price'] ?? '' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tồn kho *</label>
                            <input type="number" name="stock" class="form-control" required min="0" value="<?= isset($edit_product['stock']) ? $edit_product['stock'] : 0 ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nhà hàng *</label>
                            <select name="restaurant_id" class="form-select" required>
                                <option value="">-- Chọn nhà hàng --</option>
                                <?php foreach ($restaurants as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= (isset($edit_product['restaurant_id']) && $edit_product['restaurant_id'] == $r['id']) ? 'selected' : '' ?>><?= htmlspecialchars($r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Ảnh sản phẩm</label>
                            <input type="file" name="image_file" class="form-control">
                            <?php if (!empty($edit_product['image_url'])): ?>
                                <div class="mt-2">
                                    <img src="../<?= htmlspecialchars($edit_product['image_url']) ?>" alt="Ảnh sản phẩm" style="max-width:120px;max-height:120px;">
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="is_available" class="form-check-input" id="is_available" <?= (isset($edit_product['is_available']) ? $edit_product['is_available'] : 1) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="is_available">Đang bán</label>
                        </div>
                        <button type="submit" class="btn btn-success"><?= $edit_product ? 'Cập nhật' : 'Thêm mới' ?></button>
                        <?php if ($edit_product): ?>
                            <a href="manage_product.php" class="btn btn-secondary">Hủy</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-7">
            <div class="card">
                <div class="card-header">Danh sách sản phẩm</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tên</th>
                                    <th>Nhà hàng</th>
                                    <th>Giá</th>
                                    <th>Tồn kho</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $item): ?>
                                <tr>
                                    <td><?= $item['id'] ?></td>
                                    <td><?= htmlspecialchars($item['name']) ?></td>
                                    <td><?= htmlspecialchars($item['restaurant_name']) ?></td>
                                    <td><?= number_format($item['price'], 0, ',', '.') ?>đ</td>
                                    <td><?= $item['stock'] ?></td>
                                    <td>
                                        <span class="badge <?= $item['is_available'] ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $item['is_available'] ? 'Đang bán' : 'Tạm dừng' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="manage_product.php?edit=<?= $item['id'] ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-edit"></i></a>
                                        <form method="POST" style="display:inline-block" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                        </form>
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