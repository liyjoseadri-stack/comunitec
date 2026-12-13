<?php

namespace App\Http\Controllers;

use App\Models\Cotizacion;
use App\Support\PlazosHabiles;
use Illuminate\View\View;

class ControladorPanel extends Controller
{
    private const LIMITE_ALERTAS = 5;

    public function mostrar(): View
    {
        $entregasPorVencer = collect();
        $totalEntregasPorVencer = 0;
        $cotizacionesPorCaducar = collect();
        $totalCotizacionesPorCaducar = 0;

        if (auth()->user()->esAdministrador()) {
            $siguienteDiaHabil = PlazosHabiles::sumar(today(), 1);
            $inicioSiguienteDiaHabil = $siguienteDiaHabil->copy()->startOfDay();
            $finSiguienteDiaHabil = $inicioSiguienteDiaHabil->copy()->addDay();
            $consultaEntregas = Cotizacion::query()
                ->with('cliente')
                ->where('estado', Cotizacion::ESTADO_ACEPTADA)
                ->where('entrega_limite_en', '>=', $inicioSiguienteDiaHabil)
                ->where('entrega_limite_en', '<', $finSiguienteDiaHabil);

            $totalEntregasPorVencer = (clone $consultaEntregas)->count();
            $entregasPorVencer = $consultaEntregas
                ->orderBy('entrega_limite_en')
                ->orderBy('id')
                ->limit(self::LIMITE_ALERTAS)
                ->get();

            $consultaPorCaducar = Cotizacion::query()
                ->where('estado', Cotizacion::ESTADO_PENDIENTE)
                ->where('vence_en', '>', now())
                ->where('vence_en', '<', $finSiguienteDiaHabil);

            $totalCotizacionesPorCaducar = (clone $consultaPorCaducar)->count();
            $cotizacionesPorCaducar = $consultaPorCaducar
                ->with('cliente:id,nombre')
                ->orderBy('vence_en')
                ->orderBy('id')
                ->limit(self::LIMITE_ALERTAS)
                ->get();
        }

        return view('panel', [
            'entregasPorVencer' => $entregasPorVencer,
            'totalEntregasPorVencer' => $totalEntregasPorVencer,
            'cotizacionesPorCaducar' => $cotizacionesPorCaducar,
            'totalCotizacionesPorCaducar' => $totalCotizacionesPorCaducar,
        ]);
    }
}
