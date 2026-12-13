@extends('layouts.aplicacion')

@section('titulo', 'Panel principal')
@section('clase_pagina', 'pagina-panel')
@section('contexto_carga', 'panel')

@section('contenido')
    <section class="bienvenida-panel" aria-labelledby="saludo-panel">
        <div>
            <h2 id="saludo-panel">¡Hola, {{ strtok(auth()->user()->nombre, ' ') }}!</h2>
        </div>
        <div class="bienvenida-panel__fecha">
            <x-icono nombre="calendario" />
            <time datetime="{{ now()->toDateString() }}">{{ ucfirst(now()->locale('es')->translatedFormat('l, d \d\e F \d\e Y')) }}</time>
        </div>
    </section>

    @if (auth()->user()->esAdministrador())
        <div class="cuadricula-alertas-operativas">
            <section class="tarjeta-alerta-operativa {{ $totalEntregasPorVencer > 0 ? 'tarjeta-alerta-operativa--advertencia' : 'tarjeta-alerta-operativa--correcta' }}" aria-labelledby="titulo-entregas-proximas">
                <header class="tarjeta-alerta-operativa__encabezado">
                    <div class="tarjeta-alerta-operativa__titulo">
                        <span class="tarjeta-alerta-operativa__icono"><x-icono nombre="camion" /></span>
                        <div>
                            <h2 id="titulo-entregas-proximas">Entregas del siguiente día hábil</h2>
                        </div>
                    </div>
                    <span class="contador-alerta" aria-label="{{ $totalEntregasPorVencer }} {{ $totalEntregasPorVencer === 1 ? 'entrega próxima' : 'entregas próximas' }}"><strong>{{ $totalEntregasPorVencer }}</strong> {{ $totalEntregasPorVencer === 1 ? 'entrega' : 'entregas' }}</span>
                </header>

                @if ($entregasPorVencer->isEmpty())
                    <x-estado-vacio mensaje="No hay entregas programadas para el siguiente día hábil." />
                @else
                    <ul class="lista-alertas-operativas">
                        @foreach ($entregasPorVencer as $cotizacion)
                            <li>
                                <div class="alerta-operativa__contenido">
                                    <a href="{{ route('cotizaciones.detalle', $cotizacion) }}">{{ $cotizacion->folio }}</a>
                                    <span>{{ $cotizacion->cliente->nombre }}</span>
                                </div>
                                <div class="alerta-operativa__meta">
                                    <span class="insignia-severidad insignia-severidad--advertencia">Próxima entrega</span>
                                    <time datetime="{{ $cotizacion->entrega_limite_en->toDateString() }}">{{ $cotizacion->entrega_limite_en->format('d/m/Y') }}</time>
                                    <x-icono nombre="chevron-derecha" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <footer class="tarjeta-alerta-operativa__pie">
                    <span class="resumen-alerta">
                        <x-icono nombre="informacion" />
                        @if ($totalEntregasPorVencer > $entregasPorVencer->count())
                            Mostrando {{ $entregasPorVencer->count() }} de {{ $totalEntregasPorVencer }}
                        @else
                            {{ $totalEntregasPorVencer }} {{ $totalEntregasPorVencer === 1 ? 'entrega requiere' : 'entregas requieren' }} atención
                        @endif
                    </span>
                    <x-boton :href="route('cotizaciones.listado', ['estado' => \App\Models\Cotizacion::ESTADO_ACEPTADA])" compacto><x-icono nombre="camion" /> Ver cotizaciones aceptadas <x-icono nombre="chevron-derecha" /></x-boton>
                </footer>
            </section>

            <section class="tarjeta-alerta-operativa {{ $totalCotizacionesPorCaducar > 0 ? 'tarjeta-alerta-operativa--advertencia' : 'tarjeta-alerta-operativa--correcta' }}" aria-labelledby="titulo-cotizaciones-por-caducar" aria-describedby="plazo-cotizaciones-por-caducar">
                <header class="tarjeta-alerta-operativa__encabezado">
                    <div class="tarjeta-alerta-operativa__titulo">
                        <span class="tarjeta-alerta-operativa__icono"><x-icono nombre="calendario" /></span>
                        <div>
                            <h2 id="titulo-cotizaciones-por-caducar">Cotizaciones por caducar</h2>
                            <small id="plazo-cotizaciones-por-caducar">Hasta el siguiente día hábil</small>
                        </div>
                    </div>
                    <span class="contador-alerta"><strong>{{ $totalCotizacionesPorCaducar }}</strong> {{ $totalCotizacionesPorCaducar === 1 ? 'cotización' : 'cotizaciones' }}</span>
                </header>

                @if ($cotizacionesPorCaducar->isEmpty())
                    <x-estado-vacio mensaje="No hay cotizaciones por caducar en este plazo." />
                @else
                    <ul class="lista-alertas-operativas">
                        @foreach ($cotizacionesPorCaducar as $cotizacion)
                            <li>
                                <div class="alerta-operativa__contenido">
                                    <a href="{{ route('cotizaciones.detalle', $cotizacion) }}">{{ $cotizacion->folio }}</a>
                                    <span>{{ $cotizacion->cliente->nombre }}</span>
                                </div>
                                <div class="alerta-operativa__meta">
                                    <time datetime="{{ $cotizacion->vence_en->toAtomString() }}">{{ $cotizacion->vence_en->format('d/m/Y H:i') }}</time>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <footer class="tarjeta-alerta-operativa__pie">
                    <span class="resumen-alerta">
                        <x-icono nombre="informacion" />
                        @if ($totalCotizacionesPorCaducar > $cotizacionesPorCaducar->count())
                            Mostrando {{ $cotizacionesPorCaducar->count() }} de {{ $totalCotizacionesPorCaducar }}
                        @else
                            {{ $totalCotizacionesPorCaducar }} {{ $totalCotizacionesPorCaducar === 1 ? 'cotización requiere' : 'cotizaciones requieren' }} atención
                        @endif
                    </span>
                    <x-boton :href="route('cotizaciones.listado', ['estado' => \App\Models\Cotizacion::ESTADO_PENDIENTE])" compacto>
                        <x-icono nombre="cotizaciones" /> Ver cotizaciones pendientes <x-icono nombre="chevron-derecha" />
                    </x-boton>
                </footer>
            </section>
        </div>
    @else
        <section class="bienvenida-panel bienvenida-panel--accesos" aria-labelledby="titulo-accesos-panel">
            <div>
                <h2 id="titulo-accesos-panel">Accesos de trabajo</h2>
                <p>Continúa con las operaciones disponibles para tu rol.</p>
            </div>
            <div class="cuadricula-accesos-panel">
                @if (auth()->user()->esComercial())
                    <x-boton :href="route('cotizaciones.crear')">Nueva cotización</x-boton>
                @endif
                <x-boton variante="contorno" :href="route('cotizaciones.listado')">Consultar cotizaciones</x-boton>
                <x-boton variante="contorno" :href="route('ventas.listado')">Consultar ventas</x-boton>
                <x-boton variante="contorno" :href="route('reportes.resumen')">Consultar reportes</x-boton>
            </div>
        </section>
    @endif
@endsection
