<?php
/**
 * Restaurant Manager Class
 * Quản lý tất cả các chức năng liên quan đến nhà hàng
 */

class RestaurantManager {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Lấy thông tin nhà hàng theo ID
     */
    public function getRestaurantById($restaurant_id) {
        $query = "SELECT r.*, AVG(rating) as avg_rating, COUNT(DISTINCT o.id) as order_count 
                  FROM restaurants r 
                  LEFT JOIN orders o ON r.id = o.restaurant_id 
                  WHERE r.id = ? AND r.is_active = 1 
                  GROUP BY r.id";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(1, $restaurant_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy danh sách nhà hàng với filter
     */
    public function getRestaurants($filters = []) {
        $where_conditions = ["r.is_active = 1"];
        $params = [];
        
        // Tìm kiếm
        if (!empty($filters['search'])) {
            $where_conditions[] = "(r.name LIKE ? OR r.description LIKE ?)";
            $params[] = "%{$filters['search']}%";
            $params[] = "%{$filters['search']}%";
        }
        
        // Lọc theo danh mục
        if (!empty($filters['category'])) {
            $where_conditions[] = "EXISTS (SELECT 1 FROM menu_items mi2 JOIN categories c2 ON mi2.category_id = c2.id WHERE mi2.restaurant_id = r.id AND c2.id = ?)";
            $params[] = $filters['category'];
        }
        
        // Lọc theo trạng thái (cho admin)
        if (isset($filters['status']) && $filters['status'] !== '') {
            $where_conditions = ["r.is_active = ?"]; // Ghi đè điều kiện is_active = 1
            $params[] = $filters['status'];
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        // Sắp xếp
        $order_clause = match($filters['sort'] ?? 'rating') {
            'rating' => 'ORDER BY avg_rating DESC',
            'name' => 'ORDER BY r.name ASC',
            'delivery_fee' => 'ORDER BY r.delivery_fee ASC',
            'min_order' => 'ORDER BY r.min_order ASC',
            'created_at' => 'ORDER BY r.created_at DESC',
            default => 'ORDER BY avg_rating DESC'
        };
        
        $query = "SELECT r.*, AVG(rating) as avg_rating, COUNT(DISTINCT o.id) as order_count 
                  FROM restaurants r 
                  LEFT JOIN orders o ON r.id = o.restaurant_id 
                  WHERE $where_clause 
                  GROUP BY r.id 
                  $order_clause";
        
        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindValue($key + 1, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy danh sách nhà hàng cho admin (có thêm thông tin owner và thống kê)
     */
    public function getRestaurantsForAdmin($filters = []) {
        $where_conditions = ["1=1"];
        $params = [];
        
        // Tìm kiếm
        if (!empty($filters['search'])) {
            $where_conditions[] = "(r.name LIKE ? OR r.address LIKE ? OR u.full_name LIKE ?)";
            $search_param = "%{$filters['search']}%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        // Lọc theo trạng thái
        if (isset($filters['status']) && $filters['status'] !== '') {
            $where_conditions[] = "r.is_active = ?";
            $params[] = $filters['status'];
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $query = "SELECT r.*, u.full_name as owner_name, 
                  (SELECT COUNT(*) FROM orders WHERE restaurant_id = r.id) as total_orders,
                  (SELECT SUM(total_amount) FROM orders WHERE restaurant_id = r.id) as total_revenue
                  FROM restaurants r 
                  LEFT JOIN users u ON r.owner_id = u.id 
                  WHERE $where_clause 
                  ORDER BY r.created_at DESC";
        
        $stmt = $this->db->prepare($query);
        foreach($params as $key => $value) {
            $stmt->bindParam($key + 1, $value);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy danh sách danh mục của nhà hàng
     */
    public function getRestaurantCategories($restaurant_id) {
        $query = "SELECT DISTINCT c.* FROM categories c 
                  JOIN menu_items mi ON c.id = mi.category_id 
                  WHERE mi.restaurant_id = ? AND mi.is_available = 1 
                  ORDER BY c.name";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(1, $restaurant_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy menu items theo danh mục
     */
    public function getMenuByCategory($restaurant_id) {
        $categories = $this->getRestaurantCategories($restaurant_id);
        $menu_by_category = [];
        
        foreach($categories as $category) {
            $query = "SELECT mi.*, c.name as category_name 
                      FROM menu_items mi 
                      JOIN categories c ON mi.category_id = c.id 
                      WHERE mi.restaurant_id = ? AND mi.category_id = ? AND mi.is_available = 1 
                      ORDER BY mi.name";
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(1, $restaurant_id);
            $stmt->bindParam(2, $category['id']);
            $stmt->execute();
            $menu_by_category[$category['name']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $menu_by_category;
    }
    
    /**
     * Lấy thống kê nhà hàng
     */
    public function getRestaurantStats() {
        $query = "SELECT 
                    COUNT(*) as total_restaurants,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_restaurants,
                    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_restaurants,
                    AVG(rating) as avg_rating
                  FROM restaurants";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Lấy danh sách danh mục cho filter
     */
    public function getCategoriesForFilter() {
        $query = "SELECT DISTINCT c.* FROM categories c 
                  JOIN menu_items mi ON c.id = mi.category_id 
                  JOIN restaurants r ON mi.restaurant_id = r.id 
                  WHERE r.is_active = 1";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Cập nhật trạng thái nhà hàng
     */
    public function toggleRestaurantStatus($restaurant_id) {
        $query = "UPDATE restaurants SET is_active = NOT is_active WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(1, $restaurant_id);
        return $stmt->execute();
    }
    
    /**
     * Xóa nhà hàng
     */
    public function deleteRestaurant($restaurant_id) {
        $query = "DELETE FROM restaurants WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bindParam(1, $restaurant_id);
        return $stmt->execute();
    }
    
    /**
     * Hiển thị rating stars
     */
    public static function displayRating($rating) {
        $html = '';
        for($i = 1; $i <= 5; $i++) {
            $class = $i <= $rating ? 'text-warning' : 'text-muted';
            $html .= "<i class=\"fas fa-star $class\"></i>";
        }
        return $html;
    }
    
    /**
     * Format giá tiền
     */
    public static function formatPrice($price) {
        return number_format($price, 0, ',', '.') . 'đ';
    }
}
?> 