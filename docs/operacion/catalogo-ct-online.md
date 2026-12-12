# Semilla del catálogo de CT Online

La semilla es opcional e incluye los datos en `database/seeders/data/catalogo-ct-online.csv`, fuera de la carpeta pública. El CSV viaja con el repositorio: no hace falta copiar ningún archivo a `storage` en una instalación nueva. La carga no consulta la tienda ni usa credenciales.

## Cargar en la máquina virtual

Después de actualizar el código y aplicar las migraciones, ejecutar desde la raíz de la aplicación:

```bash
php artisan db:seed --class='App\Seeders\CatalogoCtOnlineSeeder' --force
```

La carga agrega solo los SKU nuevos. No actualiza ni borra los registros existentes. Las categorías nuevas usan solo el nombre de la familia. Las pantallas también muestran así las categorías importadas en versiones anteriores, sin cambiar los nombres almacenados.

## Recopilación pública

El archivo contiene 4.044 SKU únicos de 53 familias consultadas en [CT Online](https://ctonline.mx/). No contiene precios, existencias ni una columna de sección. La columna `fuente` conserva el enlace público de cada ficha y no se importa a la base. La recopilación no certifica la cobertura total de la tienda.

## Usar una exportación propia (opcional)

1. Verificar los conteos y SKU contra la fuente del proveedor. La semilla detecta secciones ausentes en la exportación privada, pero no puede determinar si faltan SKU dentro de una sección.
2. Guardar la exportación como CSV en UTF-8, separado por comas, en `storage/app/private/catalogo-ct-online.csv` (excluido de Git). Si existe, tiene prioridad sobre el archivo incluido.
3. Incluir como mínimo `seccion,tipo,sku,nombre`. Usar Hardware, Software o Soluciones para la sección y `producto` o `servicio` para el tipo. Conservar el SKU del proveedor.

| Columna opcional | Uso |
| --- | --- |
| `familia` | Nombre de la categoría, sin el prefijo de la sección. Si está vacía, el artículo queda sin categoría. |
| `marca`, `modelo`, `descripcion` | Datos descriptivos. La marca y el modelo se usan solo en productos. |
| `unidad` | Si se omite, se usa pieza, licencia para software o servicio según corresponda. |
| `tipo_componente_pc` | Clave de un componente utilizable al armar una PC, por ejemplo, `procesador` o `memoria_ram`. |
| `requiere_numero_serie` | `1` o `0`; en blanco no exige número de serie. |

No se cargan existencias, cantidad ni precios. Los SKU idénticos se deduplican; si un SKU se repite con datos distintos, se rechaza el archivo sin dejar una carga parcial.
