# Foto Express Ushuaia

Tienda de revelado de fotos con panel de administración. HTML, CSS, JavaScript, PHP y MySQL, sin framework ni compilación.

## Arrancar en local

Hace falta PHP 8.1 o más nuevo (con `pdo_mysql`, `gd`, `mbstring`, `zip`, `exif` y `fileinfo`) y MySQL 8.

```bash
cp config/config.example.php config/config.php     # y completar la base
php bin/instalar.php                               # crea la base con datos de ejemplo
php bin/crear-admin.php "Tu nombre" tu@correo.com  # muestra la contraseña una sola vez

cd public
PHP_CLI_SERVER_WORKERS=4 php -d upload_max_filesize=40M -d post_max_size=45M -S 127.0.0.1:8090 index.php
```

- Tienda: http://127.0.0.1:8090
- Panel: http://127.0.0.1:8090/admin

Si la base ya existía, después de traer cambios: `php bin/actualizar.php`. Agrega lo que falte sin tocar los datos.

En local los mails no salen: quedan en `storage/logs/mails.log`.

`php bin/instalar.php --de-cero` borra **todo**, pedidos incluidos, y vuelve a los datos de ejemplo.

## Carpetas

| Carpeta | Qué hay |
|---|---|
| `public/` | Lo único que ve internet: `index.php`, estilos, JavaScript e imágenes |
| `src/Controllers/` | Recibe cada pedido de página y decide qué responder. `Admin/` es el panel |
| `src/Services/` | Las reglas: precios, pedidos, fotos, mails, accesos |
| `src/Repositories/` | Las consultas a la base |
| `src/Core/` | La base técnica: rutas, sesión, conexión, vistas |
| `src/routes.php` | Todas las direcciones del sitio |
| `views/` | El HTML |
| `config/settings.php` | Los campos que el dueño edita en el panel |
| `config/modelos.php` | Los modelos para diseñar tazas en la web |
| `config/listas.php` | Las listas del panel: descuentos, cupones, zonas y preguntas |
| `database/` | Tablas y datos de ejemplo |
| `storage/` | Fotos de los clientes y registros. Privada |
| `lib/` | PHPMailer |

Para sumar un texto editable alcanza con agregarlo en `config/settings.php` y usarlo en la vista con `setting('clave')`.

## Cómo funciona

**Precios.** El navegador calcula para mostrar y el servidor vuelve a calcular con la base. Si no coinciden, el pedido no se crea. La cuenta está en `src/Services/PriceCalculator.php` y en `public/assets/js/core/pricing.js`: si cambia una, cambia la otra. `php tests/precios.php` comprueba que den lo mismo (usa Node).

**Fotos.** Se guardan en `storage/photos` y solo se ven desde el panel. Se borran cuando el dueño toca «Ya imprimí, borrar las fotos». Las de compras sin terminar se borran a los 7 días.

**Ventas.** Un pedido cuenta como venta cuando se cobra (`orders.paid_at`), al confirmar el pago en el panel. Recién ahí pasa a producción: el local imprime solo pedidos pagos. Los cancelados no cuentan.

**Tamaños.** El precio es siempre por copia. Los que se venden de a 2 o de a 4 llevan esa cantidad en «Se vende de a». Las fotos con marco (Polaroid, Fuji Instant) llevan además la medida de la imagen. El descuento por cantidad junta copias del mismo tamaño y papel, y en los productos con opciones, las de la misma opción.

**Compra mínima.** Si los productos suman menos, se cobra el mínimo. Los que tienen marcado «No cuenta para la compra mínima» en el panel (fotos carnet) se cobran aparte: no tienen mínimo ni suman para alcanzarlo.

**Retiro y envíos.** Sin zonas de envío activas, solo se retira en la sucursal y la web no menciona envíos. Hoy no hay: el local nunca hizo envíos. Tolhuin y Río Grande están cargadas pero apagadas, y se activan en el panel cuando haya precios.

**Pagos.** Transferencia, y efectivo o tarjeta en la sucursal. Se activan en el panel, en Métodos de pago (`src/Controllers/Admin/PaymentController.php`); las reglas de cada uno están en `src/Services/PaymentMethods.php`.

