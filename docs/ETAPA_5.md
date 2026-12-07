# HF Studios · Etapa 5

## Alcance

La última página de la guía de distribución deja en blanco el espacio de entregables de la Etapa 5. Para el cierre se documentan la instalación reproducible, la validación defensiva, la preparación para publicar y la demostración docente. La tienda, CRM, SCM y ERP comparten el mismo proyecto Laravel.

## 1. Instalar en Laragon

Usa PHP 8.2 o superior, Composer y las extensiones PDO SQLite, DOM, XML y Mbstring. Para una instalación nueva, extrae el ZIP en `C:\laragon\www` y abre CMD desde Laragon.

```bat
cd /d C:\laragon\www\HFSTUDIOS_U5
composer install
if not exist .env copy .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan hf:diagnostico
php artisan hf:verificar-imagenes
php artisan serve
```

Abre http://127.0.0.1:8000 con esa terminal abierta. El ZIP incluye los recursos de Vite ya compilados. Si instalas desde un clon de GitHub, ejecuta `npm ci` y `npm run build` antes del diagnóstico y de iniciar el servidor. Usa Node.js compatible con el Vite del proyecto.

Para actualizar una instalación existente, detén el servidor, respalda la base y copia el contenido del ZIP a la carpeta que contiene `artisan`. Conserva el `.env`, el valor de `APP_KEY`, la base local y la carpeta `.git` si es un clon. Ejecuta `composer install`, `php artisan optimize:clear` y `php artisan migrate`. Si necesitas llenar **Piezas destacadas** con los datos de demostración de una instalación local previa, ejecuta `php artisan db:seed`. El seeder actualiza la etiqueta anterior de las dos prendas de muestra cuando coincide con sus datos originales.

La tienda local incluye acceso rápido en **Mi cuenta → Cliente Demo**. Los accesos de administración, ventas y logística están en [TIENDA_U4.md](TIENDA_U4.md). Para la demostración, los pagos externos están configurados en modo simulado.

## 2. Ejecutar las pruebas

Abre otra terminal en la misma carpeta. PHPUnit usa SQLite en memoria. La prueba HTTP usa un archivo SQLite temporal distinto. Las pruebas trabajan con datos de ejemplo.

```bat
php artisan test --filter=Stage5SecurityTest
php artisan test
npm ci
npm run test:ui
```

| Control | Qué se comprueba |
| --- | --- |
| Inyección SQL | Se busca el nombre ficticio `O'Connor & Hijos`. El registro esperado es el único resultado en cada módulo. En el registro de consultas, el SQL contiene un marcador `?` y el texto se encuentra en los parámetros enlazados. El catálogo rechaza un ordenamiento fuera de la lista permitida. |
| Escape de salida | El nombre de prenda con signos de texto se muestra en la ficha. La prueba confirma que esos caracteres se escapan en el HTML. |
| Roles y privacidad | Una cuenta pública queda con rol cliente y recibe 403 en CRM y ERP. La suite general cubre también propiedad de tickets, carritos, pagos y recibos. |
| Alta y contraseñas | La contraseña almacenada es un hash. El registro devuelve 422 si el correo pertenece a un perfil CRM previo sin activación verificable. |
| Intentos de acceso | El séptimo intento consecutivo fallido devuelve 429 en la prueba. |
| Cabeceras y sesión | Se verifican la política de encuadre, la política de referencia y la prohibición de caché para la respuesta de sesión. El flujo HTTP automatizado comprueba CSRF con un 419 cuando falta el token. |
| Imágenes | Se prueba una URL válida de catálogo y la selección de la imagen de respaldo cuando falta un archivo local. |

Consulta `RESULTADOS_ETAPA_5.txt` para las salidas observadas. Para revisar las dependencias instaladas, ejecuta `composer audit --locked` y `npm audit`. Los avisos dependen del registro y de la fecha de consulta.

## 3. Mostrar al docente en 5–7 minutos

1. **Tienda e integración, 1 minuto.** Abre Novedades y Campaña. Como Cliente Demo, agrega una prenda al carrito y muestra la entrega, el desglose y el recibo de una compra simulada. En SCM abre el historial del producto. En ERP ubica la orden asociada y en CRM muestra el perfil correspondiente.
2. **SQL y escape, 2 minutos.** Ejecuta `php artisan test --filter=Stage5SecurityTest`. Abre `tests/Feature/Stage5SecurityTest.php` en el editor. Señala el dato ficticio, el resultado esperado y la comprobación del marcador y los parámetros. Puedes decir: “La base recibe la estructura de la consulta y el nombre como valores separados. También comprobamos que los signos de un nombre se muestran como texto en la ficha”.
3. **Permisos, 1 minuto.** Con la cuenta Cliente Demo, visita http://127.0.0.1:8000/gestion. Muestra la respuesta de acceso restringido. Cierra sesión, entra como Administración y abre el mismo menú. Explica que Laravel valida el rol en el servidor, incluso cuando una dirección se escribe directamente.
4. **Evidencia y cierre, 1 minuto.** Muestra la salida de `npm run test:ui` guardada en `docs/RESULTADOS_ETAPA_5.txt`, en particular el resultado de CSRF. Cierra aclarando qué se comprobó: consultas del catálogo y CRM, acceso por rol, sesiones y recorrido de compra de demostración.

## 4. Preparar la publicación y el respaldo

En Laragon, `php artisan serve` sirve para la demostración local. En un alojamiento, configura la raíz del servidor web en `public/`, habilita HTTPS y guarda `.env` y la base de datos fuera de esa raíz. Mantén una base separada para la demostración. En una instalación nueva de producción genera la clave una vez. En una actualización conserva la clave ya configurada.

Configura el entorno del alojamiento. Ajusta `APP_URL` al dominio real y las variables de conexión a la base elegida.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio.example
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
HF_DEMO=false
HF_SIMULATE_PAYMENTS=false
```

Antes de migrar, guarda el respaldo de la base, la configuración privada y la versión del código. Con SQLite en Laragon, detén la aplicación y los procesos que escriban en la base antes de respaldarla. Recupera primero el respaldo en una carpeta separada y verifica el inicio de sesión, el catálogo y los pedidos con cuentas de prueba. Para MySQL usa el procedimiento de respaldo del alojamiento. Los archivos de respaldo se guardan fuera de `public/` y del repositorio.

Instala las dependencias de producción y compila con Vite si partes del repositorio. Si partes del ZIP, puedes usar los recursos compilados incluidos.

```sh
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan optimize:clear
php artisan hf:verificar-produccion
php artisan migrate --force
php artisan optimize
```

Crea la primera cuenta de gestión con `php artisan hf:crear-usuario --role=admin` en una base de producción nueva. Verifica la página pública y el acceso con usuarios de prueba. `hf:verificar-produccion` comprueba la configuración de Laravel y los recursos compilados. El certificado, el directorio público del servidor y el respaldo se comprueban en el alojamiento. Los cobros externos requieren configurar una pasarela.

Si una publicación falla, conserva la evidencia del error y recupera el código anterior. Si cambiaron tablas, valida primero el respaldo en una base separada y coordina la restauración de datos. La reversión de código y de base se realiza sobre respaldos compatibles.

## Referencias

- [OWASP · Prevención de inyección SQL](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html).
- [Laravel 12 · Guía de despliegue](https://laravel.com/docs/12.x/deployment).
