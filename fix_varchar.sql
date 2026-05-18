-- Увеличиваем длину полей для B2 ключей
ALTER TABLE products ALTER COLUMN download_file TYPE varchar(512);
ALTER TABLE products ALTER COLUMN download_name TYPE varchar(255);