<?php

namespace App\Services;

use App\Models\Cotizacion;
use App\Support\PlazosHabiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServicioEstadoCotizacion
{
    public function aceptar(Cotizacion $cotizacion): void
    {
        DB::transaction(function () use ($cotizacion): void {
            $cotizacion = Cotizacion::whereKey($cotizacion->id)->lockForUpdate()->firstOrFail();
            if ($cotizacion->estado !== Cotizacion::ESTADO_PENDIENTE) {
                throw ValidationException::withMessages([
                    'cotizacion' => 'Solo se puede aceptar una cotización pendiente.',
                ]);
            }
            if ($cotizacion->vence_en !== null && $cotizacion->vence_en->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'cotizacion' => 'La vigencia de la cotización terminó; no puede aceptarse.',
                ]);
            }
            app(ServicioIntegridadCotizacion::class)->validarParaAvanzar($cotizacion);

            $cotizacion->update([
                'estado' => Cotizacion::ESTADO_ACEPTADA,
                'aceptada_en' => now(),
                'entrega_limite_en' => PlazosHabiles::sumar(now(), 5),
            ]);
        });
    }

    public function cancelarAceptada(Cotizacion $cotizacion, bool $soloSiVencida = false): bool
    {
        return $this->cambiarEstadoAceptada($cotizacion, Cotizacion::ESTADO_CANCELADA, $soloSiVencida);
    }

    public function reabrirParaEdicion(Cotizacion $cotizacion): bool
    {
        return $this->cambiarEstadoAceptada($cotizacion, Cotizacion::ESTADO_PENDIENTE);
    }

    private function cambiarEstadoAceptada(
        Cotizacion $cotizacion,
        string $estadoDestino,
        bool $soloSiVencida = false
    ): bool {
        return DB::transaction(function () use ($cotizacion, $estadoDestino, $soloSiVencida): bool {
            $cotizacion = Cotizacion::whereKey($cotizacion->id)->lockForUpdate()->firstOrFail();
            if ($cotizacion->estado !== Cotizacion::ESTADO_ACEPTADA || $cotizacion->venta()->exists()) {
                return false;
            }
            $limiteEntrega = $cotizacion->fechaLimiteEntrega();
            if ($soloSiVencida && ($limiteEntrega === null || $limiteEntrega->isFuture())) {
                return false;
            }

            $cotizacion->update([
                'estado' => $estadoDestino,
                'aceptada_en' => $estadoDestino === Cotizacion::ESTADO_PENDIENTE ? null : $cotizacion->aceptada_en,
                'entrega_limite_en' => $estadoDestino === Cotizacion::ESTADO_PENDIENTE ? null : $cotizacion->entrega_limite_en,
            ]);

            return true;
        });
    }
}
