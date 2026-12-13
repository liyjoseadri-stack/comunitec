<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PanelOperativoTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_administrador_ve_totales_listas_limitadas_y_enlaces_operativos(): void
    {
        Carbon::setTestNow('2026-10-16 08:00:00'); // Viernes.
        $administrador = Usuario::factory()->create(['rol' => Usuario::ROL_ADMINISTRADOR]);
        $cliente = $this->crearCliente();

        foreach (range(1, 7) as $indice) {
            $this->crearCotizacion($cliente, $administrador, "ENTREGA-{$indice}", 'aceptada', '2026-10-19 12:00:00');
        }

        $this->crearCotizacion($cliente, $administrador, 'OTRO-DIA', 'aceptada', '2026-10-20 12:00:00');
        $this->crearCotizacion($cliente, $administrador, 'NO-ACEPTADA', 'pendiente', '2026-10-19 12:00:00');
        Producto::create([
            'nombre' => 'Producto del catálogo',
            'codigo' => 'PRODUCTO-LEGADO',
            'unidad' => 'pieza',
            'requiere_numero_serie' => false,
            'activo' => true,
        ]);

        $respuesta = $this->actingAs($administrador)->get('/panel');

        $respuesta->assertOk()
            ->assertViewHas('totalEntregasPorVencer', 7)
            ->assertViewHas('entregasPorVencer', fn ($entregas): bool => $entregas->count() === 5)
            ->assertViewMissing('totalProductosStockBajo')
            ->assertViewMissing('productosStockBajo')
            ->assertSee('Mostrando 5 de 7')
            ->assertSee(route('cotizaciones.listado', ['estado' => Cotizacion::ESTADO_ACEPTADA]), false)
            ->assertDontSee('Productos con stock bajo')
            ->assertDontSee('OTRO-DIA')
            ->assertDontSee('NO-ACEPTADA')
            ->assertDontSee('Producto del catálogo');
    }

    public function test_el_panel_muestra_el_siguiente_dia_habil_durante_el_fin_de_semana(): void
    {
        Carbon::setTestNow('2026-10-17 08:00:00'); // Sábado.
        $administrador = Usuario::factory()->create(['rol' => Usuario::ROL_ADMINISTRADOR]);
        $cliente = $this->crearCliente();
        $this->crearCotizacion($cliente, $administrador, 'ENTREGA-LUNES', 'aceptada', '2026-10-19 12:00:00');

        $this->actingAs($administrador)->get('/panel')
            ->assertOk()
            ->assertViewHas('totalEntregasPorVencer', 1)
            ->assertSee('ENTREGA-LUNES');
    }

    public function test_muestra_las_cotizaciones_pendientes_por_caducar_en_orden_hasta_el_siguiente_dia_habil(): void
    {
        $this->travelTo(Carbon::parse('2026-10-16 08:00:00')); // Viernes.
        $administrador = Usuario::factory()->create(['rol' => Usuario::ROL_ADMINISTRADOR]);
        $cliente = $this->crearCliente();
        $lunes = collect(range(1, 6))->map(fn (int $indice) => $this->crearCotizacion(
            $cliente,
            $administrador,
            "CADUCA-LUNES-{$indice}",
            Cotizacion::ESTADO_PENDIENTE,
            vence: sprintf('2026-10-19 %02d:00:00', $indice + 8),
        ));
        $hoy = $this->crearCotizacion($cliente, $administrador, 'CADUCA-HOY', Cotizacion::ESTADO_PENDIENTE, vence: '2026-10-16 16:00:00');

        foreach ([
            ['DIA-POSTERIOR', Cotizacion::ESTADO_PENDIENTE, '2026-10-20 00:00:00'],
            ['YA-CADUCO', Cotizacion::ESTADO_PENDIENTE, '2026-10-16 08:00:00'],
            ['SIN-VIGENCIA', Cotizacion::ESTADO_PENDIENTE, null],
            ['NO-ES-PENDIENTE', Cotizacion::ESTADO_BORRADOR, '2026-10-19 08:00:00'],
        ] as [$folio, $estado, $vence]) {
            $this->crearCotizacion($cliente, $administrador, $folio, $estado, vence: $vence);
        }

        $this->actingAs($administrador)->get('/panel')
            ->assertOk()
            ->assertViewHas('totalCotizacionesPorCaducar', 7)
            ->assertViewHas('cotizacionesPorCaducar', fn ($cotizaciones): bool => $cotizaciones->modelKeys() === [$hoy->id, ...$lunes->take(4)->pluck('id')->all()])
            ->assertSee('Cotizaciones por caducar')
            ->assertSee('Cliente del panel')
            ->assertSee('19/10/2026')
            ->assertSeeInOrder([$hoy->folio, $lunes->first()->folio])
            ->assertSee('Mostrando 5 de 7')
            ->assertSee(route('cotizaciones.detalle', $hoy), false)
            ->assertSee(route('cotizaciones.listado', ['estado' => Cotizacion::ESTADO_PENDIENTE]), false)
            ->assertDontSee($lunes->last()->folio)
            ->assertDontSee('YA-CADUCO')
            ->assertDontSee('DIA-POSTERIOR')
            ->assertDontSee('NO-ES-PENDIENTE');

        $this->assertDatabaseHas('cotizaciones', ['id' => $hoy->id, 'estado' => Cotizacion::ESTADO_PENDIENTE]);
    }

    public function test_muestra_un_estado_vacio_cuando_no_hay_cotizaciones_por_caducar(): void
    {
        $administrador = Usuario::factory()->create(['rol' => Usuario::ROL_ADMINISTRADOR]);

        $this->actingAs($administrador)->get('/panel')
            ->assertOk()
            ->assertViewHas('totalCotizacionesPorCaducar', 0)
            ->assertSee('Cotizaciones por caducar')
            ->assertSee('No hay cotizaciones por caducar en este plazo.');
    }

    public function test_las_alertas_son_exclusivas_del_administrador_y_los_demas_roles_reciben_accesos_utiles(): void
    {
        foreach ([Usuario::ROL_COMERCIAL, Usuario::ROL_CONSULTA] as $rol) {
            $usuario = Usuario::factory()->create(['rol' => $rol]);

            $respuesta = $this->actingAs($usuario)->get('/panel');

            $respuesta->assertOk()
                ->assertViewHas('totalEntregasPorVencer', 0)
                ->assertViewMissing('totalProductosStockBajo')
                ->assertDontSee('Entregas del siguiente día hábil')
                ->assertDontSee('Cotizaciones por caducar')
                ->assertDontSee('Productos con stock bajo')
                ->assertSee(route('cotizaciones.listado'), false)
                ->assertSee(route('ventas.listado'), false)
                ->assertSee(route('reportes.resumen'), false);

            if ($rol === Usuario::ROL_COMERCIAL) {
                $respuesta->assertSee(route('cotizaciones.crear'), false);
            } else {
                $respuesta->assertDontSee(route('cotizaciones.crear'), false);
            }
        }
    }

    private function crearCliente(): Cliente
    {
        return Cliente::create([
            'tipo' => 'moral',
            'nombre' => 'Cliente del panel',
            'rfc' => 'CPA010101AA1',
            'correo' => 'panel@example.test',
            'telefono' => '9610000000',
            'direccion' => 'Domicilio del panel',
            'codigo_postal' => '29000',
        ]);
    }

    private function crearCotizacion(
        Cliente $cliente,
        Usuario $usuario,
        string $folio,
        string $estado,
        ?string $entrega = null,
        ?string $vence = null,
    ): Cotizacion {
        return Cotizacion::create([
            'folio' => $folio.'-'.Str::ulid(),
            'cliente_id' => $cliente->id,
            'usuario_id' => $usuario->id,
            'estado' => $estado,
            'entrega_limite_en' => $entrega,
            'vence_en' => $vence,
            'porcentaje_descuento' => 0,
            'total' => 1000,
        ]);
    }
}
