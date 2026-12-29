-- Datos iniciales. Los precios, tiempos y productos son los de la demo:
-- hay que reemplazarlos desde el panel por los del local.

SET NAMES utf8mb4;

INSERT INTO categories (id, slug, name, intro, position) VALUES
  (1, 'revelado', 'Revelado', 'Copias en papel fotográfico, de 9×13 a ampliaciones de 50×70.', 1),
  (2, 'albumes', 'Álbumes', 'Para guardar tus fotos reveladas.', 2),
  (3, 'portarretratos', 'Porta Retratos', 'Marcos y formas de colgar tus fotos.', 3),
  (4, 'varios', 'Varios', 'Imanes, pines y regalos con tu foto.', 4);

INSERT INTO products (category_id, kind, slug, name, price, ready_hours, position, width_cm, height_cm, is_polaroid, is_matte_only, has_volume_discount, photo_mode, description, specs) VALUES
  (1, 'print', '9x13',  '9×13',          900,   24, 3, 9,  13, 0, 0, 1, 'each', '', ''),
  (1, 'print', '9x13p', '9×13 Polaroid', 1000,  24, 4, 9,  13, 1, 0, 1, 'each', '', ''),
  (1, 'print', '10x15', '10×15',         1000,  24, 1, 10, 15, 0, 0, 1, 'each', '', ''),
  (1, 'print', '13x18', '13×18',         1400,  24, 2, 13, 18, 0, 0, 1, 'each', '', ''),
  (1, 'print', '15x21', '15×21',         2300,  24, 5, 15, 21, 0, 0, 1, 'each', '', ''),
  (1, 'print', '20x25', '20×25',         3500,  24, 7, 20, 25, 0, 0, 0, 'each', '', ''),
  (1, 'print', '20x30', '20×30',         3800,  24, 6, 20, 30, 0, 0, 0, 'each', '', ''),
  (1, 'print', '30x45', '30×45',         15000, 72, 8, 30, 45, 0, 1, 0, 'each', '', ''),
  (1, 'print', '40x50', '40×50',         19500, 72, 9, 40, 50, 0, 1, 0, 'each', '', '');

