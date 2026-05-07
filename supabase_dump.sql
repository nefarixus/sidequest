-- ============================================================
-- SideQuest — полный дамп для Supabase
-- Запускать целиком в: Supabase → SQL Editor → New query → Run
-- ============================================================

SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SET check_function_bodies = false;
SET client_min_messages = warning;

-- ============================================================
-- ЧАСТЬ 1: СХЕМА ТАБЛИЦ
-- ============================================================

-- favorites
CREATE TABLE IF NOT EXISTS public.favorites (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    product_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);
CREATE SEQUENCE IF NOT EXISTS public.favorites_id_seq START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.favorites_id_seq OWNED BY public.favorites.id;
ALTER TABLE ONLY public.favorites ALTER COLUMN id SET DEFAULT nextval('public.favorites_id_seq'::regclass);

-- migrations
CREATE TABLE IF NOT EXISTS public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);
CREATE SEQUENCE IF NOT EXISTS public.migrations_id_seq AS integer START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;
ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);

-- order_items
CREATE TABLE IF NOT EXISTS public.order_items (
    id bigint NOT NULL,
    order_id bigint NOT NULL,
    product_id bigint NOT NULL,
    price_at_purchase numeric(10,2) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);
CREATE SEQUENCE IF NOT EXISTS public.order_items_id_seq START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.order_items_id_seq OWNED BY public.order_items.id;
ALTER TABLE ONLY public.order_items ALTER COLUMN id SET DEFAULT nextval('public.order_items_id_seq'::regclass);

-- orders
CREATE TABLE IF NOT EXISTS public.orders (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    status character varying(255) NOT NULL,
    total numeric(10,2) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);
CREATE SEQUENCE IF NOT EXISTS public.orders_id_seq START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.orders_id_seq OWNED BY public.orders.id;
ALTER TABLE ONLY public.orders ALTER COLUMN id SET DEFAULT nextval('public.orders_id_seq'::regclass);

-- personal_access_tokens
CREATE TABLE IF NOT EXISTS public.personal_access_tokens (
    id bigint NOT NULL,
    tokenable_type character varying(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name character varying(255) NOT NULL,
    token character varying(64) NOT NULL,
    abilities text,
    last_used_at timestamp(0) without time zone,
    expires_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);
CREATE SEQUENCE IF NOT EXISTS public.personal_access_tokens_id_seq START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.personal_access_tokens_id_seq OWNED BY public.personal_access_tokens.id;
ALTER TABLE ONLY public.personal_access_tokens ALTER COLUMN id SET DEFAULT nextval('public.personal_access_tokens_id_seq'::regclass);

-- products
CREATE TABLE IF NOT EXISTS public.products (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    img character varying(255) NOT NULL,
    description text,
    price numeric(10,2) DEFAULT '0'::numeric NOT NULL,
    rating numeric(3,2) DEFAULT '0'::numeric NOT NULL,
    deleted_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);
CREATE SEQUENCE IF NOT EXISTS public.products_id_seq START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.products_id_seq OWNED BY public.products.id;
ALTER TABLE ONLY public.products ALTER COLUMN id SET DEFAULT nextval('public.products_id_seq'::regclass);

-- reviews
CREATE TABLE IF NOT EXISTS public.reviews (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    product_id bigint NOT NULL,
    rating smallint DEFAULT '5'::smallint NOT NULL,
    body text NOT NULL,
    status character varying(255) DEFAULT 'approved'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT reviews_status_check CHECK (((status)::text = ANY ((ARRAY['pending'::character varying, 'approved'::character varying, 'rejected'::character varying])::text[])))
);
CREATE SEQUENCE IF NOT EXISTS public.reviews_id_seq START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.reviews_id_seq OWNED BY public.reviews.id;
ALTER TABLE ONLY public.reviews ALTER COLUMN id SET DEFAULT nextval('public.reviews_id_seq'::regclass);

-- sessions
CREATE TABLE IF NOT EXISTS public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);

-- user_products
CREATE TABLE IF NOT EXISTS public.user_products (
    user_id bigint NOT NULL,
    product_id bigint NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

-- users
CREATE TABLE IF NOT EXISTS public.users (
    id bigint NOT NULL,
    login character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255),
    role character varying(255) DEFAULT 'user'::character varying NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    vk_id character varying(255),
    CONSTRAINT users_role_check CHECK (((role)::text = ANY ((ARRAY['user'::character varying, 'admin'::character varying])::text[])))
);
CREATE SEQUENCE IF NOT EXISTS public.users_id_seq START WITH 1 INCREMENT BY 1 NO MINVALUE NO MAXVALUE CACHE 1;
ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;
ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);

