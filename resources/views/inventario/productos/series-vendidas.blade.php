@extends('layouts.aplicacion')

@section('titulo', 'Series vendidas')

@section('contenido')

    <section class="bloque-administrativo" aria-labelledby="titulo-series-vendidas">
        <div class="encabezado-seccion encabezado-seccion--acciones">
            <div>
                <p class="ceja-seccion">Trazabilidad de inventario</p>
                <h2 id="titulo-series-vendidas">Historial de números de serie entregados <span class="contador-titulo">{{ $seriesVendidas->total() }}</span></h2>
                <p>Relaciona cada número de serie con el producto, la venta y el cliente que lo recibió.</p>
            </div>
        </div>
        <form class="formulario-filtros" method="GET" action="{{ route('inventario.series-vendidas.listado') }}" aria-label="Buscar series vendidas">
            <x-campo-formulario id="buscar-series" nombre="buscar" etiqueta="Buscar serie o folio de venta" :valor="$busqueda" placeholder="Número de serie o folio" maxlength="255" />
            <x-grupo-acciones-fila>
                <x-boton tipo="submit" variante="secundario">Buscar</x-boton>
                @if ($busqueda !== '')
                    <x-boton variante="contorno" :href="route('inventario.series-vendidas.listado')">Limpiar filtros</x-boton>
                @endif
            </x-grupo-acciones-fila>
        </form>
        @if ($seriesVendidas->isNotEmpty())
            <x-tabla-responsive etiqueta="Series vendidas" adaptable>
                <table class="tabla-registros tabla-adaptable">
                    <thead>
                        <tr>
                            <th scope="col">Serie</th>
                            <th scope="col">Producto</th>
                            <th scope="col">Venta</th>
                            <th scope="col">Cliente</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($seriesVendidas as $serie)
                            <tr>
                                <th scope="row" data-etiqueta="Serie"><strong>{{ $serie->numero_serie }}</strong></th>
                                <td data-etiqueta="Producto"><strong>{{ $serie->producto?->nombre ?? 'Producto no disponible' }}</strong></td>
                                <td data-etiqueta="Venta">
                                    <x-grupo-acciones-fila>
                                        <x-boton compacto variante="contorno" :href="route('ventas.detalle', $serie->partidaVenta->venta)">{{ $serie->partidaVenta->venta->folio }}</x-boton>
                                    </x-grupo-acciones-fila>
                                </td>
                                <td data-etiqueta="Cliente">{{ $serie->partidaVenta->venta->nombreClienteMostrado() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-tabla-responsive>
        @else
            <x-estado-vacio :mensaje="$busqueda !== '' ? 'No hay series que coincidan con la búsqueda.' : 'Aún no hay series vendidas registradas.'">
                <x-slot:acciones>
                    @if ($busqueda !== '')
                        <x-boton variante="contorno" :href="route('inventario.series-vendidas.listado')">Limpiar filtros</x-boton>
                    @else
                        <x-boton variante="contorno" :href="route('cotizaciones.listado', ['estado' => 'aceptada'])">Consultar cotizaciones aceptadas</x-boton>
                    @endif
                </x-slot:acciones>
            </x-estado-vacio>
        @endif
        @include('componentes.paginacion', ['paginador' => $seriesVendidas])
    </section>
@endsection
