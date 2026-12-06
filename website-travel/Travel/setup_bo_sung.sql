-- Chạy sau khi đã import database.sql, trong cơ sở dữ liệu travel_db
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','user') NOT NULL DEFAULT 'user'
);
-- Tài khoản chạy thử: admin / admin123 và user / admin123
INSERT INTO users (username, password, role) VALUES
('admin', '$2y$10$ZB1h23G8LWVLu4h.EkU.euZdX6l0em.IadDxt3OHIY5O5Tux2buVO', 'admin'),
('user', '$2y$10$ZB1h23G8LWVLu4h.EkU.euZdX6l0em.IadDxt3OHIY5O5Tux2buVO', 'user');

INSERT INTO services (title, description) VALUES ('Hướng dẫn viên', 'Hỗ trợ tham quan tại điểm đến');
INSERT INTO destinations (name, country, image) VALUES ('Vịnh Hạ Long', 'Việt Nam', ''), ('Phố cổ Hội An', 'Việt Nam', '');
INSERT INTO travel_dates (destination_id, depart_date, return_date)
SELECT id, '2026-12-20', '2026-12-22' FROM destinations LIMIT 1;
