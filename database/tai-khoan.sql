-- database/tai-khoan.sql — Chạy MỘT lần bằng tài khoản root (phpMyAdmin → tab SQL hoặc mysql -u root)
-- Tạo tài khoản ứng dụng quyền tối thiểu: chỉ SELECT, INSERT, UPDATE, DELETE trên ltweb_nhom01.*
-- Không có quyền DROP TABLE, CREATE TABLE, ALTER TABLE hay đọc mysql.user

CREATE USER IF NOT EXISTS 'nhom01_app'@'localhost'
  IDENTIFIED BY 'thay-bang-mat-khau-dai-ngau-nhien';

GRANT SELECT, INSERT, UPDATE, DELETE
  ON ltweb_nhom01.* TO 'nhom01_app'@'localhost';

FLUSH PRIVILEGES;
