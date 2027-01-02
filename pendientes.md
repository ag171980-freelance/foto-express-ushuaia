# Pendientes

Trabajo por hacer en la web. Las preguntas al cliente van en `preguntas-para-el-cliente.md`: quedan las de las tazas.

## Roles en el panel de administración

**Estado: hecho el 30/12/2026.** El dueño confirmó que por ahora usa una sola cuenta y que después va a crear más.

- El dueño es el **superadmin**: ve y cambia todo, y crea, edita y desactiva las cuentas de rol **admin** en Cuentas.
- Al crear una cuenta admin, el superadmin elige a qué le da acceso, y lo puede cambiar después.
- Vienen marcados los accesos habituales: atender pedidos y consultas, informar si llegó una transferencia, borrar las fotos ya impresas y ver los productos sin cambiarlos.
- La pantalla Cuentas es siempre solo del superadmin.
- En cada pedido queda quién confirmó el pago.

### Falta

- [ ] Correr `php bin/actualizar.php` en cada computadora que tenga la base de antes.
- [ ] Crear la cuenta de superadmin con el correo real del dueño: `php bin/crear-admin.php "Nombre" correo`.
- [ ] Decidir si dejamos una cuenta de superadmin nuestra para dar soporte. Hay que avisarle.

## Mails de la web

**Estado: andando en el sitio provisorio desde el 01/01/2027**, con `pedidos@australsolutions.com.ar`. Falta pasarlos al dominio del cliente. Salen al comprar, al recibir el pago, cuando está listo, al entregarlo y si se corrige un paso marcado por error.

- [ ] Averiguar si el cliente ya usa el dominio para correos, para no cortárselos al mudarlo.
- [ ] Crear una casilla del dominio en el hosting, por ejemplo `pedidos@...`.
- [ ] Cargar sus datos en `config/config.php` del hosting y poner `driver` en `smtp`.
- [ ] Activar SPF y DKIM, para que no caigan en spam.
- [ ] Probar que lleguen el aviso de un pedido y el de recuperar contraseña.

## «Olvidé mi contraseña» en el panel

**Estado: sin hacer.** Los clientes de la tienda ya lo tienen; el panel no. Se puede programar antes, pero necesita los mails andando para servir.

- [ ] Link en el ingreso al panel que mande un mail para crear una contraseña nueva: dura 1 hora y sirve una sola vez.
- [ ] Que no le llegue a una cuenta desactivada, y que al cambiar la contraseña se cierren sus sesiones abiertas.
- [ ] Revisar que cada cuenta del panel tenga un correo real.

Mientras tanto: el superadmin cambia la de los empleados en Cuentas, y la suya se cambia por consola con `php bin/crear-admin.php "Nombre" correo`.

## Álbumes, portarretratos y tazas

**Estado: publicados con imágenes de ejemplo, esperando las fotos del cliente.** Pidió tiempo para sacarlas. Su proveedor (VGO Group) tiene fotos, pero casi siempre está sin stock.

- [ ] Cambiar las imágenes de ejemplo por las fotos del cliente, en Productos.
- [ ] Cargar los colores y modelos de álbumes y portarretratos. Hoy la web dice que consulten por WhatsApp.
- [ ] Sumar una imagen de la taza mágica negra.
- [ ] Diseñador de tazas: ya le pedimos los modelos que usa y la medida de impresión. Cuando responda, cambiar los de ejemplo en `config/modelos.php`. Hoy la medida es 200 × 90 mm, sin confirmar.
- [ ] Diseñador de tazas: imprimir una de prueba y revisar medida, colores y si hay que espejar el archivo. Hoy sale sin espejar.

## Mercado Pago

**Estado: andando en modo prueba en el sitio provisorio desde el 31/12/2026.** La aplicación está creada, con sus direcciones de regreso y de avisos, y se hicieron compras de prueba que quedaron acreditadas. El aviso de pago llega solo, aunque el cliente no vuelva a la tienda (probado el 01/01/2027). Cómo funciona y cómo se activa: README. El cliente ya está de acuerdo, comisión incluida.

- [ ] Antes de abrir, pasar `test` a `false` en `config/config.php`. La conexión con una cuenta real todavía no se probó: los cobros de prueba usan `test_token`.
- [ ] Avisarle al dueño para que conecte la cuenta, hacer una compra real chica y devolverla.
- [ ] Al activarlo, sumar Mercado Pago a la respuesta de «¿Cómo puedo pagar?», en Preguntas frecuentes.
- [ ] Contarle al dueño que los pedidos de Mercado Pago sin pagar se cancelan solos a los 7 días, con un aviso el día anterior. Los de transferencia o pago en el local no: le llega un mail para que los revise.

## Sitio de prueba

**Estado: publicado el 31/12/2026** en `https://australsolutions.com.ar/foto-express-ushuaia`, mientras no esté el hosting del cliente. Se actualiza con un push a GitHub. No aparece en Google.

- [ ] Al pasar al hosting del cliente, cambiar en Mercado Pago las direcciones de regreso y de avisos, y sacar el sitio de prueba.

## Dominio y hosting

**Estado: el cliente compró el hosting en DonWeb, pero no terminó el alta.** Avisa cuando esté completo y activo.

- [ ] Que termine el alta. Lo intentó con una computadora con Windows 7 y no pudo avanzar.
- [ ] Que nos dé acceso desde la gestión de usuarios de DonWeb, con el rol «Responsable técnico». Ya se lo explicamos por correo; no hace falta que pase su contraseña.
- [ ] Ver qué plan compró: PHP 8.1 o más nuevo, MySQL, certificado SSL y archivos de hasta 40 MB.
- [ ] Publicar siguiendo el README. Después siguen los mails y Mercado Pago.

## Envíos

**Estado: solo retiro en el local.** El cliente va a averiguar alternativas: Pedidos Ya, Uber Envíos, Andreani y Correo Argentino. Un cliente ya mandó a buscar su pedido con Uber Envíos.
