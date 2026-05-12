-- First, let's check if tags table is empty and populate if needed
INSERT INTO tags (name, slug, color)
VALUES 
('Новинка', 'new', '#dc2626'),
('Популярное', 'popular', '#f59e0b'),
('Скидка', 'sale', '#10b981'),
('Эксклюзив', 'exclusive', '#8b5cf6'),
('Многопользовательский', 'multiplayer', '#3b82f6'),
('Хоррор', 'horror', '#7c2d12'),
('Приключение', 'adventure', '#06b6d4'),
('Спорт', 'sports', '#ef4444')
ON CONFLICT (slug) DO NOTHING;

-- Now let's attach tags to products
-- First, clear any existing product_tag relationships (optional)
-- DELETE FROM product_tag;

-- Attach random tags to products (1-3 tags per product)
INSERT INTO product_tag (product_id, tag_id)
SELECT 
    p.id as product_id,
    (SELECT t.id FROM tags t ORDER BY random() LIMIT 1) as tag_id
FROM products p
WHERE NOT EXISTS (
    SELECT 1 FROM product_tag pt WHERE pt.product_id = p.id
);

-- Add more tags to products that have fewer than 3 tags
INSERT INTO product_tag (product_id, tag_id)
SELECT 
    p.id as product_id,
    (SELECT t.id FROM tags t ORDER BY random() LIMIT 1) as tag_id
FROM products p
WHERE (
    SELECT count(*) FROM product_tag pt WHERE pt.product_id = p.id
) < 3
LIMIT 30;

-- Let's also add some specific tags to make it more realistic
-- Add 'new' tag to the 5 most recent products
INSERT INTO product_tag (product_id, tag_id)
SELECT 
    p.id as product_id,
    (SELECT t.id FROM tags t WHERE t.slug = 'new') as tag_id
FROM products p
ORDER BY p.created_at DESC
LIMIT 5
ON CONFLICT (product_id, tag_id) DO NOTHING;

-- Add 'popular' tag to products with highest ratings
INSERT INTO product_tag (product_id, tag_id)
SELECT 
    p.id as product_id,
    (SELECT t.id FROM tags t WHERE t.slug = 'popular') as tag_id
FROM products p
WHERE p.rating > 4
ORDER BY p.rating DESC
LIMIT 5
ON CONFLICT (product_id, tag_id) DO NOTHING;