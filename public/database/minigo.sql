CREATE DATABASE IF NOT EXISTS minigo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE minigo;
SET NAMES utf8mb4;

CREATE TABLE users (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  image VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  category_id INT(11) NOT NULL,
  name VARCHAR(150) NOT NULL,
  image VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(30) NOT NULL UNIQUE,
  user_id INT(11) NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  address VARCHAR(255) NOT NULL,
  note TEXT NULL,
  total DECIMAL(12,2) NOT NULL,
  payment_method VARCHAR(30) NOT NULL DEFAULT 'cod',
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT(11) NOT NULL,
  product_id INT(11) NULL,
  product_name VARCHAR(150) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  quantity INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

INSERT INTO categories (id, name, image) VALUES
(1, 'Thiết bị điện tử', 'images/danhmuc/thiet-bi-dien-tu.png'),
(2, 'Nhu yếu phẩm', 'images/danhmuc/nhu-yeu-pham.png'),
(3, 'Mỹ phẩm', 'images/danhmuc/my-pham.png'),
(4, 'Quần & áo', 'images/danhmuc/quan-ao.png'),
(5, 'Giày dép', 'images/danhmuc/giay-dep.png'),
(6, 'Đồ chơi', 'images/danhmuc/do-choi.png');

INSERT INTO products (id, category_id, name, image, description, price, stock) VALUES
(1, 1, 'iPhone 17', 'images/sanpham/thiet-bi-dien-tu/iphone-17.png', 'Điện thoại iPhone 17 trong bộ sưu tập thiết bị điện tử của MiniGo.', 22990000, 15),
(2, 1, 'iPhone 18', 'images/sanpham/thiet-bi-dien-tu/iphone-18.png', 'Điện thoại iPhone 18 theo hình ảnh trong bộ sưu tập của MiniGo.', 29990000, 10),
(3, 1, 'iPhone Air', 'images/sanpham/thiet-bi-dien-tu/iphone-air.png', 'Điện thoại iPhone Air trong bộ sưu tập thiết bị điện tử của MiniGo.', 24990000, 12),
(4, 1, 'iPhone Duo', 'images/sanpham/thiet-bi-dien-tu/iphone-duo.png', 'Điện thoại iPhone Duo theo hình ảnh trong bộ sưu tập của MiniGo.', 36990000, 8),
(5, 1, 'iPad Air', 'images/sanpham/thiet-bi-dien-tu/ipad-air.png', 'Máy tính bảng iPad Air cho nhu cầu học tập và giải trí.', 15990000, 18),
(6, 1, 'MacBook Air', 'images/sanpham/thiet-bi-dien-tu/macbook-air.png', 'Laptop MacBook Air trong bộ sưu tập thiết bị điện tử của MiniGo.', 23990000, 12),
(7, 1, 'Laptop Acer', 'images/sanpham/thiet-bi-dien-tu/laptop_acer.png', 'Laptop Acer cho nhu cầu học tập, làm việc và giải trí.', 14990000, 15),
(8, 1, 'Laptop Dell 15', 'images/sanpham/thiet-bi-dien-tu/laptop_dell_15.png', 'Laptop Dell 15 trong bộ sưu tập thiết bị điện tử của MiniGo.', 16990000, 14),
(9, 1, 'Laptop Lenovo', 'images/sanpham/thiet-bi-dien-tu/laptop_lenovo.png', 'Laptop Lenovo cho nhu cầu học tập, làm việc và giải trí.', 15990000, 16),
(10, 2, 'Gạo ST25', 'images/sanpham/nhu-yeu-pham/gao-st25.webp', 'Gạo ST25 trong bộ sưu tập nhu yếu phẩm của MiniGo.', 189000, 40),
(11, 2, 'Bột năng', 'images/sanpham/nhu-yeu-pham/bot-nang.webp', 'Bột năng cho gian bếp gia đình.', 25000, 40),
(12, 2, 'Chăn gia đình', 'images/sanpham/nhu-yeu-pham/chan.webp', 'Chăn gia đình trong bộ sưu tập đồ dùng hàng ngày.', 299000, 25),
(13, 2, 'Chảo gia dụng', 'images/sanpham/nhu-yeu-pham/chao.webp', 'Chảo gia dụng cho những bữa ăn hàng ngày.', 229000, 25),
(14, 2, 'Hạt macca', 'images/sanpham/nhu-yeu-pham/hat-macca.webp', 'Hạt macca trong bộ sưu tập nhu yếu phẩm của MiniGo.', 195000, 30),
(15, 2, 'Khăn tắm', 'images/sanpham/nhu-yeu-pham/khan-tam.webp', 'Khăn tắm trong bộ sưu tập đồ dùng hàng ngày.', 99000, 35),
(16, 2, 'Mì Indomie', 'images/sanpham/nhu-yeu-pham/mi-indomie.webp', 'Mì Indomie trong bộ sưu tập nhu yếu phẩm của MiniGo.', 49000, 45),
(17, 2, 'Nồi chiên không dầu', 'images/sanpham/nhu-yeu-pham/noi-chien-khong-dau.webp', 'Nồi chiên không dầu cho gian bếp gia đình.', 1990000, 15),
(18, 2, 'Bộ nồi gia dụng', 'images/sanpham/nhu-yeu-pham/noi.webp', 'Bộ nồi gia dụng trong bộ sưu tập đồ dùng nhà bếp.', 799000, 18),
(19, 2, 'Quạt điện', 'images/sanpham/nhu-yeu-pham/quat.webp', 'Quạt điện trong bộ sưu tập đồ dùng gia đình.', 549000, 20),
(20, 3, 'Kem chống nắng', 'images/sanpham/my-pham/kemchongnang.png', 'Kem chống nắng trong bộ sưu tập mỹ phẩm của MiniGo.', 169000, 30),
(21, 3, 'Kem nền trang điểm', 'images/sanpham/my-pham/kemnen.png', 'Kem nền trong bộ sưu tập trang điểm của MiniGo.', 189000, 30),
(22, 3, 'Bảng phấn mắt', 'images/sanpham/my-pham/phanmat.png', 'Bảng phấn mắt trong bộ sưu tập trang điểm của MiniGo.', 199000, 25),
(23, 3, 'Son môi', 'images/sanpham/my-pham/son.png', 'Son môi trong bộ sưu tập trang điểm của MiniGo.', 159000, 35),
(24, 4, 'Áo hoodie', 'images/sanpham/quan-ao/aohoodie.png', 'Áo hoodie trong bộ sưu tập quần áo của MiniGo.', 289000, 30),
(25, 4, 'Áo phông', 'images/sanpham/quan-ao/aophong.png', 'Áo phông trong bộ sưu tập quần áo của MiniGo.', 159000, 35),
(26, 4, 'Quần jeans', 'images/sanpham/quan-ao/jean.png', 'Quần jeans trong bộ sưu tập quần áo của MiniGo.', 329000, 25),
(27, 5, 'Dép cá hề', 'images/sanpham/giay-dep/dep-ca-he.webp', 'Dép cá hề trong bộ sưu tập giày dép của MiniGo.', 129000, 30),
(28, 5, 'Dép đi trong nhà', 'images/sanpham/giay-dep/dep-di-trong-nha.webp', 'Dép đi trong nhà trong bộ sưu tập giày dép của MiniGo.', 79000, 40),
(29, 5, 'Dép lào', 'images/sanpham/giay-dep/dep-lao.webp', 'Dép lào trong bộ sưu tập giày dép của MiniGo.', 49000, 40),
(30, 5, 'Dép tổ ong', 'images/sanpham/giay-dep/dep-to-ong.webp', 'Dép tổ ong trong bộ sưu tập giày dép của MiniGo.', 59000, 40),
(31, 5, 'Giày bóng đá', 'images/sanpham/giay-dep/giay-bong-da.webp', 'Giày bóng đá trong bộ sưu tập giày dép của MiniGo.', 399000, 25),
(32, 5, 'Giày cho bé gái', 'images/sanpham/giay-dep/giay-cho-be-gai.webp', 'Giày cho bé gái trong bộ sưu tập giày dép của MiniGo.', 199000, 25),
(33, 5, 'Giày cho bé trai', 'images/sanpham/giay-dep/giay-cho-be-trai.webp', 'Giày cho bé trai trong bộ sưu tập giày dép của MiniGo.', 199000, 25),
(34, 5, 'Giày tập đi', 'images/sanpham/giay-dep/giay-tap-di.webp', 'Giày tập đi trong bộ sưu tập giày dép của MiniGo.', 179000, 25),
(35, 5, 'Giày thể thao', 'images/sanpham/giay-dep/giay-the-thao.webp', 'Giày thể thao trong bộ sưu tập giày dép của MiniGo.', 459000, 25),
(36, 5, 'Giày thời trang', 'images/sanpham/giay-dep/giay-thoi-trang.webp', 'Giày thời trang trong bộ sưu tập giày dép của MiniGo.', 349000, 25),
(37, 6, 'Blind box Wakuku', 'images/sanpham/do-choi/blind-box-wakuku.png', 'Blind box Wakuku trong bộ sưu tập đồ chơi của MiniGo.', 189000, 30),
(38, 6, 'Con quay đồ chơi', 'images/sanpham/do-choi/con-quay.png', 'Con quay đồ chơi trong bộ sưu tập của MiniGo.', 249000, 30),
(39, 6, 'Gấu bông', 'images/sanpham/do-choi/gau_bong.png', 'Gấu bông trong bộ sưu tập đồ chơi của MiniGo.', 199000, 30),
(40, 6, 'Rubik', 'images/sanpham/do-choi/rubik.png', 'Rubik trong bộ sưu tập đồ chơi của MiniGo.', 89000, 35),
(41, 6, 'Squishy Ocean Cube', 'images/sanpham/do-choi/squidshy.png', 'Squishy Ocean Cube trong bộ sưu tập đồ chơi của MiniGo.', 79000, 35),
(42, 6, 'Súng nước đồ chơi', 'images/sanpham/do-choi/sung-nuoc.png', 'Súng nước đồ chơi trong bộ sưu tập của MiniGo.', 149000, 25),
(43, 6, 'Xe buýt hai tầng đồ chơi', 'images/sanpham/do-choi/xe-buyt-2-tang.png', 'Mô hình xe buýt hai tầng trong bộ sưu tập đồ chơi.', 229000, 20),
(44, 6, 'Xe điều khiển từ xa', 'images/sanpham/do-choi/xe-dieu-khien-tu-xa.png', 'Xe điều khiển từ xa trong bộ sưu tập đồ chơi của MiniGo.', 349000, 20),
(45, 6, 'Yo-yo', 'images/sanpham/do-choi/yoyo.png', 'Yo-yo trong bộ sưu tập đồ chơi của MiniGo.', 99000, 30);

INSERT INTO users (id, name, email, password_hash, created_at) VALUES
(1, 'Nguyen Van A', 'nguyen@gmail.com', '$2y$12$v25JfWIYan./.xcVN72L1.gA2IEwie8egUcaLBsyUPO.PEbh/JmnS', '2025-12-01 08:00:00'),
(2, 'Tran Thi B', 'tran@gmail.com', '$2y$12$S8rijMl4rIXXjS1BLV79N.cC2QiocVNZMmXFMFfS1YFIwt3YSC4Om', '2026-07-23 20:00:00'),
(3, 'Le Hoang C', 'le@gmail.com', '$2y$12$kh7BM06EIpnKuEsMBsh9Ou8ojYGLjBfh2.HSZYF/eJ/qjLfZbrdSS', '2026-11-19 11:00:00'),
(4, 'Pham Gia D', 'pham@gmail.com', '$2y$12$aDQ9Xdrg4xyQuTlyCSnTFO7O5U1egCeJdXGWox4FGLNMQYh4ulT9q', '2026-10-26 19:00:00'),
(5, 'Vo Thanh T', 'vo@gmail.com', '$2y$12$BpLS1xnLWDEMPSGnZWiLE.TWBvM1ZeWbt5uvPSj//Ow4P9HIF2Fki', '2026-11-01 15:00:00');

INSERT INTO orders (id, order_number, user_id, customer_name, phone, address, note, total, payment_method, status, created_at) VALUES
(1, 'MG-DEMO-001', 1, 'Nguyen Van A', '0900000001', '11 Đường Số 1, TP. Hồ Chí Minh', 'Đơn hàng mẫu', 239000, 'cod', 'completed', '2026-11-02 09:00:00'),
(2, 'MG-DEMO-002', 2, 'Tran Thi B', '0900000002', '12 Đường Số 1, TP. Hồ Chí Minh', 'Đơn hàng mẫu', 236000, 'cod', 'completed', '2026-11-03 09:00:00'),
(3, 'MG-DEMO-003', 3, 'Le Hoang C', '0900000003', '13 Đường Số 1, TP. Hồ Chí Minh', 'Đơn hàng mẫu', 22990000, 'cod', 'shipping', '2026-11-04 09:00:00'),
(4, 'MG-DEMO-004', 4, 'Pham Gia D', '0900000004', '14 Đường Số 1, TP. Hồ Chí Minh', 'Đơn hàng mẫu', 427000, 'cod', 'confirmed', '2026-11-05 09:00:00'),
(5, 'MG-DEMO-005', 5, 'Vo Thanh T', '0900000005', '15 Đường Số 1, TP. Hồ Chí Minh', 'Đơn hàng mẫu', 158000, 'cod', 'pending', '2026-11-06 09:00:00');

INSERT INTO order_items (id, order_id, product_id, product_name, unit_price, quantity) VALUES
(1, 1, 10, 'Gạo ST25', 189000, 1),
(2, 1, 11, 'Bột năng', 25000, 2),
(3, 2, 16, 'Mì Indomie', 49000, 3),
(4, 2, 40, 'Rubik', 89000, 1),
(5, 3, 1, 'iPhone 17', 22990000, 1),
(6, 4, 13, 'Chảo gia dụng', 229000, 1),
(7, 4, 15, 'Khăn tắm', 99000, 2),
(8, 5, 41, 'Squishy Ocean Cube', 79000, 2);

COMMIT;