-- ============================================================
-- ЧАСТЬ 2: PRIMARY KEYS, UNIQUE, INDEXES
-- ============================================================

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_user_id_product_id_unique UNIQUE (user_id, product_id);
ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.personal_access_tokens
    ADD CONSTRAINT personal_access_tokens_token_unique UNIQUE (token);
ALTER TABLE ONLY public.products
    ADD CONSTRAINT products_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_user_id_product_id_unique UNIQUE (user_id, product_id);
ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.user_products
    ADD CONSTRAINT user_products_pkey PRIMARY KEY (user_id, product_id);
ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);
ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_login_unique UNIQUE (login);
ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);
ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_vk_id_unique UNIQUE (vk_id);

CREATE INDEX personal_access_tokens_tokenable_type_tokenable_id_index
    ON public.personal_access_tokens USING btree (tokenable_type, tokenable_id);
CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);
CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);

-- ============================================================
-- ЧАСТЬ 3: ВНЕШНИЕ КЛЮЧИ
-- ============================================================

ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.favorites
    ADD CONSTRAINT favorites_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_order_id_foreign FOREIGN KEY (order_id) REFERENCES public.orders(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.order_items
    ADD CONSTRAINT order_items_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.orders
    ADD CONSTRAINT orders_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.reviews
    ADD CONSTRAINT reviews_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.user_products
    ADD CONSTRAINT user_products_product_id_foreign FOREIGN KEY (product_id) REFERENCES public.products(id) ON DELETE CASCADE;
ALTER TABLE ONLY public.user_products
    ADD CONSTRAINT user_products_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;

-- ============================================================
-- ЧАСТЬ 4: ДАННЫЕ — USERS
-- ============================================================

INSERT INTO public.users (id, login, email, email_verified_at, password, role, remember_token, vk_id, created_at, updated_at) VALUES
(13, 'admin',  'admin@admin.com',   NULL, '$2y$10$3RSHKa8WStFKzaTCdo36H.8fhBenhIWNoPVn6TWoefHp5WvmgrWe2', 'admin', '2bdaviWY7pqC9oAPL8hficX5UIryYt9glwwMI7vktMtqPE7IJjKmmnrw4bSC', NULL, NULL, NULL),
(14, 'test',   'test@test.com',     NULL, '$2y$10$/5sPEUXXpfE/i/N7GOVegecBVDvxnGvtbuFl3KB9jDAf2mc3BoPPm',  'user',  NULL, NULL, NULL, NULL),
(15, 'tester', 'tester@tester.com', NULL, '$2y$10$NtEvGtjBIkz2PheYPKMPeuBXaFsKyeG2a.i3IromZ9yNUaiLxbz2K', 'user',  'qcWfXMJKSnrKtHJPhjer0mf4yuy7n9Q8gsizJlglCd6v13HpnjrH9h5rBe14', NULL, NULL, NULL);

SELECT setval('public.users_id_seq', 15);

-- ============================================================
-- ЧАСТЬ 5: ДАННЫЕ — PRODUCTS
-- ============================================================

INSERT INTO public.products (id, name, img, description, price, rating, deleted_at, created_at, updated_at) VALUES
(1,  'Jolly Match-3',             'Listing_play_for_free.jpg',                                                                      'Классический match-3 в ярком VR-оформлении.',        0.00,   0.00, NULL,                  NULL,                  NULL),
(2,  'Maestro',                   'copy-of-meta_asset_cover_trailer_2560x1440_only.png',                                             'Музыкальное VR-приключение.',                         0.00,   0.00, NULL,                  NULL,                  NULL),
(3,  'BANTER',                    'banter_new_listing_v3_copy-1-1.png',                                                              'Общение и миры в виртуальной реальности.',            0.00,   0.00, NULL,                  NULL,                  NULL),
(4,  'Metacity patrol',           'app-lab-cover-art-landscape_new.png',                                                             'Киберпанк-песочница: районы Metacity.',               349.00, 0.00, NULL,                  NULL,                  NULL),
(5,  'Cave Crave',                '38974446_1776802149753873_1245728995774615929_n.jpg',                                              'Исследование пещер и головоломки.',                   199.00, 0.00, NULL,                  NULL,                  NULL),
(6,  'Oktoberfest',               'oktoberfest-rides-store-cover-square.png',                                                        'Аттракционы и атмосфера Октоберфеста.',               0.00,   0.00, NULL,                  NULL,                  NULL),
(7,  'My Monsters',               'mym_landscape_2560x1440.png',                                                                     'Собери и вырасти своих монстров.',                    0.00,   0.00, NULL,                  NULL,                  NULL),
(8,  'Grit and Valor',            '499307426_1707159933498868_8457147349349778285_n.jpg',                                             'Экшен и тактика в VR.',                               299.00, 0.00, NULL,                  NULL,                  NULL),
(9,  'Frost Survival ВР',         '499617803_2485113945220600_1576221352827465812_n.jpg',                                             'Выживание в морозных условиях.',                      249.00, 0.00, NULL,                  NULL,                  NULL),
(10, 'Arcaxer 2',                 'sidequesta2listingimage.png',                                                                     'Ролевая игра Arcaxer — вторая часть.',                449.00, 0.00, NULL,                  NULL,                  NULL),
(12, 'Assassin''s Creed Shadows', 'EN_EGST_StoreLandscape_2560x1440_2560x1440-35f77ef342bb2d3a3efac25f4fa4d4e0.jfif',               'Приключение во вселенной Assassin''s Creed в VR.',    3999.00,0.00, NULL,                  NULL,                  NULL),
(14, 'test',                      '637cbba0ff102a6fef8d354df73273ad_20260505_151751_5894b4.jpg',                                     'test',                                                1.00,   0.00, '2026-05-07 00:29:38', '2026-05-05 12:17:51', '2026-05-07 00:29:38');

SELECT setval('public.products_id_seq', 14);

-- ============================================================
-- ЧАСТЬ 6: ДАННЫЕ — ORDERS
-- ============================================================

INSERT INTO public.orders (id, user_id, status, total, created_at, updated_at) VALUES
(11, 14, 'paid_test', 199.00,  '2026-04-07 16:27:26', NULL),
(12, 13, 'pending',   199.00,  '2026-04-17 05:23:03', NULL),
(13, 13, 'paid_test', 349.00,  '2026-04-17 05:23:20', NULL),
(14, 13, 'paid_test', 3999.00, '2026-04-17 05:23:57', NULL),
(15, 15, 'paid_test', 349.00,  '2026-04-22 11:44:29', NULL),
(16, 13, 'paid_test', 1.00,    '2026-05-05 12:18:07', '2026-05-05 12:18:07'),
(17, 15, 'paid_test', 199.00,  '2026-05-05 12:46:26', '2026-05-05 12:46:26');

SELECT setval('public.orders_id_seq', 17);

-- ============================================================
-- ЧАСТЬ 7: ДАННЫЕ — ORDER_ITEMS
-- ============================================================

INSERT INTO public.order_items (id, order_id, product_id, price_at_purchase, created_at, updated_at) VALUES
(11, 11, 5,  199.00,  NULL,                  NULL),
(12, 12, 5,  199.00,  NULL,                  NULL),
(13, 13, 4,  349.00,  NULL,                  NULL),
(14, 14, 12, 3999.00, NULL,                  NULL),
(15, 15, 4,  349.00,  NULL,                  NULL),
(16, 16, 14, 1.00,    '2026-05-05 12:18:07', '2026-05-05 12:18:07'),
(17, 17, 5,  199.00,  '2026-05-05 12:46:26', '2026-05-05 12:46:26');

SELECT setval('public.order_items_id_seq', 17);

-- ============================================================
-- ЧАСТЬ 8: ДАННЫЕ — USER_PRODUCTS (библиотека)
-- ============================================================

INSERT INTO public.user_products (user_id, product_id, created_at, updated_at) VALUES
(13, 2,  '2026-04-17 05:23:12', NULL),
(13, 4,  '2026-04-17 05:23:21', NULL),
(13, 12, '2026-04-17 05:23:57', NULL),
(13, 14, '2026-05-05 12:18:07', '2026-05-05 12:18:07'),
(14, 3,  '2026-04-07 16:27:18', NULL),
(14, 5,  '2026-04-07 16:27:27', NULL),
(15, 3,  '2026-04-22 11:44:27', NULL),
(15, 4,  '2026-04-22 11:44:30', NULL),
(15, 5,  '2026-05-05 12:46:26', '2026-05-05 12:46:26');

-- ============================================================
-- ЧАСТЬ 9: ДАННЫЕ — MIGRATIONS (нужно Laravel)
-- ============================================================

INSERT INTO public.migrations (id, migration, batch) VALUES
(1,  '2019_12_14_000001_create_personal_access_tokens_table', 1),
(2,  '2024_05_04_123456_create_users_table',                  1),
(3,  '2024_05_04_123457_create_products_table',               1),
(4,  '2024_05_04_123458_create_user_products_table',          1),
(5,  '2024_05_04_123460_create_orders_table',                 1),
(6,  '2024_05_04_123461_create_order_items_table',            1),
(7,  '2026_05_07_034230_create_reviews_table',                1),
(8,  '2026_05_07_034231_add_vk_id_to_users_table',            1),
(9,  '2026_05_07_034231_create_favorites_table',              1),
(10, 'create_sessions_table',                                 1);

SELECT setval('public.migrations_id_seq', 10);
