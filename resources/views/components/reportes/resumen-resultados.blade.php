@props([
    'cantidad',
    'etiquetaTotal',
    'tituloId',
    'total',
])

<div class="encabezado-seccion resumen-resultados">
    <div>
        <p class="sobrelinea">Datos encontrados</p>
        <h2 id="{{ $tituloId }}">Resultados <span class="contador-titulo">{{ $cantidad }}</span></h2>
    </div>
    <div class="resumen-resultados__total">
        <span class="texto-solo-lectores">{{ $etiquetaTotal }}: ${{ number_format($total, 2) }}</span>
        <span>{{ $etiquetaTotal }}</span>
        <strong>${{ number_format($total, 2) }}</strong>
    </div>
</div>
