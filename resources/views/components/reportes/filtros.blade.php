@props([
    'accion',
    'filtros',
    'clientes',
    'responsables',
    'tituloId',
])

<section class="bloque-administrativo bloque-filtros-reporte" aria-labelledby="{{ $tituloId }}">
    <div class="encabezado-filtros-reporte">
        <div>
            <p class="sobrelinea">Consulta detallada</p>
            <h2 id="{{ $tituloId }}">Filtrar resultados</h2>
        </div>
        <p>Delimita el periodo y los datos que necesitas revisar.</p>
    </div>
    <form
        class="formulario-filtros"
        method="GET"
        action="{{ $accion }}"
        role="search"
        aria-labelledby="{{ $tituloId }}"
        data-carga-variante="listado"
    >
        <x-campo-formulario
            id="desde"
            nombre="desde"
            etiqueta="Desde"
            tipo="date"
            contenedor="campo-filtro"
            :valor="$filtros['desde']"
        />
        <x-campo-formulario
            id="hasta"
            nombre="hasta"
            etiqueta="Hasta"
            tipo="date"
            contenedor="campo-filtro"
            :valor="$filtros['hasta']"
        />
        {{ $slot }}

        <div class="acciones-formulario">
            <x-boton tipo="submit">Aplicar filtros</x-boton>
            <x-boton variante="contorno" :href="$accion">Limpiar filtros</x-boton>
        </div>
    </form>
</section>
