@extends('layouts.aplicacion')

@section('titulo', 'Crear usuario')

@section('contexto_carga', 'formulario')
@section('contenido')

    <section class="bloque-administrativo" aria-labelledby="titulo-crear-usuario">
        <div class="encabezado-seccion encabezado-seccion--acciones">
            <div>
                <p class="sobrelinea">Nuevo integrante</p>
                <h2 id="titulo-crear-usuario">Datos de acceso</h2>
                <p>Define la identidad, el rol y una contraseña temporal para la nueva cuenta.</p>
            </div>
            <div class="grupo-acciones">
                <x-boton variante="contorno" :href="route('administracion.usuarios.listado')">Regresar al listado</x-boton>
            </div>
        </div>
        <form class="formulario-administrativo formulario-dos-columnas" method="POST" action="{{ route('administracion.usuarios.guardar') }}">
            @csrf
            @include('administracion.usuarios.campos', ['usuario' => null])
            <div class="acciones-formulario campo-formulario--ancho">
                <x-boton variante="contorno" :href="route('administracion.usuarios.listado')">Cancelar</x-boton>
                <x-boton tipo="submit">Crear usuario</x-boton>
            </div>
        </form>
    </section>
@endsection
