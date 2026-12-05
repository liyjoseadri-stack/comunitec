<x-campo-formulario id="nombre-usuario" nombre="nombre" etiqueta="Nombre completo" :valor="old('nombre', $usuario?->nombre)" autocomplete="name" placeholder="Nombre y apellidos" required />
<x-campo-formulario id="correo-usuario" nombre="correo" etiqueta="Correo electrónico" tipo="email" :valor="old('correo', $usuario?->correo)" autocomplete="email" placeholder="nombre@empresa.com" required />
<x-campo-formulario id="rol-usuario" nombre="rol" etiqueta="Rol" tipo="select" required>
    <option value="comercial" @selected(old('rol', $usuario?->rol ?? 'comercial') === 'comercial')>Comercial</option>
    <option value="consulta" @selected(old('rol', $usuario?->rol) === 'consulta')>Consulta</option>
    <option value="administrador" @selected(old('rol', $usuario?->rol) === 'administrador')>Administrador</option>
</x-campo-formulario>
<x-campo-formulario
    id="contrasena-usuario"
    nombre="contrasena"
    etiqueta="{{ $usuario ? 'Nueva contraseña' : 'Contraseña' }}"
    tipo="password"
    autocomplete="new-password"
    placeholder="Mínimo 8 caracteres"
    :ayuda="$usuario ? 'Déjala vacía para conservar la contraseña actual.' : 'Usa al menos 8 caracteres.'"
    :required="! $usuario"
/>
<x-campo-formulario
    id="confirmar-contrasena-usuario"
    nombre="contrasena_confirmation"
    etiqueta="Confirmar contraseña"
    tipo="password"
    autocomplete="new-password"
    placeholder="Repite la contraseña"
    :required="! $usuario"
/>
