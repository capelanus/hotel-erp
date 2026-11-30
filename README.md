# Hotel ERP

Sistema de gestión para hostales y hoteles pequeños, hecho con Laravel 12. La interfaz está en español y pensada para Perú (soles, Yape/Plin, Migraciones/SIGRHE, libro de reclamaciones), pero se puede adaptar a otro país.

## Qué incluye

- **Recepción:** check-in (walk-in, booking, taxi, por horas), check-out, renovaciones, cambio de habitación y noches guardadas.
- **Caja por turnos:** apertura y cierre con conteo, resumen por método de pago (efectivo, Yape/Plin, POS), entregas de efectivo y gastos.
- **Reservas:** web pública de reservas con adelanto, bandeja de seguimiento, vouchers en PDF, no-show y exportación iCal para Booking/Airbnb.
- **Habitaciones y limpieza:** estados, mantenimiento, reportes de limpieza con fotos.
- **Sala de eventos:** agenda, cotizador, cobros y contrato de alquiler.
- **Administración:** usuarios con roles (admin, recepcionista, limpieza, sala de eventos), horarios y calificación de turnos, panel de métricas, códigos de descuento, webhooks y API.
- **Cumplimiento:** registro para Migraciones, libro de reclamaciones y portal del huésped.

## Requisitos

- PHP 8.4 o superior con las extensiones `mbstring`, `xml`, `curl`, `zip`, `gd` y `pdo_mysql`
- Composer 2
- MySQL 8 (o MariaDB 10.6+)
- Node.js 20 o superior

## Instalación local

```bash
git clone https://github.com/TU_USUARIO/hotel-erp.git
cd hotel-erp
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
```

Crea una base de datos vacía, pon sus datos en `.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) y luego:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Abre http://localhost:8000 y entra con el usuario de ejemplo:

- Correo: `admin@hotelsol.com`
- Contraseña: `password`

**Cámbiala en cuanto entres**, junto con el resto de datos de ejemplo.

## Adaptarlo a tu negocio

Todo lo que dice «Mi Hostal», «Nombre del Titular», `10000000001`, «Av. Ejemplo 123», `+51 999 999 999` o `example.com` es un dato de relleno. Antes de usarlo con clientes reales:

1. En **Ajustes** (`/ajustes`, como admin): dirección, teléfono/WhatsApp, horarios de check-in/out, datos de Yape y cuenta bancaria, enlaces de Google Maps y Waze.
2. En el código, busca y reemplaza los datos legales y de contacto:
   - `app/Http/Controllers/LibroReclamacionesController.php` — razón social, RUC y dirección del libro de reclamaciones.
   - `app/Services/CasaLlamaContrato.php` — titular y RUC del contrato de la sala de eventos.
   - `app/Services/CasaLlamaMensajes.php` y `app/Services/CasaLlamaRespuestas.php` — WhatsApp y textos de la sala de eventos.
   - `resources/views/layouts/booking.blade.php` y `resources/views/booking/*.blade.php` — nombre, dirección y WhatsApp de la web de reservas.
   - `resources/views/huesped/portal.blade.php` — nombre y clave del WiFi.
3. Cambia el logo en `public/images/logo.svg` y el nombre en `APP_NAME` del `.env`.

Para encontrar todo de una vez: `grep -rn "Mi Hostal\|999 999 99\|example.com\|Nombre del Titular\|10000000001" app resources config`.

## Tareas programadas

El sistema corta turnos, purga reservas antiguas y envía alertas con el programador de Laravel. En el servidor añade al crontab:

```
* * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

## Tests

```bash
php -d memory_limit=2G vendor/bin/pest
```

Usan una base de datos MySQL llamada `hotel_test` (ver `phpunit.xml`). Los tests de `tests/Feature/Auth`, `ProfileTest` y `ExampleTest` son restos del andamiaje de Laravel y fallan porque el sistema usa el modelo `Usuario` en lugar de `User`.

## Despliegue

En [DEPLOY.md](DEPLOY.md) hay una guía para un VPS con Nginx y PHP-FPM.

## Licencia

MIT: puedes usarlo, modificarlo y venderlo. Ver [LICENSE](LICENSE).