**Diseñador de tazas.** En la página de la taza, el cliente elige un modelo, sube su foto, escribe la frase y ve cómo queda. Al agregarla al carrito, el navegador arma el archivo para imprimir (JPG a 300 dpi, con la medida del modelo) y lo sube. En el pedido aparecen ese archivo y la foto original. Si prefiere que el diseño lo arme el local, llega solo la foto. La taza se ve en 3D (`mug-3d.js`, con Three.js 0.180 guardado en `assets/js/vendor/three`) y se gira arrastrando; los equipos que no soportan 3D ven una plana (`mug-flat.js`). Los modelos están en `config/modelos.php`, con las instrucciones para sumar otros; `php tests/modelos.php` los controla. **Para sacar el diseñador**, borrar `taza-personalizada` de ese archivo: la taza vuelve a pedir solo la foto y la frase.

**Cuentas del panel.** Hay dos roles. El superadmin (el dueño) ve y cambia todo, y crea las cuentas de rol admin en Cuentas. A cada admin le elige los accesos; vienen marcados los habituales: atender pedidos y consultas, y ver los productos sin cambiarlos. Los accesos y qué pide cada pantalla están en `src/Services/Permission.php`. Una pantalla nueva que no figure ahí queda solo para el superadmin. `php tests/permisos.php` lo comprueba.

Las cuentas de superadmin se crean solo por consola, con `php bin/crear-admin.php`, que también sirve para recuperar el acceso. En cada pedido queda quién confirmó el pago (`orders.paid_by`).

**Pausa.** En Condiciones de venta se apagan los pedidos (por vacaciones, por ejemplo). La web se sigue viendo, muestra una ventana con el aviso y el servidor rechaza cualquier compra.

**Reseñas.** Salen de Google Maps (`src/Services/GoogleReviews.php`), que entrega hasta 5 y no permite guardarlas. Para activarlas:

1. En [Google Cloud](https://console.cloud.google.com), con la cuenta del dueño: crear un proyecto, asociarle una tarjeta y habilitar **Places API (New)**.
2. Crear una clave de API, limitarla a esa API y a la IP del hosting.
3. Pegarla en `config/config.php`, en `google` → `api_key`.

Google regala 1.000 consultas por mes y la web hace 30 por día como máximo. Pasado ese tope, la sección no aparece hasta el otro día.

## Publicar en el hosting

1. Confirmar con el hosting: PHP 8.1 o más nuevo, las extensiones de arriba, y que acepte archivos de 40 MB.
2. Subir el **contenido** de `public/` a `public_html/`, y las demás carpetas **al lado** de `public_html/`, no adentro:

   ```
   /home/usuario/
     public_html/     ← contenido de public/
     config/  lib/  src/  storage/  views/  bin/
   ```

   `.htaccess` y `.user.ini` son archivos ocultos: revisar que hayan subido.
3. Crear la base en el panel del hosting. Exportar la local e importarla con phpMyAdmin. Así va también el acceso al panel:

   ```bash
   mysqldump -h127.0.0.1 -uroot fotoexpress > fotoexpress.sql
   ```

   Exportarla sin pedidos de prueba.
4. Crear `config/config.php` en el hosting con la dirección real (`https://...`), `debug` en `false`, los datos de la base y los de la casilla de correo (`driver` en `smtp`).
5. Dar permiso de escritura a `storage/` y `public_html/media/`.
6. Activar el certificado SSL.
7. Hacer una compra de prueba completa: subir una foto pesada, recibir el mail, descargarla desde el panel y borrarla.
8. Borrar el aviso «Sitio en preparación» desde el panel, en Datos del local.

La limpieza de fotos vencidas corre sola una vez por día cuando se usa el panel. Si hay tareas programadas, se puede agendar `php bin/limpiar.php`.

## Falta

- Mercado Pago.
- Andreani u otro correo. Hoy el precio del envío sale de la zona, por código postal.
- Lo que falta hacer o recibir: `pendientes.md`.
