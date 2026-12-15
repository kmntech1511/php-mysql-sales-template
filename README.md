# CellPT

**Đề tài: Xây dựng website bán thiết bị điện tử và phụ kiện công nghệ CellPT**

CellPT là đồ án môn **Phát triển ứng dụng web với mã nguồn mở**. Website có cửa hàng để khách tìm sản phẩm và đặt hàng, cùng khu vực quản trị để theo dõi đơn hàng, quản lý hàng hóa và phân quyền nhân viên.

**Sinh viên thực hiện:** Trương Quang Khải

## Chức năng

| Vai trò | Chức năng |
| --- | --- |
| Khách vãng lai | Duyệt và tìm kiếm sản phẩm theo tên hoặc mã, lọc theo danh mục, xem chi tiết, dùng giỏ hàng và đặt hàng. |
| Khách hàng | Dùng các chức năng mua sắm với tài khoản đã đăng ký. Có thể cập nhật họ tên, ngày sinh và ảnh đại diện trong hồ sơ. |
| Nhân viên | Xem tổng quan kinh doanh và quản lý danh mục, sản phẩm, nhà cung cấp, đơn hàng, đơn vị giao hàng. |
| Quản trị viên | Có quyền vận hành như nhân viên và được dùng menu **Tài khoản** để xem tài khoản đã đăng ký, cấp hoặc thu hồi quyền nhân viên. |

Giỏ hàng lưu trong PHP session. Khi đặt hàng, hệ thống dùng giao dịch MySQL và khóa bản ghi sản phẩm bằng `FOR UPDATE` để kiểm tra và trừ tồn kho. Luồng xử lý đơn thông thường là **Chờ xác nhận → Đã xác nhận → Đang giao → Hoàn tất**. Khi hủy đơn theo luồng cho phép, hệ thống hoàn lại tồn kho trong cùng giao dịch cập nhật đơn.

## Công nghệ

- **Máy chủ:** PHP 8.3, Apache, MySQLi.
- **Cơ sở dữ liệu:** MySQL 8.4.
- **Giao diện:** HTML, CSS, Bootstrap 5.3.8, Font Awesome 6.7.2 và JavaScript.
- **Môi trường chạy:** Docker và Docker Compose.

## Chạy dự án trên máy

Cài Docker có Docker Compose, ví dụ Docker Desktop trên Windows, rồi chạy các lệnh sau trong PowerShell:

```powershell
git clone https://github.com/kmntech1511/php-mysql-sales-template.git
cd php-mysql-sales-template
Copy-Item .env.example .env
docker compose up -d --build
docker compose ps
```

Nếu bạn đã có thư mục dự án hoặc đã tạo `.env`, bỏ qua bước tương ứng. File `.env` chứa `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` và `MYSQL_ROOT_PASSWORD`. Giá trị mẫu dành cho môi trường chạy trên máy cá nhân.

