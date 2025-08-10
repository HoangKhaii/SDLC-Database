<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$auth->requireRestaurantOwner();

$page_title = 'Quản lý Menu - Restaurant';
include '../includes/header.php';

// Lấy thông tin nhà hàng
$stmt = $db->prepare('SELECT * FROM restaurants WHERE owner_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$restaurant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$restaurant) {
    echo '<div class="alert alert-warning">Bạn chưa có nhà hàng nào.</div>';
    include '../includes/footer.php';
    exit;
}

// Xử lý thêm/sửa món ăn
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    
    if (empty($name) || $price <= 0) {
        $error = 'Vui lòng nhập đầy đủ thông tin!';
    } else {
        if (isset($_POST['edit_id'])) {
            // Cập nhật món ăn
            $stmt = $db->prepare('UPDATE menu_items SET name=?, description=?, price=?, category_id=? WHERE id=? AND restaurant_id=?');
            $stmt->execute([$name, $description, $price, $category_id, $_POST['edit_id'], $restaurant['id']]);
            $success = 'Cập nhật món ăn thành công!';
        } else {
            // Thêm món ăn mới
            $stmt = $db->prepare('INSERT INTO menu_items (restaurant_id, category_id, name, description, price) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$restaurant['id'], $category_id, $name, $description, $price]);
            $success = 'Thêm món ăn thành công!';
        }
    }
}

// Xử lý xóa món ăn
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $db->prepare('DELETE FROM menu_items WHERE id=? AND restaurant_id=?');
    $stmt->execute([$delete_id, $restaurant['id']]);
    $success = 'Xóa món ăn thành công!';
}

// Lấy danh sách danh mục
$stmt = $db->prepare('SELECT * FROM categories ORDER BY name');
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách món ăn
$stmt = $db->prepare('SELECT mi.*, c.name as category_name FROM menu_items mi LEFT JOIN categories c ON mi.category_id = c.id WHERE mi.restaurant_id = ? ORDER BY mi.created_at DESC');
$stmt->execute([$restaurant['id']]);
$menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container my-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">
                        <i class="fas fa-utensils me-2"></i>
                        Quản lý Menu - <?php echo htmlspecialchars($restaurant['name']); ?>
                    </h4>
                    <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#addItemModal">
                        <i class="fas fa-plus me-1"></i>Thêm món ăn
                    </button>
                </div>
                <div class="card-body">
                    <?php if (isset($success)): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tên món</th>
                                    <th>Mô tả</th>
                                    <th>Danh mục</th>
                                    <th>Giá</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($menu_items as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['description']); ?></td>
                                    <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                    <td><?php echo number_format($item['price']); ?>đ</td>
                                    <td>
                                        <span class="badge bg-<?php echo $item['is_available'] ? 'success' : 'danger'; ?>">
                                            <?php echo $item['is_available'] ? 'Có sẵn' : 'Hết hàng'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="editItem(<?php echo htmlspecialchars(json_encode($item)); ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="?delete=<?php echo $item['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Bạn có chắc muốn xóa món này?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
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

<!-- Modal thêm/sửa món ăn -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Thêm món ăn mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="edit_id" id="edit_id">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Tên món ăn *</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Mô tả</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Danh mục</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <?php foreach($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="price" class="form-label">Giá (VNĐ) *</label>
                        <input type="number" class="form-control" id="price" name="price" min="0" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-success">Lưu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editItem(item) {
    document.getElementById('modalTitle').textContent = 'Sửa món ăn';
    document.getElementById('edit_id').value = item.id;
    document.getElementById('name').value = item.name;
    document.getElementById('description').value = item.description;
    document.getElementById('category_id').value = item.category_id;
    document.getElementById('price').value = item.price;
    
    new bootstrap.Modal(document.getElementById('addItemModal')).show();
}

// Reset form khi mở modal thêm mới
document.getElementById('addItemModal').addEventListener('show.bs.modal', function (event) {
    if (!event.relatedTarget) return; // Không phải từ nút "Thêm món ăn"
    
    document.getElementById('modalTitle').textContent = 'Thêm món ăn mới';
    document.getElementById('edit_id').value = '';
    document.getElementById('name').value = '';
    document.getElementById('description').value = '';
    document.getElementById('category_id').selectedIndex = 0;
    document.getElementById('price').value = '';
});
</script>

<?php include '../includes/footer.php'; ?> 