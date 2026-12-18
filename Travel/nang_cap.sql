-- Chạy MỘT lần trong travel_db, sau database.sql và setup_bo_sung.sql
SET NAMES utf8mb4;

ALTER TABLE destinations CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (name) VALUES ('Biển đảo'), ('Di sản văn hóa'), ('Núi rừng'), ('Thành phố');

ALTER TABLE destinations
    ADD category_id INT NULL,
    ADD province VARCHAR(100) NULL,
    ADD address VARCHAR(255) NULL,
    ADD description TEXT NULL,
    ADD latitude DECIMAL(10,7) NULL,
    ADD longitude DECIMAL(10,7) NULL,
    ADD FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL;

-- Tọa độ gần đúng, dùng để chạy thử
UPDATE destinations SET province='Quảng Ninh', category_id=1, latitude=20.9101, longitude=107.1839,
    description='Vịnh biển với nhiều đảo đá vôi.' WHERE name='Vịnh Hạ Long';
UPDATE destinations SET province='Đà Nẵng', category_id=2, latitude=15.8801, longitude=108.3380,
    description='Đô thị cổ bên sông Thu Bồn.' WHERE name='Phố cổ Hội An';
