-- =====================================================
-- Исправление FK-ограничений: ВСЕ → ON DELETE CASCADE
-- =====================================================
-- Все FK в БД имеют NO ACTION, что ломает удаление пользователей и новостей.
-- Меняем на CASCADE — зависимости удаляются автоматически.

-- 1. user_news_reads (FK на users и news)
ALTER TABLE public.user_news_reads 
    DROP CONSTRAINT IF EXISTS user_news_reads_user_id_fkey,
    DROP CONSTRAINT IF EXISTS user_news_reads_news_id_fkey;

ALTER TABLE public.user_news_reads
    ADD CONSTRAINT user_news_reads_user_id_fkey 
        FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE,
    ADD CONSTRAINT user_news_reads_news_id_fkey 
        FOREIGN KEY (news_id) REFERENCES public.news(id) ON DELETE CASCADE;

-- 2. favorites (FK на users и products)
ALTER TABLE public.favorites 
    DROP CONSTRAINT IF EXISTS favorites_user_id_fkey,
    DROP CONSTRAINT IF EXISTS favorites_product_id_fkey;

ALTER TABLE public.favorites
    ADD CONSTRAINT favorites_user_id_fkey 
        FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE,
    ADD CONSTRAINT favorites_product_id_fkey 
        FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;

-- 3. notifications (FK на users)
ALTER TABLE public.notifications 
    DROP CONSTRAINT IF EXISTS notifications_user_id_fkey;

ALTER TABLE public.notifications
    ADD CONSTRAINT notifications_user_id_fkey 
        FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;

-- 4. orders (FK на users)
ALTER TABLE public.orders 
    DROP CONSTRAINT IF EXISTS orders_user_id_fkey;

ALTER TABLE public.orders
    ADD CONSTRAINT orders_user_id_fkey 
        FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;

-- 5. order_items (FK на orders и products)
ALTER TABLE public.order_items 
    DROP CONSTRAINT IF EXISTS order_items_order_id_fkey,
    DROP CONSTRAINT IF EXISTS order_items_product_id_fkey;

ALTER TABLE public.order_items
    ADD CONSTRAINT order_items_order_id_fkey 
        FOREIGN KEY (order_id) REFERENCES public.orders(id) ON DELETE CASCADE,
    ADD CONSTRAINT order_items_product_id_fkey 
        FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;

-- 6. reviews (FK на users и products)
ALTER TABLE public.reviews 
    DROP CONSTRAINT IF EXISTS reviews_user_id_fkey,
    DROP CONSTRAINT IF EXISTS reviews_product_id_fkey;

ALTER TABLE public.reviews
    ADD CONSTRAINT reviews_user_id_fkey 
        FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE,
    ADD CONSTRAINT reviews_product_id_fkey 
        FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;

-- 7. user_products (FK на users и products)
ALTER TABLE public.user_products 
    DROP CONSTRAINT IF EXISTS user_products_user_id_fkey,
    DROP CONSTRAINT IF EXISTS user_products_product_id_fkey;

ALTER TABLE public.user_products
    ADD CONSTRAINT user_products_user_id_fkey 
        FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE,
    ADD CONSTRAINT user_products_product_id_fkey 
        FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;

