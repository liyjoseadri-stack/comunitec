<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservasInventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_acepta_partidas_repetidas_del_mismo_producto(): void
    {
        [$usuario, $cotizacion] = $this->prepararCotizacion([2, 1]);

        $this->actingAs($usuario)
            ->post("/cotizaciones/{$cotizacion->id}/aceptar")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('aceptada', $cotizacion->fresh()->estado);
    }

    public function test_acepta_productos_del_proveedor_sin_existencias_locales(): void
    {
        [$usuario, $cotizacion] = $this->prepararCotizacion([1, 2]);

        $this->actingAs($usuario)
            ->post("/cotizaciones/{$cotizacion->id}/aceptar")
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHasNoErrors();

        $this->assertSame('aceptada', $cotizacion->fresh()->estado);
        $this->assertNotNull($cotizacion->fresh()->entrega_limite_en);
    }

    public function test_cancelar_una_aceptada_no_se_repite(): void
    {
        [$usuario, $cotizacion] = $this->prepararCotizacion([2]);
        $this->actingAs($usuario)->post("/cotizaciones/{$cotizacion->id}/aceptar");
        $this->assertSame('aceptada', $cotizacion->fresh()->estado);

        $this->post("/cotizaciones/{$cotizacion->id}/cancelar")->assertRedirect();
        $this->post("/cotizaciones/{$cotizacion->id}/cancelar")->assertStatus(422);

        $this->assertSame('cancelada', $cotizacion->fresh()->estado);
    }

    public function test_vencer_una_aceptada_por_plazo_de_entrega(): void
    {
        [$usuario, $cotizacion] = $this->prepararCotizacion([2]);
        $this->actingAs($usuario)->post("/cotizaciones/{$cotizacion->id}/aceptar");
        $this->assertSame('aceptada', $cotizacion->fresh()->estado);
        $cotizacion->update(['entrega_limite_en' => now()->subMinute()]);

        $this->artisan('cotizaciones:vencer')
            ->expectsOutput('Cotizaciones vencidas: 0. Cotizaciones aceptadas canceladas por plazo de entrega: 1.')
            ->assertSuccessful();

        $this->assertSame('cancelada', $cotizacion->fresh()->estado);
    }

    public function test_editar_una_aceptada_exige_nueva_aceptacion_sin_tocar_existencias(): void
    {
        [$usuario, $cotizacion] = $this->prepararCotizacion([2]);
        $this->actingAs($usuario)->post("/cotizaciones/{$cotizacion->id}/aceptar");

        $this->put("/cotizaciones/{$cotizacion->id}", [
            'cliente_id' => $cotizacion->cliente_id,
            'area_solicitante' => 'Infraestructura',
            'porcentaje_descuento' => 0,
        ])->assertRedirect();

        $this->assertSame('pendiente', $cotizacion->fresh()->estado);
        $this->assertSame('Infraestructura', $cotizacion->fresh()->area_solicitante);
    }

    public function test_editar_una_partida_aceptada_vuelve_a_pendiente(): void
    {
        [$usuario, $cotizacion] = $this->prepararCotizacion([2]);
        $partida = $cotizacion->partidas()->firstOrFail();
        $this->actingAs($usuario)->post("/cotizaciones/{$cotizacion->id}/aceptar");

        $this->put("/cotizaciones/{$cotizacion->id}/partidas/{$partida->id}", [

            'producto_id' => $partida->producto_id,
            'descripcion' => 'Memoria RAM actualizada',
            'cantidad' => 1,
            'precio_unitario' => 800,
        ])->assertRedirect();

        $this->assertSame('pendiente', $cotizacion->fresh()->estado);
        $this->assertSame('1.00', $partida->fresh()->cantidad);
    }

    private function prepararCotizacion(array $cantidades): array
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $cliente = Cliente::create([
            'tipo' => 'moral',
            'nombre' => 'Cliente reservas',
            'rfc' => 'RES010101AA1',
            'correo' => 'reservas@example.test',
            'telefono' => '9610000000',
            'direccion' => 'Dirección de prueba',
            'codigo_postal' => '29000',
        ]);
        $producto = Producto::create([

            'nombre' => 'Memoria RAM',
            'codigo' => 'RAM-RESERVA',
            'unidad' => 'pieza',

        ]);
        $cotizacion = Cotizacion::create([
            'folio' => 'COT-RESERVA-AGREGADA',
            'cliente_id' => $cliente->id,
            'usuario_id' => $usuario->id,
            'estado' => 'pendiente',
            'vence_en' => now()->addDays(15),
            'total' => array_sum($cantidades) * 800,
        ]);

        foreach ($cantidades as $indice => $cantidad) {
            $cotizacion->partidas()->create([
                'producto_id' => $producto->id,

                'descripcion' => 'Memoria RAM partida '.($indice + 1),
                'cantidad' => $cantidad,
                'precio_unitario' => 800,
                'subtotal' => $cantidad * 800,
            ]);
        }

        return [$usuario, $cotizacion];
    }
}
