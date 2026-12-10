<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductosInventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_comercial_crea_producto_serializable_sin_precio_ni_existencias(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Componentes']);

        $this->actingAs($usuario)->post('/inventario/productos', [
            'nombre' => 'Memoria RAM', 'codigo' => 'RAM-16',
            'categoria_id' => $categoria->id, 'descripcion' => 'DDR4 16 GB',
            'unidad' => 'pieza',
            'requiere_numero_serie' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('productos', [
            'codigo' => 'RAM-16', 'requiere_numero_serie' => true,
        ]);
    }

    public function test_el_catalogo_ignora_el_precio_y_las_existencias_de_un_formulario_anterior(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Componentes']);

        $this->actingAs($usuario)->post('/inventario/productos', [
            'nombre' => 'Producto bajo cotización', 'codigo' => 'SIN-PRECIO',
            'categoria_id' => $categoria->id, 'unidad' => 'pieza', 'precio' => 850, 'existencias' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('productos', [
            'codigo' => 'SIN-PRECIO',
        ]);
        $this->assertFalse(Schema::hasColumn('productos', 'precio'));
        $this->assertFalse(Schema::hasColumn('productos', 'existencias'));
    }

    public function test_productos_tienen_pantallas_separadas_para_listar_crear_consultar_y_editar(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Componentes']);
        $producto = $this->producto($categoria, 'Memoria RAM', 'RAM-16', true);

        $this->actingAs($usuario)
            ->get(route('inventario.productos.listado'))
            ->assertOk()
            ->assertSee(route('inventario.productos.crear'), false)
            ->assertDontSee('>Stock</th>', false)
            ->assertDontSee('>Precio</th>', false)
            ->assertDontSee('action="'.route('inventario.productos.guardar').'"', false);

        $this->get(route('inventario.productos.crear'))
            ->assertOk()
            ->assertSee('Registrar producto')
            ->assertDontSee('name="existencias"', false)
            ->assertDontSee('name="precio"', false)
            ->assertSee('action="'.route('inventario.productos.guardar').'"', false);

        $this->get(route('inventario.productos.detalle', $producto))
            ->assertOk()
            ->assertSee('Información del producto')
            ->assertSee('Historial de series vendidas')
            ->assertDontSee('Historial de ajustes de existencias')
            ->assertDontSee('Precio de referencia')
            ->assertSee(route('inventario.productos.editar', $producto), false)
            ->assertDontSee('action="'.route('inventario.productos.actualizar', $producto).'"', false);

        $this->get(route('inventario.productos.editar', $producto))
            ->assertOk()
            ->assertSee('Editar producto')
            ->assertDontSee('name="existencias"', false)
            ->assertDontSee('name="motivo_existencias"', false)
            ->assertDontSee('name="precio"', false)
            ->assertSee('action="'.route('inventario.productos.actualizar', $producto).'"', false);
    }

    public function test_consulta_y_edicion_conservan_categoria_inactiva_e_historial_de_series(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Componentes heredados', 'activo' => false]);
        $producto = $this->producto($categoria, 'Memoria DDR3', 'RAM-DDR3', true);

        $this->actingAs($usuario)
            ->get(route('inventario.productos.detalle', $producto))
            ->assertOk()
            ->assertSee('Componentes heredados');

        $this->get(route('inventario.productos.editar', $producto))
            ->assertOk()
            ->assertSee('Componentes heredados');

        $this->put(route('inventario.productos.actualizar', $producto), [
            'nombre' => 'Memoria DDR3 actualizada',
            'codigo' => 'RAM-DDR3',
            'categoria_id' => $categoria->id,
            'unidad' => 'pieza',
        ])->assertRedirect(route('inventario.productos.detalle', $producto));

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'categoria_id' => $categoria->id,
            'nombre' => 'Memoria DDR3 actualizada',
        ]);
    }

    public function test_servicio_se_guarda_en_su_tabla_sin_campos_de_inventario(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Servicios']);

        $this->actingAs($usuario)->post('/inventario/servicios', [
            'nombre' => 'Instalación', 'codigo' => 'SER-01',
            'categoria_id' => $categoria->id, 'unidad' => 'servicio',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('servicios', ['codigo' => 'SER-01']);
        $this->assertFalse(Schema::hasColumn('servicios', 'precio'));
        $this->assertFalse(Schema::hasColumn('servicios', 'existencias'));
        $this->assertFalse(Schema::hasColumn('servicios', 'requiere_numero_serie'));
    }

    public function test_listado_busca_por_sku_y_filtra_categoria_estado(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Redes']);
        $this->producto($categoria, 'Switch visible', 'SW-VISIBLE', true);
        $this->producto($categoria, 'Router oculto', 'ROU-OCULTO', false);

        $this->actingAs($usuario)->get("/inventario/productos?buscar=SW-VISIBLE&categoria={$categoria->id}&estado=activos")
            ->assertOk()->assertSee('Switch visible')->assertDontSee('Router oculto');
    }

    public function test_editar_producto_no_elimina_su_identidad_historica(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Equipos']);
        $producto = $this->producto($categoria, 'Laptop', 'LAP-01', true);

        $this->actingAs($usuario)->put("/inventario/productos/{$producto->id}", [
            'nombre' => 'Laptop empresarial', 'codigo' => 'LAP-01',
            'categoria_id' => $categoria->id, 'unidad' => 'pieza', 'requiere_numero_serie' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('productos', ['id' => $producto->id, 'nombre' => 'Laptop empresarial']);
    }

    public function test_detalle_incluye_la_categoria_actual_aunque_este_inactiva(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Componentes heredados', 'activo' => false]);
        $producto = $this->producto($categoria, 'Memoria DDR3', 'RAM-DDR3', true);

        $this->actingAs($usuario)
            ->get(route('inventario.productos.detalle', $producto))
            ->assertOk()
            ->assertSee('Componentes heredados');
    }

    public function test_detalle_de_servicio_incluye_la_categoria_actual_aunque_este_inactiva(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Servicios heredados', 'activo' => false]);
        $servicio = Servicio::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Mantenimiento heredado',
            'codigo' => 'SER-HEREDADO',
            'unidad' => 'servicio',
        ]);

        $this->actingAs($usuario)
            ->get(route('inventario.servicios.detalle', $servicio))
            ->assertOk()
            ->assertSee('Servicios heredados');
    }

    public function test_no_permite_asignar_categoria_inactiva(): void
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Archivada', 'activo' => false]);

        $this->actingAs($usuario)->post('/inventario/productos', [
            'nombre' => 'Producto', 'codigo' => 'PRO-01',
            'categoria_id' => $categoria->id, 'unidad' => 'pieza',
        ])->assertSessionHasErrors('categoria_id');
    }

    private function producto(Categoria $categoria, string $nombre, string $codigo, bool $activo): Producto
    {
        return Producto::create([
            'categoria_id' => $categoria->id, 'nombre' => $nombre,
            'codigo' => $codigo, 'unidad' => 'pieza', 'activo' => $activo,
        ]);
    }
}
