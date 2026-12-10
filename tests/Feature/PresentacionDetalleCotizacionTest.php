<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Usuario;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresentacionDetalleCotizacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_borrador_destaca_enviar_y_separa_la_cancelacion_destructiva(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_BORRADOR);

        $respuesta = $this->get(route('cotizaciones.detalle', $cotizacion));

        $respuesta->assertOk()
            ->assertSee('Siguiente paso')
            ->assertSee('data-accion-principal', false)
            ->assertSee('Enviar cotización')
            ->assertSee('Más acciones')
            ->assertSee('data-zona-destructiva', false)
            ->assertSee('Cancelar cotización')
            ->assertSee('data-confirmar', false);
    }

    public function test_la_pendiente_destaca_aceptar_y_mantiene_correo_rechazo_y_cancelacion(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_PENDIENTE);

        $respuesta = $this->get(route('cotizaciones.detalle', $cotizacion));

        $respuesta->assertOk()
            ->assertSee('data-accion-principal', false)
            ->assertSee('Aceptar cotización')
            ->assertSee('Enviar por correo')
            ->assertSee('Rechazar cotización')
            ->assertSee('Cancelar cotización')
            ->assertSee('aria-labelledby="titulo-siguiente-paso"', false)
            ->assertSeeInOrder(['Conceptos de la cotización', 'Siguiente paso']);
        $dom = $this->leerDom($respuesta->getContent());
        $this->assertSame(1, $dom->query('//*[@data-accion-principal]/details[@data-zona-destructiva and not(@open)]')->length);
        $this->assertSame(1, $dom->query('//*[@data-zona-destructiva]/summary[contains(., "Más acciones")]')->length);
        $this->assertSame(2, $dom->query('//*[@data-zona-destructiva]//form[@data-confirmar]')->length);
    }

    public function test_la_aceptada_destaca_continuar_en_ventas_y_explica_el_siguiente_paso(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_ACEPTADA);

        $respuesta = $this->get(route('cotizaciones.detalle', $cotizacion));

        $respuesta->assertOk()
            ->assertSee('data-accion-principal', false)
            ->assertSee('Continuar en Ventas')
            ->assertSee('El método de pago y los números de serie se registran en el módulo Ventas.')
            ->assertSee('Cancelar cotización')
            ->assertDontSee('liberar piezas')
            ->assertSee('data-confirmar', false)
            ->assertDontSee('aria-controls="captura-concepto-cotizacion"', false);
    }

    public function test_un_estado_terminal_muestra_el_resultado_sin_acciones_de_transicion(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_RECHAZADA);

        $respuesta = $this->get(route('cotizaciones.detalle', $cotizacion));

        $respuesta->assertOk()
            ->assertSee('Seguimiento concluido')
            ->assertSee('Esta cotización fue rechazada.')
            ->assertDontSee('data-accion-principal', false)
            ->assertDontSee('action="'.route('cotizaciones.aceptar', $cotizacion).'"', false);
    }

    public function test_el_resumen_presenta_fechas_con_etiquetas_y_elementos_time(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_PENDIENTE);
        $cotizacion->update([
            'enviada_en' => '2026-10-01 08:00:00',
            'vence_en' => '2026-10-22 08:00:00',
        ]);

        $respuesta = $this->get(route('cotizaciones.detalle', $cotizacion));

        $respuesta->assertOk()
            ->assertSee('Fecha de emisión')
            ->assertSee('Vigente hasta')
            ->assertSee('datetime="2026-10-01T08:00:00', false)
            ->assertSee('datetime="2026-10-22T08:00:00', false);
    }

    public function test_el_resumen_ofrece_editar_datos_y_descargar_el_pdf_sin_duplicar_el_estado(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_BORRADOR);

        $this->get(route('cotizaciones.detalle', $cotizacion))->assertOk()
            ->assertSee('aria-controls="edicion-datos-cotizacion"', false)
            ->assertSeeInOrder(['Resumen de la cotización', 'Editar datos', 'Descargar PDF', 'Cliente'])
            ->assertSee(route('cotizaciones.pdf', $cotizacion))
            ->assertDontSee('<dt>Estado</dt>', false);
    }

    public function test_la_captura_se_oculta_y_se_abre_con_los_datos_si_falla_la_validacion(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_BORRADOR);
        $detalle = route('cotizaciones.detalle', $cotizacion);

        $inicial = $this->get($detalle)->assertOk();
        $inicial->assertSee('aria-controls="captura-concepto-cotizacion" aria-expanded="false"', false);
        $this->assertMatchesRegularExpression('/id="captura-concepto-cotizacion"[^>]*\shidden\s*>/', $inicial->getContent());
        $this->assertSame(1, substr_count($inicial->getContent(), 'aria-controls="captura-concepto-cotizacion"'));

        $this->from($detalle)->post(route('cotizaciones.partidas.guardar', $cotizacion), [
            'formulario_cotizacion' => 'agregar-concepto',
            'tipo' => 'otro',
            'descripcion' => 'Instalación en sitio',
            'cantidad' => '2',
        ])->assertRedirect($detalle)->assertSessionHasErrors('precio_unitario');

        $this->get($detalle)->assertOk()
            ->assertSee('aria-controls="captura-concepto-cotizacion" aria-expanded="true"', false)
            ->assertSee('value="Instalación en sitio"', false)
            ->assertSee('name="cantidad" type="number" value="2"', false);
        $this->assertSame(0, $cotizacion->partidas()->count());
    }

    public function test_un_concepto_largo_tiene_edicion_en_su_fila_y_no_abre_otra_fila_por_defecto(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_BORRADOR);
        $descripcion = str_repeat('Mantenimientoconunadescripcionlarga', 8);
        $partida = $cotizacion->partidas()->create([
            'tipo' => 'otro',
            'descripcion' => $descripcion,
            'cantidad' => 1,
            'precio_unitario' => 650,
            'subtotal' => 650,
        ]);

        $respuesta = $this->get(route('cotizaciones.detalle', $cotizacion))->assertOk();
        $dom = $this->leerDom($respuesta->getContent());
        $panel = 'edicion-concepto-'.$partida->id;
        $this->assertSame(1, $dom->query('//tr[th[@scope="row"]]//button[@aria-controls="'.$panel.'" and @aria-expanded="false"]')->length);
        $this->assertSame(1, $dom->query('//tr[@id="'.$panel.'" and @hidden]//form')->length);
        $this->assertSame(1, $dom->query('//tr[th[@scope="row"]]//form[@data-confirmar]')->length);
        $this->assertSame(1, $dom->query('//button[@aria-controls="'.$panel.'" and contains(@class, "boton--compacto") and @aria-label]//svg')->length);
        $this->assertSame(1, $dom->query('//form[@action="'.route('cotizaciones.partidas.eliminar', [$cotizacion, $partida]).'" and @data-confirmar]//button[contains(@class, "boton--compacto") and @aria-label]//svg')->length);
        $respuesta->assertSee($descripcion)->assertDontSee('Desplaza la tabla horizontalmente');
    }

    public function test_una_cotizacion_con_solo_una_pc_despliega_sus_componentes_sin_tabla_vacia(): void
    {
        $cotizacion = $this->prepararCotizacion(Cotizacion::ESTADO_PENDIENTE);
        $pc = $cotizacion->configuracionesPc()->create(['nombre' => 'PC Oficina', 'cantidad' => 1]);
        $cotizacion->partidas()->create([
            'tipo' => 'otro',
            'configuracion_pc_cotizacion_id' => $pc->id,
            'tipo_componente_pc' => 'accesorio',
            'descripcion' => 'Teclado de prueba',
            'cantidad' => 1,
            'precio_unitario' => 399,
            'subtotal' => 399,
        ]);

        $respuesta = $this->get(route('cotizaciones.detalle', $cotizacion))->assertOk()->assertSee('Teclado de prueba');
        $dom = $this->leerDom($respuesta->getContent());
        $this->assertSame(1, $dom->query('//details[not(@open)]/summary[contains(., "Ver componentes")]')->length);
        $this->assertSame(1, $dom->query('//details[not(@open)]/summary[contains(@class, "boton--compacto") and contains(@aria-label, "Ver componentes")]//svg')->length);
        $this->assertSame(0, $dom->query('//table[contains(@class, "tabla-partidas")]')->length);
    }

    private function leerDom(string $html): DOMXPath
    {
        $documento = new DOMDocument;
        $documento->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($documento);
    }

    private function prepararCotizacion(string $estado): Cotizacion
    {
        $usuario = Usuario::factory()->create([
            'rol' => Usuario::ROL_COMERCIAL,
            'activo' => true,
        ]);
        $this->actingAs($usuario);

        $cliente = Cliente::create([
            'tipo' => 'moral',
            'nombre' => 'Tecnología Empresarial del Sur, S.A. de C.V.',
            'rfc' => 'TES010101AA1',
            'correo' => 'compras@example.test',
            'telefono' => '9610000000',
            'direccion' => 'Tuxtla Gutiérrez, Chiapas',
            'codigo_postal' => '29000',
        ]);

        return Cotizacion::create([
            'folio' => 'COT-PRESENTACION-001',
            'cliente_id' => $cliente->id,
            'usuario_id' => $usuario->id,
            'estado' => $estado,
            'total' => 0,
        ]);
    }
}
