# Semilla del catálogo de CT Online

La semilla es opcional. Lee `storage/app/private/catalogo-ct-online.csv`; al ejecutarse no consulta la tienda ni usa credenciales. Solo admite Hardware, Software y Soluciones.

## Recopilación pública local

El archivo local contiene 4.044 SKU únicos de 53 familias consultadas en [CT Online](https://ctonline.mx/): 2.319 de Hardware, 249 de Software y 1.476 de Soluciones. No contiene precios ni existencias. La columna `fuente` conserva el enlace público de cada ficha y no se importa a la base.

La agrupación es de COMUN&TEC: Hardware incluye componentes y equipos de cómputo; Software, licencias públicas; Soluciones, familias de redes, servidores, control de acceso y videovigilancia. No se certifica que el archivo cubra toda la tienda: no se importaron fichas no visibles o sin SKU verificable y algunas familias mostraron un conteo mayor que los SKU recuperados.

## Preparar el archivo

1. Si ya está disponible el CSV local, no es necesario generar otro. Para reemplazarlo, verificar los conteos y SKU contra la fuente del proveedor. La semilla detecta secciones ausentes, pero no puede determinar si faltan SKU dentro de una sección.
2. Normalizar la exportación como CSV en UTF-8, separado por comas. Guardarlo en `storage/app/private/catalogo-ct-online.csv` (excluido de Git).
3. Usar las columnas `seccion,tipo,sku,nombre` como mínimo. La sección corresponde a Hardware, Software o Soluciones; el tipo distingue `producto` y `servicio`. Una licencia se registra como producto y una instalación como servicio si ofrece un trabajo, no como equipo. Conservar el SKU de CT, no sustituirlo por el nombre comercial.

| Columna opcional | Uso |
| --- | --- |
| `familia` | Nombre de la categoría en COMUN&TEC, sin el prefijo de la sección. Si está vacía, el artículo queda sin categoría. |
| `marca`, `modelo`, `descripcion` | Datos descriptivos. La marca y el modelo se usan solo en productos. |
| `unidad` | Si se omite, se usa pieza, licencia para software o servicio según corresponda. |
| `tipo_componente_pc` | Clave de COMUN&TEC para un componente utilizable al armar una PC, por ejemplo, `procesador` o `memoria_ram`. |
| `requiere_numero_serie` | `1` o `0`; en blanco no exige número de serie. Completar con la regla del negocio, no inferirla del SKU. |

No se cargan existencias, cantidad ni precios. Los SKU idénticos se deduplican; si un SKU se repite con datos distintos, se rechaza el archivo para no elegir una versión arbitrariamente.

## Ejecutar

Con la base ya migrada y tras confirmar que la aplicación apunta a la base local:

```powershell
php artisan db:seed --class='App\Seeders\CatalogoCtOnlineSeeder'
```

La carga añade registros nuevos sin editar productos, servicios ni categorías existentes. Si falla, no deja registros parciales. Al concluir indica cuántos agregó y cuántos ya existían; una segunda ejecución con el mismo archivo no vuelve a agregarlos.
