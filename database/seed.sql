-- Datos iniciales. Tamaños, precios y copias de foto a foto: los del local (diciembre de 2026).
-- En cero hasta que el local los defina: fotos carnet y las dos zonas de envío.


SET NAMES utf8mb4;

INSERT INTO categories (id, slug, name, intro, position) VALUES
  (1, 'fotos', 'Fotos', 'Impresas en papel fotográfico, de 5×7 a ampliaciones de 40×60.', 1);

INSERT INTO products (category_id, kind, slug, name, price, pack_size, position, width_cm, height_cm, window_width_cm, window_height_cm, is_lustre_only, has_volume_discount, photo_mode, description, specs) VALUES
  (1, 'print', '10x15', '10×15',               2500,  1, 1,  10,  15,  0,   0,   0, 1, 'each', '', ''),
  (1, 'print', '13x18', '13×18',               3000,  1, 2,  13,  18,  0,   0,   0, 1, 'each', '', ''),
  (1, 'print', '15x21', '15×21',               5000,  1, 3,  15,  21,  0,   0,   0, 1, 'each', '', ''),
  (1, 'print', '20x30', '20×30',               10000, 1, 4,  20,  30,  0,   0,   0, 1, 'each', '', ''),
  (1, 'print', '30x40', '30×40',               20000, 1, 5,  30,  40,  0,   0,   1, 1, 'each', '', ''),
  (1, 'print', '40x60', '40×60',               35000, 1, 6,  40,  60,  0,   0,   1, 1, 'each', '', ''),
  (1, 'print', '9x13', '9×13',                 2000,  2, 7,  9,   13,  0,   0,   1, 1, 'each', '', ''),
  (1, 'print', '7x10', '7×10',                 1500,  2, 8,  7,   10,  0,   0,   1, 1, 'each', '', ''),
  (1, 'print', '5x7', '5×7',                   1000,  4, 9,  5,   7,   0,   0,   1, 1, 'each', '', ''),
  (1, 'print', 'polaroid', 'Polaroid',         3000,  2, 10, 8.8, 10,  8,   8,   1, 1, 'each', '', ''),
  (1, 'print', 'fuji-instant', 'Fuji Instant', 2000,  2, 11, 5.4, 8.5, 4.6, 6.4, 1, 1, 'each', '', '');

INSERT INTO products (category_id, slug, name, price, position, photo_mode, has_volume_discount, option_label, description, specs) VALUES
  (1, 'copia-de-foto-a-foto', 'Copia de foto a foto', 5000, 12, 'none', 1, 'Tamaño', 'Traé tu foto en papel a la sucursal y la copiamos en el tamaño que elijas.', 'Tamaños: 10×15, 13×18, 15×21 y 20×30'),
  (1, 'fotos-carnet', 'Fotos carnet y pasaporte', 0, 13, 'each', 0, 'Para', 'También para legajos militares.', '');

INSERT INTO product_images (product_id, path)
SELECT id, CONCAT('assets/img/productos/', IF(kind = 'print', 'foto-', ''), IF(slug = 'copia-de-foto-a-foto', 'foto-a-foto', slug), '.jpg') FROM products;

INSERT INTO product_options (product_id, label, position)
SELECT p.id, o.label, o.position FROM products p JOIN (
  SELECT 'Carnet' label, 1 position
  UNION ALL SELECT 'Pasaporte', 2
  UNION ALL SELECT 'Legajo militar', 3
) o WHERE p.slug = 'fotos-carnet';

INSERT INTO product_options (product_id, label, price, position)
SELECT p.id, o.label, o.price, o.position FROM products p JOIN (
  SELECT '10×15' label, 5000 price, 1 position
  UNION ALL SELECT '13×18', 12000, 2
  UNION ALL SELECT '15×21', 15000, 3
  UNION ALL SELECT '20×30', 20000, 4
) o WHERE p.slug = 'copia-de-foto-a-foto';

INSERT INTO volume_discounts (min_qty, percent) VALUES (10, 15);

INSERT INTO shipping_zones (name, price, zip_from, zip_to, position) VALUES
  ('Tolhuin', 0, 9412, 9412, 1),
  ('Río Grande', 0, 9420, 9420, 2);

INSERT INTO faqs (topic, question, answer, on_home, position) VALUES
  ('pedido', '¿Cómo hago un pedido?', 'Elegí el tamaño, subí tus fotos, elegí papel y borde, y confirmá. Una vez abonado, lo imprimimos y te avisamos cuando está listo. Si no podés subir las fotos desde la web, escribinos por WhatsApp.', 0, 1),
  ('pedido', '¿Cuánto tardan en estar listas?', 'Normalmente en 20 o 30 minutos. Si son más de 50 fotos, 1 hora. Si son más de 100, de un día para el otro.', 1, 2),
  ('pedido', '¿Hay una compra mínima?', 'Sí, de {compra_minima}. Si tu pedido suma menos, se cobra igual el mínimo. El carrito te avisa cuánto te falta.', 1, 3),
  ('pedido', '¿Puedo cancelar mi pedido?', 'Sí, siempre que todavía no haya empezado la impresión. Escribinos por WhatsApp con el número de pedido.', 0, 4),
  ('pago', '¿Cómo puedo pagar?', 'Por transferencia, o en la sucursal con tarjeta de crédito, débito o efectivo. Imprimimos tus fotos una vez abonadas.', 1, 5),
  ('pago', '¿Cómo funciona el descuento por cantidad?', 'A partir de 10 fotos de un mismo tamaño y tipo de papel pagás 15% menos. Se aplica solo en el carrito.', 1, 6),
  ('pago', '¿Cómo uso un cupón?', 'En el carrito, escribí el código en Cupón de descuento y tocá Aplicar. El descuento se ve en el total antes de pagar.', 0, 7),
  ('envio', '¿Dónde las retiro?', 'En nuestro local de {direccion}, {horario}.', 1, 8),
  ('envio', '¿Hacen envíos?', 'Sí, a Tolhuin y Río Grande. En el carrito, con tu código postal, ves el costo.', 0, 8),
  ('envio', '¿Qué pasa si mi pedido tiene un defecto?', 'Escribinos por WhatsApp con el número de pedido y fotos del problema. Si el error es nuestro, lo solucionamos sin costo.', 0, 9),
  ('calidad', '¿Revisan las fotos antes de imprimirlas?', 'Sí. Ajustamos cada foto en luz, color y encuadre, una por una, antes de imprimirla.', 0, 10),
  ('calidad', '¿Brillo o lustre?', 'El lustre refleja menos la luz y marca menos las huellas: es el papel con el que trabajamos siempre. El brillo tiene colores más intensos y se puede elegir de 10×15 a 20×30.', 1, 11),
  ('calidad', '¿Hasta qué tamaño puedo imprimir mi foto?', 'Depende de la resolución. Una foto de WhatsApp común sale bien en 10×15 y una de la cámara del celular, hasta 30×40 o más.', 0, 12),
  ('calidad', '¿Por qué el color se ve distinto que en mi pantalla?', 'Cada pantalla muestra los colores a su manera, y muchas no están calibradas. Por eso la foto impresa puede verse un poco distinta de como la ves en el celular o en la compu.', 0, 13);
