<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/RestaurantManager.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
$restaurantManager = new RestaurantManager($db);

// Kiểm tra quyền admin
$auth->requireAdmin();

// Xử lý các action
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                if (isset($_POST['restaurant_id'])) {
                    $restaurant_id = $_POST['restaurant_id'];
                    if ($restaurantManager->deleteRestaurant($restaurant_id)) {
                        $_SESSION['success'] = "Xóa nhà hàng thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi xóa nhà hàng!";
                    }
                }
                break;
                
            case 'toggle_status':
                if (isset($_POST['restaurant_id'])) {
                    $restaurant_id = $_POST['restaurant_id'];
                    if ($restaurantManager->toggleRestaurantStatus($restaurant_id)) {
                        $_SESSION['success'] = "Cập nhật trạng thái thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi cập nhật trạng thái!";
                    }
                }
                break;
        }
        header("Location: restaurants.php");
        exit();
    }
}

// Lấy danh sách nhà hàng và thống kê
$filters = [
    'search' => $_GET['search'] ?? '',
    'status' => $_GET['status'] ?? ''
];

$restaurants = $restaurantManager->getRestaurantsForAdmin($filters);
$stats = $restaurantManager->getRestaurantStats();

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-utensils"></i> Quản lý nhà hàng</h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại Dashboard
                </a>
            </div>

            <!-- Thống kê -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['total_restaurants']; ?></h4>
                                    <p class="mb-0">Tổng nhà hàng</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-utensils fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['active_restaurants']; ?></h4>
                                    <p class="mb-0">Đang hoạt động</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stats['inactive_restaurants']; ?></h4>
                                    <p class="mb-0">Tạm dừng</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-pause-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($stats['avg_rating'], 1); ?></h4>
                                    <p class="mb-0">Đánh giá TB</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-star fa-2x"></i>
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
                                   value="<?php echo htmlspecialchars($filters['search']); ?>" 
                                   placeholder="Tên nhà hàng, địa chỉ, chủ sở hữu...">
                        </div>
                        <div class="col-md-3">
                            <label for="status" class="form-label">Trạng thái</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">Tất cả</option>
                                <option value="1" <?php echo $filters['status'] === '1' ? 'selected' : ''; ?>>Đang hoạt động</option>
                                <option value="0" <?php echo $filters['status'] === '0' ? 'selected' : ''; ?>>Tạm dừng</option>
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
                            <a href="restaurants.php" class="btn btn-outline-secondary d-block w-100">
                                <i class="fas fa-refresh"></i> Làm mới
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danh sách nhà hàng -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Danh sách nhà hàng (<?php echo count($restaurants); ?> nhà hàng)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Thông tin</th>
                                    <th>Chủ sở hữu</th>
                                    <th>Thống kê</th>
                                    <th>Đánh giá</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($restaurants as $restaurant): ?>
                                <tr>
                                    <td><?php echo $restaurant['id']; ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($restaurant['name']); ?></strong><br>
                                            <small class="text-muted">
                                                <i class="fas fa-map-marker-alt"></i> 
                                                <?php echo htmlspecialchars($restaurant['address']); ?>
                                            </small><br>
                                            <?php if ($restaurant['phone']): ?>
                                            <small class="text-muted">
                                                <i class="fas fa-phone"></i> 
                                                <?php echo htmlspecialchars($restaurant['phone']); ?>
                                            </small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($restaurant['owner_name']): ?>
                                        <div>
                                            <strong><?php echo htmlspecialchars($restaurant['owner_name']); ?></strong><br>
                                            <small class="text-muted">ID: <?php echo $restaurant['owner_id']; ?></small>
                                        </div>
                                        <?php else: ?>
                                        <span class="text-muted">Chưa có chủ sở hữu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>
                                            <strong><?php echo $restaurant['total_orders']; ?></strong> đơn hàng<br>
                                            <small class="text-success">
                                                <?php echo RestaurantManager::formatPrice($restaurant['total_revenue'] ?? 0); ?>
                                            </small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="me-2">
                                                <?php echo RestaurantManager::displayRating($restaurant['rating']); ?>
                                            </div>
                                            <span class="badge bg-warning"><?php echo number_format($restaurant['rating'], 1); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="restaurant_id" value="<?php echo $restaurant['id']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $restaurant['is_active'] ? 'btn-success' : 'btn-secondary'; ?>">
                                                <?php echo $restaurant['is_active'] ? 'Hoạt động' : 'Tạm dừng'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-success" 
                                                    onclick="viewRestaurant(<?php echo $restaurant['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <a href="manage_restaurants.php?edit=<?php echo $restaurant['id']; ?>" 
                                               class="btn btn-outline-success">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="deleteRestaurant(<?php echo $restaurant['id']; ?>, '<?php echo htmlspecialchars($restaurant['name']); ?>')">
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

<!-- Modal xem chi tiết nhà hàng -->
<div class="modal fade" id="restaurantModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Chi tiết nhà hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="restaurantModalBody">
                <!-- Nội dung sẽ được load bằng AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- Form xóa nhà hàng -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="restaurant_id" id="deleteRestaurantId">
</form>

<script>
function viewRestaurant(restaurantId) {
    // Load thông tin nhà hàng bằng AJAX
    fetch(`restaurant_detail.php?id=${restaurantId}`)
        .then(response => response.text())
        .then(data => {
            document.getElementById('restaurantModalBody').innerHTML = data;
            new bootstrap.Modal(document.getElementById('restaurantModal')).show();
        });
}

function deleteRestaurant(restaurantId, restaurantName) {
    if (confirm(`Bạn có chắc chắn muốn xóa nhà hàng "${restaurantName}"?`)) {
        document.getElementById('deleteRestaurantId').value = restaurantId;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?> 