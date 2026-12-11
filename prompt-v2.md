Actúa como un arquitecto y desarrollador senior full-stack especializado en Laravel y diseño de interfaces POS de alta velocidad. Necesito que construyas un **SISTEMA DE GARITA PARA COBRO DE INGRESO Y VENTAS RÁPIDAS** desde cero, con código completo, limpio y funcional.

## 1. STACK TECNOLÓGICO

- **Backend**: Laravel 11 (o la versión estable más reciente), PHP 8.2+, MySQL 8+.
- **Frontend**: Blade + Tailwind CSS + Alpine.js (o Livewire 3 si lo ves más práctico para el estado reactivo sin recargas). Sin dependencias JS pesadas ni innecesarias.
- **Exportaciones**: `maatwebsite/excel` (Excel `.xlsx` con estilos y totales) y `barryvdh/laravel-dompdf` (PDF A4 limpio).
- **Autenticación**: Propia con roles (Laravel Breeze como base) + middleware por rol y Policies.
- **Entorno**: Desarrollo en Windows + XAMPP; despliegue final en VPS Linux (Nginx/Apache + Supervisor si aplica).

## 2. LINEAMIENTOS DE DISEÑO, UI/UX Y TIPOGRAFÍA (MODERNO Y MINIMALISTA)

La interfaz sigue el principio **"la herramienta desaparece en la tarea"** (modo operativo POS): cero ruido visual, cero gradientes decorativos, cero animaciones lentas.

### Sistema Visual y Color
- **Estética**: Minimalismo operativo de alto contraste (luz diurna / ambiente de garita con reflejos).
- **Superficies**: Fondo principal neutro (`#F8FAFC`), tarjetas y paneles (`#FFFFFF`) delimitados por bordes sutiles (`1px solid #E2E8F0`), sin sombras pesadas ni glassmorphism.
- **Paleta y Acento Único**:
  - Texto primario `#0F172A`, texto secundario `#475569`, bordes `#E2E8F0`.
  - **Color de acento principal**: Emerald (`#059669` / hover `#047857`) reservado exclusivamente para acciones primarias de cobro, estado activo y caja abierta.
  - **Semántica estricta**: Éxito (`#059669`), Advertencia/Diferencia (`#D97706`), Error/Anulación (`#DC2626`), Neutro (`#64748B`).
  - **Tarifas**: En lugar de botones saturados que fatigan la vista, usa tarjetas blancas minimalistas con una **franja o indicador de color sutil** (borde izquierdo `4px` o badge de color configurable por el admin) y tipografía de alto contraste.

### Tipografía y Jerarquía
- **Familias**: `Plus Jakarta Sans` (Google Fonts, pesos 400, 500, 600, 700) para toda la interfaz + `JetBrains Mono` (pesos 500, 700) únicamente para series/números de comprobante, placas y códigos.
- **Números Tabulares Obligatorios**: Aplicar `tabular-nums` (`font-variant-numeric: tabular-nums`) en **todos** los precios, totales, contadores, arqueos de caja y columnas de reportes para que las cifras se alineen verticalmente sin saltos visuales.
- **Escala fija y compacta**: Usar escala `rem` fija (ratio `1.125–1.2`), base `16px`, `text-balance` en encabezados y contraste mínimo WCAG AA (`4.5:1`).

### Ergonomía Táctil y Movimiento
- **Targets táctiles**: Botones de tarifa grandes (`min-height: 88px`–`112px`), botones de acción mínimo `44×44px`, separación mínima `8px` entre controles para evitar toques accidentales.
- **Micro-interacciones**: Transiciones CSS exclusivamente en `transform` y `opacity` (`≤ 150ms`, `ease-out`). Feedback visual inmediato al cobrar (flash sutil en el último ticket + bloqueo anti-doble clic durante la petición). Respetar `prefers-reduced-motion`.
- **Estados**: Skeleton loaders discretos para carga de tablas/reportes; estados vacíos claros con una única acción siguiente.

## 3. ROLES Y ACCESO

1. **Administrador**:
   - Gestiona usuarios (crear, editar, activar/desactivar, restablecer contraseña).
   - Configura tarifas, tipos de fruta, clientes, empresa, series de comprobantes e impresora.
   - Accede al Dashboard, **Módulo de Reporte de Cajas** y **Módulo de Reporte de Ventas (Excel/PDF)**.
   - Puede anular cualquier venta (con motivo obligatorio) y cerrar cajas abiertas si es necesario.
