<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\PiezaInventario;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Venta;
use App\Services\ServicioConversionVenta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeriesVentaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_formulario_solicita_la_cantidad_exacta_solo_para_productos_serializables(): void
    {
        [$usuario, $cotizacion, $partidaSerializable, $partidaSinSerie] = $this->prepararVenta();

        $detalleCotizacion = $this->actingAs($usuario)->get(route('cotizaciones.detalle', $cotizacion));
        $respuesta = $this->get(route('ventas.crear', $cotizacion));

        $respuesta->assertOk();
        $this->assertSame(
            2,
            substr_count($respuesta->getContent(), 'name="series['.$partidaSerializable->id.'][]"')
        );
        $respuesta->assertDontSee('name="series['.$partidaSinSerie->id.'][]"', false);
        $detalleCotizacion
            ->assertSee(route('ventas.crear', $cotizacion), false)
            ->assertDontSee('name="series[', false);
    }

    public function test_el_formulario_diferencia_la_informacion_heredada_de_los_datos_por_capturar(): void
    {
        [$usuario, $cotizacion, $partidaSerializable] = $this->prepararVenta();

        $respuesta = $this->actingAs($usuario)->get(route('ventas.crear', $cotizacion));

        $respuesta->assertOk()
            ->assertSeeInOrder([
                'Datos heredados de la cotización',
                'Datos que debes capturar',
                'Método de pago',
                'Números de serie',
            ])
            ->assertSee('Solo puedes registrar la cantidad indicada para cada producto')
            ->assertSee('Producto 1')
            ->assertSee('Unidad 1 de 2 · Número de serie')
            ->assertSee('Unidad 2 de 2 · Número de serie')
            ->assertSee('Descripción del método de pago')
            ->assertSee('Especifica el método utilizado')
            ->assertSee('aria-labelledby="producto-serie-'.$partidaSerializable->id.'"', false);
    }

    public function test_registra_las_series_escritas_en_la_venta_y_su_producto(): void
    {
        [$usuario, $cotizacion, $partidaSerializable] = $this->prepararVenta();

        $this->actingAs($usuario)->post(route('ventas.guardar', $cotizacion), [
            'metodo_pago' => Venta::METODO_TRANSFERENCIA,
            'series' => [
                $partidaSerializable->id => [' AP-ABC-001 ', 'AP-ABC-002'],
            ],
        ])->assertRedirect();

        $venta = Venta::sole();
        $partidaVendida = $venta->partidas()
            ->where('partida_cotizacion_id', $partidaSerializable->id)
            ->sole();

        $this->assertDatabaseHas('piezas_inventario', [
            'numero_serie' => 'AP-ABC-001',
            'producto_id' => $partidaSerializable->producto_id,
            'partida_venta_id' => $partidaVendida->id,
            'estado' => 'entregada',
        ]);
        $this->assertDatabaseHas('piezas_inventario', [
            'numero_serie' => 'AP-ABC-002',
            'partida_venta_id' => $partidaVendida->id,
        ]);
    }

    public function test_el_historial_permite_consultar_series_mas_antiguas_que_las_ultimas_cincuenta(): void
    {
        [$usuario, $cotizacion, $partida] = $this->prepararVenta();
        $partida->update(['cantidad' => 52, 'subtotal' => 52000]);
        $cotizacion->update(['total' => 52100]);
        $numeros = array_map(fn (int $indice) => sprintf('HIST-%03d', $indice), range(1, 52));
        $venta = app(ServicioConversionVenta::class)->convertir(
            $cotizacion, $usuario, Venta::METODO_EFECTIVO, null, [$partida->id => $numeros]
        );
        $ruta = route('inventario.series-vendidas.listado');

        $this->actingAs($usuario)->get($ruta)->assertOk()
            ->assertSee('Buscar serie o folio de venta')
            ->assertSee('HIST-052')
            ->assertDontSee('HIST-001')
            ->assertSee('Página 1 de 4')
            ->assertViewHas('seriesVendidas', fn ($series): bool => $series->total() === 52 && $series->count() === 15);

        $this->get($ruta.'?page=4')->assertOk()
            ->assertSee('HIST-001')
            ->assertSee($venta->folio)
            ->assertDontSee('HIST-052');

        $this->get(route('inventario.series-vendidas.listado', ['buscar' => 'HIST-0']))->assertOk()
            ->assertSee('buscar=HIST-0&amp;page=2', false)
            ->assertSee('value="HIST-0"', false);
        $this->get(route('inventario.series-vendidas.listado', ['buscar' => 'HIST-001']))->assertOk()
            ->assertSee('HIST-001')->assertDontSee('HIST-052')
            ->assertViewHas('seriesVendidas', fn ($series): bool => $series->total() === 1);
    }

    public function test_filtra_series_por_numero_o_folio_de_venta_sin_mostrar_piezas_no_vendidas(): void
    {
        [$usuario, $cotizacion, $partida] = $this->prepararVenta();
        $venta = app(ServicioConversionVenta::class)->convertir(
            $cotizacion, $usuario, Venta::METODO_EFECTIVO, null, [$partida->id => ['GARA-0001', 'GARA-0002']]
        );
        [$otroUsuario, $otraCotizacion, $otraPartida] = $this->prepararVenta();
        app(ServicioConversionVenta::class)->convertir(
            $otraCotizacion, $otroUsuario, Venta::METODO_EFECTIVO, null, [$otraPartida->id => ['OTRA-0001', 'OTRA-0002']]
        );
        PiezaInventario::create([
            'producto_id' => $partida->producto_id,
            'numero_serie' => 'GARA-NO-VENDIDA',
            'estado' => PiezaInventario::ESTADO_DISPONIBLE,
        ]);

        $this->actingAs($usuario);
        $ruta = fn (string $buscar) => route('inventario.series-vendidas.listado', ['buscar' => $buscar]);
        $this->get($ruta('  gara-0001  '))->assertOk()
            ->assertSee('GARA-0001')->assertDontSee('GARA-0002')->assertDontSee('OTRA-0001')
            ->assertSee($venta->folio)->assertViewHas('seriesVendidas', fn ($series): bool => $series->total() === 1);
        $this->get($ruta(substr($venta->folio, -12)))->assertOk()
            ->assertSee('GARA-0001')->assertSee('GARA-0002')->assertDontSee('OTRA-0001');
        $this->get($ruta('GARA-'))->assertOk()->assertDontSee('GARA-NO-VENDIDA');
        $this->get($ruta('SIN-COINCIDENCIA'))->assertOk()
            ->assertSee('No hay series que coincidan con la búsqueda.')
            ->assertSee('Limpiar filtros');
        $this->get($ruta('%'))->assertOk()->assertViewHas('seriesVendidas', fn ($series): bool => $series->total() === 0);
    }

    public function test_rechaza_cantidades_incorrectas_series_vacias_y_duplicadas(): void
    {
        foreach ([
            ['AP-001'],
            ['AP-001', ''],
            ['AP-001', ' ap-001 '],
            ['AP-001', 'AP-002', 'AP-003'],
        ] as $seriesInvalidas) {
            [$usuario, $cotizacion, $partidaSerializable] = $this->prepararVenta();

            $this->actingAs($usuario)->post(route('ventas.guardar', $cotizacion), [
                'metodo_pago' => Venta::METODO_EFECTIVO,
                'series' => [$partidaSerializable->id => $seriesInvalidas],
            ])->assertSessionHasErrors("series.{$partidaSerializable->id}");

            $this->assertSame(0, Venta::count());
        }
    }

    public function test_rechaza_una_serie_ya_vendida_y_claves_de_partidas_no_serializables(): void
    {
        [$responsableAnterior, $cotizacionAnterior, $partidaAnterior] = $this->prepararVenta();
        app(ServicioConversionVenta::class)->convertir(
            $cotizacionAnterior,
            $responsableAnterior,
            Venta::METODO_EFECTIVO,
            null,
            [$partidaAnterior->id => ['SERIE-USADA', 'OTRA-SERIE-ANTERIOR']]
        );
        [$usuario, $cotizacion, $partidaSerializable, $partidaSinSerie] = $this->prepararVenta();

        $this->actingAs($usuario)->post(route('ventas.guardar', $cotizacion), [
            'metodo_pago' => Venta::METODO_EFECTIVO,
            'series' => [
                $partidaSerializable->id => ['serie-usada', 'SERIE-NUEVA'],
                $partidaSinSerie->id => ['NO-DEBE-ACEPTARSE'],
            ],
        ])->assertSessionHasErrors("series.{$partidaSinSerie->id}");

        $this->actingAs($usuario)->post(route('ventas.guardar', $cotizacion), [
            'metodo_pago' => Venta::METODO_EFECTIVO,
            'series' => [
                $partidaSerializable->id => ['serie-usada', 'SERIE-NUEVA'],
            ],
        ])->assertSessionHasErrors("series.{$partidaSerializable->id}");

        $this->assertSame(1, Venta::count());
        $this->assertSame('aceptada', $cotizacion->fresh()->estado);
    }

    public function test_permite_vender_productos_no_serializables_sin_capturar_series(): void
    {
        [$usuario, $cotizacion, $partidaSerializable] = $this->prepararVenta();
        $partidaSerializable->articulo->update(['requiere_numero_serie' => false]);

        $this->actingAs($usuario)->post(route('ventas.guardar', $cotizacion), [
            'metodo_pago' => Venta::METODO_TARJETA,
        ])->assertRedirect();

        $this->assertSame(1, Venta::count());
        $this->assertSame(0, PiezaInventario::count());
    }

    public function test_el_requisito_historico_de_serie_prevalece_si_el_catalogo_lo_desactiva(): void
    {
        [$usuario, $cotizacion, $partida] = $this->prepararVenta();
        $partida->update(['nombre_concepto' => 'Equipo original', 'requiere_numero_serie' => true]);
        $partida->articulo->update(['requiere_numero_serie' => false]);
        $this->actingAs($usuario)->get(route('ventas.crear', $cotizacion))->assertOk()
            ->assertSee('name="series['.$partida->id.'][]"', false);
        $this->post(route('ventas.guardar', $cotizacion), ['metodo_pago' => Venta::METODO_EFECTIVO])
            ->assertSessionHasErrors("series.{$partida->id}");
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_un_producto_historico_sin_serie_no_la_solicita_si_el_catalogo_la_activa(): void
    {
        [$usuario, $cotizacion, $partida] = $this->prepararVenta();
        $partida->update(['nombre_concepto' => 'Equipo sin serie', 'requiere_numero_serie' => false]);
        $this->actingAs($usuario)->get(route('ventas.crear', $cotizacion))->assertOk()
            ->assertDontSee('name="series['.$partida->id.'][]"', false);
        $this->post(route('ventas.guardar', $cotizacion), ['metodo_pago' => Venta::METODO_EFECTIVO])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ventas', 1);
        $this->assertDatabaseCount('piezas_inventario', 0);
    }

    public function test_una_partida_serializable_sin_producto_conserva_el_requisito_y_no_genera_una_venta_incompleta(): void
    {
        [$usuario, $cotizacion, $partida] = $this->prepararVenta();
        $partida->update(['nombre_concepto' => 'Equipo retirado', 'requiere_numero_serie' => true]);
        $partida->articulo->delete();
        $this->actingAs($usuario)->get(route('ventas.crear', $cotizacion))->assertOk()
            ->assertSee('Equipo retirado')->assertSee('name="series['.$partida->id.'][]"', false);
        $this->post(route('ventas.guardar', $cotizacion), [
            'metodo_pago' => Venta::METODO_EFECTIVO, 'series' => [$partida->id => ['RET-1', 'RET-2']],
        ])->assertSessionHasErrors("series.{$partida->id}");
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('piezas_inventario', 0);
    }

    private function prepararVenta(): array
    {
        $usuario = Usuario::factory()->create(['rol' => Usuario::ROL_COMERCIAL]);
        $cliente = Cliente::create([
            'tipo' => 'moral',
            'nombre' => 'Cliente de series',
            'rfc' => fake()->unique()->bothify('???######??#'),
            'correo' => fake()->unique()->safeEmail(),
            'telefono' => '9610000000',
            'direccion' => 'Dirección de prueba',
            'codigo_postal' => '29000',
        ]);
        $serializable = Producto::create([

            'nombre' => 'Access Point',
            'codigo' => fake()->unique()->bothify('AP-####'),
            'unidad' => 'pieza',

            'requiere_numero_serie' => true,
        ]);
        $sinSerie = Producto::create([

            'nombre' => 'Cable de red',
            'codigo' => fake()->unique()->bothify('CAB-####'),
            'unidad' => 'pieza',

            'requiere_numero_serie' => false,
        ]);
        $cotizacion = Cotizacion::create([
            'folio' => 'COT-SERIES-'.fake()->unique()->numerify('####'),
            'cliente_id' => $cliente->id,
            'usuario_id' => $usuario->id,
            'estado' => 'aceptada',
            'aceptada_en' => now(),
            'vence_en' => now()->addDays(5),
            'porcentaje_descuento' => 0,
            'total' => 2100,
        ]);
        $partidaSerializable = $cotizacion->partidas()->create([
            'producto_id' => $serializable->id,

            'descripcion' => 'Access Point',
            'cantidad' => 2,
            'precio_unitario' => 1000,
            'subtotal' => 2000,
        ]);
        $partidaSinSerie = $cotizacion->partidas()->create([
            'producto_id' => $sinSerie->id,

            'descripcion' => 'Cable de red',
            'cantidad' => 1,
            'precio_unitario' => 100,
            'subtotal' => 100,
        ]);

        return [$usuario, $cotizacion, $partidaSerializable, $partidaSinSerie];
    }
}
