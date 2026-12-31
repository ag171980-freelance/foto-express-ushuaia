# Pendientes

Trabajo por hacer en la web. Lo que tiene que responder el cliente está en `preguntas-para-el-cliente.md`.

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