INSERT INTO products (category_id, slug, name, price, ready_hours, position, photo_mode, photos_per_unit, option_label, description, specs) VALUES
  (1, 'revelado-50x70', 'Ampliación 50×70', 27000, 72, 10, 'each', 0, '', 'Ampliación en papel fotográfico mate, para enmarcar o montar.\nRevisamos la resolución antes de imprimir y te avisamos si la foto no da para ese tamaño.', 'Medida: 50 × 70 cm\nPapel: Fotográfico, solo mate'),
  (1, 'fotos-carnet-4x4', 'Fotos carnet 4×4', 9500, 24, 11, 'each', 0, '', 'Foto 4×4 para documento, carnet, CV o trámites.\nMandanos una foto de frente, con fondo claro, y la recortamos a medida.', 'Medida: 4 × 4 cm'),
  (2, 'album-10x15-200-fotos', 'Álbum 10×15 para 200 fotos', 15000, 0, 1, 'none', 0, 'Color', 'Álbum con bolsillos para 200 fotos de 10×15.\nLas fotos se cambian de lugar sin pegar nada.', 'Medida de foto: 10 × 15 cm\nCapacidad: 200 fotos\nHojas: Con bolsillos transparentes'),
  (2, 'album-15x21-100-fotos', 'Álbum 15×21 para 100 fotos', 15000, 0, 2, 'none', 0, 'Color', 'Álbum con bolsillos para 100 fotos de 15×21.\nPensado para viajes, cumpleaños y casamientos.', 'Medida de foto: 15 × 21 cm\nCapacidad: 100 fotos\nHojas: Con bolsillos transparentes'),
  (2, 'album-autoadhesivo', 'Álbum autoadhesivo', 45000, 0, 3, 'none', 0, '', 'Hojas autoadhesivas para combinar fotos de distintos tamaños.\nLevantás el film, acomodás las fotos y lo volvés a bajar.', 'Hoja: 33 × 21 cm\nPáginas: 60\nHojas: Autoadhesivas con film'),
  (3, 'porta-retrato-10x15-marco-fino', 'Porta Retrato 10×15 marco fino', 4000, 0, 1, 'none', 0, 'Color', 'Marco fino para una foto de 10×15.\nSe apoya o se cuelga, en horizontal o vertical.', 'Medida de foto: 10 × 15 cm\nFrente: Vidrio'),
  (3, 'porta-retrato-13x18-marco-fino', 'Porta Retrato 13×18 marco fino', 5000, 0, 2, 'none', 0, 'Color', 'Marco fino para una foto de 13×18.\nSe apoya o se cuelga, en horizontal o vertical.', 'Medida de foto: 13 × 18 cm\nFrente: Vidrio'),
  (3, 'porta-retrato-15x21-paspartu', 'Porta Retrato 15×21 con paspartú', 12000, 0, 3, 'none', 0, 'Color', 'Marco con paspartú, para una foto de 15×21.\nEl borde interior separa la foto del marco y la hace lucir más grande.', 'Medida de foto: 15 × 21 cm\nFrente: Vidrio\nPaspartú: Blanco'),
  (3, 'porta-retrato-20x30-madera', 'Porta Retrato 20×30 madera', 18000, 0, 4, 'none', 0, 'Color', 'Marco de madera para una foto de 20×30.\nListo para colgar.', 'Medida de foto: 20 × 30 cm\nMarco: Madera\nFrente: Vidrio'),
  (3, 'guirnalda-con-broches', 'Guirnalda con broches de madera', 9000, 0, 5, 'none', 0, '', 'Dos metros de hilo con 10 broches de madera para colgar tus fotos.\nLas fotos se piden aparte, en Revelado.', 'Largo: 2 m\nBroches: 10, de madera'),
  (3, 'foto-en-bastidor', 'Foto montada en bastidor', 20000, 72, 6, 'each', 0, '', 'Tu foto montada sobre un bastidor de madera, lista para colgar.\nNo necesita marco ni vidrio.', 'Medida: 30 × 30 cm\nBase: Bastidor de madera'),
  (4, 'iman-10x15', 'Foto imán 10×15', 4000, 24, 1, 'each', 0, '', 'Tu foto de 10×15 con imán en el dorso, para la heladera.', 'Medida: 10 × 15 cm\nDorso: Imán completo'),
  (4, 'iman-9x13-polaroid', 'Foto imán 9×13 Polaroid', 4000, 24, 2, 'each', 0, '', 'Foto con marco estilo Polaroid e imán en el dorso.', 'Medida: 9 × 13 cm\nDorso: Imán completo'),
  (4, '2-tiras-mini-fotos', '2 tiras de mini fotos 5×15', 9500, 24, 3, 'fixed', 3, '', 'Dos tiras iguales con tres mini fotos, como las de cabina.\nSirven de señalador o de souvenir.', 'Medida: 5 × 15 cm cada tira\nFotos: 3 por tira'),
  (4, 'pin-5-5cm', 'Pin de 5,5 cm', 9500, 24, 4, 'each', 0, '', 'Pin redondo con tu foto y alfiler en el dorso.', 'Diámetro: 5,5 cm'),
  (4, 'revelado-de-rollo-35mm', 'Revelado y escaneo de rollo 35 mm', 28000, 0, 5, 'none', 0, '', 'Revelamos tu rollo color de 35 mm y te mandamos las fotos escaneadas.\nTraé el rollo al local o mandalo por correo. Si querés las copias en papel, se piden aparte.', 'Rollo: Color, 35 mm\nEntrega: Archivos por enlace');

INSERT INTO product_images (product_id, path)
SELECT id, CONCAT('assets/img/productos/', IF(kind = 'print', 'revelado-', ''), slug, '.jpg') FROM products;

