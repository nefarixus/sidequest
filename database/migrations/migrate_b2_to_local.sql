-- Миграция: заменить префикс b2: на local: в таблице products
-- Выполнить в phpMyAdmin или консоли MySQL/PostgreSQL

-- Для PostgreSQL (Supabase):
UPDATE products
SET download_file = REPLACE(download_file, 'b2:', 'local:')
WHERE download_file LIKE 'b2:%';

-- Проверка: сколько строк обновилось
-- SELECT COUNT(*) FROM products WHERE download_file LIKE 'local:%';
