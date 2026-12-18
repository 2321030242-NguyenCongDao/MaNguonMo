-- Chạy trong travel_db nếu mật khẩu đang lưu dạng chữ thường. Đăng nhập: admin/admin1, user/user1
UPDATE users SET password = '$2y$10$ShcZtdyv8W2ahX9ydxwpC.l.gPm1e2vYUHjOomJb9XcMg/3BvY34S' WHERE username = 'admin';
UPDATE users SET password = '$2y$10$eFJB3QUI4nLAgQWjqJSoRuBJ7IdUCrAs9VUC1KRqOz1ty/jgYxYdK' WHERE username = 'user';
