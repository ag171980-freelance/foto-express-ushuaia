-- Datos iniciales. Tamaños, precios y condiciones: los del local (diciembre de 2026).
-- Las zonas de envío quedan apagadas y en cero: el local todavía no hace envíos.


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

INSERT INTO products (category_id, slug, name, price, position, photo_mode, ready_hours, has_volume_discount, option_label, description, specs) VALUES
  (1, 'copia-de-foto-a-foto', 'Copia de foto a foto', 5000, 12, 'none', 24, 1, 'Tamaño', 'Traé la foto original en papel a la sucursal y la copiamos en el tamaño que elijas.\nNo hacemos copias de fotos sacadas con el celular ni de fotos con derechos de autor.', 'Tamaños: 10×15, 13×18, 15×21 y 20×30'),
  (1, 'fotos-carnet', 'Fotos carnet y pasaporte', 8000, 13, 'none', 0, 0, 'Qué te llevás', 'Las sacamos en el local, en el acto y sin turno.\nPara el pasaporte, traé los requisitos que pide el país al que viajás: la medida, el color de fondo y cuánto tiene que ocupar la cara.\nPara el legajo militar, te mandamos el archivo digital como lo pide cada institución.\n¿Es para una escuela, un club u otra institución que solo necesita la imagen, o no podés acercarte por una discapacidad o movilidad reducida? Escribinos por WhatsApp.', 'Medidas: 3×3, 4×4, 5×5 y otras\nFondo: Blanco, gris, celeste o rojo');

INSERT INTO product_images (product_id, path)
SELECT id, CONCAT('assets/img/productos/', IF(kind = 'print', 'foto-', ''), IF(slug = 'copia-de-foto-a-foto', 'foto-a-foto', slug), '.jpg') FROM products;

INSERT INTO product_options (product_id, label, price, position)
SELECT p.id, o.label, o.price, o.position FROM products p JOIN (
  SELECT '4 fotos' label, 8000 price, 1 position
  UNION ALL SELECT '4 fotos y archivo digital', 16000, 2
  UNION ALL SELECT 'Solo archivo digital', 8000, 3
  UNION ALL SELECT 'Legajo militar: 2 fotos y archivo digital', 20000, 4
) o WHERE p.slug = 'fotos-carnet';

INSERT INTO product_options (product_id, label, price, position)
SELECT p.id, o.label, o.price, o.position FROM products p JOIN (
  SELECT '10×15' label, 5000 price, 1 position
  UNION ALL SELECT '13×18', 12000, 2
  UNION ALL SELECT '15×21', 15000, 3
  UNION ALL SELECT '20×30', 20000, 4
) o WHERE p.slug = 'copia-de-foto-a-foto';

INSERT INTO product_images (product_id, path, position)
SELECT id, 'assets/img/productos/fotos-legajo.jpg', 1 FROM products WHERE slug = 'fotos-carnet';

-- Con imágenes de ejemplo hasta que el local mande las fotos.
INSERT INTO categories (slug, name, intro, position) VALUES
  ('albumes-y-portarretratos', 'Álbumes y portarretratos', 'Para guardar y mostrar tus fotos impresas.', 2);

INSERT INTO products (category_id, slug, name, price, position, is_active, option_label, description, specs)
SELECT id, 'album-para-fotos', 'Álbum para fotos', 10000, 1, 1, 'Medida y capacidad', 'Elegí la medida de tus copias y cuántas fotos querés guardar.\nHay distintos colores y modelos. Escribinos por WhatsApp y te contamos cuáles tenemos.', '' FROM categories WHERE slug = 'albumes-y-portarretratos';
INSERT INTO product_options (product_id, label, price, position)
SELECT p.id, o.label, o.price, o.position FROM products p JOIN (
  SELECT '10×15, 100 fotos' label, 10000 price, 1 position
  UNION ALL SELECT '10×15, 200 fotos', 15000, 2
  UNION ALL SELECT '10×15, 300 fotos', 25000, 3
  UNION ALL SELECT '13×18, 100 fotos', 12500, 4
  UNION ALL SELECT '13×18, 200 fotos', 20000, 5
  UNION ALL SELECT '15×21, 100 fotos', 15000, 6
) o WHERE p.slug = 'album-para-fotos';

