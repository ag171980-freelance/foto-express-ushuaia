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

**Estado: para cuando tengamos el dominio y el hosting.** Los mails ya están hechos (pedidos, cambios de estado, consultas y recuperar contraseña de clientes). Hoy no se envían: quedan en `storage/logs/mails.log`.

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

**Estado: programado el 31/12/2026, falta crear la aplicación y probarlo con Mercado Pago de verdad.** Está probado contra un simulador: conexión, pagos, rechazos, avisos, cancelaciones y devoluciones. Cómo funciona y cómo se activa: README. El cliente ya está de acuerdo, comisión incluida.

- [ ] Crear la aplicación en Mercado Pago Developers, con una cuenta que vayamos a mantener, y cargar sus datos en `config/config.php`.
- [ ] Probar la conexión y un pago completo con cuentas y tarjetas de prueba.
- [ ] Con el dominio y HTTPS listos, cargar en la aplicación las direcciones de regreso y de avisos.
- [ ] Avisarle al dueño para que conecte la cuenta, y hacer una compra real chica.
- [ ] Al activarlo, sumar Mercado Pago a la respuesta de «¿Cómo puedo pagar?», en Preguntas frecuentes.
- [ ] Decidir cuánto esperar los pedidos que nadie paga. Hoy quedan en «Esperando el pago», con sus fotos, hasta que el local los cancele.

## Sitio de prueba

**Estado: paquete armado el 31/12/2026, falta subirlo.** Mientras no esté el hosting del cliente, la tienda va en `https://australsolutions.com.ar/foto-express-ushuaia`. No aparece en Google, no manda mails y no lleva los datos bancarios del dueño.

- [ ] Subirlo.
- [ ] Mercado Pago: cargar `https://australsolutions.com.ar/foto-express-ushuaia/admin/mercadopago/vuelta` como dirección de regreso y `https://australsolutions.com.ar/foto-express-ushuaia/avisos/mercadopago` en Webhooks, y probar con cuentas de prueba.
- [ ] Al pasar al hosting del cliente, cambiar esas dos direcciones y sacar el sitio de prueba.

## Dominio y hosting

**Estado: el cliente compró el hosting en DonWeb, pero no terminó el alta.** Avisa cuando esté completo y activo.

- [ ] Que termine el alta. Lo intentó con una computadora con Windows 7 y no pudo avanzar.
- [ ] Que nos dé acceso desde la gestión de usuarios de DonWeb, con el rol «Responsable técnico». Ya se lo explicamos por correo; no hace falta que pase su contraseña.
- [ ] Ver qué plan compró: PHP 8.1 o más nuevo, MySQL, certificado SSL y archivos de hasta 40 MB.
- [ ] Publicar siguiendo el README. Después siguen los mails y Mercado Pago.

## Envíos

**Estado: solo retiro en el local.** El cliente va a averiguar alternativas: Pedidos Ya, Uber Envíos, Andreani y Correo Argentino. Un cliente ya mandó a buscar su pedido con Uber Envíos.