2. **Cajero**:
   - Solo accede a su apertura de caja, pantalla de **Ventas Rápidas**, historial rápido de su turno (para reimprimir) y cierre de su propia caja.
   - No puede ver cajas ni reportes de otros cajeros.

- Login con usuario/correo y contraseña. Seeder inicial con 1 Administrador y 1 Cajero de prueba.

## 4. APERTURA, MONITOREO Y CIERRE DE CAJA

- **Bloqueo estricto**: Al iniciar sesión, si el cajero no tiene una caja `abierta`, cualquier acceso a Ventas redirige a **"Abrir Caja"** (monto inicial en efectivo, turno/observación opcional).
- **Unicidad**: Un cajero solo puede tener **una caja abierta** a la vez (validado a nivel de servicio y restricción lógica).
- **Caja en tiempo real (en pantalla de ventas)**: Panel lateral compacto con actualización automática (Livewire o `fetch` cada 5–10s y al instante tras cada venta) mostrando: monto inicial, total cobrado en efectivo, cantidad de tickets emitidos y desglose por tarifa.
- **Pre-cierre y Arqueo Ciego/Asistido**:
  - Muestra resumen del turno: monto inicial + ventas válidas por tarifa - anulaciones = **Total Esperado**.
  - Campo numérico grande para ingresar el **Efectivo Contado** (opcionalmente calculadora rápida de billetes/monedas).
  - Cálculo en vivo de la **Diferencia** (Sobrante en verde / Faltante en rojo / Cuadre exacto).
  - Botón para **Imprimir Resumen de Pre-cierre / Cierre en 80mm**.
  - Al confirmar el cierre, la caja cambia a estado `cerrada`, registra hora exacta, contado, diferencia y observación, y bloquea nuevas ventas.

## 5. VENTAS RÁPIDAS (PANTALLA PRINCIPAL DEL CAJERO)

Diseñada en layout **`100dvh` sin scroll de página** (2 columnas en escritorio/tablet: ~68% zona de cobro / ~32% resumen de turno y último ticket) para **atender en < 3 segundos por vehículo/ingreso**:

1. **Selector de modo de cobro (Switch superior)**:
   - **Modo Turbo (1 clic = cobra e imprime)**: Ideal para hora punta. Un clic o atajo de teclado en la tarifa registra la venta y dispara la impresión 80mm al instante.
   - **Modo Confirmar**: Selecciona tarifa/cantidad/fruta/placa y confirma con `Enter` o botón "Cobrar".
2. **Cuadrícula de Tarifas**:
   - Botones grandes ordenados por prioridad, mostrando: nombre de tarifa, precio en `tabular-nums`, indicador de color y **badge del atajo de teclado** (`1`..`9`, `F1`..`F9`).
   - **Monto Personalizado ("Otro monto")**: Botón dedicado que abre un panel/teclado numérico táctil en pantalla (sin modal pesado) para cobrar tarifas variables al instante.
3. **Campos Opcionales sin Fricción (nunca bloquean la venta)**:
   - **Tipo de fruta**: Chips de acceso rápido (los 4–6 más frecuentes configurados por el admin) + selector/búsqueda rápida o texto libre. Por defecto vacío/"No especificado".
   - **Cantidad**: Stepper táctil `- 1 +` (por defecto `1`, resetea a `1` tras cada cobro).
   - **Comprobante**: Toggle rápido `Ticket` (default) / `Nota de venta`.
   - **Cliente**: Por defecto `"CLIENTE VARIOS"` (ID fijo o nullable). Búsqueda rápida / creación inline (documento + nombre) solo si el cliente pide comprobante con datos.
   - **Placa / Observación**: Input compacto opcional con auto-mayúsculas.
4. **Último Ticket Emitido (Acceso Inmediato)**:
   - Tarjeta fija en el panel derecho con el último comprobante generado (`T001-000124`, monto, hora) y botón de **Reimprimir en 1 clic** (sin ir a buscarlo en menús).
5. **Protección Anti-Doble Cobro**:
   - Deshabilitar el botón de tarifa durante la petición (`isSubmitting`) y usar token de idempotencia o bloqueo breve para evitar tickets duplicados por doble tap.

## 6. COMPROBANTES E IMPRESIÓN TÉRMICA 80MM

