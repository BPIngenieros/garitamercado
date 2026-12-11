# Puesta en marcha de la garita

Esta guía usa **XAMPP en Windows** para desarrollo, **Ubuntu 24.04 con Nginx, PHP 8.3-FPM y MySQL 8.4 LTS** como referencia para el VPS, y **Chrome en Windows** para el puesto de cobro. Sustituye `garita.example.com` por tu dominio. La impresora y el controlador se instalan en el **puesto de cobro**, aunque la aplicación corra en el VPS.

## 1. Verificar XAMPP

Desde PowerShell, en la raíz del proyecto:

```powershell
php -v
php --ini
composer check-platform-reqs
node -v
php artisan migrate:status
```

Laravel 13 requiere PHP 8.3 o superior. En el equipo de desarrollo, Apache sirve PHP **8.3.30**, aunque el ejecutable original `C:\xampp\php\php.exe` es 8.0.30. La versión de Laravel que ves al abrir el navegador la determina Apache, no el `php.exe` en tu `PATH`. Revisa `LoadModule php_module` y `PHPINIDir` en `C:\xampp\apache\conf\extra\httpd-xampp.conf` si no coinciden. Para las extensiones de Excel y PDF, ejecuta la comprobación de Composer con el mismo PHP que usa Apache. En este equipo puedes usar `C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe` para `artisan`.

