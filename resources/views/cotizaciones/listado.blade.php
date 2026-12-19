@extends('layouts.aplicacion')

@section('titulo', 'Cotizaciones')
@section('contexto_carga', 'listado')

@section('contenido')
    <section class="bloque-administrativo modulo-comercial modulo-comercial--cotizaciones" aria-labelledby="titulo-registradas">
        <div class="encabezado-seccion encabezado-seccion--acciones">
            <div>
                <p class="ceja-seccion">Seguimiento comercial</p>
                <h2 id="titulo-registradas">
                    {{ $estadoFiltrado === 'aceptada' ? 'Cotizaciones listas para venta' : 'Cotizaciones registradas' }} <span class="contador-titulo">{{ $cotizaciones->total() }}</span>
                </h2>
                <p>{{ $estadoFiltrado === 'aceptada' ? 'Selecciona una cotización aceptada para continuar con el registro de la venta.' : 'Consulta el cliente, estado e importe de cada propuesta comercial.' }}</p>
            </div>
        </div>
        <form class="formulario-filtros" method="GET" action="{{ route('cotizaciones.listado') }}" aria-label="Buscar cotizaciones">
            @if ($estadoFiltrado)
                <input type="hidden" name="estado" value="{{ $estadoFiltrado }}">
            @endif
            <x-campo-formulario id="buscar-cotizaciones" nombre="buscar" etiqueta="Buscar cotización" :valor="$busqueda" placeholder="Folio o nombre del cliente" maxlength="255" />
            <x-grupo-acciones-fila>
                <x-boton tipo="submit" variante="secundario">Buscar</x-boton>
                @if ($busqueda !== '')
                    <x-boton variante="contorno" :href="route('cotizaciones.listado', $estadoFiltrado ? ['estado' => $estadoFiltrado] : [])">Limpiar búsqueda</x-boton>
                @endif
            </x-grupo-acciones-fila>
        </form>
        <x-tabla-responsive etiqueta="Cotizaciones registradas" adaptable>
            <table class="tabla-registros tabla-adaptable tabla-catalogo">
                <thead>
                    <tr>
                        <th scope="col">Folio</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Total</th>
                        <th scope="col">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cotizaciones as $cotizacion)
                        <tr>
                            <th scope="row" data-etiqueta="Folio"><strong>{{ $cotizacion->folio }}</strong></th>
                            <td data-etiqueta="Cliente">{{ $cotizacion->cliente->nombre }}</td>
                            <td data-etiqueta="Fecha">{{ $cotizacion->creado_en->format('d/m/Y') }}</td>
                            <td data-etiqueta="Estado">
                                <x-insignia-estado :estado="$cotizacion->estado" :etiqueta="$cotizacion->etiquetaEstado()" />
                            </td>
                            <td data-etiqueta="Total">${{ number_format((float) $cotizacion->total, 2) }}</td>
                            <td data-etiqueta="Acción">
                                <x-grupo-acciones-fila>
                                    <x-boton variante="contorno" :href="route('cotizaciones.detalle', $cotizacion)" compacto>
                                        Ver detalle
                                    </x-boton>
                                </x-grupo-acciones-fila>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="tabla-estado-vacio" colspan="6">
                                <x-estado-vacio :mensaje="$busqueda !== '' ? 'No hay cotizaciones que coincidan con la búsqueda.' : 'Aún no hay cotizaciones registradas.'">
                                    <x-slot:acciones>
                                        @if ($busqueda !== '')
                                            <x-boton variante="contorno" :href="route('cotizaciones.listado', $estadoFiltrado ? ['estado' => $estadoFiltrado] : [])">Limpiar búsqueda</x-boton>
                                        @elseif (auth()->user()->esAdministrador() || auth()->user()->esComercial())
                                            <x-boton variante="contorno" :href="route('cotizaciones.crear')">Crear cotización</x-boton>
                                        @endif
                                    </x-slot:acciones>
                                </x-estado-vacio>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-tabla-responsive>
        @include('componentes.paginacion', ['paginador' => $cotizaciones])
    </section>
@endsection
