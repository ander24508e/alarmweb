# Portal CSCM-SD

Portal institucional del Consejo de Seguridad Ciudadana Municipal de Santo Domingo, construido con Laravel 13, PHP 8.4+, Bootstrap 5, Livewire y PostgreSQL.

Incluye portada administrable, información de alarmas comunitarias, páginas institucionales, noticias, campañas, capacitaciones, preguntas frecuentes, galería, documentos de transparencia, redirecciones cortas y un panel privado para una cuenta administradora.

## Requisitos

- PHP 8.4 o superior con `pdo_pgsql`, `mbstring`, `gd`, `exif`, `intl`, `zip`, `bcmath` y `opcache`.
- Composer 2, Node.js 22+ y npm.
- PostgreSQL 17+ para producción. SQLite sirve para ejecutar la suite de pruebas.
- Docker Compose v2 si se usa el contenedor incluido.

## Desarrollo local con Docker

1. Copia `.env.example` a `.env`.
2. Define `APP_URL=http://localhost:8080`, `DB_PASSWORD` fuerte y los mismos valores de base de datos para Compose. En local deja `MAIL_MAILER=log`.
3. Genera una llave y copia el valor mostrado a `APP_KEY` en `.env`:

   ```sh
   php artisan key:generate --show
   ```

4. Construye y levanta PostgreSQL, publica el esquema y los datos de ejemplo:

   ```sh
   docker compose -f compose.yaml -f compose.local.yaml build
   docker compose -f compose.yaml -f compose.local.yaml up -d db
   docker compose -f compose.yaml -f compose.local.yaml run --rm app php artisan migrate --seed
   docker compose -f compose.yaml -f compose.local.yaml up -d app queue web
   ```

5. Abre <http://localhost:8080> y entra al panel en <http://localhost:8080/admin/login>.

`migrate --seed` crea la cuenta administradora fija definida en `config/admin.php` (`admin@cscm-sd.local`). Su contraseña inicial es `ADMIN_INITIAL_PASSWORD` o, si no se define, la de `config/admin.php`: cámbiala en el primer inicio de sesión. La carga de ejemplo está marcada como demostración para que pueda revisarse y editarse antes de difusión.

## Desarrollo con Laragon

Configura `.env` con `APP_ENV=local`, `APP_DEBUG=true`, `DB_CONNECTION=sqlite`, `DB_DATABASE=database/database.sqlite`, `DB_URL=` y `SESSION_SECURE_COOKIE=false`. Crea el archivo de SQLite si aún no existe. Después ejecuta:

```sh
composer install
npm install
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Para trabajar con Vite en modo observación, usa `npm run dev` en otra terminal. El archivo `.env.example` usa valores de despliegue y PostgreSQL; no copies secretos a Git.

## Administración

- Inicio de sesión: `/admin/login`; no existe registro público.
- Crea o modifica contenido desde el menú lateral. Los borradores, fechas futuras y elementos en papelera no aparecen en el portal público.
- La página de Alerta Global acepta solo enlaces HTTPS de tiendas oficiales y un QR PNG que debe cargar el administrador después de verificarlo.
- Los enlaces cortos se administran en **Enlaces cortos y QR**. Aceptan rutas internas seguras o direcciones HTTPS; no aceptan `/admin`, rutas recursivas, `//` ni enlaces HTTP.
- El teléfono y demás datos institucionales no se publican hasta activar la confirmación explícita en Configuración.
- La biblioteca multimedia acepta JPG, PNG, WebP y PDF, con tamaño y dimensiones limitados. Las imágenes públicas requieren texto alternativo.
- Sube el logotipo oficial desde Configuración cuando el área institucional lo proporcione. El SVG incluido es una reconstrucción temporal del material de referencia.

## Boost

Para instalar Laravel Boost y sus herramientas para agentes de código, sigue [la guía oficial de Laravel Boost](https://laravel.com/php/docs/master/boost):

```sh
composer require laravel/boost --dev
php artisan boost:install
```

## Pruebas y assets

```sh
php artisan test
npm run build
```

## Despliegue en Dokploy

1. Crea la aplicación como **Docker Compose** desde el repositorio y selecciona `compose.yaml`.
2. Añade las variables de `.env.example` desde el panel de secretos. Usa un dominio HTTPS real en `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, una `APP_KEY` persistente, contraseñas aleatorias y correo SMTP institucional.
3. Mantén `DB_HOST=db`, `DB_CONNECTION=pgsql`, `SESSION_SECURE_COOKIE=true` y `FILESYSTEM_DISK=public`. No publiques directamente los puertos de PostgreSQL ni PHP-FPM.
4. Asocia el dominio al servicio `web`, puerto `80`; deja que el proxy de Dokploy gestione TLS. El endpoint de salud es `/up`.
5. Antes de enviar tráfico a la nueva versión, ejecuta una vez en el contenedor `app`:

   ```sh
   php artisan migrate --force
   php artisan db:seed --class=SiteSettingsSeeder --force
   php artisan optimize
   ```

6. Crea la cuenta administrativa fija con `php artisan db:seed --class=AdminUserSeeder` (define antes `ADMIN_INITIAL_PASSWORD` en `.env`) y cambia la contraseña en el primer inicio de sesión. El nombre y el correo se editan solo en `config/admin.php`; la contraseña, desde **Mi cuenta** o con `php artisan admin:password`. Configura SMTP real para restablecimiento de contraseña y verificación de correo.

En producción no ejecutes `db:seed` completo: también publica ejemplos de demostración. Ejecuta solo `SiteSettingsSeeder` para crear la configuración inicial y agrega el contenido institucional aprobado desde el panel.

Compose conserva PostgreSQL en `postgres_data` y archivos cargados en `public_uploads`. Haz copias de ambos y almacénalas fuera del servidor con acceso restringido:

```sh
sh deploy/backup.sh
```

La copia SQL y el archivo de multimedia se guardan en `backups/`. Ejecuta el script desde la carpeta del proyecto en el servidor Linux. Restaurar reemplaza el contenido de la base de datos actual; primero valida la copia en un entorno separado y verifica la fecha de los dos archivos:

```sh
CONFIRM_RESTORE=yes sh deploy/restore.sh backups/database-FECHA.sql backups/uploads-FECHA.tar.gz
```

Define una política de retención y guarda las copias fuera del servidor con acceso restringido.

## Mantenimiento

- Actualiza imágenes base y dependencias con revisión de cambios, y reconstruye las imágenes.
- Conserva `.env`, `APP_KEY`, credenciales SMTP y contraseñas de base de datos en el gestor de secretos de Dokploy.
- Revisa y elimina datos de ejemplo antes del lanzamiento.
- Mantén los respaldos y archivos multimedia en almacenamiento persistente.
