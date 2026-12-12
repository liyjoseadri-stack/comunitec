<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Seeders\CatalogoCtOnlineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CatalogoCtOnlineSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_semilla_incluye_el_catalogo_portable_sin_archivo_privado(): void
    {
        Storage::fake('local');

        $this->artisan('db:seed', ['--class' => CatalogoCtOnlineSeeder::class])
            ->expectsOutput('CT Online: 4044 registros nuevos y 0 existentes sin cambios.')
            ->assertSuccessful();

        $this->assertDatabaseCount('productos', 4043);
        $this->assertDatabaseCount('servicios', 1);
        $this->assertDatabaseCount('categorias', 53);
        $this->assertDatabaseHas('productos', ['codigo' => 'NVRDAH700']);
        $this->assertDatabaseHas('categorias', ['nombre' => 'Grabadores digitales NVR']);
        $this->assertDatabaseMissing('categorias', ['nombre' => 'Soluciones / Grabadores digitales NVR']);
    }

    public function test_importa_las_tres_secciones_por_sku_sin_reemplazar_datos_locales(): void
    {
        Storage::fake('local')->put('catalogo-ct-online.csv', "\xEF\xBB\xBF".<<<'CSV'
seccion,tipo,sku,nombre,familia,marca,modelo,descripcion,unidad,tipo_componente_pc,requiere_numero_serie,precio,stock
Hardware,producto,CPU-PRUEBA,Procesador de prueba,Procesadores,Marca de prueba,M1,"Procesador, 8 núcleos",pieza,procesador,1,3900,21
hardware,producto,CPU-PRUEBA,Procesador de prueba,Procesadores,Marca de prueba,M1,"Procesador, 8 núcleos",pieza,procesador,1,3900,21
Software,producto,SW-PRUEBA,Licencia de prueba,,Marca de prueba,,,licencia,,,950,4
Software,producto,00123,Licencia nueva,,,,,,,,25,1
Soluciones,servicio,SOL-PRUEBA,Instalación de prueba,Grabadores digitales NVR,,,,servicio,,,1500,1
Promociones,producto,FUERA-PRUEBA,Registro fuera de alcance,,,,,,,,100,21
CSV);

        Producto::create(['codigo' => 'SW-PRUEBA', 'nombre' => 'Mi licencia', 'unidad' => 'licencia', 'activo' => false]);
        $categoria = Categoria::create(['nombre' => 'Procesadores']);

        $this->artisan('db:seed', ['--class' => CatalogoCtOnlineSeeder::class])
            ->expectsOutput('CT Online: 3 registros nuevos y 1 existentes sin cambios.')
            ->assertSuccessful();
        $this->artisan('db:seed', ['--class' => CatalogoCtOnlineSeeder::class])
            ->expectsOutput('CT Online: 0 registros nuevos y 4 existentes sin cambios.')
            ->assertSuccessful();

        $this->assertDatabaseCount('productos', 3);
        $this->assertDatabaseCount('servicios', 1);
        $this->assertDatabaseCount('categorias', 2);
        $this->assertDatabaseHas('productos', [
            'codigo' => 'CPU-PRUEBA',
            'categoria_id' => $categoria->id,
            'nombre' => 'Procesador de prueba',
            'marca' => 'Marca de prueba',
            'modelo' => 'M1',
            'descripcion' => 'Procesador, 8 núcleos',
            'unidad' => 'pieza',
            'requiere_numero_serie' => true,
            'tipo_componente_pc' => Producto::TIPO_COMPONENTE_PROCESADOR,
        ]);
        $this->assertDatabaseHas('productos', ['codigo' => 'SW-PRUEBA', 'nombre' => 'Mi licencia', 'activo' => false]);
        $this->assertDatabaseHas('productos', ['codigo' => '00123', 'nombre' => 'Licencia nueva', 'unidad' => 'licencia', 'categoria_id' => null]);
        $this->assertDatabaseHas('servicios', ['codigo' => 'SOL-PRUEBA', 'nombre' => 'Instalación de prueba', 'unidad' => 'servicio']);
        $this->assertSame('Grabadores digitales NVR', Categoria::whereHas('servicios', fn ($servicios) => $servicios->where('codigo', 'SOL-PRUEBA'))->sole()->nombre);
        $this->assertDatabaseMissing('categorias', ['nombre' => 'Hardware / Procesadores']);
        $this->assertDatabaseMissing('categorias', ['nombre' => 'Software']);
        $this->assertDatabaseMissing('categorias', ['nombre' => 'Soluciones']);
    }

    public function test_rechaza_el_archivo_si_falta_una_seccion_sin_dejar_categorias_ni_productos(): void
    {
        Storage::fake('local')->put('catalogo-ct-online.csv', <<<'CSV'
seccion,tipo,sku,nombre
Hardware,producto,P-PRUEBA,Procesador de prueba
Software,producto,L-PRUEBA,Licencia de prueba
CSV);

        try {
            $this->seed(CatalogoCtOnlineSeeder::class);
            $this->fail('El archivo debía rechazarse.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('Soluciones', $error->getMessage());
        }

        $this->assertDatabaseCount('productos', 0);
        $this->assertDatabaseCount('categorias', 0);
    }

    public function test_rechaza_skus_con_datos_en_conflicto_sin_dejar_cambios_parciales(): void
    {
        Storage::fake('local')->put('catalogo-ct-online.csv', <<<'CSV'
seccion,tipo,sku,nombre
Hardware,producto,P-PRUEBA,Procesador de prueba
Software,producto,P-PRUEBA,Licencia de prueba
Soluciones,servicio,S-PRUEBA,Instalación de prueba
CSV);

        try {
            $this->seed(CatalogoCtOnlineSeeder::class);
            $this->fail('El archivo debía rechazarse.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('SKU repetido con datos distintos', $error->getMessage());
        }

        $this->assertDatabaseCount('productos', 0);
        $this->assertDatabaseCount('servicios', 0);
        $this->assertDatabaseCount('categorias', 0);
    }
}
