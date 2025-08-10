<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Kiểm tra quyền admin
$auth->requireAdmin();

// Xử lý các action
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                if (isset($_POST['menu_id'])) {
                    $menu_id = $_POST['menu_id'];
                    $query = "DELETE FROM menu_items WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(1, $menu_id);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Xóa món ăn thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi xóa món ăn!";
                    }
                }
                break;
                
            case 'toggle_availability':
                if (isset($_POST['menu_id'])) {
                    $menu_id = $_POST['menu_id'];
                    $query = "UPDATE menu_items SET is_available = NOT is_available WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(1, $menu_id);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Cập nhật trạng thái thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi cập nhật trạng thái!";
                    }
                }
                break;
        }
        header("Location: menu.php");
        exit();
    }
}

// Lấy danh sách món ăn
$search = isset($_GET['search']) ? $_GET['search'] : '';
$restaurant_filter = isset($_GET['restaurant_id']) ? $_GET['restaurant_id'] : '';

$query = "SELECT mi.*, r.name as restaurant_name, c.name as category_name
          FROM menu_items mi 
          JOIN restaurants r ON mi.restaurant_id = r.id 
          LEFT JOIN categories c ON mi.category_id = c.id 
          WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (mi.name LIKE ? OR mi.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($restaurant_filter) {
    $query .= " AND mi.restaurant_id = ?";
    $params[] = $restaurant_filter;
}

$query .= " ORDER BY mi.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindParam($key + 1, $value);
}
$stmt->execute();
$menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Lấy danh sách nhà hàng cho filter
$query = "SELECT id, name FROM restaurants ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$query = "SELECT COUNT(*) as total_items, AVG(price) as avg_price FROM menu_items";
$stmt = $db->prepare($query);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-utensils"></i> Quản lý Menu</h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại Dashboard
                </a>
            </div>

            <!-- Thống kê -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['total_items']; ?></h4>
                                    <p class="mb-0">Tổng món ăn</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-utensils fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($stats['avg_price'] ?? 0, 0, ',', '.'); ?>đ</h4>
                                    <p class="mb-0">Giá trung bình</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-money-bill-wave fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bộ lọc -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Tìm kiếm</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Tên món ăn...">
                        </div>
                        <div class="col-md-4">
                            <label for="restaurant_id" class="form-label">Nhà hàng</label>
                            <select class="form-select" id="restaurant_id" name="restaurant_id">
                                <option value="">Tất cả</option>
                                <?php foreach ($restaurants as $restaurant): ?>
                                <option value="<?php echo $restaurant['id']; ?>" 
                                        <?php echo $restaurant_filter == $restaurant['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($restaurant['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-success d-block w-100">
                                <i class="fas fa-search"></i> Tìm kiếm
                            </button>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <a href="menu.php" class="btn btn-outline-secondary d-block w-100">
                                <i class="fas fa-refresh"></i> Làm mới
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danh sách món ăn -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Danh sách món ăn (<?php echo count($menu_items); ?> món)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tên món</th>
                                    <th>Nhà hàng</th>
                                    <th>Danh mục</th>
                                    <th>Giá</th>
                                    <th>Trạng thái</th>
                                    <th>Số lượng tồn</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($menu_items as $item): ?>
                                <tr>
                                    <td><?php echo $item['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($item['description']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['restaurant_name']); ?></td>
                                    <td>
                                        <?php if ($item['category_name']): ?>
                                        <span class="badge bg-success"><?php echo htmlspecialchars($item['category_name']); ?></span>
                                        <?php else: ?>
                                        <span class="text-muted">Chưa phân loại</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo number_format($item['price'], 0, ',', '.'); ?>đ</strong></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_availability">
                                            <input type="hidden" name="menu_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $item['is_available'] ? 'btn-success' : 'btn-secondary'; ?>">
                                                <?php echo $item['is_available'] ? 'Đang bán' : 'Tạm dừng'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td><?php echo $item['stock']; ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="menu_edit.php?id=<?php echo $item['id']; ?>" 
                                               class="btn btn-outline-success">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="deleteMenuItem(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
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

<!-- Form xóa món ăn -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="menu_id" id="deleteMenuId">
</form>

<script>
function deleteMenuItem(menuId, menuName) {
    if (confirm(`Bạn có chắc chắn muốn xóa món ăn "${menuName}"?`)) {
        document.getElementById('deleteMenuId').value = menuId;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?> 