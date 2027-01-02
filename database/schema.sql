-- Foto Express Ushuaia: estructura de la base (MySQL 5.7+ / 8, utf8mb4).
-- Los importes son pesos enteros.

SET NAMES utf8mb4;

CREATE TABLE settings (
  name  VARCHAR(60) NOT NULL PRIMARY KEY,
  value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(80)  NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('superadmin','admin') NOT NULL DEFAULT 'admin',
  permissions   VARCHAR(255) NOT NULL DEFAULT '',   -- accesos de un admin, ver src/Services/Permission.php
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  first_name    VARCHAR(80)  NOT NULL,
  last_name     VARCHAR(80)  NOT NULL,
  phone         VARCHAR(40)  NOT NULL,
  dni           VARCHAR(8)   NOT NULL DEFAULT '',
  address       VARCHAR(190) NOT NULL DEFAULT '',
  city          VARCHAR(120) NOT NULL DEFAULT '',
  zip           VARCHAR(4)   NOT NULL DEFAULT '',
  province      VARCHAR(60)  NOT NULL DEFAULT '',
  wants_promos  TINYINT(1)   NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Enlaces para crear una contraseña nueva. Se guarda solo el hash del token.
CREATE TABLE password_resets (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  token_hash  CHAR(64) NOT NULL UNIQUE,
  expires_at  DATETIME NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Freno a los abusos: ingresos fallidos, subidas, consultas y pedidos por origen.
CREATE TABLE throttle_hits (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket     CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY bucket_date (bucket, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug     VARCHAR(80)  NOT NULL UNIQUE,
  name     VARCHAR(80)  NOT NULL,
  intro    VARCHAR(255) NOT NULL DEFAULT '',
  position INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- kind: 'print' es un tamaño de copia (usa el configurador de /revelar); 'item' es el resto.
-- window_*: tamaño de la imagen en las fotos con marco (Polaroid, Fuji Instant); 0 es sin marco.
-- pack_size: se vende de a esa cantidad de copias; price es siempre el de una copia.
-- photo_mode: 'none' no lleva fotos; 'each' una foto por unidad; 'fixed' lleva photos_per_unit.
CREATE TABLE products (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id         INT UNSIGNED NOT NULL,
  kind                ENUM('print','item') NOT NULL DEFAULT 'item',
  slug                VARCHAR(120) NOT NULL UNIQUE,
  name                VARCHAR(120) NOT NULL,
  price               INT UNSIGNED NOT NULL,
  description         TEXT NOT NULL,
  specs               TEXT NOT NULL,
  ready_hours         INT UNSIGNED NOT NULL DEFAULT 0,
  position            INT NOT NULL DEFAULT 0,
  is_active           TINYINT(1) NOT NULL DEFAULT 1,
  photo_mode          ENUM('none','each','fixed') NOT NULL DEFAULT 'none',
  photos_per_unit     INT UNSIGNED NOT NULL DEFAULT 0,
  option_label        VARCHAR(40) NOT NULL DEFAULT '',
  width_cm            DECIMAL(5,1) NOT NULL DEFAULT 0,
  height_cm           DECIMAL(5,1) NOT NULL DEFAULT 0,
  window_width_cm     DECIMAL(5,1) NOT NULL DEFAULT 0,
  window_height_cm    DECIMAL(5,1) NOT NULL DEFAULT 0,
  pack_size           TINYINT UNSIGNED NOT NULL DEFAULT 1,
  is_lustre_only      TINYINT(1) NOT NULL DEFAULT 0,
  has_volume_discount TINYINT(1) NOT NULL DEFAULT 0,
  skips_minimum       TINYINT(1) NOT NULL DEFAULT 0,
  note_label          VARCHAR(60) NOT NULL DEFAULT '',   -- texto que escribe el cliente; vacío, no se pide
  created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  path       VARCHAR(190) NOT NULL,
  position   INT NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- price NULL: la opción cuesta lo mismo que el producto.
CREATE TABLE product_options (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  label      VARCHAR(60) NOT NULL,
  price      INT UNSIGNED NULL,
  position   INT NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE volume_discounts (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  min_qty INT UNSIGNED NOT NULL UNIQUE,
  percent TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE coupons (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code       VARCHAR(30) NOT NULL UNIQUE,
  percent    TINYINT UNSIGNED NOT NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  expires_on DATE NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Envío con precio fijo por rango de código postal.
CREATE TABLE shipping_zones (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name      VARCHAR(80)  NOT NULL,
  detail    VARCHAR(190) NOT NULL DEFAULT '',
  price     INT UNSIGNED NOT NULL,
  zip_from  SMALLINT UNSIGNED NOT NULL,
  zip_to    SMALLINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  position  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE faqs (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic     ENUM('pedido','pago','envio','calidad') NOT NULL,
  question  VARCHAR(190) NOT NULL,
  answer    TEXT NOT NULL,
  on_home   TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  position  INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(120) NOT NULL,
  email        VARCHAR(190) NOT NULL,
  phone        VARCHAR(40)  NOT NULL DEFAULT '',
  reason       VARCHAR(20)  NOT NULL,
  order_number VARCHAR(20)  NOT NULL DEFAULT '',
  body         TEXT NOT NULL,
  is_read      TINYINT(1) NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- El pedido guarda una copia de datos y precios: si después cambia el catálogo, no se altera.
CREATE TABLE orders (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token              CHAR(32) NOT NULL UNIQUE,
  customer_id        INT UNSIGNED NULL,
  status             ENUM('pago','produccion','listo','enviado','entregado','cancelado') NOT NULL,
  payment_method     ENUM('transferencia','local','mercadopago') NOT NULL,
  first_name         VARCHAR(80)  NOT NULL,
  last_name          VARCHAR(80)  NOT NULL,
  dni                VARCHAR(8)   NOT NULL,
  phone              VARCHAR(40)  NOT NULL,
  email              VARCHAR(190) NOT NULL DEFAULT '',
  is_pickup          TINYINT(1)   NOT NULL,
  shipping_name      VARCHAR(80)  NOT NULL,
  address            VARCHAR(190) NOT NULL DEFAULT '',
  city               VARCHAR(120) NOT NULL DEFAULT '',
  zip                VARCHAR(4)   NOT NULL DEFAULT '',
  province           VARCHAR(60)  NOT NULL DEFAULT '',
  is_urgent          TINYINT(1)   NOT NULL DEFAULT 0,
  ready_hours        INT UNSIGNED NOT NULL DEFAULT 0,
  subtotal           INT UNSIGNED NOT NULL,
  volume_discount    INT UNSIGNED NOT NULL DEFAULT 0,
  coupon_code        VARCHAR(30)  NOT NULL DEFAULT '',
  coupon_discount    INT UNSIGNED NOT NULL DEFAULT 0,
  minimum_adjustment INT UNSIGNED NOT NULL DEFAULT 0,
  shipping_cost      INT UNSIGNED NOT NULL DEFAULT 0,
  urgent_cost        INT UNSIGNED NOT NULL DEFAULT 0,
  payment_fee        INT UNSIGNED NOT NULL DEFAULT 0,
  total              INT UNSIGNED NOT NULL,
  internal_note      TEXT NOT NULL,
  printed_at         DATETIME NULL,
  paid_at            DATETIME NULL,
  paid_by            INT UNSIGNED NULL,   -- cuenta del panel que confirmó el pago
  reminded_at        DATETIME NULL,       -- cuándo se avisó que sigue sin pagar
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY status_date (status, created_at),
  KEY paid (paid_at),
  KEY customer (customer_id),
  FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL,
  FOREIGN KEY (paid_by) REFERENCES admins (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  name       VARCHAR(120) NOT NULL,
  details    VARCHAR(190) NOT NULL DEFAULT '',
  image      VARCHAR(190) NOT NULL DEFAULT '',
  quantity   INT UNSIGNED NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  discount   INT UNSIGNED NOT NULL DEFAULT 0,
  total      INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fotos originales en storage/photos. Sin order_item_id están en un carrito y vencen solas.
CREATE TABLE photos (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token         CHAR(32) NOT NULL UNIQUE,
  order_item_id INT UNSIGNED NULL,
  original_name VARCHAR(190) NOT NULL,
  path          VARCHAR(190) NOT NULL,
  has_thumb     TINYINT(1) NOT NULL DEFAULT 0,
  size_bytes    INT UNSIGNED NOT NULL,
  copies        INT UNSIGNED NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY loose (order_item_id, created_at),
  FOREIGN KEY (order_item_id) REFERENCES order_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permiso del dueño para cobrar en su cuenta de Mercado Pago. Una sola fila; los permisos van cifrados.
CREATE TABLE mercadopago_account (
  id             TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  user_id        VARCHAR(30) NOT NULL,
  nickname       VARCHAR(80) NOT NULL DEFAULT '',
  access_token   TEXT NOT NULL,
  refresh_token  TEXT NOT NULL,
  expires_at     DATETIME NOT NULL,
  renew_tried_at DATETIME NULL,
  renew_failed   TINYINT(1) NOT NULL DEFAULT 0,
  connected_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cobros de Mercado Pago: uno por cada intento de pagar un pedido. El id es el de Mercado Pago.
-- is_applied: este cobro es el que dejó pago el pedido. review: lo que hay que resolver a mano (MercadoPagoPayments::REVIEWS).
CREATE TABLE mercadopago_orders (
  id            VARCHAR(60) NOT NULL PRIMARY KEY,
  order_id      INT UNSIGNED NOT NULL,
  attempt       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  amount        INT UNSIGNED NOT NULL,
  status        VARCHAR(30) NOT NULL,
  status_detail VARCHAR(60) NOT NULL DEFAULT '',
  payment       TEXT NULL,
  checkout_url  VARCHAR(500) NOT NULL,
  is_applied    TINYINT(1) NOT NULL DEFAULT 0,
  review        VARCHAR(20) NOT NULL DEFAULT '',
  reviewed_at   DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  checked_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY order_attempt (order_id, attempt),
  KEY status_date (status, created_at),
  FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