- Dos tipos: **Ticket de Cobro** (`T001-000001`) y **Nota de Venta** (`NV01-000001`), con numeración correlativa independiente y **bloqueo pesimista (`lockForUpdate()`) dentro de transacción DB** para garantizar cero duplicados bajo concurrencia.
- **Formato 80mm** (ancho útil ~72mm, tipografía monoespaciada/limpia de alto contraste para térmica):
  - Logo monocromático opcional, Nombre comercial / Razón social, RUC, Dirección.
  - Tipo y Serie-Número de comprobante.
  - Fecha y hora exacta, Cajero, Caja #, Cliente (si aplica), Placa/Obs (si aplica), Tipo de fruta (si aplica).
  - Detalle (Concepto, Cantidad, P. Unit, Total) y Total en grande.
  - Pie de página configurable.
- Vista dedicada de impresión con `@media print` optimizada para 80mm (`@page { size: 80mm auto; margin: 0; }`) e invocación automática de `window.print()` (y retorno automático a la pantalla de ventas tras imprimir).
- **Reimpresión y Anulación**: Reimpresión ilimitada (marcando "REIMPRESIÓN" opcional) y anulación solo por Administrador (o cajero con permiso/PIN si se habilita) registrando usuario, fecha y motivo.

## 7. MÓDULOS DEL ADMINISTRADOR

### 7.1 Dashboard Operativo
- Cards KPI (`tabular-nums`): Ingresos del día, Total de ingresos/vehículos hoy, Cajas abiertas ahora, Ticket promedio.
- Gráfico simple y limpio (o barras CSS/Chart.js minimalista) de ingresos por hora del día y desglose por tarifa.
- Monitor en vivo de cajas abiertas (cajero, hora apertura, monto actual).

### 7.2 Módulo de Reporte de Cajas (Arqueos y Turnos)
- **Filtros**: Rango de fechas (Hoy, Ayer, Esta semana, Este mes, Personalizado), Cajero, Estado (`Abierta`, `Cerrada`), y filtro de auditoría (`Todas`, `Con faltante`, `Con sobrante`, `Cuadre exacto`).
- **Resumen superior**: Total esperado, Total contado, Diferencia neta acumulada, Cantidad de cajas cerradas/abiertas.
- **Tabla de Cajas**: `# Caja`, Cajero, Apertura, Cierre, Monto Inicial, Ventas (cant. y monto), Anulaciones, Esperado, Contado, Diferencia (badge semántico), Estado.
- **Detalle de Caja (Drawer o vista dedicada)**: Desglose por tarifa de esa caja, listado de ventas y anulaciones del turno, y botón de **Imprimir Cierre 80mm** + **Exportar detalle a Excel / PDF**.

### 7.3 Módulo de Reporte de Ventas (Exportable a Excel y PDF)
- **Filtros combinables**: Rango de fecha y hora, Cajero, Caja #, Tarifa, Tipo de fruta, Tipo de comprobante (`Ticket` / `Nota de venta`), Estado (`Válida` / `Anulada`), Búsqueda por número de comprobante o placa/cliente.
- **Vista previa en pantalla**: KPIs del filtro aplicado (Total neto válido, Cantidad de ventas, Total anulado) + tabla paginada con `tabular-nums`.
- **Exportación a Excel (`.xlsx`)**:
  - Generado con `maatwebsite/excel` (`FromQuery` / `WithHeadings` / `WithMapping` / `WithStyles` / `ShouldAutoSize`).
  - Incluye cabecera con título del reporte y filtros aplicados, columnas formateadas (moneda `#,##0.00`, fechas), fila final de totales y hoja limpia lista para contabilidad.
- **Exportación a PDF (`.pdf`)**:
  - Generado con `barryvdh/laravel-dompdf` en tamaño A4 (horizontal si hay muchas columnas o vertical compacto).
  - Diseño editorial minimalista: cabecera con logo/empresa/RUC, fecha de generación, resumen de filtros, tarjetas de totales, tabla limpia con filas cebradas sutiles y paginación (`Página X de Y`).

### 7.4 Mantenedores (CRUDs)
- **Usuarios**: Nombre, email/usuario, rol (`admin`, `cajero`), estado activo/inactivo, cambio de contraseña.
- **Tarifas**: Nombre, monto, color indicador, orden de aparición en grilla, atajo de teclado (`1-9`), estado activa/inactiva.
- **Tipos de Fruta**: Nombre, estado activo/inactivo, marcar como "frecuente/chip rápido" y orden.
- **Clientes**: Nombre/Razón social, tipo/número de documento, teléfono (opcional).
- **Configuración de Empresa**: Nombre, RUC, dirección, teléfono, logo, series iniciales (`T001`, `NV01`), pie de ticket, modo de cobro por defecto.