| Trang | Địa chỉ |
| --- | --- |
| Cửa hàng | [localhost:8080](http://localhost:8080/) |
| Danh sách sản phẩm | [localhost:8080/products.php](http://localhost:8080/products.php) |
| Đăng ký | [localhost:8080/register.php](http://localhost:8080/register.php) |
| Đăng nhập | [localhost:8080/login.php](http://localhost:8080/login.php) |
| Khu vực quản trị | [localhost:8080/admin/](http://localhost:8080/admin/) |
| Trang minh họa API | [localhost:8080/products-api.php](http://localhost:8080/products-api.php) |

Khi MySQL khởi tạo volume `mysql_data` lần đầu, Docker chạy [schema.sql](database/schema.sql) rồi [seed.sql](database/seed.sql). Những lần khởi động sau dùng lại dữ liệu trong volume. Nếu MySQL đang khởi tạo, xem tiến trình bằng `docker compose logs -f db`.

### Đăng nhập quản trị lần đầu với dữ liệu mẫu

Code hiện tại xác định quản trị viên qua `customers.CustomerID = 1`. Sau khi nạp `seed.sql`, bản ghi ID 1 là khách hàng mẫu chưa có email và mật khẩu đăng nhập. Để dùng tài khoản quản trị trên bản cài mới, thiết lập thông tin đăng nhập cho chính bản ghi đó.

1. Tạo mã băm mật khẩu. Sau khi chạy lệnh, nhập mật khẩu bạn chọn rồi nhấn Enter. Lệnh in mã băm ra terminal.

   ```powershell
   docker compose exec web php -r 'echo password_hash(rtrim(fgets(STDIN), chr(13) . chr(10)), PASSWORD_DEFAULT), PHP_EOL;'
   ```

2. Mở MySQL trong container. Khi được hỏi mật khẩu, nhập giá trị `MYSQL_ROOT_PASSWORD` trong `.env`.

   ```powershell
   docker compose exec db sh -c 'mysql -u root -p "$MYSQL_DATABASE"'
   ```

3. Trong MySQL, kiểm tra ID 1. Nếu đó là bản ghi mẫu chưa có thông tin đăng nhập, thay ba chuỗi mẫu bên dưới bằng họ tên, email chưa được dùng và mã băm ở bước 1 rồi chạy `UPDATE`.

   ```sql
   SELECT CustomerID, CustomerName, Email
   FROM customers
   WHERE CustomerID = 1;

   UPDATE customers
   SET CustomerName = 'HO_TEN_CUA_BAN',
       Email = 'EMAIL_CUA_BAN',
       PasswordHash = 'MA_BAM_O_BUOC_1'
   WHERE CustomerID = 1
     AND Email IS NULL
     AND PasswordHash IS NULL;
   ```

4. Gõ `exit` để thoát MySQL, rồi đăng nhập bằng email và mật khẩu bạn vừa thiết lập. Để cấp quyền nhân viên, cho người đó đăng ký ở cửa hàng rồi vào **Quản trị → Tài khoản**. Hệ thống liên kết tài khoản trong `customers` với hồ sơ trong `employees`.

### Vòng lặp phát triển

Các thư mục `public/` và `src/` được gắn trực tiếp vào container. Khi sửa PHP hoặc CSS, tải lại trang để xem thay đổi. Khi sửa Dockerfile, chạy lại `docker compose up -d --build`. Dùng `docker compose down` để dừng dự án và giữ lại dữ liệu MySQL.

## API đọc dữ liệu

Trang [products-api.php](public/products-api.php) dùng JavaScript `fetch()` để đọc JSON từ hai endpoint:

| Endpoint | Dữ liệu |
| --- | --- |
| `GET /api/categories.php` | Mã và tên danh mục cho ô lọc. |
| `GET /api/products.php` | Danh sách sản phẩm đang hiển thị. Có thể lọc bằng `keyword` và `category`, ví dụ `/api/products.php?keyword=laptop&category=2`. |

Menu **Sản phẩm** của cửa hàng dẫn tới [products.php](public/products.php). Trang đó truy vấn MySQL và dựng HTML trực tiếp bằng PHP. Bản dùng API có thể mở riêng qua đường dẫn trong bảng trên.

## Cấu trúc dự án

```text
php-mysql-sales-template/
├── database/
│   ├── schema.sql           # Cấu trúc bảng và ràng buộc
│   └── seed.sql             # Dữ liệu minh họa khi khởi tạo
├── docker/php/Dockerfile    # PHP, Apache và MySQLi
├── public/                  # Thư mục gốc của website
│   ├── admin/               # Giao diện và chức năng quản trị
│   ├── api/                 # Endpoint đọc dữ liệu JSON
│   ├── assets/              # CSS và hình ảnh giao diện
│   └── uploads/products/    # Hình ảnh sản phẩm
├── src/
│   ├── config/              # Kết nối MySQL, session và phân quyền
│   └── includes/            # Header, navbar, footer và thành phần dùng chung
├── .env.example             # Mẫu cấu hình biến môi trường
└── compose.yaml             # Dịch vụ web, MySQL và volume dữ liệu
```
