# Garita de mercado

Aplicación de cobro de ingreso de mercadería. Incluye cobro directo o con revisión, comprobantes térmicos de 80 mm, historial, arqueo, cierre y anulaciones.

## Desarrollo local

Se verificó PHP **8.3.30** en Apache de XAMPP y PHP **8.5.0** en el `PATH`. El `php.exe` original en `C:\xampp\php` es **8.0.30** y no sirve para Laravel 13. Usa PHP 8.3 o superior, Composer 2 y una versión de Node compatible con Vite 8 (se usó Node 24).

Para instalar en un entorno nuevo, desde la raíz del proyecto y con PowerShell:

```powershell
composer install
npm.cmd ci
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate
php artisan db:seed
npm.cmd run build
php artisan serve
```

Los comandos de copia y creación de clave/base corresponden **solo a instalaciones nuevas**. El seeder imprime las contraseñas aleatorias de `admin` y `cajero` al crearlos por primera vez y agrega tarifas de prueba de S/ 4.00, S/ 6.00 y S/ 7.00. Los datos de demostración solo se cargan en `APP_ENV=local` y conservan las contraseñas de cuentas existentes.

En este XAMPP se puede entrar desde [localhost/sistemas/garitamercado1/public/ingresar](http://localhost/sistemas/garitamercado1/public/ingresar). Si configuras un host dedicado en Apache, usa `public/` como `DocumentRoot` y actualiza `APP_URL`. El acceso en el puesto usa únicamente recursos locales: Blade, Tailwind, Alpine.js y Plus Jakarta Sans en WOFF2.

## Administrador y base de datos

Usa `php artisan garita:crear-admin` para crear una cuenta de administrador con tu propio usuario y contraseña. El comando pide la contraseña de forma oculta y rechaza usuarios o correos ya existentes. Las cuentas de demostración no se aprovisionan en producción.

El proyecto en XAMPP usa SQLite. Las migraciones y el cobro también se probaron en una instancia local aislada de MySQL 8.4.3. Para MySQL, crea un esquema propio, configura `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`, y ejecuta las migraciones en ese esquema.

## Primer turno e impresión de 80 mm

1. Entra como `cajero` y abre caja con el efectivo inicial. Se admite `0.00` y diez céntimos pueden ingresarse como `0,10`.
2. Una vez recibido el efectivo, toca una tarifa o pulsa su atajo con el foco en «Tarifas de ingreso». Atiende el siguiente ingreso cuando el puesto vuelva a habilitar las tarifas.
3. Si aparece «Resultado por verificar», usa «Verificar cobro» o «Reintentar mismo cobro». Si la venta ya se registró, se recupera el mismo folio. Si el ticket no salió, usa «Reimprimir»; eso genera una copia con la misma numeración.

Configura los datos del ticket desde **Administración → Configuración**. Para preparar el controlador de 80 mm, la impresión silenciosa de Chrome y la prueba de corte, consulta [Preparar la térmica de 80 mm](docs/puesta-en-marcha.md#4-preparar-la-térmica-de-80-mm).

## Cobro con revisión y cierre del turno

- **Confirmar antes de cobrar** se guarda como preferencia del puesto. **Otro monto** y **Más datos** abren la revisión para un solo cobro aunque el modo habitual sea directo. Se puede ingresar un importe por cada ingreso, cambiar la cantidad, elegir «Nota de venta» y añadir fruta, placa, observación o un cliente identificado por documento. Los comprobantes son internos.
- El límite de **Otro monto** es por ingreso y se controla en **Administración → Configuración**. `GARITA_CUSTOM_MAX_CENTS` (céntimos) y `GARITA_CUSTOM_AMOUNT` en `.env` son valores iniciales. Para cargar el catálogo local de demostración tras actualizar, ejecuta `php artisan db:seed --class=LocalFruitTypesSeeder`.
- **Mis turnos** permite consultar los comprobantes propios. En **Cerrar caja**, compara el esperado con el efectivo contado, imprime el pre-cierre si lo necesitas y confirma el cierre. Si el turno cambió mientras contabas, vuelve a revisar los valores antes de confirmar.
- Desde **Administración → Ver turno**, un administrador puede anular una venta de una caja abierta tras devolver todo el efectivo, o cerrar excepcionalmente la caja indicando el motivo. El cierre definitivo conserva el arqueo original; no se pueden anular cobros de cajas cerradas.

## Administración y reportes

- El perfil `admin` gestiona usuarios, tarifas, tipos de fruta, clientes y la configuración del mercado. Desactivar un registro lo retira de la operación sin borrar su historial. Los datos del ticket pueden configurarse desde el panel; las variables de `.env` sirven como valores iniciales hasta guardar la configuración. El logotipo es opcional y las reimpresiones conservan el logotipo que tenía el comprobante original.
- Al cambiar una serie no se reinicia su numeración. Usar nuevamente una serie anterior reanuda su último correlativo. Los cambios de tarifa, serie o modo predeterminado se reflejan al volver a cargar el puesto; si un importe cambió con la pantalla abierta, se solicita confirmar el precio nuevo.
- **Ventas** filtra por fecha y hora de emisión en Lima; **Cajas**, por fecha de apertura en Lima. Por defecto se muestra el día actual; deja ambos campos de fecha en blanco para consultar todos los días. El resumen se calcula sobre todo el filtro, sin limitarse a los registros de la página. En cajas, los totales de esperado, contado y diferencia corresponden a cierres definitivos.
- Los enlaces de exportación usan el filtro aplicado. Excel guarda importes como celdas numéricas en soles, y PDF usa A4 horizontal. Por descarga se admiten hasta 15 000 filas en Excel y 1 500 en PDF; combina filtros para exportar conjuntos mayores en partes.

## Actualizar desde GitHub

En **Administración → Configuración → Actualizaciones del sistema**, un administrador puede solicitar la versión de `main` de `BPIngenieros/garitamercado`. Habilita el actualizador con `SYSTEM_UPDATE_ENABLED=true` y ejecuta `php artisan garita:actualizar` cada minuto desde la raíz del proyecto (Programador de tareas en Windows o cron en Linux). El usuario de esa tarea debe poder escribir en el checkout de Git en `main` y en `storage`, y tener Git, Composer y Node/npm disponibles en el entorno de la tarea. Las rutas de los ejecutables se pueden configurar en `.env`.

En CloudPanel con MySQL/MariaDB local (`127.0.0.1:3306`), configura además `SYSTEM_UPDATE_CLOUDPANEL=true` y programa la tarea como el usuario del sitio. Ese usuario debe poder exportar su base con `clpctl db:export` y el usuario de MariaDB configurado en Laravel debe poder aplicar las migraciones. Si el cron no encuentra Composer, configura `SYSTEM_UPDATE_COMPOSER=/usr/local/bin/composer` en `.env`; si Node se instaló para el usuario, añade su carpeta `bin` al `PATH` del cron. Después de editar `.env`, ejecuta `php artisan config:clear` con la misma versión de PHP que usará la tarea.

Antes de cambiar de versión, el actualizador guarda un respaldo privado en `storage/app/private/system-update/backups`: una copia para SQLite o un `.sql.gz` exportado por CloudPanel. Solo incorpora versiones que permiten avanzar sin fusionar historiales ni sobrescribir archivos ignorados. Si la instalación se interrumpe después de incorporar código, revisa `storage/logs`, corrige la causa y ejecuta `php artisan garita:actualizar --retry`. Para otras instalaciones con MySQL, usa el procedimiento de la [guía de puesta en marcha](docs/puesta-en-marcha.md).

## Verificación

```powershell
php artisan test
php vendor/bin/pint --test
npm.cmd run build
```

La especificación y el orden de las fases están en [`prompt-v3.md`](prompt-v3.md).

Para instalar en el VPS, recuperar una copia o validar la impresión de 80 mm, consulta la [guía de puesta en marcha](docs/puesta-en-marcha.md).
