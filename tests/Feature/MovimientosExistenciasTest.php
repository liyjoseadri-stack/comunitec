<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\MovimientoExistencias;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MovimientosExistenciasTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_esquema_guarda_el_producto_responsable_valores_motivo_y_fecha(): void
    {
        $this->assertTrue(Schema::hasColumns('movimientos_existencias', [
            'id',
            'producto_id',
            'usuario_id',
            'existencias_anteriores',
            'existencias_nuevas',
            'motivo',
            'creado_en',
        ]));
    }

    public function test_solo_se_actualizan_datos_del_catalogo_y_se_ignora_el_payload_anterior(): void
    {
        [$usuario, $producto] = $this->prepararProducto();

        $this->actingAs($usuario)
            ->put(route('inventario.productos.actualizar', $producto), [
                'categoria_id' => $producto->categoria_id,
                'nombre' => 'Memoria RAM actualizada',
                'codigo' => $producto->codigo,
                'unidad' => $producto->unidad,
                'precio' => 900,
                'existencias' => 8,
                'motivo_existencias' => 'Recepción de tres módulos del proveedor.',
            ])
            ->assertRedirect(route('inventario.productos.detalle', $producto))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'nombre' => 'Memoria RAM actualizada',
        ]);
        $this->assertDatabaseCount('movimientos_existencias', 0);
    }

    public function test_el_historial_legado_no_se_borra_ni_se_muestra_en_el_catalogo(): void
    {
        [$usuario, $producto] = $this->prepararProducto();

        $movimiento = MovimientoExistencias::create([
            'producto_id' => $producto->id,
            'usuario_id' => $usuario->id,
            'existencias_anteriores' => 3,
            'existencias_nuevas' => 5,
            'motivo' => 'Entrada por compra.',
            'creado_en' => now(),
        ]);

        $this->actingAs($usuario)->get(route('inventario.productos.detalle', $producto))
            ->assertOk()
            ->assertDontSee('Historial de ajustes de existencias')
            ->assertDontSee('Entrada por compra.');

        $this->assertDatabaseHas('movimientos_existencias', [
            'id' => $movimiento->id,
            'motivo' => 'Entrada por compra.',
        ]);
    }

    private function prepararProducto(): array
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $categoria = Categoria::create(['nombre' => 'Componentes']);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Memoria RAM',
            'codigo' => 'RAM-AUD-01',
            'unidad' => 'pieza',
        ]);

        return [$usuario, $producto];
    }
}