- **Proyecto ya instalado:** entra en [la garita en XAMPP](http://localhost/sistemas/garitamercado1/public/ingresar). Al actualizar el código, revisa `.env`, ejecuta `composer install`, `npm.cmd ci`, `npm.cmd run build` y `php artisan migrate`. Conserva tu `APP_KEY` y la base existente.
- **Instalación nueva:** usa los comandos iniciales de [`README.md`](../README.md). El seeder de demostración es solo para `APP_ENV=local`.
- **Host Apache dedicado:** si vas a usar `garita.test`, agrega la entrada `127.0.0.1 garita.test` al archivo `hosts` de Windows. Añade un VirtualHost en `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, comprueba la configuración con `C:\xampp\apache\bin\httpd.exe -t` y reinicia Apache:

  ```apache
  <VirtualHost *:80>
      ServerName garita.test
      DocumentRoot "C:/xampp/htdocs/sistemas/garitamercado1/public"
      <Directory "C:/xampp/htdocs/sistemas/garitamercado1/public">
          AllowOverride All
          Require all granted
      </Directory>
  </VirtualHost>
  ```

  Conserva el VirtualHost general de `localhost` como destino predeterminado si XAMPP sirve otros sitios. Configura `APP_URL=http://garita.test` para este proyecto. Por HTTP local, deja `SESSION_SECURE_COOKIE=false`; en el VPS con HTTPS será `true`. Usa `APP_DEBUG=false` si otros equipos van a acceder a la instalación.

XAMPP puede traer MariaDB, y esta instalación de desarrollo usa SQLite. Si ya existen **cobros reales** en una base de otro motor, prepara y concilia la transferencia antes del cambio: ejecutar `migrate` en MySQL crea el esquema, pero no importa datos de SQLite o MariaDB.

## 2. Preparar y publicar en el VPS

1. Crea un registro DNS para el dominio y deja accesibles HTTP/HTTPS. Limita SSH a los operadores autorizados. Si MySQL está en el mismo VPS, usa el socket local y no publiques el puerto 3306.
2. Instala Nginx, PHP-FPM y las extensiones de la aplicación. Instala Composer 2 y Node 24 LTS; usa los archivos de bloqueo del proyecto. Instala **MySQL 8.4 LTS** desde un canal compatible ([repositorio APT de MySQL](https://dev.mysql.com/doc/mysql-apt-repo-quick-guide/en/)) o usa un servicio MySQL administrado. Verifica `SELECT VERSION()` antes de migrar.

   ```bash
   sudo apt update
   sudo apt install nginx php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring \
     php8.3-xml php8.3-zip php8.3-gd php8.3-curl php8.3-intl \
     unzip certbot python3-certbot-nginx
   ```

   Si usas un MySQL remoto, configura su endpoint privado y CA (`MYSQL_ATTR_SSL_CA`) según el proveedor y verifica desde el VPS que la conexión PHP negocia TLS. Mantén el reloj del VPS sincronizado: las fechas se guardan en UTC y se muestran en hora de Lima.
3. Crea el esquema y dos cuentas MySQL: una de ejecución, con permisos de lectura y escritura de datos, y otra para migraciones. El ejemplo usa un MySQL local. Ejecuta estas instrucciones como administrador de MySQL; cambia las contraseñas del ejemplo y guárdalas en un gestor de secretos:

   ```sql
   CREATE DATABASE garita CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'garita_app'@'localhost' IDENTIFIED BY 'SUSTITUIR_CLAVE_APP';
   GRANT SELECT, INSERT, UPDATE, DELETE ON garita.* TO 'garita_app'@'localhost';
   CREATE USER 'garita_migracion'@'localhost' IDENTIFIED BY 'SUSTITUIR_CLAVE_MIGRACION';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
     ON garita.* TO 'garita_migracion'@'localhost';
   ```

4. Copia el proyecto a `/srv/garita` como usuario de despliegue, con grupo `www-data`. Transfiere el código y los archivos de bloqueo, sin el `.env` de Windows, bases SQLite, credenciales de prueba, `vendor/`, `node_modules/` ni archivos generados de `bootstrap/cache/`. En una actualización, conserva el `.env` y `storage/` que ya están en el VPS.

   ```bash
   sudo install -d -m 2750 -o "$USER" -g www-data /srv/garita
   cd /srv/garita
   umask 027
   # Después de copiar el código:
   sudo chgrp -R www-data /srv/garita
   chmod -R u=rwX,g=rX,o= app bootstrap config database lang public resources routes
   mkdir -p storage/app/private/garita/logos storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
   sudo chgrp -R www-data storage bootstrap/cache
   chmod -R ug=rwX,o= storage bootstrap/cache
   find storage bootstrap/cache -type d -exec chmod g+s {} +
   composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
   composer check-platform-reqs --no-dev
   npm ci
   npm run build
   test -f public/build/manifest.json
   ```

   Nginx y PHP-FPM deben poder leer el código y `public/build`. Solo `storage/` y `bootstrap/cache/` necesitan escritura por PHP-FPM. Si el grupo del usuario de FPM es distinto, ajusta `www-data`. No crees un enlace público hacia `storage/app/private`.
5. En la primera instalación, copia `.env.example` a `.env`, conserva la línea `APP_KEY=` vacía hasta crear la clave y ajusta su contenido. Protege el archivo con `chmod 640 .env` y `sudo chgrp www-data .env`. Configura siempre la URL HTTPS final:

   ```dotenv
   APP_NAME="Garita de mercado"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://garita.example.com
   APP_LOCALE=es
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_DATABASE=garita
   DB_USERNAME=garita_app
   DB_PASSWORD="SUSTITUIR_CLAVE_APP"
   SESSION_DRIVER=database
   SESSION_ENCRYPT=true
   SESSION_SECURE_COOKIE=true
   SESSION_HTTP_ONLY=true
   CACHE_STORE=database
   QUEUE_CONNECTION=sync
   ```

   Las exportaciones actuales se generan en la solicitud. Para esta configuración no hace falta un worker de colas. Comprueba los límites de PHP-FPM si vas a exportar reportes cerca de los máximos de 15 000 filas en Excel o 1 500 en PDF.

6. Genera la clave **solo en una instalación nueva sin `APP_KEY`**. Para una actualización, pausa nuevos cobros, resuelve las operaciones pendientes en cada puesto, activa mantenimiento con `php artisan down` y toma la copia de seguridad de la sección 3 antes de sustituir el código. Ejecuta las migraciones con la cuenta separada y reconstruye las cachés con el usuario de despliegue:

   ```bash
   # Primera instalación solamente, con APP_KEY vacío:
   php artisan key:generate --force

   # Instalar o actualizar el esquema:
   php artisan config:clear
   read -rsp 'Clave de migraciones: ' MIGRATION_PASSWORD; printf '\n'
   DB_USERNAME=garita_migracion DB_PASSWORD="$MIGRATION_PASSWORD" php artisan migrate --force
   unset MIGRATION_PASSWORD
   php artisan migrate:status
   php artisan optimize
   ```

   Si un comando falla, diagnostica el error antes de continuar. No ejecutes `migrate:fresh` ni seeders de demostración con datos del mercado. Crea el primer administrador, si aún no existe, con `php artisan garita:crear-admin`. Conserva `APP_KEY` en el gestor de secretos; no la regeneres al restaurar.

7. Configura `/etc/nginx/sites-available/garita`. Mantén el sitio en HTTP solo para tramitar el certificado; la operación y el inicio de sesión usan HTTPS:

   ```nginx
   server {
       listen 80;
       server_name garita.example.com;
       root /srv/garita/public;
       index index.php;

       location / {
           try_files $uri $uri/ /index.php?$query_string;
       }

       location = /index.php {
           include fastcgi_params;
           fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
           fastcgi_pass unix:/run/php/php8.3-fpm.sock;
       }

       location ~ \.php(?:/|$) { return 404; }
       location ~ /\.(?!well-known(?:/|$)) { deny all; }
   }
   ```

   ```bash
   sudo ln -s /etc/nginx/sites-available/garita /etc/nginx/sites-enabled/garita
   sudo nginx -t
   sudo systemctl reload nginx
   sudo certbot --nginx --redirect -d garita.example.com
   sudo certbot renew --dry-run
   sudo systemctl reload php8.3-fpm
   php artisan up
   curl --fail https://garita.example.com/up
   ```

   Verifica `/ingresar` en HTTPS, la carga del CSS y la fuente local, el inicio de sesión con ambos roles y la descarga de un reporte de prueba. Comprueba que `/.env` y `/database/database.sqlite` no sirvan archivos (deben responder 403 o 404). `/up` prueba que Laravel arranca; el acceso y el reporte comprueban además la conexión a la base. Desde el panel, carga tarifas reales, atajos, nombre y RUC antes de abrir al público. Haz el piloto primero en una base de pruebas separada.

## 3. Copias de seguridad y restauración

### MySQL en el VPS

Programa una copia diaria y otra antes de cada actualización. Mantén una copia cifrada fuera del servidor, no bajo `public/`, y vigila las fallas de las tareas programadas. Conserva la versión desplegada y `APP_KEY` por separado del volcado. No ejecutes cambios de esquema al mismo tiempo que el respaldo.

Crea un usuario de respaldo (`SELECT`, `SHOW VIEW` y `TRIGGER` sobre `garita.*`) y registra sus credenciales de forma interactiva con `mysql_config_editor`. Ejecuta la copia con el usuario del sistema que creó ese perfil:

```bash
mysql_config_editor set --login-path=garita-backup --host=localhost \
  --user=garita_backup --password
```

```bash
(
  set -euo pipefail
  umask 077
  respaldo="$HOME/copias-garita/$(date -u +%Y%m%dT%H%M%SZ)"
  mkdir -p "$HOME/copias-garita"
  mkdir "$respaldo"
  mysqldump --login-path=garita-backup --single-transaction --quick \
    --no-tablespaces --set-gtid-purged=OFF --skip-add-drop-table \
    --default-character-set=utf8mb4 garita | gzip -c > "$respaldo/garita.sql.gz"
  tar -czf "$respaldo/logos.tar.gz" -C /srv/garita/storage/app/private garita/logos
  cd "$respaldo"
  sha256sum garita.sql.gz logos.tar.gz > SHA256SUMS
)
```

El volcado incluye folios, arqueos y auditoría. El archivo de logotipos conserva los originales necesarios para reimprimir. Trata como completa solo una copia con ambos archivos y `SHA256SUMS`. `mysql_config_editor` protege el perfil de la exposición accidental; no reemplaza un gestor de secretos ni los permisos del usuario del sistema.

**Restaurar sin sobrescribir producción:** crea `garita_restauracion` con `utf8mb4` y usa un perfil MySQL `garita-restore` con permisos de importación sobre ese esquema. Restaura con la misma versión de código que generó la copia:

```bash
cd /ruta/a/la/copia
sha256sum --check SHA256SUMS
set -o pipefail
gzip -dc garita.sql.gz | mysql --login-path=garita-restore \
  --default-character-set=utf8mb4 garita_restauracion
mkdir -p "$HOME/prueba-garita-storage"
tar -xzf logos.tar.gz -C "$HOME/prueba-garita-storage"
```

Si la verificación o la importación falla, detén el procedimiento. Desde una instancia de ensayo que use la base restaurada y los logotipos recuperados, compara el número de ventas válidas y anuladas, sus montos, el correlativo por serie y el último cierre con la referencia del respaldo. Reimprime un comprobante con logotipo y comprueba el PDF y el Excel. No abras la instancia restaurada a ventas reales hasta definir cuál base será la única activa.

Si se necesita recuperar producción: pausa el cobro, conserva la base anterior, determina qué operaciones ocurrieron después de la copia y **concilia los folios ya entregados** antes de reabrir. En particular, no vuelvas a emitir desde una serie recuperada si pudo avanzar después del respaldo: conserva evidencia de esos folios y usa una serie nueva, o concilia la numeración antes de reactivar la anterior. Cambia `DB_DATABASE` al esquema verificado, ajusta sus permisos, recupera `APP_KEY` y los logotipos, invalida las sesiones de la copia y vuelve a ejecutar `php artisan optimize`. Reabre el acceso tras verificar el arqueo y probar ambos roles. Antes de actualizar código con cambios de esquema, acuerda cómo recuperar una versión compatible; no reviertas migraciones de producción a ciegas.

### SQLite en XAMPP

Si la base de `.env` es `database/database.sqlite`, puedes hacer una copia consistente con PHP 8.3 y `sqlite3`; no basta copiar el archivo mientras está recibiendo escrituras. Desde la raíz del proyecto:

```powershell
$env:GARITA_SQLITE_ORIGEN = (Resolve-Path .\database\database.sqlite).Path
$dir = Join-Path $env:LOCALAPPDATA "Garita\copias\$(Get-Date -Format 'yyyyMMdd-HHmmss')"
New-Item -ItemType Directory -Path $dir -ErrorAction Stop | Out-Null
$env:GARITA_SQLITE_COPIA = Join-Path $dir 'garita.sqlite'
@'
<?php
$source = new SQLite3(getenv('GARITA_SQLITE_ORIGEN'), SQLITE3_OPEN_READONLY);
$copy = new SQLite3(getenv('GARITA_SQLITE_COPIA'), SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
$source->busyTimeout(5000);
if (!$source->backup($copy) || $copy->querySingle('PRAGMA integrity_check') !== 'ok') {
    exit(1);
}
echo "Copia SQLite verificada", PHP_EOL;
'@ | php
if ($LASTEXITCODE -ne 0) { throw 'Falló la copia SQLite' }
if (Test-Path .\storage\app\private\garita\logos) {
    Copy-Item .\storage\app\private\garita\logos -Destination $dir -Recurse -ErrorAction Stop
}
Get-FileHash $env:GARITA_SQLITE_COPIA -Algorithm SHA256
```

Si usas otra ruta en `DB_DATABASE`, ajusta el archivo de origen. Para ensayar la recuperación, apunta una **segunda instalación local** a una copia de `garita.sqlite` con su propio `DB_DATABASE`, su directorio `storage` y los logotipos del respaldo. Mantén la SQLite original intacta y no ejecutes seeders sobre la restauración.

## 4. Preparar la térmica de 80 mm

1. Instala el controlador del fabricante en Windows y prueba su página de diagnóstico. Selecciona la impresora térmica como predeterminada, desactiva la gestión automática de la predeterminada si Windows la cambia y selecciona rollo de **80 mm**. La plantilla usa un ancho útil de **72 mm** con márgenes internos.
2. En Chrome, abre el puesto sin impresión silenciosa y prueba la vista manual. Selecciona la térmica, escala **100 %**, márgenes sin añadir y encabezados/pies de Chrome desactivados. Si el driver fija el tamaño de papel o el corte, ajusta esos parámetros en sus preferencias. Confirma que se leen tildes, nombre largo, folio y total, y que el corte queda al final.
3. Cierra las ventanas de ese perfil y abre Chrome con un perfil dedicado y `--kiosk-printing`. En PowerShell:

   ```powershell
   $chrome = "$env:ProgramFiles\Google\Chrome\Application\chrome.exe"
   $perfil = "$env:LOCALAPPDATA\ChromeGarita"
   & $chrome "--user-data-dir=$perfil" --kiosk-printing "https://garita.example.com/caja"
   ```

   Ajusta `$chrome` si tu instalación está en otra ruta. Usa el mismo perfil y URL en cada turno. Verifica que imprime en la térmica y que no envía los tickets a PDF, a una impresora remota o a una cola distinta. Si aparece el diálogo, verifica que el perfil no estaba abierto sin el flag. Conserva un acceso sin `--kiosk-printing` como alternativa manual.
4. Si el aviso dice **«Impresión solicitada»**, revisa la cola y el papel: el navegador no confirma que el ticket salió físicamente. Usa **Reimprimir** con el mismo folio si no salió; no vuelvas a cobrar. Después de reponer papel o reconectar la impresora, revisa primero la cola para evitar una copia adicional.

## 5. Aceptación en un puesto piloto

Usa una base de prueba, un puesto real y la red prevista. Registra fecha, navegador, resolución, destino, modelo de impresora, controlador y versión de la aplicación.

| Comprobación | Resultado esperado para habilitar el puesto |
| --- | --- |
| 30 cobros seguidos de S/ 6.00 | Un folio y un ticket por cobro. Cronometra desde la pulsación hasta que las tarifas vuelven a estar habilitadas. Ordena las 30 mediciones: la **29.ª** es el p95 y debe ser **≤ 3 s**. Mide aparte desde la pulsación hasta que sale y se corta el papel. |
| Doble toque, tecla mantenida y reintento en otra pestaña | Un solo folio por intención. Una nueva operación con la misma tarifa sí registra otro ingreso. |
| Respuesta perdida tras registrar | «Resultado por verificar»; al consultar o reintentar se recupera el mismo folio. El resumen no registra dos veces el mismo cobro. |
| Impresora desconectada o sin papel | El cobro registrado conserva su folio y no se repite. Reponer papel y reimprimir no altera la caja. |
| Efectivo: apertura S/ 20.00, válido S/ 6.00, anulado y devuelto S/ 4.00, conteo S/ 25.00 | Esperado S/ 26.00 y faltante de S/ 1.00. Verifica pre-cierre, cierre de 80 mm y que la caja cerrada ya no cobra. |
| Concurrentes y autorización | Dos aperturas del mismo cajero dejan una caja. Las ventas simultáneas de una serie reciben folios únicos. Si el saldo cambia antes de confirmar un cierre, se vuelve a mostrar el arqueo. Un cajero no accede a ventas o cajas ajenas. |
| Pantalla y legibilidad | Primera vista útil a 1366×768, controles alcanzables con pantalla estrecha y zoom al 200 %, lectura por teclado y tacto, textos largos y fuente de respaldo. Ticket y cierre legibles en papel real. |

Documenta tiempos y cualquier incidencia. Una prueba con impresión simulada sirve para comparar la aplicación local, pero no certifica la latencia ni la salida de papel del puesto.

### Resultados del ensayo local

| Prueba | Resultado |
| --- | --- |
| 30 cobros de S/ 6.00, Chromium en Windows, PHP 8.3.30 y SQLite aislada en `127.0.0.1`, impresión simulada | p95 **0,581 s** (mínimo 0,419 s; máximo 0,583 s). Se solicitaron 30 impresiones para 30 folios distintos y se añadieron S/ 180.00 al turno. |
| Fallo simulado al solicitar la impresión | Se conservó el cobro. Reimprimir usó el mismo folio y mantuvo los totales. |
| Pantalla en Chromium | A 1366×768, tarifas y último comprobante visibles al abrir. A 390×844 y 683×384 no hubo desbordamiento horizontal de página. |
| Copia SQLite de la sesión de ensayo antes de simular el fallo | `integrity_check` correcto; 31 comprobantes, S/ 184.00 y correlativo 31, incluyendo un cobro inicial de S/ 4.00. |
| Volcado y restauración en una segunda base MySQL 8.4.3 | Se recuperaron dos comprobantes, uno anulado, el correlativo 2, esperado S/ 26.00 y faltante S/ 1.00. El logotipo recuperado conservó su SHA-256. |

El tiempo hasta la salida del papel, el corte, la latencia en la red del mercado y el sitio HTTPS del VPS requieren validación en sus equipos de destino.
