@extends('layouts.aplicacion')

@section('titulo', 'Cotización '.$cotizacion->folio)
@section('clase_pagina', 'detalle-cotizacion')

@section('contexto_carga', 'formulario')
@section('contenido')

            @include('cotizaciones.parciales.detalle.resumen')
            @include('cotizaciones.parciales.detalle.notas')
            @include('cotizaciones.parciales.detalle.historial-correo')
            @include('cotizaciones.parciales.detalle.conceptos')
            @include('cotizaciones.parciales.detalle.seguimiento-acciones')

@endsection

@push('scripts')
    <script src="{{ asset('js/detalle-cotizacion.js') }}?v={{ filemtime(public_path('js/detalle-cotizacion.js')) }}" defer></script>
@endpush
