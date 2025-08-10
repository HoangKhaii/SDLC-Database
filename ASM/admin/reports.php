<?php
require_once '../config/database.php';
require_once '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

// Kiểm tra quyền admin
$auth->requireAdmin();

// Lấy thống kê tổng quan
$query = "SELECT 
            COUNT(*) as total_orders,
            SUM(total_amount) as total_revenue,
            AVG(total_amount) as avg_order_value,
            COUNT(DISTINCT user_id) as unique_customers,
            COUNT(DISTINCT restaurant_id) as active_restaurants
          FROM orders";
$stmt = $db->prepare($query);
$stmt->execute();
$overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Thống kê theo tháng
$query = "SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as orders,
            SUM(total_amount) as revenue
          FROM orders 
          WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
          GROUP BY DATE_FORMAT(created_at, '%Y-%m')
          ORDER BY month DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$monthly_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top nhà hàng theo doanh thu
$query = "SELECT 
            r.name as restaurant_name,
            COUNT(o.id) as total_orders,
            SUM(o.total_amount) as total_revenue
          FROM restaurants r
          LEFT JOIN orders o ON r.id = o.restaurant_id
          GROUP BY r.id, r.name
          ORDER BY total_revenue DESC
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$top_restaurants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top khách hàng
$query = "SELECT 
            u.full_name as customer_name,
            COUNT(o.id) as total_orders,
            SUM(o.total_amount) as total_spent
          FROM users u
          LEFT JOIN orders o ON u.id = o.user_id
          WHERE u.role = 'user'
          GROUP BY u.id, u.full_name
          ORDER BY total_spent DESC
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$top_customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê trạng thái đơn hàng
$query = "SELECT 
            status,
            COUNT(*) as count
          FROM orders 
          GROUP BY status";
$stmt = $db->prepare($query);
$stmt->execute();
$order_status_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

include '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-chart-bar"></i> Báo cáo & Thống kê</h2>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại Dashboard
                </a>
            </div>

            <!-- Thống kê tổng quan -->
            <div class="row mb-4">
                <div class="col-md-2">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($overall_stats['total_orders']); ?></h4>
                                    <p class="mb-0">Tổng đơn hàng</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-shopping-cart fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($overall_stats['total_revenue'] ?? 0, 0, ',', '.'); ?>đ</h4>
                                    <p class="mb-0">Tổng doanh thu</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-money-bill-wave fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($overall_stats['avg_order_value'] ?? 0, 0, ',', '.'); ?>đ</h4>
                                    <p class="mb-0">Giá trị TB/đơn</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-chart-line fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($overall_stats['unique_customers']); ?></h4>
                                    <p class="mb-0">Khách hàng</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo number_format($overall_stats['active_restaurants']); ?></h4>
                                    <p class="mb-0">Nhà hàng</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-utensils fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4><?php echo $overall_stats['total_orders'] > 0 ? number_format($overall_stats['total_revenue'] / $overall_stats['total_orders'], 0, ',', '.') : 0; ?>đ</h4>
                                    <p class="mb-0">Doanh thu/đơn</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-calculator fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Biểu đồ doanh thu theo tháng -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Doanh thu theo tháng</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="revenueChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Thống kê trạng thái đơn hàng -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Trạng thái đơn hàng</h5>
                        </div>
                        <div class="card-body">
                            <canvas id="statusChart" width="400" height="200"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <!-- Top nhà hàng -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Top 10 nhà hàng theo doanh thu</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Nhà hàng</th>
                                            <th>Đơn hàng</th>
                                            <th>Doanh thu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_restaurants as $index => $restaurant): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo htmlspecialchars($restaurant['restaurant_name']); ?></td>
                                            <td><?php echo number_format($restaurant['total_orders']); ?></td>
                                            <td><?php echo number_format($restaurant['total_revenue'] ?? 0, 0, ',', '.'); ?>đ</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top khách hàng -->
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Top 10 khách hàng</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Khách hàng</th>
                                            <th>Đơn hàng</th>
                                            <th>Tổng chi tiêu</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($top_customers as $index => $customer): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo htmlspecialchars($customer['customer_name']); ?></td>
                                            <td><?php echo number_format($customer['total_orders']); ?></td>
                                            <td><?php echo number_format($customer['total_spent'] ?? 0, 0, ',', '.'); ?>đ</td>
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
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Biểu đồ doanh thu theo tháng
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?php echo json_encode(array_column(array_reverse($monthly_stats), 'month')); ?>,
        datasets: [{
            label: 'Doanh thu (VNĐ)',
            data: <?php echo json_encode(array_column(array_reverse($monthly_stats), 'revenue')); ?>,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Biểu đồ trạng thái đơn hàng
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode(array_column($order_status_stats, 'status')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_column($order_status_stats, 'count')); ?>,
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0',
                '#9966FF',
                '#FF9F40',
                '#FF6384'
            ]
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?> 