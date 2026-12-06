@props(['nombre', 'codigo' => null])

<strong>{{ $nombre }}</strong>
@if (filled($codigo))
    <small class="detalle-tabla codigo-concepto">{{ $codigo }}</small>
@endif
