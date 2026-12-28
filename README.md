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

## Giao diện và trải nghiệm sử dụng

### Cửa hàng

- Trang chi tiết có ảnh chính, các ảnh nhỏ bấm được để đổi ảnh, giá, trạng thái còn hàng và bộ tăng giảm số lượng.
- Giỏ hàng có danh sách sản phẩm và khung tổng tiền riêng. JavaScript tính lại tổng tiền khi đổi số lượng. Khi bấm **Lưu giỏ hàng** hoặc **Tiến hành đặt hàng**, PHP lưu số lượng theo tồn kho hiện có.
- Các trang giỏ hàng, nhận hàng và đặt thành công dùng chung thanh chỉ bước **Giỏ hàng → Thông tin nhận hàng → Hoàn tất**.
- Trang đặt hàng có thông tin người nhận, ảnh sản phẩm và tổng tiền. Lỗi nhập liệu hiển thị bằng tiếng Việt dưới từng ô.
- Trang đặt thành công hiển thị mã đơn, thông tin nhận hàng, danh sách sản phẩm và trạng thái tiếng Việt. Ngày giờ theo định dạng `dd/mm/yyyy HH:mm`.
- Bố cục hai cột chuyển thành một cột trên màn hình nhỏ.

### Khu vực quản trị

- Menu dùng **Sidebar Navigation**, tức thanh điều hướng dọc bên trái trên máy tính. Trên màn hình nhỏ, menu mở và đóng bằng nút điều hướng.
- Thanh trên cùng hiển thị mục đang mở, nút **Xem cửa hàng** và menu tài khoản.
- Trang tổng quan hiển thị tổng giá trị đơn hàng, số đơn hợp lệ, giá trị đơn trung bình, số đơn cần xử lý, đơn gần đây và biểu đồ theo tháng. **Tổng giá trị đơn hàng** tính cả đơn đang chờ xử lý và loại trừ đơn đã hủy.
- Các bảng dùng chung kiểu tiêu đề, nút thao tác và màu trạng thái. Bảng rộng có thể cuộn ngang trong khung trên điện thoại. Bảng sản phẩm gộp ảnh, tên và mã vào cùng một cột.
- Danh mục, nhà cung cấp và đơn vị giao hàng có tìm kiếm trực tiếp trong danh sách đang hiển thị. Sản phẩm, đơn hàng và tài khoản có form tìm kiếm hoặc lọc gửi về PHP.
- Các form thêm, sửa có nút quay lại, khu vực lưu và hủy thống nhất, cùng thông báo lỗi nhập liệu dưới ô khi JavaScript hoạt động.
- Thao tác xóa có hộp thoại xác nhận. Khi chọn hủy đơn, hộp thoại nhắc việc hoàn lại tồn kho trước khi gửi yêu cầu.
- Menu **Tài khoản** hiển thị cho quản trị viên. PHP kiểm tra quyền khi truy cập trang và khi gửi yêu cầu cấp hoặc thu hồi quyền nhân viên.

CSS cho chữ và luồng mua hàng nằm trong [typography.css](public/assets/css/typography.css). Khu vực quản trị dùng các thành phần chung tại [header.php](src/includes/admin/header.php), [navbar.php](src/includes/admin/navbar.php) và [footer.php](src/includes/admin/footer.php).

## Công nghệ

- **Máy chủ:** PHP 8.3, Apache, MySQLi.
- **Cơ sở dữ liệu:** MySQL 8.4.
- **Giao diện:** HTML, CSS, Bootstrap 5.3.8, Font Awesome 6.7.2 và JavaScript.
- **Biểu đồ:** Chart.js 4.4.8 trên trang tổng quan quản trị.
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
