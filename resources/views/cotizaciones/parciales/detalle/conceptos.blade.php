            <section class="bloque-administrativo modulo-comercial modulo-comercial--cotizaciones" aria-labelledby="titulo-conceptos-cotizacion">
                @php
                    $puedeAgregarConcepto = $puedeEditar && in_array($cotizacion->estado, ['borrador', 'pendiente'], true);
                    $abrirCaptura = $errors->any() && old('formulario_cotizacion') === 'agregar-concepto';
                @endphp
                <div class="encabezado-seccion encabezado-seccion--acciones">
                    <h2 id="titulo-conceptos-cotizacion">Conceptos de la cotización</h2>
                    @if ($puedeAgregarConcepto)
                        <x-boton variante="contorno" data-abrir-cotizacion aria-controls="captura-concepto-cotizacion" :aria-expanded="$abrirCaptura ? 'true' : 'false'">
                            Agregar concepto
                        </x-boton>
                    @endif
                </div>
                @if ($puedeEditar && $cotizacion->estado === 'aceptada')
                    <p class="ayuda-campo">Si modificas un concepto, la cotización volverá a Pendiente y será necesario aceptarla nuevamente.</p>
                @endif
                @if ($puedeAgregarConcepto)
                    @include('cotizaciones.parciales.detalle.formulario-concepto')
                @endif
                @php
                    $partidasSinPc = $cotizacion->partidas->whereNull('configuracion_pc_cotizacion_id');
                @endphp
                @foreach ($cotizacion->configuracionesPc as $configuracionPc)
                    @php
                        $partidasPc = $cotizacion->partidas
                            ->where('configuracion_pc_cotizacion_id', $configuracionPc->id)
                            ->sortBy(fn ($partidaPc) => array_flip(\App\Models\Producto::tiposComponentesPc())[$partidaPc->tipo_componente_pc] ?? 99);
                        $tiposPrincipalesPc = [
                            \App\Models\Producto::TIPO_COMPONENTE_PROCESADOR,
                            \App\Models\Producto::TIPO_COMPONENTE_PLACA_MADRE,
                            \App\Models\Producto::TIPO_COMPONENTE_MEMORIA_RAM,
                            \App\Models\Producto::TIPO_COMPONENTE_ALMACENAMIENTO,
                            \App\Models\Producto::TIPO_COMPONENTE_TARJETA_GRAFICA,
                            \App\Models\Producto::TIPO_COMPONENTE_FUENTE_PODER,
                            \App\Models\Producto::TIPO_COMPONENTE_GABINETE,
                        ];
                        $cantidadPc = max((int) $configuracionPc->cantidad, 1);
                    @endphp
                    <article class="cotizacion-pc-resumen">
                        <div class="encabezado-seccion encabezado-seccion--acciones">
                            <div>
                                <p class="ceja-seccion">PC armada</p>
                                <h3>{{ $configuracionPc->nombre }}</h3>
                                @if ($configuracionPc->descripcion)
                                    <p>{{ $configuracionPc->descripcion }}</p>
                                @endif
                            </div>
                            <div>
                                <strong>{{ $cantidadPc }} PC{{ $cantidadPc === 1 ? '' : 's' }}</strong>
                                <strong>${{ number_format((float) $partidasPc->sum('subtotal'), 2) }}</strong>
                            </div>
                        </div>
                        <details class="detalle-pc-componentes">
                            <summary class="boton boton--contorno boton--compacto" title="Ver componentes" aria-label="Ver componentes: {{ $configuracionPc->nombre }}">
                                <x-icono nombre="ver" />
                                <span class="texto-solo-lectores">Ver componentes</span>
                            </summary>
                            <ul class="cotizacion-pc-resumen__componentes">
                                @foreach ($partidasPc->filter(fn ($partidaPc) => in_array($partidaPc->tipo_componente_pc, $tiposPrincipalesPc, true)) as $partidaPc)
                                    <li>
                                        <span><strong>{{ \App\Models\Producto::etiquetaTipoComponentePc($partidaPc->tipo_componente_pc) }}:</strong> {{ number_format((float) $partidaPc->cantidad / $cantidadPc, 0) }} × {{ $partidaPc->nombreHistorico() }} por PC</span>
                                        <strong>${{ number_format((float) $partidaPc->subtotal, 2) }}</strong>
                                    </li>
                                @endforeach
                                @if ($partidasPc->reject(fn ($partidaPc) => in_array($partidaPc->tipo_componente_pc, $tiposPrincipalesPc, true))->isNotEmpty())
                                    <li class="cotizacion-pc-resumen__separador"><strong>Extras opcionales</strong></li>
                                    @foreach ($partidasPc->reject(fn ($partidaPc) => in_array($partidaPc->tipo_componente_pc, $tiposPrincipalesPc, true)) as $partidaPc)
                                        <li>
                                            <span><strong>{{ \App\Models\Producto::etiquetaTipoComponentePc($partidaPc->tipo_componente_pc) }}:</strong> {{ number_format((float) $partidaPc->cantidad / $cantidadPc, 0) }} × {{ $partidaPc->nombreHistorico() }} por PC</span>
                                            <strong>${{ number_format((float) $partidaPc->subtotal, 2) }}</strong>
                                        </li>
                                    @endforeach
                                @endif
                            </ul>
                            <p class="texto-ayuda">Los componentes forman un solo concepto y conservan los precios capturados en esta cotización.</p>
                        </details>
                    </article>
                @endforeach
                @if ($partidasSinPc->isNotEmpty() || $cotizacion->configuracionesPc->isEmpty())
                    <x-tabla-responsive etiqueta="Productos y servicios de la cotización" class="contenedor-partidas" adaptable :vacia="$partidasSinPc->isEmpty()">
                        <table class="tabla-registros tabla-partidas tabla-adaptable">
                            <thead>
                                <tr>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Concepto</th>
                                    <th scope="col">
                                        Descripción
                                    </th>
                                    <th scope="col">
                                        Cantidad
                                    </th>
                                    <th scope="col">
                                        Precio
                                    </th>
                                    <th scope="col">
                                        Subtotal
                                    </th>
                                    <th scope="col">
                                        Acciones
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($partidasSinPc as $partida)
                                    @php
                                        $puedeEditarPartida = $puedeEditar && in_array($cotizacion->estado, ['borrador', 'pendiente', 'aceptada'], true);
                                        $panelEdicion = 'edicion-concepto-'.$partida->id;
                                        $abrirEdicion = $errors->any() && old('formulario_cotizacion') === $panelEdicion;
                                    @endphp
                                    <tr>
                                        <td data-etiqueta="Tipo"><span class="texto-tipo-concepto">{{ ucfirst($partida->tipo) }}</span></td>
                                        <th scope="row" data-etiqueta="Concepto">
                                            <x-nombre-con-codigo :nombre="$partida->nombreHistorico()" :codigo="$partida->codigoHistorico()" />
                                        </th>
                                        <td data-etiqueta="Descripción">
                                            {{ $partida->descripcion }}
                                        </td>
                                        <td data-etiqueta="Cantidad">
                                            {{ $partida->cantidad }}
                                        </td>
                                        <td data-etiqueta="Precio">
                                            ${{ $partida->precio_unitario }}
                                        </td>
                                        <td data-etiqueta="Subtotal">
                                            ${{ $partida->subtotal }}
                                        </td>
                                        <td class="acciones-tabla" data-etiqueta="Acciones">
                                            <x-grupo-acciones-fila>
                                                @if ($puedeEditarPartida)
                                                    <x-boton compacto variante="secundario" icono="editar" data-abrir-cotizacion :aria-controls="$panelEdicion" :aria-expanded="$abrirEdicion ? 'true' : 'false'" :aria-label="'Editar concepto: '.$partida->nombreHistorico()">Editar</x-boton>
                                                @endif
                                                @if ($puedeEditar && $cotizacion->estado === 'borrador')
                                                    <form method="post" action="{{ route('cotizaciones.partidas.eliminar', [$cotizacion, $partida]) }}"
                                                        data-confirmar data-confirmar-titulo="Quitar concepto"
                                                        data-confirmar-mensaje="Se quitará {{ $partida->descripcion }} de la cotización {{ $cotizacion->folio }} y se recalculará el total."
                                                        data-confirmar-etiqueta="Quitar concepto">
                                                        @csrf
                                                        @method('DELETE')
                                                        <x-boton compacto variante="peligro" tipo="submit" icono="eliminar" :aria-label="'Quitar concepto: '.$partida->nombreHistorico()">
                                                            Quitar
                                                        </x-boton>
                                                    </form>
                                                @endif
                                            </x-grupo-acciones-fila>
                                        </td>
                                    </tr>
                                    @if ($puedeEditarPartida)
                                        <tr id="{{ $panelEdicion }}" class="fila-editor-concepto" @if (! $abrirEdicion) hidden @endif>
                                            <td colspan="7">
                                                <h3>Editar concepto</h3>
                                                <form class="formulario-administrativo" method="post" action="{{ route('cotizaciones.partidas.actualizar', [$cotizacion, $partida]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="formulario_cotizacion" value="{{ $panelEdicion }}">
                                                    <input type="hidden" name="tipo" value="{{ $partida->tipo }}">
                                                    <input type="hidden" name="producto_id" value="{{ $partida->producto_id }}">
                                                    <input type="hidden" name="servicio_id" value="{{ $partida->servicio_id }}">
                                                    @if ($partida->tipo === 'otro')
                                                        <label>
                                                            Concepto libre
                                                            <input
                                                                name="descripcion"
                                                                value="{{ $abrirEdicion ? old('descripcion') : $partida->descripcion }}"
                                                                required
                                                            >
                                                        </label>
                                                    @endif
                                                    <label>
                                                        Cantidad
                                                        <input
                                                            type="number"
                                                            name="cantidad"
                                                            value="{{ $abrirEdicion ? old('cantidad') : $partida->cantidad }}"
                                                            min="1"
                                                            step="1"
                                                            inputmode="numeric"
                                                            data-entero data-foco-cotizacion
                                                            required
                                                        >
                                                    </label>
                                                    <label>
                                                        @php
                                                            $precioGuardado = (float) $partida->precio_unitario;
                                                            $precioConCentavos = floor($precioGuardado) !== $precioGuardado;
                                                            $precioMinimo = $partida->tipo === \App\Models\PartidaCotizacion::TIPO_OTRO || $precioGuardado === 0.0 ? 0 : 1;
                                                        @endphp
                                                        Precio unitario
                                                        <input
                                                            type="number"
                                                            name="precio_unitario"
                                                            value="{{ $abrirEdicion ? old('precio_unitario') : $partida->precio_unitario }}"
                                                            min="{{ $precioConCentavos ? min($precioMinimo, $precioGuardado) : $precioMinimo }}"
                                                            step="{{ $precioConCentavos ? 'any' : '1' }}"
                                                            inputmode="numeric"
                                                            data-entero
                                                            @if ($precioConCentavos)
                                                                data-precio-historico="{{ $partida->precio_unitario }}"
                                                                data-precio-minimo="{{ $precioMinimo }}"
                                                            @endif
                                                            required
                                                        >
                                                    </label>
                                                    <input type="hidden" name="porcentaje_descuento" value="0">
                                                    <div class="acciones-formulario">
                                                        <x-boton variante="contorno" data-cerrar-cotizacion>Cerrar</x-boton>
                                                        <x-boton tipo="submit">Guardar cambios</x-boton>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="7" class="tabla-estado-vacio">
                                            <x-estado-vacio mensaje="Esta cotización todavía no tiene conceptos." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </x-tabla-responsive>
                @endif
                <p class="total-detalle-cotizacion"><strong>Total: ${{ number_format((float) $cotizacion->total, 2) }} MXN</strong></p>
            </section>
