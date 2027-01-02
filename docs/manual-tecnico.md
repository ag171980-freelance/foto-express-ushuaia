# Manual técnico de Foto Express Ushuaia

Para quien tenga que continuar el proyecto, sea otra IA o una persona. Describe el código al 2 de enero de 2027 (versión 1.0.0, etiqueta `v1.0.0`).

Si algo de acá no coincide con el código, vale el código: corregí este archivo en el mismo cambio.

## Índice

1. [Resumen](#1-resumen)
2. [Antes de tocar nada](#2-antes-de-tocar-nada)
3. [Estado actual](#3-estado-actual)
4. [Arrancar en local](#4-arrancar-en-local)
5. [Mapa de carpetas](#5-mapa-de-carpetas)
6. [Cómo se atiende una página](#6-cómo-se-atiende-una-página)
7. [Rutas](#7-rutas)
8. [Base de datos](#8-base-de-datos)
9. [Reglas del negocio](#9-reglas-del-negocio)
10. [Mercado Pago](#10-mercado-pago)
11. [Correos](#11-correos)
12. [Tienda: JavaScript y CSS](#12-tienda-javascript-y-css)
13. [Panel](#13-panel)
14. [Seguridad](#14-seguridad)
15. [Configuración](#15-configuración)
16. [Entornos y publicación](#16-entornos-y-publicación)
17. [Pruebas](#17-pruebas)
18. [Recetas](#18-recetas)
19. [Trampas conocidas](#19-trampas-conocidas)
20. [Equivalencias entre el código y la pantalla](#20-equivalencias-entre-el-código-y-la-pantalla)

## 1. Resumen

Tienda de revelado de fotos de un local de Ushuaia, con panel de administración. El cliente sube fotos, elige tamaño y papel, y paga. El local descarga las fotos desde el panel, imprime y entrega en el mostrador.

| | |
|---|---|
| Lenguaje | PHP 8.1 o más nuevo, con `strict_types`, sin framework ni Composer |
| Base | MySQL 5.7+ / 8 (en local, MariaDB de XAMPP), `utf8mb4` |
| Frontend | HTML hecho en el servidor, módulos ES y CSS propio. Sin npm ni compilación |
| Librerías | PHPMailer (`lib/`) y Three.js 0.180 (`public/assets/js/vendor/`), copiadas en el repositorio |
| Servicios externos | Mercado Pago (Checkout Pro, API de Orders), SMTP y Google Places (reseñas, apagado) |
| Idioma | Textos de pantalla, comentarios y commits en español rioplatense. Nombres de clases, métodos y columnas en inglés |

Otros documentos:

| Archivo | Para qué |
|---|---|
| `README.md` | Instalar, activar Mercado Pago y reseñas, publicar en el hosting |
| `pendientes.md` | Qué falta hacer o recibir. **Es la lista que manda** |
| `preguntas-para-el-cliente.md` | Lo que se le preguntó al dueño y no respondió |
| `docs/entrega-1.0.0.pdf` | Qué incluye la versión 1.0.0 y qué falta para abrir. Su fuente está en `docs/entrega/` |
| `docs/manual-de-usuario.pdf` | El panel explicado al dueño. Su fuente está en `docs/manual-de-usuario/` |

## 2. Antes de tocar nada

### Reglas de trabajo del responsable del proyecto

- **Commitear solo cuando lo pide, y nunca hacer push.** El push publica el sitio (ver [16](#16-entornos-y-publicación)) y lo hace él.
- **No crear copias del proyecto**, ni siquiera «para publicar», ni carpetas fuera de él.
- **No inventar datos del negocio** (precios, plazos, políticas). Si falta uno, preguntarlo.
- El repositorio es público por decisión suya. Nunca versionar contraseñas, claves ni datos de clientes.
- No usar tarjetas que se apilan al scrollear en ningún diseño.
- Mirar en capturas los cambios visuales, en claro, oscuro y celular, antes de darlos por terminados.

### Invariantes del código

Romper una de estas genera pérdida de plata, de fotos o de datos:

1. **El precio lo decide el servidor.** El navegador manda su total solo para comparar. Si no coincide, `OrderService::place` rechaza el pedido.
2. **La cuenta del precio está dos veces**, en `src/Services/PriceCalculator.php` y en `public/assets/js/core/pricing.js`. Se cambian juntas y se corre `tests/precios.php`.
3. **Un pedido se imprime solo si está pago.** Pasa a `produccion` únicamente al confirmar el cobro.
4. **Un pago de Mercado Pago vale solo por lo que responde su API**, con importe, moneda, referencia y vendedor iguales. Nunca por el regreso del cliente ni por el contenido del aviso.
5. **El pedido guarda una copia** de nombres y precios en `orders` y `order_items`. Cambiar el catálogo no altera pedidos viejos.
6. **Las fotos originales no se modifican ni se recomprimen**, y viven en `storage/`, fuera de lo público.
7. **Toda ruta nueva del panel nace cerrada:** si no figura en `Permission::forAction`, entra solo el superadmin.
8. **Los importes son pesos enteros.** No hay centavos ni decimales.

## 3. Estado actual

| Parte | Estado |
|---|---|
| Tienda, compra, cuenta del cliente y panel | Terminados |
| Sitio provisorio | Publicado en `https://australsolutions.com.ar/foto-express-ushuaia`, oculto a Google |
| Correos | Andando en el provisorio. Falta pasarlos al dominio del cliente |
| Mercado Pago | Andando en **modo de prueba**. La conexión con una cuenta real no se probó |
| Hosting definitivo | El cliente compró DonWeb y no terminó el alta. Es lo que frena la apertura |
| Envíos | Programados y apagados: el local solo entrega en el mostrador |
| Álbumes, portarretratos y tazas | Publicados con imágenes de ejemplo |
| Diseñador de tazas | Andando, con modelos y medida (200 × 90 mm) de ejemplo, sin confirmar |
| Reseñas de Google | Programadas y apagadas: falta la clave |
| Copias de seguridad | El proyecto no hace ninguna. Dependen del hosting |
| Limpieza diaria | Corre al usar el panel. No hay tarea programada |

## 4. Arrancar en local

```bash
cp config/config.example.php config/config.php     # completar la base
php bin/instalar.php                               # crea la base con datos de ejemplo
php bin/crear-admin.php "Nombre" correo@ejemplo.com  # muestra la contraseña una sola vez
cd public && php -d extension=zip -d upload_max_filesize=40M -d post_max_size=45M -S 127.0.0.1:8090
```

- Tienda en `http://127.0.0.1:8090` y panel en `/admin`.
- Extensiones: `pdo_mysql`, `gd`, `mbstring`, `zip`, `exif`, `fileinfo`, `curl` y `openssl`.
- **En Windows no agregar `index.php` al final del comando.** Compara rutas con `/` y no sirve los estilos. En Linux y Mac se puede agregar.
- Con `mail.driver` en `log`, los correos quedan en `storage/logs/mails.log`.
- Los errores de PHP van a `storage/logs/php.log`. Con `debug` en `true` también se ven en pantalla.

| Comando | Qué hace |
|---|---|
| `php bin/instalar.php` | Crea la base. Con `--de-cero` **borra todo**, pedidos incluidos |
| `php bin/actualizar.php` | Agrega a una base existente las columnas y tablas que falten. Se puede repetir |
| `php bin/crear-admin.php "Nombre" correo` | Crea un superadmin. Si el correo existe, le cambia la contraseña y lo activa |
| `php bin/limpiar.php` | Corre la limpieza diaria a mano |
| `node docs/manual-de-usuario/generar.js` | Rehace el PDF del manual de usuario. Necesita Chrome |

## 5. Mapa de carpetas

```
public/               Lo único que ve internet
  index.php           Único punto de entrada
  assets/css          styles.css (base y tienda), shop.css (agregados), admin.css (panel)
  assets/js           main.js carga pages/<página>.js; core/ tiene las utilidades
  media/              Imágenes subidas desde el panel (no está en git)
src/
  bootstrap.php       Autoload, configuración, zona horaria, errores y contenedor
  routes.php          Todas las direcciones
  helpers.php         e(), url(), asset(), setting(), money(), admin_can(), csrf_field()
  Core/               Kernel, Router, Container, Request, Response, Session, View, Database, Validator
  Controllers/        Reciben el pedido y eligen la respuesta. Admin/ es el panel
  Services/           Las reglas del negocio
  Repositories/       Las consultas SQL
views/                Plantillas PHP: layouts, partials, shop, account, admin, emails, errors
config/
  config.php          Claves y conexión (no está en git)
  settings.php        Textos y datos que edita el dueño
  listas.php          Descuentos, cupones, zonas y preguntas
  modelos.php         Modelos del diseñador de tazas
database/             schema.sql y seed.sql
storage/              photos/ (originales) y logs/. Privada, no está en git
bin/                  Comandos
tests/                Pruebas, un archivo por tema
lib/PHPMailer/        Librería de correo
info/                 Material que mandó el cliente
docs/                 Los manuales y el documento de entrega
```

Servicios principales:

| Clase | Responsabilidad |
|---|---|
| `OrderService` | Crear un pedido, avanzarlo, volverlo atrás, cancelarlo y marcarlo impreso |
| `OrderStatus` | Los estados y sus transiciones |
| `PriceCalculator` | La cuenta del total. Función pura, sin base |
| `PaymentMethods` | Qué formas de pago se ofrecen según la entrega |
| `MercadoPagoApi` | Llamadas HTTP, firma de avisos y OAuth |
| `MercadoPagoAccount` | La cuenta conectada: permiso cifrado y renovación |
| `MercadoPagoPayments` | Cobros de un pedido: crear, consultar, aplicar, anular y revisar |
| `UnpaidOrders` | Avisos y cancelación de pedidos sin pagar |
| `Maintenance` | Limpieza diaria |
| `PhotoStorage`, `PhotoZip` | Guardar, asignar y borrar fotos; armar el ZIP de un pedido |
| `OrderMailer`, `Mailer`, `EmailImages` | Qué correo sale, cómo sale y sus imágenes |
| `OrderSteps` | El recorrido que ve el cliente en su pedido y en los correos |
| `AdminAuth`, `AdminRole`, `Permission` | Ingreso al panel, roles y accesos |
| `CustomerAuth` | Cuentas de clientes |
| `Settings`, `ContentTokens` | Datos editables y códigos como `{horario}` |
| `ShopData` | Los datos que la página le pasa al JavaScript |
| `DesignModels` | Modelos de tazas |
| `OrderExport`, `PdfTable` | Excel y PDF de la lista de pedidos, sin librerías |
| `Throttle` | Límites por conexión |
| `MediaUploader` | Imágenes del panel: las achica a 1600 px y las guarda en WebP |

## 6. Cómo se atiende una página

1. `.htaccess` manda a `public/index.php` todo lo que no sea un archivo.
2. `src/bootstrap.php` prepara la aplicación y devuelve el `Container`, que crea cada clase una sola vez según los tipos de su constructor. No hay que registrar las clases nuevas.
3. `Kernel::handle` busca la ruta. Si empieza con `/admin`, exige sesión y acceso, salvo `/admin/ingresar` y `/admin/recuperar`.
4. Si es `POST`, controla el token CSRF: campo `_token` o encabezado `X-CSRF-Token`. La excepción es `/avisos/mercadopago`, que se controla por firma.
5. Llama al método del controlador con `Request` y los parámetros de la ruta.
6. El controlador devuelve un `Response`. La tienda usa `View::render` y el panel, `AdminController::page`.

**Errores.** Un error previsto se lanza con `HttpException(estado, mensaje)`: el mensaje se le muestra a la persona. En las rutas `/api/` sale como `{"error": "..."}`. Cualquier otra excepción se registra y muestra un mensaje general.

**Plantillas.** Reciben los datos como variables y siempre escapan con `e()`. Las direcciones se arman con `url()` y los archivos con `asset()`, porque el sitio puede estar en una subcarpeta.

## 7. Rutas

La lista completa está en `src/routes.php`. `{id}` acepta números; los demás parámetros, letras, números, `_` y `-`.

| Grupo | Rutas |
|---|---|
| Tienda | `/`, `/categoria/{slug}`, `/revelar/{slug}` (copias), `/producto/{slug}`, `/envios`, `/ayuda`, `/contacto` |
| Compra | `/carrito` → `/datos` → `/pago` → `/pedido/{token}` |
| Mercado Pago | `/pedido/{token}/pagar` lleva a pagar; `POST /avisos/mercadopago` recibe los avisos |
| API de la tienda | `POST /api/fotos`, `/api/fotos/vigentes`, `/api/cupon`, `/api/pedidos`, `/api/consultas`; `GET /api/resenas` |
| Fotos | `/foto/{token}` (miniatura) y `/foto/{token}/original` |
| Cuenta del cliente | `/ingresar`, `/registro`, `/recuperar`, `/cuenta`, `POST /salir` |
| Panel | `/admin` (pedidos), `/admin/ventas`, `/admin/productos`, `/admin/categorias`, `/admin/consultas`, `/admin/condiciones`, `/admin/pagos`, `/admin/contenido/{group}`, `/admin/lista/{list}`, `/admin/cuentas`, `/admin/clave` |

Al pedido del cliente se entra con un token secreto de 32 caracteres, sin iniciar sesión. Quien tiene el enlace lo ve.

## 8. Base de datos

`database/schema.sql` es la estructura completa y comentada.

| Tabla | Qué guarda |
|---|---|
| `settings` | Lo editado en el panel, como nombre y valor. Lo que no está usa el valor inicial de `config/settings.php` |
| `admins` | Cuentas del panel: rol, accesos separados por comas y si está activa |
| `customers`, `password_resets` | Clientes registrados y sus enlaces de recuperación |
| `throttle_hits` | Intentos recientes, con la conexión en forma de hash |
| `categories`, `products`, `product_images`, `product_options` | Catálogo |
| `volume_discounts`, `coupons`, `shipping_zones`, `faqs` | Las listas del panel |
| `messages` | Consultas del formulario de contacto |
| `orders`, `order_items` | Pedidos, con copia de datos y precios |
| `photos` | Fotos subidas. Con `order_item_id` en `NULL` siguen en un carrito |
| `mercadopago_account` | La cuenta conectada, en una sola fila |
| `mercadopago_orders` | Un registro por intento de cobro |

Detalles que no se adivinan:

- **Número de pedido.** No es una columna: es `FE-` más `1000 + id` (`OrderRepository::number`).
- **`products.kind`.** `print` es un tamaño de copia, que usa la página `/revelar`. `item` es todo lo demás.
- **`products.photo_mode`.** `none` no lleva fotos, `each` lleva una por unidad y `fixed`, la cantidad de `photos_per_unit`.
- **`products.window_*_cm`.** Medida de la imagen en las fotos con marco. En 0, no tiene marco.
- **`products.price`.** Precio de **una** copia, aunque se venda de a `pack_size`.
- **`orders.paid_at`.** Define si es una venta. `paid_by` queda en `NULL` si lo confirmó Mercado Pago.
- **`orders.reminded_at`.** Cuándo se avisó que sigue sin pagar. Sin aviso no hay cancelación.
- **`photos.copies`.** En 0 es una foto original que acompaña a un diseño de taza y no se imprime.
- **Cambios de estructura.** No hay sistema de migraciones: van en `schema.sql` **y** en `bin/actualizar.php`.

## 9. Reglas del negocio

### Estados de un pedido

```
pago ──► produccion ──► listo (retiro) ───┐
                   └──► enviado (envío) ──┴──► entregado

pago, produccion, listo, enviado ──► cancelado
```

- Avanza con `OrderService::advance`, que avisa al cliente por correo.
- Vuelve un paso con `stepBack`, que lo anota en la nota interna y avisa si se elige. No se puede deshacer un pago de Mercado Pago ni una cancelación.
- El formulario manda el estado que se estaba viendo (`from`). Si ya cambió, no hace nada: evita que dos personas lo avancen dos veces.
- Cancelar borra las fotos y **no le avisa al cliente**, salvo en la cancelación automática.

### Precio

En este orden, en `PriceCalculator::calculate`:

1. Suma de los renglones.
2. Descuento por cantidad. Cuenta juntas las copias del mismo grupo: producto más papel, o producto más opción.
3. Cupón, sobre lo que queda.
4. Ajuste a compra mínima, solo con los productos que no tienen `skips_minimum`.
5. Envío y recargo por urgente.

Existe un recargo por forma de pago (`feePercent`, `orders.payment_fee`) que hoy siempre es 0.

### Fotos

- Se suben apenas se eligen, de a 3 a la vez, con hasta 40 MB cada una. El navegador manda además una miniatura.
- El tipo se decide por el contenido: JPG, PNG, WebP, HEIC, HEIF o TIFF.
- Van a `storage/photos/AAAA-MM/{token}.{ext}`. Al confirmar el pedido, `claim` las asigna al renglón.
- Se borran al tocar «Ya imprimí», al cancelar, o a los 7 días si quedaron en un carrito. **Entregar no las borra.**
- **Foto chica.** El navegador avisa por debajo de 150 ppp, sin impedir la compra (`core/resolution.js`). No avisa si no puede leer la foto, como un HEIC fuera de Safari.

### Pedidos sin pagar

`UnpaidOrders`, dentro de la limpieza diaria, con hasta 20 pedidos por vez y por tipo:

| Medio | Qué pasa |
|---|---|
| Mercado Pago | Aviso al sexto día. Se cancela al pasar los 7 días y al menos 23 horas desde el aviso |
| Transferencia o local | No se cancela. A los 7 días se le manda un resumen al local, una sola vez |

Antes de avisar o cancelar se consulta a Mercado Pago. Si no responde o hay un pago en proceso, se deja para el otro día.

### Otras

- **Pausa.** Con `store_open` apagado la web se ve, pero el servidor rechaza compras.
- **Envíos.** Sin zonas activas solo hay retiro y la web no los nombra (`has_shipping()`). El pago en la sucursal y el urgente son solo para retiro.
- **Tazas.** El diseñador arma en el navegador un JPG a 300 dpi con la medida del modelo. Se sube junto con la foto original. Si el producto no está en `config/modelos.php`, pide solo foto y frase.
- **Ventas.** Cuentan los pedidos cobrados y no cancelados, por fecha de cobro.

## 10. Mercado Pago

Cómo activarlo está en el README. El flujo:

1. El superadmin conecta la cuenta del local por OAuth con PKCE. El permiso se guarda cifrado (AES-256-GCM) con una clave que sale de `client_secret`. Dura 180 días y se renueva desde 45 antes.
2. El cliente confirma el pedido, que queda en `pago`, y va a `/pedido/{token}/pagar`.
3. `MercadoPagoPayments::checkoutUrl` crea el cobro, o reusa el abierto si tiene menos de 23 horas. Un bloqueo de MySQL (`GET_LOCK`) impide crear dos.
4. Mercado Pago avisa a `/avisos/mercadopago`. Se controla la firma y se **consulta** el cobro a la API.
5. `outcome` lo clasifica: `pago`, `importe`, `devuelto`, `desconocido` o `abierto`. Solo `pago` pasa el pedido a producción.
6. Lo que necesita a una persona queda en `mercadopago_orders.review`, se ve en rojo en el panel y sale por correo.

El estado también se consulta al abrir el pedido, como cliente o en el panel, y en la limpieza diaria, por si se pierde un aviso.

- **Modo de prueba.** Con `test` en `true`, los cobros usan `test_token` y el comprador va con un correo `@testuser.com`. Solo acepta conectar usuarios de prueba.
- Cambiar `client_secret`, o pasar de prueba a real, obliga a conectar la cuenta de nuevo.
- No se ofrecen Rapipago ni Pago Fácil, porque tardan en acreditarse.
- Las devoluciones se hacen desde Mercado Pago, no desde el panel.

## 11. Correos

`OrderMailer` decide cuál sale y `Mailer` lo manda. Un correo que falla se registra y **no corta la compra**.

| Cuándo | A quién | Plantilla |
|---|---|---|
| Se confirma el pedido | Cliente | `order-placed` |
| Pago, listo, enviado o entregado | Cliente | `order-status` |
| Se corrige un paso | Cliente | `order-corrected` |
| Mercado Pago sin pagar, sexto día | Cliente | `order-unpaid` |
| Cancelación automática | Cliente | `order-expired` |
| Pedido nuevo (con Mercado Pago, al acreditarse) | Local | `order-admin` |
| Pago para revisar | Local | `payment-review` |
| Pedidos sin pagar hace 7 días | Local | `unpaid-admin` |
| Consulta | Local | `contact` |
| Recuperar contraseña | Cliente o cuenta del panel | `password-reset` |

- Al local se le escribe a `notify_email`. Vacío, no sale ninguno.
- El logo y los íconos viajan adentro del correo (`EmailImages`).
- Para verlos: `php tests/correos.php carpeta` los guarda en HTML.

## 12. Tienda: JavaScript y CSS

- `main.js` lee `<body data-page="...">` y carga solo `pages/<página>.js`, que exporta `init()`.
- El servidor deja los datos en `<script id="shop-data">` (`ShopData`), y se leen desde `core/shop.js`.
- **Versiones.** `js_import_map()` arma un *import map* con la fecha de cada módulo, para que el navegador no use uno viejo. Los módulos se importan con ruta relativa, sin agregar `?v=`.
- **Carrito.** Vive en `localStorage`, clave `fe_cart`. Guarda qué se eligió, nunca precios. Los datos personales van en `sessionStorage`.
- **Taza.** `designer.js` dibuja el modelo, `mug-3d.js` la muestra en 3D y `mug-flat.js` es la versión plana para equipos sin 3D.

| Módulo | Tarea |
|---|---|
| `core/pricing.js` | La cuenta del precio, igual a la de PHP |
| `core/api.js` | Llamadas al servidor con CSRF y avance de subida |
| `core/resolution.js` | Aviso de foto chica |
| `core/dom.js`, `forms.js`, `storage.js`, `slide.js` | Utilidades |
| `photo-picker.js` | Elegir, subir, reintentar y contar copias |
| `cart.js` | Leer, guardar y resumir el carrito |

CSS: variables en `:root` de `styles.css`, con modo oscuro en `[data-theme="dark"]`. El color principal es editable y se escribe en el layout (`--accent`, `--on-accent`); no fijarlo en el CSS. Letra Archivo e íconos Phosphor, los dos guardados en el proyecto. El panel tiene solo modo claro.

## 13. Panel

- El menú se arma en `views/layouts/admin.php` y muestra solo lo que la cuenta puede abrir. Es una ayuda visual: el control real está en `Kernel`.
- **Roles.** `superadmin` puede todo. `admin` tiene accesos elegidos uno por uno (`Permission`). Un acceso con punto depende del primero: `pedidos.cancelar` necesita `pedidos`.
- Las cuentas admin se desactivan, no se borran, para conservar `orders.paid_by`. Las de superadmin se crean solo por consola.
- **Formularios por configuración.** `config/settings.php` arma Datos del local, Página de inicio y Página de envíos. `config/listas.php` arma descuentos, cupones, zonas y preguntas.
- `admin.js` cambia de sección sin recargar: pide la página completa y reemplaza `.admin-main`. **La dirección del navegador no cambia.** Guardar y borrar son formularios comunes.
- Las acciones sin vuelta atrás llevan `data-confirm` en el formulario.

## 14. Seguridad

| Tema | Cómo está resuelto |
|---|---|
| Carpetas privadas | `public/` es lo único expuesto. Las demás tienen además `.htaccess` con `Require all denied` |
| CSRF | Todo `POST`, salvo los avisos firmados |
| SQL | Siempre con parámetros. Lo que se interpola sale de constantes o de `config/` |
| HTML | `e()` en PHP y `esc()` en JavaScript |
| Contraseñas | `password_hash`. En el panel, de 10 a 72 caracteres; en la tienda, desde 8 |
| Sesión del panel | Atada a la contraseña: al cambiarla o desactivar la cuenta se cierra en el momento |
| Recuperar en el panel | Token firmado con la contraseña actual (`AdminAuth::resetToken`): dura una hora, sirve una vez y no se guarda |
| Recuperar en la tienda | Token al azar. En la base queda solo su hash |
| Abusos | `Throttle`: por ejemplo, 8 ingresos al panel cada 15 minutos y 20 pedidos por hora |
| Imágenes del panel | Se vuelven a generar antes de guardarse, y `public/media` no ejecuta PHP |

## 15. Configuración

Hay dos lugares, y no se mezclan:

- **`config/config.php`**: lo del servidor. Dirección, base, SMTP, Mercado Pago, Google y `debug`. No está en git. El modelo comentado es `config.example.php`. El archivo en uso tiene los datos de la PC y, al final, los del hosting, que se aplican si el sistema no es Windows.
- **Tabla `settings`**: lo del negocio. Se edita en el panel y se lee con `setting('clave')`. Las claves y sus valores iniciales están en `config/settings.php`.

Un cambio en `config.php` no viaja con el push: hay que subirlo a mano al hosting.

## 16. Entornos y publicación

| | Local | Provisorio |
|---|---|---|
| Sistema | Windows, XAMPP, MySQL en el puerto 3307 | Linux, DonWeb (Ferozo) |
| Dirección | `http://127.0.0.1:8090` | `https://australsolutions.com.ar/foto-express-ushuaia` |
| Correos | A un archivo | Por SMTP |
| Actualización | | **Automática con cada push a `main`**, por la Integración con Git de DonWeb |

- No hay un paso intermedio: lo que se pushea queda publicado.
- El hosting no corre comandos. Si cambia la base, hay que preparar el SQL para que el responsable lo ejecute en phpMyAdmin **antes** del push.
- `config/config.php`, `storage/` y `public/media/` existen solo en cada equipo. No se pisan con el push.
- El `.htaccess` de la raíz es solo para el provisorio: exige ese dominio, muestra `public/` y oculta el sitio a Google. **No va en el hosting del cliente.**

Para pasar al hosting definitivo, seguir «Publicar en el hosting del cliente» en el README y las listas de `pendientes.md`.

## 17. Pruebas

Son archivos PHP sueltos que muestran `Bien` o lo que falla. Los siete pasaban el 2 de enero de 2027.

| Comando | Controla |
|---|---|
| `php tests/precios.php` | Casos a mano y 3.000 carritos al azar, iguales en PHP y JavaScript. Usa Node |
| `php tests/permisos.php` | Que cada ruta del panel pida el acceso correcto y que no falte ninguna |
| `php tests/mercadopago.php` | Respuestas de la API, firmas y renovación |
| `php tests/correos.php` | Que los 16 correos se armen con todas sus imágenes. Necesita la base |
| `php tests/modelos.php` | Medidas e imágenes de los modelos de tazas |
| `php tests/resenas.php` | Las reseñas de Google |
| `php -d extension=zip tests/exportar.php` | Excel y PDF |

No hay pruebas automáticas de la compra completa ni de la interfaz: se verifican a mano en el navegador.

## 18. Recetas

**Agregar un texto editable.** Sumar el campo en `config/settings.php` y usarlo en la vista con `setting('clave')`. El formulario aparece solo.

**Agregar una página a la tienda.** Ruta en `routes.php`, método en el controlador con `'page' => 'nombre'` y vista en `views/shop/`. Si lleva JavaScript, crear `pages/nombre.js` con `init()` y sumarlo a `PAGES` en `main.js`.

**Agregar una pantalla al panel.**
1. Ruta en `routes.php` y controlador que extienda `AdminController`.
2. Acceso en `Permission::forAction`. Sin esto, entra solo el superadmin.
3. Enlace en `views/layouts/admin.php`.
4. Caso en `tests/permisos.php`, que falla si falta.
5. Actualizar el manual de usuario.

**Agregar una columna.** En `database/schema.sql` y como paso nuevo en `bin/actualizar.php`, con la fecha. Preparar el SQL para el hosting.

**Cambiar la cuenta del precio.** En `PriceCalculator.php` y en `core/pricing.js`, y correr `tests/precios.php`.

**Agregar un modelo de taza.** En `config/modelos.php`, que explica el formato, y correr `tests/modelos.php`.

**Agregar un correo.** Plantilla en `views/emails/`, método en `OrderMailer` y caso en `tests/correos.php`.

**Actualizar el manual de usuario.** Editar `docs/manual-de-usuario/manual.html` y correr `generar.js`, que rehace el índice. Las capturas están en `capturas/` y se sacan a mano, siempre con datos inventados: el repositorio es público.

## 19. Trampas conocidas

- **Una base vieja da «Error» en todo el panel.** Falta correr `bin/actualizar.php`, o su SQL en el hosting.
- **La limpieza diaria depende de que alguien use el panel.** Si nadie entra, los pedidos sin pagar no se avisan ni se cancelan. Se resuelve agendando `php bin/limpiar.php`.
- **La limpieza borra archivos.** Al probar con una copia de la base, `storage/photos` sigue siendo la misma carpeta.
- **En local, Mercado Pago no puede avisar** ni devolver al cliente, porque pide HTTPS. El pago se ve al abrir el pedido.
- **El `slug` no cambia** al renombrar un producto o una categoría, para no romper enlaces. El de la taza (`taza-personalizada`) une el producto con `config/modelos.php`.
- **Las zonas de envío cargadas están en $ 0.** Activarlas sin poner el precio regala el envío.
- **El código lee JSON y formularios por separado:** `Request::json()` para la API y `input()` para los formularios.
- **Dejar el repositorio privado corta la publicación** si DonWeb no tiene una clave de acceso. Ya pasó; el responsable decidió dejarlo público.
- **Los archivos mezclan finales de línea** de Windows y Linux. Respetar los de cada uno para no ensuciar el diff.

## 20. Equivalencias entre el código y la pantalla

| Código | Pantalla |
|---|---|
| `pago` / `AwaitingPayment` | Esperando el pago |
| `produccion` / `InProduction` | En producción |
| `listo` / `Ready` | Listo para retirar |
| `enviado` / `Shipped` | En camino |
| `entregado` / `Delivered` | Entregado |
| `cancelado` / `Cancelled` | Cancelado |
| `transferencia` | Transferencia bancaria |
| `local` | Efectivo o tarjeta en sucursal |
| `mercadopago` | Mercado Pago |
| `print` | Tamaño de copia |
| `item` | Producto |
| `pack_size` | Se vende de a |
| `skips_minimum` | No cuenta para la compra mínima |
| `note_label` | Texto que escribe el cliente |
| `minimum_adjustment` | Ajuste a compra mínima |
| `is_pickup` | Retiro en sucursal |
| `is_urgent` | Retiro urgente |
| `notify_email` | Mail para avisos |
| `store_open` | Recibir pedidos |
| `volume_discounts` | Descuentos por cantidad |
| `faqs` | Preguntas frecuentes |
| `messages` | Consultas |