INSERT INTO products (category_id, slug, name, price, position, is_active, option_label, description, specs)
SELECT id, 'portarretrato', 'Portarretrato', 10000, 2, 1, 'Medida de la foto', 'Para fotos impresas de 10×15 a 40×60.\nHay distintos colores y modelos. Escribinos por WhatsApp y te contamos cuáles tenemos.', '' FROM categories WHERE slug = 'albumes-y-portarretratos';
INSERT INTO product_options (product_id, label, price, position)
SELECT p.id, o.label, o.price, o.position FROM products p JOIN (
  SELECT '10×15' label, 10000 price, 1 position
  UNION ALL SELECT '13×18', 12000, 2
  UNION ALL SELECT '15×21', 15000, 3
  UNION ALL SELECT '20×30', 17000, 4
  UNION ALL SELECT '30×40', 22000, 5
  UNION ALL SELECT '40×60', 35000, 6
) o WHERE p.slug = 'portarretrato';

INSERT INTO categories (slug, name, intro, position) VALUES ('tazas', 'Tazas', 'Personalizadas con tu foto.', 3);
INSERT INTO products (category_id, slug, name, price, position, photo_mode, ready_hours, option_label, note_label, description, specs)
SELECT id, 'taza-personalizada', 'Taza personalizada', 10000, 1, 'each', 24, 'Modelo', 'Frase', 'Con tu foto y la frase que quieras.\nAntes de hacerla ves el diseño y lo aprobás. Está lista de un día para el otro.\nLa taza mágica es negra: el diseño aparece con el calor.', '' FROM categories WHERE slug = 'tazas';
INSERT INTO product_options (product_id, label, price, position)
SELECT p.id, o.label, o.price, o.position FROM products p JOIN (
  SELECT 'Blanca' label, 10000 price, 1 position
  UNION ALL SELECT 'Mágica negra', 14000, 2
) o WHERE p.slug = 'taza-personalizada';

INSERT INTO product_images (product_id, path)
SELECT id, CONCAT('assets/img/productos/', slug, '.jpg') FROM products WHERE slug IN ('album-para-fotos', 'portarretrato', 'taza-personalizada');

UPDATE products SET skips_minimum = 1 WHERE slug = 'fotos-carnet';

INSERT INTO volume_discounts (min_qty, percent) VALUES (10, 15);

INSERT INTO shipping_zones (name, price, zip_from, zip_to, is_active, position) VALUES
  ('Tolhuin', 0, 9412, 9412, 0, 1),
  ('Río Grande', 0, 9420, 9420, 0, 2);