INSERT INTO product_options (product_id, label, position)
SELECT p.id, o.label, o.position FROM products p JOIN (
  SELECT 'album-10x15-200-fotos' slug, 'Celeste' label, 1 position
  UNION ALL SELECT 'album-10x15-200-fotos', 'Negro', 2
  UNION ALL SELECT 'album-10x15-200-fotos', 'Rosa', 3
  UNION ALL SELECT 'album-10x15-200-fotos', 'Verde', 4
  UNION ALL SELECT 'album-15x21-100-fotos', 'Celeste', 1
  UNION ALL SELECT 'album-15x21-100-fotos', 'Negro', 2
  UNION ALL SELECT 'album-15x21-100-fotos', 'Rosa', 3
  UNION ALL SELECT 'album-15x21-100-fotos', 'Verde', 4
  UNION ALL SELECT 'porta-retrato-10x15-marco-fino', 'Negro', 1
  UNION ALL SELECT 'porta-retrato-10x15-marco-fino', 'Blanco', 2
  UNION ALL SELECT 'porta-retrato-10x15-marco-fino', 'Madera', 3
  UNION ALL SELECT 'porta-retrato-13x18-marco-fino', 'Blanco', 1
  UNION ALL SELECT 'porta-retrato-13x18-marco-fino', 'Negro', 2
  UNION ALL SELECT 'porta-retrato-13x18-marco-fino', 'Madera', 3
  UNION ALL SELECT 'porta-retrato-15x21-paspartu', 'Negro', 1
  UNION ALL SELECT 'porta-retrato-15x21-paspartu', 'Blanco', 2
  UNION ALL SELECT 'porta-retrato-20x30-madera', 'Madera clara', 1
  UNION ALL SELECT 'porta-retrato-20x30-madera', 'Madera oscura', 2
) o ON o.slug = p.slug;

INSERT INTO volume_discounts (min_qty, percent) VALUES (50, 10), (100, 15), (200, 20);

INSERT INTO shipping_zones (name, detail, price, zip_from, zip_to, position) VALUES
  ('Envío a domicilio en Ushuaia', 'Te lo llevamos cuando está listo.', 5000, 9410, 9410, 1);

INSERT INTO faqs (topic, question, answer, on_home, position) VALUES
  ('pedido', '¿Cómo hago un pedido?', 'Elegí el tamaño, subí tus fotos, elegí papel y borde, y confirmá con envío a domicilio o retiro. Si no podés subirlas desde la web, escribinos por WhatsApp.', 0, 1),
  ('pedido', '¿Cuánto tardan en estar listas?', 'Los tamaños hasta 20×30 están listos en 24 hs. Las ampliaciones desde 30×45, en 72 hs. Si las necesitás antes, con el retiro urgente están en {urgente_tiempo}, por {urgente_precio} extra por todo el pedido.', 1, 2),
  ('pedido', '¿Hay una compra mínima?', 'Sí, {compra_minima} en productos. Si tu pedido suma menos, se cobra igual el mínimo. El carrito te avisa cuánto te falta.', 1, 3),
  ('pedido', '¿Puedo cancelar mi pedido?', 'Sí, siempre que todavía no haya empezado la impresión. Escribinos por WhatsApp con el número de pedido.', 0, 4),
  ('pago', '¿Cómo puedo pagar?', 'Por transferencia bancaria o en efectivo al retirar en el local.', 1, 5),
  ('pago', '¿Cómo funciona el descuento por cantidad?', 'Se aplica solo en el carrito cuando pedís fotos del mismo tamaño: {descuentos}. Vale para los tamaños de 9×13 a 15×21.', 1, 6),
  ('pago', '¿Cómo uso un cupón?', 'En el carrito, escribí el código en Cupón de descuento y tocá Aplicar. El descuento se ve en el total antes de pagar.', 0, 7),
  ('envio', '¿Dónde las retiro?', 'En {direccion}, {horario}. El retiro no tiene costo.', 1, 8),
  ('envio', '¿Cuánto cuesta el envío?', 'Depende de tu código postal: lo ponés en el carrito y ves el precio antes de confirmar.', 0, 9),
  ('envio', '¿Qué pasa si mi pedido llega con un defecto?', 'Escribinos por WhatsApp dentro de las 72 horas, con el número de pedido y fotos del problema. Si el error es nuestro, lo solucionamos sin costo.', 0, 10),
  ('calidad', '¿Revisan las fotos antes de imprimirlas?', 'Sí. Ajustamos cada foto en luz, color y encuadre, una por una, antes de pasarla al papel.', 0, 11),
  ('calidad', '¿Brillo o mate?', 'El brillo tiene colores más intensos y es el más elegido. El mate no refleja la luz y no marca huellas, ideal para enmarcar o para fotos en blanco y negro.', 1, 12),
  ('calidad', '¿Hasta qué tamaño puedo imprimir mi foto?', 'Depende de la resolución. Una foto de WhatsApp común sale bien en 10×15 y una de la cámara del celular, hasta 30×45 o más.', 0, 13),
  ('calidad', '¿Por qué el color se ve distinto que en mi pantalla?', 'Cada pantalla muestra los colores a su manera, y muchas no están calibradas. Por eso la foto impresa puede verse un poco distinta de como la ves en el celular o en la compu.', 0, 14);