## 8. BASE DE DATOS (Migraciones con índices, FKs y SoftDeletes)

Tablas principales:
- `users`: `id`, `name`, `username` (unique), `email` (unique), `password`, `role` (`admin|cajero`), `is_active`, `timestamps`, `softDeletes`.
- `cash_registers`: `id`, `user_id` (FK), `opening_amount`, `opened_at`, `closed_at` (nullable), `expected_amount`, `counted_amount` (nullable), `difference` (nullable), `status` (`open|closed`), `notes`, `closed_by` (FK nullable), `timestamps`. Índices en `(user_id, status)` y `opened_at`.
- `tariffs`: `id`, `name`, `amount` (decimal 10,2), `color`, `shortcut_key` (nullable), `sort_order`, `is_active`, `timestamps`, `softDeletes`.
- `fruit_types`: `id`, `name`, `is_quick` (boolean), `sort_order`, `is_active`, `timestamps`, `softDeletes`.
- `customers`: `id`, `document_type`, `document_number` (nullable, index), `name`, `is_default` (boolean), `timestamps`, `softDeletes`.
- `document_sequences`: `id`, `document_type` (`ticket|nota_venta`), `series` (ej. `T001`), `current_number` (unsignedBigInteger), `timestamps`. (Para bloqueo pesimista limpio por serie).
- `sales`: `id`, `cash_register_id` (FK), `user_id` (FK), `customer_id` (FK nullable), `tariff_id` (FK nullable si es monto libre), `fruit_type_id` (FK nullable), `fruit_type_custom` (nullable), `document_type` (`ticket|nota_venta`), `series`, `number`, `full_number` (unique por tipo/serie), `concept`, `quantity`, `unit_price`, `total`, `plate` (nullable), `notes` (nullable), `status` (`valid|voided`), `voided_at` (nullable), `voided_by` (FK nullable), `void_reason` (nullable), `timestamps`. Índices en `created_at`, `(cash_register_id, status)`, `document_type`, `user_id`.
- `settings`: `id`, `company_name`, `ruc`, `address`, `phone`, `logo_path`, `ticket_footer`, `default_quick_mode` (boolean), `timestamps`.

## 9. REQUISITOS DE CALIDAD Y ARQUITECTURA

- **Arquitectura limpia**:
  - `FormRequest` para todas las validaciones con mensajes en español.
  - `Services`: `CashRegisterService` (apertura, cálculo de esperado, cierre), `SaleService` (registro atómico con `DB::transaction`, `lockForUpdate` en `document_sequences`), `ReportService` (queries reutilizables tanto para la vista web como para Excel y PDF).
  - `Policies` y `Middleware` de rol para garantizar que un cajero jamás acceda a cajas o ventas ajenas ni a rutas admin.
- **Interfaz 100% en español**, responsive y optimizada para pantallas táctiles y monitores de garita.

## 10. FORMA DE ENTREGA

Trabaja por fases ordenadas y **espera mi confirmación entre cada una**:

1. **Fase 1**: Instalación, configuración de Tailwind + tipografías (`Plus Jakarta Sans` / `JetBrains Mono`), paquetes (`maatwebsite/excel`, `barryvdh/laravel-dompdf`), autenticación, roles, middleware y seeders.
2. **Fase 2**: Migraciones, modelos, relaciones e índices.
3. **Fase 3**: Apertura y cierre de caja con bloqueo de ventas y pre-cierre.
4. **Fase 4**: Pantalla de Ventas Rápidas (`100dvh`, modo 1-clic vs confirmar, teclado numérico "Otro monto", chips de fruta, atajos de teclado, panel de caja en tiempo real y último ticket).
5. **Fase 5**: Comprobantes (Ticket 80mm / Nota de venta), vista `@media print`, reimpresión y anulación.
6. **Fase 6**: Panel Admin: Dashboard + **Módulo de Reporte de Cajas** + **Módulo de Reporte de Ventas con exportación a Excel y PDF** + CRUDs.
7. **Fase 7**: Guía de despliegue en VPS Linux y configuración de Chrome en modo `--kiosk-printing` para impresora térmica 80mm.

Entrega el código completo de cada archivo indicando su ruta exacta en el proyecto. Empieza con la **Fase 1**.