INSERT INTO faqs (topic, question, answer, on_home, position) VALUES
  ('pedido', '¿Cómo hago un pedido?', 'Elegí el tamaño, subí tus fotos, elegí papel y borde, y confirmá. Una vez abonado, lo imprimimos y te avisamos cuando está listo. Si no podés subir las fotos desde la web, escribinos por WhatsApp.', 0, 1),
  ('pedido', '¿Cuánto tardan en estar listas?', 'Normalmente en 20 o 30 minutos. Si son más de 50 fotos, 1 hora. Si son más de 100, de un día para el otro.', 1, 2),
  ('pedido', '¿Hay una compra mínima?', 'Sí, de {compra_minima}. Si tu pedido suma menos, se cobra igual el mínimo. El carrito te avisa cuánto te falta. Las fotos carnet y pasaporte van aparte: no tienen mínimo ni suman para alcanzarlo.', 1, 3),
  ('pedido', '¿Puedo cancelar mi pedido?', 'Sí, siempre que todavía no haya empezado la impresión. Escribinos por WhatsApp con el número de pedido.', 0, 4),
  ('pago', '¿Cómo puedo pagar?', 'Por transferencia, o en la sucursal con tarjeta de crédito, débito o efectivo. Imprimimos tus fotos una vez abonadas.', 1, 5),
  ('pago', '¿Cómo funciona el descuento por cantidad?', 'A partir de 10 fotos de un mismo tamaño y tipo de papel pagás 15% menos. Se aplica solo en el carrito.', 1, 6),
  ('pago', '¿Cómo uso un cupón?', 'En el carrito, escribí el código en Cupón de descuento y tocá Aplicar. El descuento se ve en el total antes de pagar.', 0, 7),
  ('envio', '¿Dónde las retiro?', 'En nuestro local de {direccion}, {horario}.', 1, 8),
  ('envio', '¿Hacen envíos?', 'Por ahora no. Los pedidos se retiran en nuestro local de {direccion}.', 0, 8),
  ('envio', '¿Qué pasa si mi pedido tiene un defecto?', 'Escribinos por WhatsApp dentro de las 72 horas de haber retirado tu pedido, con el número y fotos del problema. Si el error es nuestro, volvemos a imprimir tus fotos sin costo. Una vez impresas, no devolvemos el dinero.', 0, 9),
  ('calidad', '¿Revisan las fotos antes de imprimirlas?', 'Sí. Ajustamos cada foto en luz, color y encuadre, una por una, antes de imprimirla. También te avisamos si hay fotos repetidas o alguna que no conviene imprimir.', 0, 10),
  ('calidad', '¿Brillo o lustre?', 'El lustre refleja menos la luz y marca menos las huellas: es el papel con el que trabajamos siempre. El brillo tiene colores más intensos y se puede elegir de 10×15 a 20×30.', 1, 11),
  ('calidad', '¿Hasta qué tamaño puedo imprimir mi foto?', 'Depende de la resolución. Una foto de WhatsApp común sale bien en 10×15 y una de la cámara del celular, hasta 30×40 o más.', 0, 12),
  ('calidad', '¿Por qué el color se ve distinto que en mi pantalla?', 'Cada pantalla muestra los colores a su manera, y muchas no están calibradas. Por eso la foto impresa puede verse un poco distinta de como la ves en el celular o en la compu.', 0, 13),
  ('pedido', '¿Cómo son las fotos carnet y pasaporte?', 'Las sacamos en el local, en el acto y sin turno. Si son para el pasaporte, traé los requisitos que pide el país al que viajás.', 0, 14),
  ('pedido', '¿Puedo mandar mi foto para un carnet?', 'Solo si es para una institución que únicamente necesita la imagen, como una escuela, un jardín, una universidad o un club, o si no podés acercarte por una discapacidad o movilidad reducida. En ese caso también podemos ir a tu casa. Escribinos por WhatsApp: la foto la tienen que aprobar nuestros profesionales y no sirve la foto de otra foto.', 0, 15),
  ('calidad', '¿Puedo elegir el encuadre?', 'Sí. Si no nos decís nada, usamos nuestro criterio. Si necesitás un encuadre en particular, o la foto en vertical u horizontal, avisanos por WhatsApp antes de que la imprimamos. Si querés un cambio con la foto ya impresa, la copia nueva se paga.', 0, 16),
  ('calidad', '¿Puedo ver una muestra antes de imprimir todo?', 'Sí, si vas a imprimir muchas fotos. Te hacemos una muestra sin cargo para que veas cómo salen. Escribinos por WhatsApp antes de hacer el pedido.', 0, 17),
  ('calidad', 'Soy fotógrafo profesional, ¿retocan mis fotos?', 'No. Las imprimimos tal como las mandás. Antes te ofrecemos una muestra sin cargo para que veas el resultado. Avisanos por WhatsApp que son fotos profesionales.', 0, 18);
