# Comunitec

Sistema administrativo de clientes, catálogo, inventario, cotizaciones y ventas para COMUN&TEC, desarrollado con Laravel 12, PHP 8.2 o superior y MySQL.

## Instalación local

1. Ejecutar `composer install` y `npm ci`.
2. Copiar `.env.example` a `.env` si no existe y configurar la conexión a una base de desarrollo.
3. Ejecutar `php artisan key:generate` solo en una instalación nueva.
4. Ejecutar `php artisan migrate` y `npm run build`.
5. Iniciar con `php artisan serve` y abrir `/iniciar-sesion`.

No guardar contraseñas en Git. Los usuarios se administran desde el módulo protegido de administración.

## Comprobaciones

- `composer formato`: aplica el formato de PHP con Laravel Pint.
- `composer formato:verificar`: verifica el formato sin modificar archivos.
- Las vistas Blade deben mantener etiquetas, bloques y directivas con sangría de cuatro espacios. No comprimir plantillas ni clases en una sola línea.

- `php artisan test`: pruebas de autenticación, permisos, clientes, inventario y cotizaciones con SQLite en memoria.
- `php artisan view:cache`: compilación de plantillas.
- `npm run build`: compilación de estilos y JavaScript.

## Reglas comerciales

Las ventas se originan en una cotización aceptada y su conversión es manual. No hay pasarela de pago. La cantidad y el precio con IVA se capturan en cada partida de la cotización. El catálogo no tiene precio fijo ni stock: el abastecimiento se gestiona con el proveedor fuera del sistema. Una cotización pendiente vence a los 15 días hábiles y una aceptada tiene un plazo de entrega de 5 días hábiles.

Al registrar la venta se elige efectivo, transferencia, tarjeta u otro y se asignan las series entregadas. La conversión no descuenta inventario de nuevo. La venta conserva copias históricas del cliente, responsable, partidas e importes aunque después cambien sus registros de origen.

Modificar partidas de una aceptada la devuelve a Pendiente; debe aceptarse nuevamente. Los cambios inválidos no alteran el estado. Aceptar o cancelar no reserva ni descuenta stock. El comando `cotizaciones:vencer` procesa los vencimientos; requiere ejecutar el programador de Laravel para funcionar automáticamente.

## Idioma y compatibilidad

Los modelos, controladores, servicios, correos, vistas y pruebas propios usan nombres en español. Laravel usa `APP_LOCALE=es` y las traducciones están en `lang/es`.

Se conservan nombres técnicos de Laravel, Composer y PHPUnit (`app`, `config`, `routes`, `tests`, `README.md`, `AGENTS.md`, `composer.json`, `package.json`, `artisan`) y los métodos que sus interfaces requieren. Las tablas, columnas y nombres históricos de migraciones se conservan para abrir la base existente sin perder datos ni repetir migraciones. Las bibliotecas instaladas en `vendor` y `node_modules` conservan su código original.

## Estado y pendientes

El plan está en `tasks/plan.md` y el seguimiento en `tasks/todo.md`. Las Entregas 3, 4, 5 y 6 están terminadas: creación y cálculo de cotizaciones, ciclo de estados, PDF, correo manual, historial de envíos, conversión a venta, trazabilidad de series, panel mensual y reportes filtrables. El SMTP real ya fue configurado y comprobado con una cuenta autorizada; sus credenciales permanecen únicamente en `.env`. La siguiente etapa es la Entrega 7: cierre integral, documentación de operación y preparación de la entrega académica.
