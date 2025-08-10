<?php
session_start();

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function login($username, $password) {
        $query = "SELECT * FROM users WHERE username = ? OR email = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $username);
        $stmt->bindParam(2, $username);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                return true;
            }
        }
        return false;
    }
    
    public function register($username, $email, $password, $full_name, $phone, $address, $role = 'user') {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, email, password, full_name, phone, address, role) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $username);
        $stmt->bindParam(2, $email);
        $stmt->bindParam(3, $hashed_password);
        $stmt->bindParam(4, $full_name);
        $stmt->bindParam(5, $phone);
        $stmt->bindParam(6, $address);
        $stmt->bindParam(7, $role);
        
        return $stmt->execute();
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        return $this->isLoggedIn() && $_SESSION['role'] == 'admin';
    }
    
    public function isRestaurantOwner() {
        return $this->isLoggedIn() && $_SESSION['role'] == 'restaurant_owner';
    }
    
    public function isDeliveryPerson() {
        return $this->isLoggedIn() && $_SESSION['role'] == 'delivery_person';
    }
    
    public function isUser() {
        return $this->isLoggedIn() && $_SESSION['role'] == 'user';
    }
    
    public function getCurrentUser() {
        if($this->isLoggedIn()) {
            $query = "SELECT * FROM users WHERE id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $_SESSION['user_id']);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }
    
    public function logout() {
        session_destroy();
        header("Location: login.php");
        exit();
    }
    
    public function requireLogin() {
        if(!$this->isLoggedIn()) {
            header("Location: login.php");
            exit();
        }
    }
    
    public function requireAdmin() {
        $this->requireLogin();
        if(!$this->isAdmin()) {
            header("Location: index.php?error=unauthorized");
            exit();
        }
    }
    
    public function requireRestaurantOwner() {
        $this->requireLogin();
        if(!$this->isRestaurantOwner()) {
            header("Location: index.php?error=unauthorized");
            exit();
        }
    }
}
?> 