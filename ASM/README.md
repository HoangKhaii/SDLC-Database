# Food Delivery System

Hệ thống giao đồ ăn trực tuyến hoàn chỉnh với PHP, MySQL và phân quyền admin/user.

## Tính năng chính

### 🍽️ Cho người dùng
- **Đặt hàng**: Duyệt menu, thêm vào giỏ hàng, đặt hàng
- **Theo dõi đơn hàng**: Xem trạng thái đơn hàng real-time
- **Thanh toán**: Hỗ trợ nhiều phương thức thanh toán
- **Tìm kiếm**: Tìm kiếm nhà hàng và món ăn
- **Đánh giá**: Đánh giá nhà hàng và món ăn

### 🏪 Cho chủ nhà hàng
- **Quản lý menu**: Thêm, sửa, xóa món ăn
- **Quản lý đơn hàng**: Xem và cập nhật trạng thái đơn hàng
- **Thống kê**: Xem doanh thu và báo cáo

### 🚚 Cho người giao hàng
- **Nhận đơn hàng**: Xem danh sách đơn hàng cần giao
- **Cập nhật vị trí**: GPS tracking real-time
- **Cập nhật trạng thái**: Đánh dấu đã nhận/giao hàng

### 👨‍💼 Cho Admin
- **Quản lý người dùng**: Thêm, sửa, xóa tài khoản
- **Quản lý nhà hàng**: Duyệt và quản lý nhà hàng
- **Quản lý đơn hàng**: Xem tất cả đơn hàng hệ thống
- **Thống kê**: Dashboard với báo cáo chi tiết

## Cài đặt

### Yêu cầu hệ thống
- PHP 7.4 trở lên
- MySQL 5.7 trở lên
- Apache/Nginx web server
- XAMPP/WAMP/MAMP (khuyến nghị)

### Bước 1: Clone repository
```bash
git clone <repository-url>
cd food-delivery
```

### Bước 2: Cấu hình database
1. Tạo database mới trong MySQL
2. Import file `database/schema.sql` để tạo bảng và dữ liệu mẫu
3. Cập nhật thông tin kết nối trong `config/database.php`

### Bước 3: Cấu hình web server
1. Copy toàn bộ file vào thư mục web server (htdocs với XAMPP)
2. Đảm bảo PHP có quyền đọc/ghi file

### Bước 4: Truy cập hệ thống
- URL: `http://localhost/SD`
- Tài khoản mặc định:
  - **Admin**: `admin` / `@Admin123`
  - **User**: `user` / `user123`

## Cấu trúc thư mục

```
food-delivery/
├── admin/                 # Trang quản lý admin
│   ├── dashboard.php     # Dashboard admin
│   ├── users.php         # Quản lý người dùng
│   ├── restaurants.php   # Quản lý nhà hàng
│   └── orders.php        # Quản lý đơn hàng
├── assets/               # Tài nguyên tĩnh
│   ├── css/             # Stylesheet
│   ├── js/              # JavaScript
│   └── images/          # Hình ảnh
├── config/              # Cấu hình
│   └── database.php     # Kết nối database
├── includes/            # File include
│   ├── auth.php         # Xử lý authentication
│   ├── header.php       # Header chung
│   └── footer.php       # Footer chung
├── restaurant/          # Trang chủ nhà hàng
│   ├── dashboard.php    # Dashboard nhà hàng
│   ├── menu.php         # Quản lý menu
│   └── orders.php       # Quản lý đơn hàng
├── delivery/            # Trang người giao hàng
│   └── dashboard.php    # Dashboard giao hàng
├── database/            # Database
│   └── schema.sql       # Schema và dữ liệu mẫu
├── index.php            # Trang chủ
├── login.php            # Đăng nhập
├── register.php         # Đăng ký
├── restaurants.php      # Danh sách nhà hàng
├── restaurant.php       # Chi tiết nhà hàng
├── checkout.php         # Thanh toán
├── orders.php           # Đơn hàng của tôi
└── README.md            # Hướng dẫn
```

## Cơ sở dữ liệu

### Các bảng chính
- **users**: Thông tin người dùng (admin, user, restaurant_owner, delivery_person)
- **restaurants**: Thông tin nhà hàng
- **categories**: Danh mục món ăn
- **menu_items**: Món ăn trong menu
- **orders**: Đơn hàng
- **order_items**: Chi tiết đơn hàng
- **deliveries**: Thông tin giao hàng
- **payments**: Thông tin thanh toán

## Phân quyền

### Admin
- Quản lý toàn bộ hệ thống
- Xem thống kê và báo cáo
- Quản lý người dùng, nhà hàng, đơn hàng

### Restaurant Owner
- Quản lý menu của nhà hàng
- Xem và cập nhật đơn hàng
- Xem thống kê doanh thu

### User
- Đặt hàng và thanh toán
- Xem lịch sử đơn hàng
- Đánh giá nhà hàng

### Delivery Person
- Xem danh sách đơn hàng cần giao
- Cập nhật vị trí GPS
- Cập nhật trạng thái giao hàng

## Tính năng nâng cao

### Real-time Tracking
- GPS tracking cho người giao hàng
- Cập nhật vị trí real-time
- Hiển thị trên bản đồ

### Payment Integration
- Hỗ trợ nhiều phương thức thanh toán
- Tích hợp MoMo, ZaloPay
- Thanh toán bằng thẻ tín dụng

### Notification System
- Thông báo trạng thái đơn hàng
- Email/SMS notification
- Push notification

## Bảo mật

- Mã hóa mật khẩu với bcrypt
- Prepared statements để tránh SQL injection
- Validation dữ liệu đầu vào
- Session management
- CSRF protection

## Tùy chỉnh

### Thêm phương thức thanh toán
1. Cập nhật enum trong bảng `orders`
2. Thêm logic xử lý trong `process_order.php`
3. Cập nhật giao diện thanh toán

### Thêm loại người dùng
1. Cập nhật enum trong bảng `users`
2. Thêm logic phân quyền trong `auth.php`
3. Tạo trang quản lý tương ứng

### Tùy chỉnh giao diện
- Chỉnh sửa file CSS trong `assets/css/`
- Cập nhật template trong `includes/`
- Thêm JavaScript trong `assets/js/`

## Hỗ trợ

Nếu gặp vấn đề, vui lòng:
1. Kiểm tra log lỗi PHP
2. Đảm bảo cấu hình database đúng
3. Kiểm tra quyền file/folder
4. Tạo issue trên GitHub

## License

MIT License - Xem file LICENSE để biết thêm chi tiết.

## Tác giả

Food Delivery System - Hệ thống giao đồ ăn trực tuyến 