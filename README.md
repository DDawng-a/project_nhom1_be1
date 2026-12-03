# 🍔 Fast Food E-Commerce Core - Nhóm 1

Hệ thống Website Bán Hàng Trực Tuyến chuyên nghiệp dành cho chuỗi cửa hàng thức ăn nhanh (Fast Food).  
Dự án được xây dựng theo chuẩn kiến trúc MVC/3 tầng, đảm bảo tính bảo mật (Prepared Statements, Bcrypt, XSS Protection, Role-based Access Control), hỗ trợ đầy đủ chức năng đặt hàng, quản lý đơn và giao diện Admin trực quan.

---

## 👥 Thành Viên Nhóm 1
- **Thành Tài**
- **Hải Đăng**
- **Trung Hiếu**
- **Thanh Trọng**

---

## 📌 Tính Năng Chính

### 🛍️ Phía Khách Hàng (Customer)
- **Trang chủ (`index.php`)**: Banner chào, danh mục nổi bật, món ăn mới, ưu điểm thương hiệu.
- **Thực đơn & Lọc món (`category.php`)**: Xem danh sách món ăn, lọc theo từng danh mục, sắp xếp theo giá và độ mới.
- **Chi tiết món ăn (`product_detail.php`)**: Xem hình ảnh lớn, giá tiền, mô tả chi tiết, thêm nhanh vào giỏ.
- **Giỏ hàng Session (`cart.php`)**: Quản lý giỏ hàng linh hoạt (thêm món, tăng giảm số lượng, xóa món, xem tạm tính).
- **Thanh toán & Đặt hàng (`checkout.php`)**: Xác thực thông tin người nhận, đặt hàng an toàn với Database Transactions.
- **Xác nhận đặt hàng (`order_success.php`)**: Mã hóa đơn, thông tin đơn hàng và lời cảm ơn.
- **Lịch sử đơn hàng (`orders.php`, `order_detail.php`)**: Tra cứu tiến độ các đơn hàng đã đặt kèm trạng thái chi tiết.
- **Xác thực tài khoản (`login.php`, `register.php`, `logout.php`)**: Đăng ký, đăng nhập bảo mật bằng Bcrypt, chống Session Fixation.

### 🛡️ Phía Quản Trị Viên (Admin Panel - `/admin`)
- **Dashboard tổng quan (`admin/index.php`)**: Thống kê doanh thu thực tế, tổng số đơn, số món ăn, số khách hàng, cảnh báo đơn chờ xử lý.
- **Quản lý thực đơn (`admin/products.php`)**: Thêm, sửa món ăn, tải lên ảnh sản phẩm (upload tối đa 5MB), chuyển trạng thái nhanh (Đang bán / Tạm hết), xóa an toàn (xóa mềm nếu món đã có trong đơn hàng).
- **Quản lý danh mục (`admin/categories.php`)**: Thêm, sửa, xóa danh mục kèm kiểm tra ràng buộc sản phẩm.
- **Quản lý đơn hàng (`admin/orders.php`, `admin/order_detail.php`)**: Bộ lọc trạng thái đơn (Pending, Processing, Delivered, Cancelled), tìm kiếm theo mã đơn / tên khách / SĐT, cập nhật trạng thái đơn, in phiếu đơn hàng chuyên nghiệp.
- **Quản lý người dùng (`admin/users.php`)**: Danh sách tài khoản, khóa / mở khóa tài khoản, phân quyền Admin / Customer an toàn.

---

## 🗄️ Cấu Trúc Cơ Sở Dữ Liệu MySQL (`db/fast_food_db.sql`)

- **Chuẩn lưu trữ**: `InnoDB`, bảng mã `utf8mb4` (hỗ trợ 100% tiếng Việt có dấu và biểu tượng).
- **Gồm 6 bảng**:
  1. `roles`: Quản lý vai trò (Admin / Customer).
  2. `users`: Thông tin tài khoản, mật khẩu băm Bcrypt, trạng thái `is_active`.
  3. `categories`: Danh mục món ăn (Burgers, Pizzas, Drinks, Side Dishes).
  4. `products`: Chi tiết món ăn, đơn giá, ảnh minh họa, trạng thái `is_available`.
  5. `orders`: Đơn hàng, người nhận, số điện thoại, địa chỉ giao hàng, tổng tiền, trạng thái đơn.
  6. `orderdetails`: Chi tiết từng món ăn trong đơn, đơn giá tại thời điểm mua, số lượng.

---

## 🔑 Tài Khoản Thử Nghiệm

| Vai trò | Email | Mật khẩu |
|---|---|---|
| **Quản trị viên (Admin)** | `admin@fastfood.com` | `123456` |
| **Khách hàng (Customer)** | `dang@gmail.com` | `123456` |

---

## 🚀 Hướng Dẫn Cài Đặt & Chạy Trên XAMPP

1. Sao chép toàn bộ thư mục `project` vào thư mục web của XAMPP:
   ```
   C:\xampp\htdocs\BE1_Chapter1\do_an\project
   ```
2. Mở **XAMPP Control Panel** và nhấn **Start** cả 2 dịch vụ **Apache** và **MySQL**.
3. Import file cơ sở dữ liệu:
   - Mở trình duyệt vào `http://localhost/phpmyadmin/`.
   - Tạo CSDL tên: `fast_food_db`.
   - Chọn tab **Import** và chọn file `db/fast_food_db.sql` để nạp dữ liệu.
   *(Lưu ý: Hệ thống cũng có cơ chế tự động tạo CSDL nếu bạn quên import).*
4. Truy cập website:
   - **Trang chủ**: `http://localhost/BE1_Chapter1/do_an/project/`
   - **Trang đăng nhập**: `http://localhost/BE1_Chapter1/do_an/project/login.php`
   - **Trang quản trị**: `http://localhost/BE1_Chapter1/do_an/project/admin/`

