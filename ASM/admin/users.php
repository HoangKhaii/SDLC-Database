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
                if (isset($_POST['user_id'])) {
                    $user_id = $_POST['user_id'];
                    $query = "DELETE FROM users WHERE id = ? AND role != 'admin'";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(1, $user_id);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Xóa người dùng thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi xóa người dùng!";
                    }
                }
                break;
                
            case 'update_role':
                if (isset($_POST['user_id']) && isset($_POST['role'])) {
                    $user_id = $_POST['user_id'];
                    $role = $_POST['role'];
                    $query = "UPDATE users SET role = ? WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(1, $role);
                    $stmt->bindParam(2, $user_id);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Cập nhật vai trò thành công!";
                    } else {
                        $_SESSION['error'] = "Lỗi khi cập nhật vai trò!";
                    }
                }
                break;
        }
        header("Location: users.php");
        exit();
    }
}

// Lấy danh sách người dùng
$search = isset($_GET['search']) ? $_GET['search'] : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';

$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($role_filter) {
    $query .= " AND role = ?";
    $params[] = $role_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindParam($key + 1, $value);
}
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$stmt = $db->prepare($query);
$stmt->execute();
$role_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-users"></i> Quản lý người dùng</h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại Dashboard
                </a>
            </div>

            <!-- Thống kê -->
            <div class="row mb-4">
                <?php foreach ($role_stats as $stat): ?>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $stat['count']; ?></h4>
                                    <p class="mb-0"><?php echo ucfirst($stat['role']); ?></p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Bộ lọc -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label for="search" class="form-label">Tìm kiếm</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Tên, email, username...">
                        </div>
                        <div class="col-md-3">
                            <label for="role" class="form-label">Vai trò</label>
                            <select class="form-select" id="role" name="role">
                                <option value="">Tất cả</option>
                                <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                <option value="user" <?php echo $role_filter == 'user' ? 'selected' : ''; ?>>User</option>
                                <option value="restaurant_owner" <?php echo $role_filter == 'restaurant_owner' ? 'selected' : ''; ?>>Chủ nhà hàng</option>
                                <option value="delivery_person" <?php echo $role_filter == 'delivery_person' ? 'selected' : ''; ?>>Nhân viên giao hàng</option>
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
                            <a href="users.php" class="btn btn-outline-secondary d-block w-100">
                                <i class="fas fa-refresh"></i> Làm mới
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Danh sách người dùng -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Danh sách người dùng (<?php echo count($users); ?> người)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Thông tin</th>
                                    <th>Liên hệ</th>
                                    <th>Vai trò</th>
                                    <th>Ngày tạo</th>
                                    <th>Trạng thái</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <div>
                                            <strong><?php echo htmlspecialchars($user['full_name']); ?></strong><br>
                                            <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?><br>
                                            <?php if ($user['phone']): ?>
                                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($user['phone']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline" onchange="this.submit()">
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <select name="role" class="form-select form-select-sm" 
                                                    <?php echo $user['role'] == 'admin' ? 'disabled' : ''; ?>>
                                                <option value="user" <?php echo $user['role'] == 'user' ? 'selected' : ''; ?>>User</option>
                                                <option value="restaurant_owner" <?php echo $user['role'] == 'restaurant_owner' ? 'selected' : ''; ?>>Chủ nhà hàng</option>
                                                <option value="delivery_person" <?php echo $user['role'] == 'delivery_person' ? 'selected' : ''; ?>>Nhân viên giao hàng</option>
                                                <option value="admin" <?php echo $user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <small><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = $user['role'] == 'admin' ? 'bg-danger' : 'bg-success';
                                        $status_text = $user['role'] == 'admin' ? 'Admin' : 'Active';
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-success" 
                                                    onclick="viewUser(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($user['role'] != 'admin'): ?>
                                            <button type="button" class="btn btn-outline-danger" 
                                                    onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name']); ?>')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <?php endif; ?>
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

<!-- Modal xem chi tiết người dùng -->
<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Chi tiết người dùng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="userModalBody">
                <!-- Nội dung sẽ được load bằng AJAX -->
            </div>
        </div>
    </div>
</div>

<!-- Form xóa người dùng -->
<form id="deleteForm" method="POST" style="display: none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="user_id" id="deleteUserId">
</form>

<script>
function viewUser(userId) {
    // Load thông tin người dùng bằng AJAX
    fetch(`user_detail.php?id=${userId}`)
        .then(response => response.text())
        .then(data => {
            document.getElementById('userModalBody').innerHTML = data;
            new bootstrap.Modal(document.getElementById('userModal')).show();
        });
}

function deleteUser(userId, userName) {
    if (confirm(`Bạn có chắc chắn muốn xóa người dùng "${userName}"?`)) {
        document.getElementById('deleteUserId').value = userId;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?> 