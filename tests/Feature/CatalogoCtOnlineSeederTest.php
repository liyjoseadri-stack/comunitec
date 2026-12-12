<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Seeders\CatalogoCtOnlineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogoCtOnlineSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_semilla_php_ignora_archivos_csv_y_no_duplica_el_catalogo(): void
    {
        Storage::fake('local')->put('catalogo-ct-online.csv', 'archivo antiguo que no se debe leer');

        $this->artisan('db:seed', ['--class' => CatalogoCtOnlineSeeder::class])
            ->expectsOutput('CT Online: 4044 registros nuevos y 0 existentes sin cambios.')
            ->assertSuccessful();

        $this->artisan('db:seed', ['--class' => CatalogoCtOnlineSeeder::class])
            ->expectsOutput('CT Online: 0 registros nuevos y 4044 existentes sin cambios.')
            ->assertSuccessful();

        $this->assertDatabaseCount('productos', 4043);
        $this->assertDatabaseCount('servicios', 1);
        $this->assertDatabaseCount('categorias', 53);
        $this->assertDatabaseHas('productos', ['codigo' => 'NVRDAH700']);
        $this->assertDatabaseHas('categorias', ['nombre' => 'Grabadores digitales NVR']);
        $this->assertDatabaseMissing('categorias', ['nombre' => 'Soluciones / Grabadores digitales NVR']);
    }

    public function test_la_semilla_no_reemplaza_productos_ni_categorias_existentes(): void
    {
        $categoria = Categoria::create(['nombre' => 'Mi categoría']);
        $producto = Producto::create([
            'codigo' => 'NVRDAH700',
            'nombre' => 'Mi grabador',
            'unidad' => 'pieza',
            'categoria_id' => $categoria->id,
            'activo' => false,
        ]);

        $this->artisan('db:seed', ['--class' => CatalogoCtOnlineSeeder::class])
            ->expectsOutput('CT Online: 4043 registros nuevos y 1 existentes sin cambios.')
            ->assertSuccessful();

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'codigo' => 'NVRDAH700',
            'nombre' => 'Mi grabador',
            'categoria_id' => $categoria->id,
            'activo' => false,
        ]);
        $this->assertDatabaseCount('productos', 4043);
        $this->assertDatabaseCount('servicios', 1);
        $this->assertDatabaseHas('productos', [
            'codigo' => 'CPUINT4770',
            'tipo_componente_pc' => Producto::TIPO_COMPONENTE_PROCESADOR,
        ]);
        $this->assertDatabaseHas('productos', ['codigo' => 'ESDNRT590', 'unidad' => 'licencia']);
        $this->assertDatabaseHas('servicios', ['codigo' => 'ACCHPE070', 'unidad' => 'servicio']);
    }
}
