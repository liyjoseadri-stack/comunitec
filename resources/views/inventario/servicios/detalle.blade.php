@extends('layouts.aplicacion')

@section('titulo', $servicio->nombre)

@section('contenido')
    <section class="bloque-administrativo" aria-labelledby="titulo-informacion-servicio">
        <div class="encabezado-seccion encabezado-seccion--acciones">
            <div>
                <p class="ceja-seccion">{{ $servicio->codigo }}</p>
                <div class="grupo-acciones">
                <h2 id="titulo-informacion-servicio">{{ $servicio->nombre }}</h2>
                <x-insignia-estado :estado="$servicio->activo ? 'activo' : 'inactivo'" />
                </div>
                <p>Información del servicio y su uso histórico en operaciones comerciales.</p>
            </div>
            <div class="grupo-acciones">
                <x-boton variante="contorno" :href="route('inventario.servicios.listado')">Regresar al listado</x-boton>
                <x-boton :href="route('inventario.servicios.editar', $servicio)">Editar servicio</x-boton>
            </div>
        </div>

        <dl class="cuadricula-detalle">
            <div><dt>Nombre</dt><dd>{{ $servicio->nombre }}</dd></div>
            <div><dt>Código</dt><dd>{{ $servicio->codigo }}</dd></div>
            <div><dt>Categoría</dt><dd>{{ $servicio->categoria?->nombre ?? 'Sin categoría' }}</dd></div>
            <div><dt>Unidad de cobro</dt><dd>{{ $servicio->unidad }}</dd></div>
            <div><dt>Precio con IVA</dt><dd>${{ number_format((float) $servicio->precio, 2) }}</dd></div>
            <div><dt>Cotizaciones relacionadas</dt><dd>{{ number_format($servicio->partidas_cotizacion_count) }}</dd></div>
            <div><dt>Ventas relacionadas</dt><dd>{{ number_format($servicio->partidas_venta_count) }}</dd></div>
            <div class="detalle-ancho"><dt>Descripción o alcance</dt><dd>{{ $servicio->descripcion ?: 'Sin descripción' }}</dd></div>
        </dl>
    </section>
@endsection
