Actúa como un desarrollador senior full-stack especializado en Laravel. Necesito que construyas un SISTEMA DE GARITA PARA COBRO DE INGRESO desde cero, con código completo y funcional.

## STACK

- Laravel 11 (o la versión estable más reciente), PHP 8.2+, MySQL
- Blade + Tailwind CSS + Alpine.js (o Livewire si lo ves más práctico). Sin dependencias innecesarias.
- Autenticación propia con roles (puedes usar Laravel Breeze como base).
- Entorno de desarrollo: Windows + XAMPP, y despliegue final en VPS Linux.

## ROLES Y ACCESO

1. **Administrador**: gestiona usuarios (crear, editar, desactivar, cambiar contraseña), tarifas, ve todas las cajas, historial y reportes.
2. **Cajero**: solo puede vender, ver su propia caja y cerrarla.

- Login con usuario y contraseña. Middleware por rol.
- Seeder con un administrador inicial.

## APERTURA Y CIERRE DE CAJA

- Al iniciar sesión, el cajero DEBE abrir caja (con monto inicial) para poder vender. Sin caja abierta, el módulo de ventas está bloqueado y se le redirige a "Abrir caja".
- Un cajero solo puede tener una caja abierta a la vez.
- **Caja en tiempo real**: panel visible durante la venta con total cobrado, cantidad de tickets, desglose por tarifa y monto inicial (actualización automática con polling cada pocos segundos o Livewire).
- **Antes de cerrar**: pantalla de pre-cierre con resumen (cantidad de ingresos por tarifa, total esperado, monto inicial), opción de **imprimir el resumen en 80mm** y campo para ingresar el efectivo contado, mostrando la diferencia (sobrante/faltante).
- Al cerrar se guarda el cierre y la caja queda bloqueada para nuevas ventas.

## VENTAS (PANTALLA PRINCIPAL DEL CAJERO)

Diseñada para **velocidad y evitar colas**:

- Botones/cuadros grandes y pequeños en cuadrícula, uno por tarifa (ejemplo: S/ 4, S/ 6, S/ 7, etc.). Un clic = cobro y ticket inmediato (con opción de modo "un clic imprime" o "confirmar").
- **Precios variables**: las tarifas vienen configuradas por el administrador, pero el cajero puede ingresar un **monto personalizado** a su criterio con un botón "Otro monto" y teclado numérico en pantalla.
- **Tipo de fruta**: campo OPCIONAL (select configurable por el admin + opción de escribir libre). No debe frenar la venta.
- **Cliente**: por defecto "CLIENTE VARIOS" (sin pedir datos). Opcionalmente buscar/registrar cliente (nombre y documento) solo si se requiere.
- Opcional: campo de cantidad (por ejemplo, varios ingresos en una sola venta) y placa/observación.
- Soportar **atajos de teclado** para cada tarifa.

## COMPROBANTES

- Dos tipos: **Ticket de cobro** y **Nota de venta**, con numeración correlativa propia (serie + número, ej. T001-000001 y NV01-000001).
- Formato de impresión **ticket térmico 80mm** (ancho ~72mm imprimible), con: nombre de la empresa, RUC (configurable), tipo y número de comprobante, fecha y hora, cajero, cliente, tipo de fruta (si aplica), concepto, cantidad, monto total y pie de página configurable.
- Impresión mediante vista HTML con CSS `@media print` para 80mm, con `window.print()` automático (sin diálogo si el navegador está en modo kiosco). Explícame cómo configurar Chrome en modo kiosco-printing y la impresora térmica.
- Posibilidad de reimprimir y anular (anulación solo admin o con motivo, queda registrada).

## MÓDULOS DEL ADMINISTRADOR

- CRUD de usuarios (cajeros/admin), tarifas (nombre, monto, color del botón, orden, activa/inactiva), tipos de fruta, clientes y configuración de empresa (nombre, RUC, dirección, logo, series).
- Listado de cajas (abiertas/cerradas) con detalle de ventas.
- **Reportes**: ventas por fecha, por cajero, por tarifa, por tipo de fruta; con filtros y exportación a Excel/PDF.
- Dashboard con ingresos del día, cantidad de vehículos/ingresos y cajas abiertas.

## BASE DE DATOS (propón y entrega migraciones)

Tablas sugeridas: users (con role y estado), cash_registers (cajas: user_id, monto_inicial, apertura, cierre, monto_esperado, monto_contado, diferencia, estado), tariffs, fruit_types, customers, sales (tipo comprobante, serie, número, cash_register_id, user_id, customer_id, fruit_type_id, cantidad, total, estado, anulación), settings. Incluye índices, claves foráneas y soft deletes donde corresponda.

## REQUISITOS DE CALIDAD

- Código ordenado: Form Requests, Policies/Middleware, Services para la lógica de caja y numeración (con transacciones y bloqueo para evitar números duplicados).
- Validaciones y mensajes en español.
- Interfaz en español, responsive y optimizada para pantallas táctiles.
- Seguridad: protección CSRF, autorización por rol, un cajero no puede ver cajas de otros.

## FORMA DE ENTREGA

Trabaja por fases y espera mi confirmación entre cada una:

1. Instalación, autenticación, roles y seeders.
2. Migraciones y modelos.
3. Apertura/cierre de caja con bloqueo de ventas.
4. Pantalla de ventas rápida con tarifas y monto personalizado.
5. Ticket 80mm / nota de venta y reimpresión.
6. Caja en tiempo real y pre-cierre con impresión.
7. Panel admin, reportes y dashboard.
8. Guía de despliegue y configuración de impresora térmica.

Entrega el código completo de cada archivo (rutas, controladores, modelos, vistas, migraciones) indicando la ruta de cada uno. Empieza con la Fase 1.
