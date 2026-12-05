@extends('layouts.aplicacion')

@section('titulo', 'Mi perfil')

@section('contexto_carga', 'formulario')
@section('contenido')
    <header class="encabezado-seccion encabezado-seccion--acciones" aria-labelledby="titulo-mi-perfil">
        <div>
            <p class="sobrelinea">Cuenta personal</p>
            <h2 id="titulo-mi-perfil">Mi perfil</h2>
            <p>Actualiza tus datos de contacto o renueva la contraseña de acceso.</p>
        </div>
        <x-insignia-estado :estado="$usuario->activo ? 'activo' : 'inactivo'" />
    </header>
    <div class="cuadricula-perfil">
        <section class="bloque-administrativo" aria-labelledby="titulo-datos-perfil">
            <div class="encabezado-seccion encabezado-seccion--acciones">
                <div>
                    <p class="sobrelinea">Identidad</p>
                    <h2 id="titulo-datos-perfil">Datos personales</h2>
                </div>
            </div>
            <p class="ayuda-campo">
                Tu rol es {{ ucfirst($usuario->rol) }} y solo un administrador puede cambiarlo.
            </p>
            <form
                class="formulario-administrativo formulario-enfocado"
                method="POST"
                action="{{ route('perfil.actualizar') }}"
            >
                @csrf
                @method('PUT')
                <x-campo-formulario id="nombre-perfil" nombre="nombre" etiqueta="Nombre completo" :valor="old('nombre', $usuario->nombre)" required
                        maxlength="255"
                        autocomplete="name" />
                <x-campo-formulario id="correo-perfil" nombre="correo" etiqueta="Correo electrónico" tipo="email" :valor="old('correo', $usuario->correo)" required
                        maxlength="255"
                        autocomplete="email" />
                <div class="acciones-formulario">
                    <x-boton tipo="submit">Guardar perfil</x-boton>
                </div>
            </form>
        </section>

        <section class="bloque-administrativo" aria-labelledby="titulo-contrasena-perfil">
            <div class="encabezado-seccion">
                <div>
                    <p class="sobrelinea">Seguridad</p>
                    <h2 id="titulo-contrasena-perfil">Cambiar contraseña</h2>
                    <p>Usa una contraseña nueva de al menos ocho caracteres.</p>
                </div>
            </div>
            <form
                class="formulario-administrativo formulario-enfocado"
                method="POST"
                action="{{ route('perfil.contrasena') }}"
            >
                @csrf
                @method('PUT')
                <x-campo-formulario id="contrasena-actual" nombre="contrasena_actual" etiqueta="Contraseña actual" tipo="password" required
                        autocomplete="current-password" />
                <x-campo-formulario id="contrasena-nueva" nombre="contrasena" etiqueta="Nueva contraseña" tipo="password" required
                        minlength="8"
                        autocomplete="new-password" />
                <x-campo-formulario id="confirmar-contrasena" nombre="contrasena_confirmation" etiqueta="Confirmar nueva contraseña" tipo="password" required
                        minlength="8"
                        autocomplete="new-password" />
                <div class="acciones-formulario">
                    <x-boton tipo="submit">Actualizar contraseña</x-boton>
                </div>
            </form>
        </section>
    </div>
@endsection
