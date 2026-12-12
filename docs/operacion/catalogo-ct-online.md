# Semilla del catálogo de CT Online

La semilla es opcional e incluye los datos en `database/seeders/data/catalogo-ct-online.php`, fuera de la carpeta pública. Los datos PHP viajan con el repositorio; la semilla no lee archivos CSV de `storage`. La carga no consulta la tienda ni usa credenciales.

## Cargar en la máquina virtual

Después de actualizar el código y aplicar las migraciones, ejecutar desde la raíz de la aplicación:

```bash
php artisan db:seed --class='App\Seeders\CatalogoCtOnlineSeeder' --force
```

La carga agrega solo los SKU nuevos. No actualiza ni borra los registros existentes. Las categorías nuevas usan solo el nombre de la familia. Las pantallas también muestran así las categorías importadas en versiones anteriores, sin cambiar los nombres almacenados.

## Recopilación pública

El archivo contiene 4.044 SKU únicos de 53 familias consultadas en [CT Online](https://ctonline.mx/). No contiene precios, existencias ni una columna de sección. La columna `fuente` conserva el enlace público de cada ficha y no se importa a la base. La recopilación no certifica la cobertura total de la tienda.
