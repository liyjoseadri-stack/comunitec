@extends('layouts.aplicacion')

@section('titulo', 'Registrar cliente')

@section('contexto_carga', 'formulario')
@section('contenido')

    <section class="bloque-administrativo modulo-comercial modulo-comercial--clientes" aria-labelledby="titulo-registrar-cliente">
        <div class="encabezado-seccion encabezado-seccion--acciones">
            <div>
                <p class="ceja-seccion">Directorio comercial</p>
                <h2 id="titulo-registrar-cliente">Registrar cliente</h2>
                <p>Captura una sola vez los datos que se reutilizarán en cotizaciones y comprobantes.</p>
            </div>
            <div class="grupo-acciones">
                <x-boton variante="contorno" :href="route('clientes.listado')">Volver a clientes</x-boton>
            </div>
        </div>
        <form class="formulario-administrativo formulario-dos-columnas" method="POST" action="{{ route('clientes.guardar') }}">
            @csrf
            @include('clientes.campos', ['cliente' => null])
            <div class="acciones-formulario campo-formulario--ancho">
                <x-boton variante="contorno" :href="route('clientes.listado')">Cancelar</x-boton>
                <x-boton tipo="submit">Guardar cliente</x-boton>
            </div>
        </form>
    </section>
@endsection
