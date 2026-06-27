# Pruebas Funcionales del Sistema Hotel Sumaq

## 1. Prueba de inicio de sesión

### Objetivo

Verificar que el sistema permita el ingreso únicamente a usuarios registrados.

### Datos de prueba

```text
Usuario: admin
Contraseña: 1234
Resultado esperado: Acceso como Administrador
```

```text
Usuario: recep
Contraseña: 1234
Resultado esperado: Acceso como Recepcionista
```

### Resultado esperado

El sistema debe iniciar sesión correctamente y redirigir al usuario al dashboard.

---

## 2. Prueba de control de roles

### Objetivo

Verificar que el sistema muestre opciones diferentes según el rol del usuario.

### Procedimiento

1. Iniciar sesión como Administrador.
2. Verificar que aparezcan los módulos Empleados y Configuración.
3. Cerrar sesión.
4. Iniciar sesión como Recepcionista.
5. Verificar que no aparezcan los módulos Empleados ni Configuración.

### Resultado esperado

El Administrador debe tener acceso completo. El Recepcionista no debe acceder a módulos administrativos.

---

## 3. Prueba de registro de clientes

### Objetivo

Verificar que el sistema permita registrar huéspedes.

### Procedimiento

1. Ingresar al módulo Clientes.
2. Completar los datos obligatorios.
3. Presionar Registrar Cliente.
4. Verificar que el cliente aparezca en la tabla.

### Resultado esperado

El sistema debe guardar el cliente y mostrar el mensaje de registro correcto.

---

## 4. Prueba de DNI duplicado

### Objetivo

Verificar que no se registre dos veces un cliente con el mismo DNI.

### Procedimiento

1. Registrar un cliente con un DNI determinado.
2. Intentar registrar otro cliente con el mismo DNI.

### Resultado esperado

El sistema debe mostrar un mensaje indicando que ya existe un cliente con ese DNI.

---

## 5. Prueba de gestión de habitaciones

### Objetivo

Verificar que el sistema permita registrar y actualizar habitaciones.

### Procedimiento

1. Ingresar al módulo Habitaciones.
2. Registrar una nueva habitación.
3. Editar sus datos.
4. Cambiar su estado a Disponible, Limpieza o Mantenimiento.

### Resultado esperado

La habitación debe actualizarse correctamente y reflejar el nuevo estado en la tabla.

---

## 6. Prueba de mantenimiento de habitación

### Objetivo

Verificar que una habitación pueda enviarse a mantenimiento.

### Procedimiento

1. Ingresar al módulo Habitaciones.
2. Seleccionar una habitación.
3. Presionar el botón Mantenimiento.
4. Confirmar la acción.

### Resultado esperado

La habitación debe cambiar a estado Mantenimiento y debe registrarse una orden en la tabla de mantenimientos.

---

## 7. Prueba de creación de reserva

### Objetivo

Verificar que el sistema permita asociar un cliente con una habitación y un rango de fechas.

### Procedimiento

1. Registrar un cliente activo.
2. Verificar que exista una habitación disponible.
3. Ingresar al módulo Reservas.
4. Seleccionar cliente, habitación, fecha de ingreso, fecha de salida y cantidad de personas.
5. Registrar la reserva.

### Resultado esperado

La reserva debe registrarse correctamente y la habitación debe cambiar a estado Reservada.

---

## 8. Prueba de validación de fechas

### Objetivo

Verificar que la fecha de salida sea mayor a la fecha de ingreso.

### Procedimiento

1. Crear una reserva con fecha de salida igual o menor a la fecha de ingreso.

### Resultado esperado

El sistema debe mostrar un mensaje indicando que la fecha de salida debe ser mayor que la fecha de ingreso.

---

## 9. Prueba de check-in

### Objetivo

Verificar que una reserva pueda cambiar de estado Reservada a Check-in.

### Procedimiento

1. Crear una reserva.
2. Presionar el botón Check-in.
3. Confirmar la acción.

### Resultado esperado

La reserva debe cambiar a estado Check-in y la habitación debe cambiar a Ocupada.

---

## 10. Prueba de finalización de reserva

### Objetivo

Verificar que una reserva pueda finalizarse correctamente.

### Procedimiento

1. Tener una reserva en estado Check-in.
2. Presionar Finalizar.
3. Confirmar la acción.

### Resultado esperado

La reserva debe cambiar a Finalizada y la habitación debe pasar a Limpieza.

---

## 11. Prueba de registro de pago

### Objetivo

Verificar que el sistema permita registrar pagos asociados a una reserva.

### Procedimiento

1. Ingresar al módulo Pagos.
2. Seleccionar una reserva.
3. Ingresar monto total, descuento, método de pago y estado.
4. Registrar el pago.

### Resultado esperado

El sistema debe registrar el pago correctamente. Si el pago está en estado Pagado, se debe generar una boleta.

---

## 12. Prueba de pago pendiente

### Objetivo

Verificar que un pago pendiente pueda confirmarse posteriormente.

### Procedimiento

1. Registrar un pago con estado Pendiente.
2. Verificar que figure sin boleta.
3. Presionar Marcar pagado.

### Resultado esperado

El pago debe cambiar a estado Pagado y debe generarse una boleta.

---

## 13. Prueba de reembolso

### Objetivo

Verificar que un pago pagado pueda marcarse como reembolsado.

### Procedimiento

1. Registrar o confirmar un pago como Pagado.
2. Presionar Reembolso.
3. Confirmar la acción.

### Resultado esperado

El pago debe cambiar a estado Reembolsado y debe registrarse en la tabla de reembolsos.

---

## 14. Prueba de reportes

### Objetivo

Verificar que el sistema muestre indicadores generales.

### Procedimiento

1. Ingresar al módulo Reportes.
2. Revisar tarjetas y tablas de resumen.

### Resultado esperado

El sistema debe mostrar clientes, habitaciones, reservas, pagos, ingresos y mantenimientos recientes.

---

## 15. Prueba de empleados

### Objetivo

Verificar que el Administrador pueda gestionar empleados.

### Procedimiento

1. Iniciar sesión como Administrador.
2. Ingresar al módulo Empleados.
3. Registrar, editar, desactivar y reactivar un empleado.

### Resultado esperado

El sistema debe permitir la gestión completa del personal.

---

## 16. Prueba de configuración

### Objetivo

Verificar que el Administrador pueda modificar parámetros generales del hotel.

### Procedimiento

1. Iniciar sesión como Administrador.
2. Ingresar al módulo Configuración.
3. Cambiar nombre del hotel, moneda, impuesto, horarios y política de cancelación.
4. Guardar cambios.

### Resultado esperado

El sistema debe actualizar correctamente los parámetros generales.
