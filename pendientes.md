# Pendientes

Trabajo por hacer en la web. Las preguntas al cliente van en `preguntas-para-el-cliente.md`: hoy no queda ninguna sin responder.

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
- [ ] Diseñador de tazas: pedirle los modelos que usa y la medida de impresión, y cambiar los de ejemplo en `config/modelos.php`. Hoy la medida es 200 × 90 mm, sin confirmar.
- [ ] Diseñador de tazas: imprimir una de prueba y revisar medida, colores y si hay que espejar el archivo. Hoy sale sin espejar.

## Mercado Pago

**Estado: sin empezar. Arrancar el 1/1/2027.** Hoy se paga por transferencia o en el local.

Cómo va a funcionar:

- **Pago (Checkout Pro):** el cliente toca el botón, paga en la página de Mercado Pago y vuelve a la web.
- **Conexión (OAuth):** el dueño entra al panel, en Métodos de pago, toca «Conectar cuenta» y autoriza con la cuenta del local. No nos pasa contraseñas ni claves, y la plata entra directo a su cuenta.
- **Aplicación:** se crea en Mercado Pago Developers con una cuenta nuestra. Es la que pide el permiso. El dueño ve su nombre al autorizar.

### Programar (no hace falta la aplicación)

- [ ] Leer la documentación actual de Checkout Pro, OAuth y avisos de pago antes de empezar.
- [ ] Botón «Conectar cuenta» en el panel, con el estado de la conexión y la opción de desconectar. Solo para el superadmin.
- [ ] Guardar los permisos cifrados en la base. Las claves de la aplicación van en `config/config.php`, nunca en git.
- [ ] Renovar el permiso antes de que venza (dura 6 meses) y avisar en el panel si falla.
- [ ] Botón de pago en la tienda, visible solo con la cuenta conectada.
- [ ] Volver al pedido con cada resultado: aprobado, pendiente o rechazado.
- [ ] Recibir el aviso de Mercado Pago, comprobar que es auténtico y consultarles el pago. El pedido se marca pago por ese aviso, no porque el cliente haya vuelto a la web.
- [ ] Controlar que el importe coincida y que un aviso repetido no lo cobre dos veces.
- [ ] Decidir qué pasa con un pago que llega cuando el pedido ya está cancelado.

### Probar y activar

- [ ] Crear la aplicación en Mercado Pago Developers, con una cuenta que vayamos a mantener.
- [ ] Probar la conexión y un pago completo con cuentas de prueba.
- [ ] Con el dominio y HTTPS listos, cargar en la aplicación la dirección de regreso.
- [ ] Avisarle al dueño para que conecte la cuenta, y hacer una compra real chica.

El cliente ya confirmó que está de acuerdo, comisión incluida (31/12/2026).

## Dominio y hosting

**Estado: el cliente compró el hosting en DonWeb, pero no terminó el alta.** Avisa cuando esté completo y activo.

- [ ] Que termine el alta desde una computadora con un navegador actual. Lo intentó con una de Windows 7 y no pudo avanzar.
- [ ] Ver qué plan compró: PHP 8.1 o más nuevo, MySQL, certificado SSL y archivos de hasta 40 MB.
- [ ] Publicar siguiendo el README. Después siguen los mails y Mercado Pago.

## Envíos

**Estado: solo retiro en el local.** El cliente va a averiguar alternativas: Pedidos Ya, Uber Envíos, Andreani y Correo Argentino. Un cliente ya mandó a buscar su pedido con Uber Envíos.
