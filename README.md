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
2. Define `APP_URL=http://localhost:8080`, `DB_PASSWORD` con un valor único. En local deja `MAIL_MAILER=log`.
3. Genera una llave y copia el valor mostrado a `APP_KEY` en `.env`:

   ```sh
   php artisan key:generate --show
   ```

4. Construye e inicia los servicios. El contenedor `app` ejecuta migraciones y crea la configuración y la cuenta administradora automáticamente:

   ```sh
   docker compose -f docker-compose.yml -f compose.local.yaml up -d --build
   ```

5. Abre <http://localhost:8080> y entra al panel en <http://localhost:8080/admin/login>.

La cuenta administradora es fija y se crea sola al migrar (`migrate --force` o `migrate:fresh --seed`): usuario `administrador@cscm-sd.gob.ec`, contraseña `Cscm.m1db8zn!3AjCgv3` (definidas en `database/seeders/RoleSeeder.php`). Para cargar contenido de demostración solo en local, ejecuta `docker compose -f docker-compose.yml -f compose.local.yaml exec app php artisan db:seed --class=DemoContentSeeder`. El arranque automático nunca publica datos de ejemplo.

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

### Roles y permisos (`spatie/laravel-permission`)

| Rol | Qué puede hacer |
|---|---|
| **Administrador** | CRUD completo en todos los módulos, incluidos Usuarios y Roles. |
| **Usuario** | Por defecto solo lectura: ve contenido, multimedia, enlaces, soporte y configuración. Los administradores le activan o quitan permisos con un clic en **Acceso → Roles**. Usuarios y Roles están siempre bloqueados para este rol. |

- **Cuenta fija** (`administrador@cscm-sd.gob.ec`): administradora, única y protegida. No se puede eliminar, desactivar ni cambiar de rol. Es la única que puede eliminar a otros administradores.
- **Otros administradores**: los crea cualquier administrador desde **Acceso → Usuarios**. Tienen los mismos permisos que la cuenta fija, pero no pueden eliminar, desactivar, cambiar de rol ni cambiar la contraseña de otro administrador. Nadie puede eliminarse ni quitarse el rol a sí mismo.
- **Roles personalizados**: se crean en **Acceso → Roles** con la matriz de permisos. Administrador y Usuario son roles del sistema: no se renombran ni se eliminan; Administrador siempre tiene todos los permisos y los del rol Usuario se cambian con un clic (los despliegues respetan esos cambios). Un rol con usuarios asignados no se elimina, y nadie puede otorgar permisos que su propia cuenta no tiene.
- **Catálogo**: los permisos se definen en `config/permissions_catalog.php` (`<módulo>.view|create|update|delete`). El `RoleSeeder` sincroniza la base con ese archivo en cada despliegue (también con `migrate --force` y `migrate:fresh --seed`) y no crea usuarios de prueba.
- Una cuenta desactivada o sin rol no puede iniciar sesión; si se desactiva con la sesión abierta, se cierra en su siguiente acción.
- Crea o modifica contenido desde el menú lateral. Los borradores, fechas futuras y elementos en papelera no aparecen en el portal público.
- La página de Alerta Global acepta solo enlaces HTTPS de tiendas oficiales y un QR PNG que debe cargar el administrador después de verificarlo.
- Los enlaces cortos se administran en **Enlaces cortos y QR**. Aceptan rutas internas seguras o direcciones HTTPS; no aceptan `/admin`, rutas recursivas, `//` ni enlaces HTTP.
- El teléfono y demás datos institucionales no se publican hasta activar la confirmación explícita en Configuración.
- La biblioteca multimedia acepta JPG, PNG, WebP y PDF, con tamaño y dimensiones limitados. Las imágenes públicas requieren texto alternativo.
- Sube el logotipo oficial desde Configuración cuando el área institucional lo proporcione. El SVG incluido es una reconstrucción temporal del material de referencia.

### Soporte

- La ciudadanía deja mensajes en **/soporte** (enlace «Soporte» en el menú público y en el pie de página). Campos: nombre, correo, teléfono opcional, asunto, mensaje y aceptación del uso de datos.
- Protección contra spam: campo trampa oculto y máximo 3 mensajes por IP cada 10 minutos.
- En el panel, **Soporte → Mensajes** (atajo `G S`) lista los mensajes con buscador y filtros por estado y asunto. Abrir un mensaje nuevo lo pasa a «En revisión»; desde el detalle se cambia el estado, se anota una nota interna, se responde por correo o se elimina.
- Permisos: `support.view`, `support.update`, `support.delete`. El menú lateral y el panel general muestran los mensajes nuevos.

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

1. Crea la aplicación como **Docker Compose** desde el repositorio y selecciona `./docker-compose.yml` en **Compose Path**.
2. Añade las variables de `.env.example` desde **Environment**. Usa `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://alarmweb.condoresoftware.com`, una `APP_KEY` persistente y contraseñas nuevas. No copies barras invertidas al pegar las variables.
3. Configura `DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD`. No publiques directamente los puertos de PostgreSQL ni PHP-FPM.
4. Asocia el dominio al servicio `web`, **puerto 8000** (nginx escucha en ese puerto). Antes, crea en el DNS un registro `A` del dominio hacia la IP del servidor y espera a que **Validate DNS** quede en verde: sin eso Let's Encrypt no emite el certificado. El servicio `web` se une a la red externa `dokploy-network` para que Traefik lo alcance; la base de datos y PHP-FPM quedan solo en la red interna `backend`. Nginx llega a PHP-FPM por el nombre `cscm-sd-app`, único para no chocar con otros proyectos del servidor. Configura `SESSION_SECURE_COOKIE=true` para HTTPS. El endpoint de salud público es `/up`.
5. Despliega. `deploy/entrypoint.sh` ejecuta `migrate --force`, `SiteSettingsSeeder`, `RoleSeeder` y `optimize` antes de iniciar PHP-FPM. La cola y Nginx esperan a que `app` esté listo.
6. Entra con `administrador@cscm-sd.gob.ec` / `Cscm.m1db8zn!3AjCgv3`. Las credenciales de la cuenta fija están solo en el código (`database/seeders/RoleSeeder.php`): cada despliegue y cada `migrate` restablecen su nombre, correo y contraseña, sin pasos en la terminal. Para cambiarlas, edita esas constantes y despliega. Desde el panel no se cambian. Configura SMTP real para restablecimiento de contraseña y verificación de correo.

En producción no ejecutes `db:seed` completo: también publica ejemplos de demostración. El script de arranque usa solo los dos seeders necesarios.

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
