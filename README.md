# COMUN&TEC

Sistema administrativo desarrollado con Laravel 12 para gestionar clientes, catálogo, cotizaciones y ventas. Las ventas se registran a partir de cotizaciones aceptadas y conservan los importes y los números de serie entregados. El catálogo no maneja existencias ni precios fijos: la cantidad y el precio unitario se capturan en cada partida de la cotización. Los precios unitarios nuevos se capturan en pesos enteros; los importes históricos y los cálculos de descuentos e impuestos conservan los centavos.

## Instalación local

**Requisitos:** PHP 8.2 o superior, Composer, Node.js 22.12 o superior y una base de desarrollo MySQL 8.0.16 o posterior.

1. Instalar dependencias con `composer install` y `npm ci`.
2. Copiar `.env.example` a `.env` si todavía no existe y configurar la conexión a la base de desarrollo. En una instalación nueva, ejecutar `php artisan key:generate`.
3. Ejecutar `php artisan migrate` y `npm run build`.
4. Si se requiere el catálogo inicial, cargarlo con `php artisan db:seed --class='App\Seeders\CatalogoCtOnlineSeeder'`. Esta semilla no crea usuarios ni datos de demostración.
5. Ejecutar `php artisan serve` y abrir `/iniciar-sesion` en la dirección que indique la terminal. El acceso requiere una cuenta habilitada.

## Verificación

- [Ejecutar las pruebas con SQLite en memoria](docs/operacion/configuracion-produccion.md#pruebas-locales-sin-tocar-mysql).
- Revisar el formato PHP con `composer formato:verificar` y compilar el frontend con `npm run build`.

## Documentación

- [Operación y despliegue](docs/operacion/configuracion-produccion.md): configuración, correo, respaldos y recuperación.
- [Esquema de base de datos](docs/esquema-base-datos.md): tablas, relaciones y datos históricos.
- [Semilla del catálogo](docs/operacion/catalogo-ct-online.md): origen y carga de productos.
- [PC armadas](docs/operacion/pc-armadas.md): plantillas y personalización en cotizaciones.
