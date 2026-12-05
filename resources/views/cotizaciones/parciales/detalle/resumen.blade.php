            <section class="bloque-administrativo modulo-comercial modulo-comercial--cotizaciones" aria-labelledby="titulo-resumen-cotizacion">
                @php
                    $puedeEditarDatos = $puedeEditar && in_array($cotizacion->estado, ['borrador', 'pendiente', 'aceptada'], true);
                    $abrirEdicionDatos = $errors->any() && old('formulario_cotizacion') === 'editar-datos';
                @endphp
                <div class="encabezado-seccion encabezado-seccion--acciones">
                    <h2 id="titulo-resumen-cotizacion">Resumen de la cotización</h2>
                    <div class="grupo-acciones">
                        <x-insignia-estado :estado="$cotizacion->estado" :etiqueta="$cotizacion->etiquetaEstado()" />
                        @if ($puedeEditarDatos)
                            <x-boton variante="contorno" data-abrir-cotizacion aria-controls="edicion-datos-cotizacion" :aria-expanded="$abrirEdicionDatos ? 'true' : 'false'">Editar datos</x-boton>
                        @endif
                        <x-boton variante="contorno" :href="route('cotizaciones.pdf', $cotizacion)">Descargar PDF</x-boton>
                    </div>
                </div>
                <dl class="datos-operacion">
                    <div>
                        <dt>Cliente</dt>
                        <dd>{{ $cotizacion->cliente->nombre }}</dd>
                    </div>
                    <div>
                        <dt>Área solicitante</dt>
                        <dd>{{ $cotizacion->area_solicitante ?: 'No especificada' }}</dd>
                    </div>
                    <div>
                        <dt>Fecha de emisión</dt>
                        <dd>
                            @php($fechaEmision = $cotizacion->enviada_en ?? $cotizacion->creado_en)
                            <time datetime="{{ $fechaEmision->toIso8601String() }}">
                                {{ $fechaEmision->format('d/m/Y H:i') }}
                            </time>
                        </dd>
                    </div>
                    @if ($cotizacion->vence_en)
                        <div>
                            <dt>Vigente hasta</dt>
                            <dd><time datetime="{{ $cotizacion->vence_en->toIso8601String() }}">{{ $cotizacion->vence_en->format('d/m/Y H:i') }}</time></dd>
                        </div>
                    @endif
                    @if ($cotizacion->aceptada_en)
                        <div>
                            <dt>Fecha de aceptación</dt>
                            <dd><time datetime="{{ $cotizacion->aceptada_en->toIso8601String() }}">{{ $cotizacion->aceptada_en->format('d/m/Y H:i') }}</time></dd>
                        </div>
                    @endif
                    @if ($cotizacion->entrega_limite_en)
                        <div>
                            <dt>Fecha límite de entrega</dt>
                            <dd><time datetime="{{ $cotizacion->entrega_limite_en->toIso8601String() }}">{{ $cotizacion->entrega_limite_en->format('d/m/Y H:i') }}</time></dd>
                        </div>
                    @endif
                    @if ($cotizacion->venta)
                        <div>
                            <dt>Venta relacionada</dt>
                            <dd>
                                <x-boton variante="contorno" :href="route('ventas.detalle', $cotizacion->venta)" compacto>
                                    Ver venta
                                </x-boton>
                                <small class="detalle-tabla">{{ $cotizacion->venta->folio }}</small>
                            </dd>
                        </div>
                    @endif
                </dl>
                @if ($puedeEditarDatos)
                    <section id="edicion-datos-cotizacion" class="panel-captura-cotizacion" aria-labelledby="titulo-edicion-datos-cotizacion" @if (! $abrirEdicionDatos) hidden @endif>
                        <h3 id="titulo-edicion-datos-cotizacion">Editar datos de la cotización</h3>
                        @if ($cotizacion->estado === 'aceptada')
                            <p class="ayuda-campo">Si guardas un cambio, se liberarán las piezas reservadas y la cotización volverá a Pendiente.</p>
                        @endif
                        <form class="formulario-administrativo formulario-dos-columnas" method="post" action="{{ route('cotizaciones.actualizar', $cotizacion) }}">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="formulario_cotizacion" value="editar-datos">
                            <label>
                                Cliente
                                <select name="cliente_id" required data-foco-cotizacion>
                                    @foreach ($clientes as $cliente)
                                        <option value="{{ $cliente->id }}" @selected(old('cliente_id', $cotizacion->cliente_id) == $cliente->id)>{{ $cliente->nombre }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>
                                Área solicitante
                                <input name="area_solicitante" value="{{ old('area_solicitante', $cotizacion->area_solicitante) }}" maxlength="255">
                            </label>
                            <input type="hidden" name="porcentaje_descuento" value="0">
                            <label class="campo-formulario--ancho">
                                Notas generales o términos comerciales
                                <textarea name="notas" maxlength="3000">{{ old('notas', $cotizacion->notas) }}</textarea>
                            </label>
                            <div class="acciones-formulario campo-formulario--ancho">
                                <x-boton variante="contorno" data-cerrar-cotizacion>Cerrar</x-boton>
                                <x-boton tipo="submit">Guardar datos</x-boton>
                            </div>
                        </form>
                    </section>
                @endif
            </section>
            @if (in_array($cotizacion->estado, ['borrador', 'pendiente'], true) && $faltantes->isNotEmpty())
                <section role="alert">
                    <h2>
                        Advertencia de inventario
                    </h2>
                    <ul>
                        @foreach ($faltantes as $faltante)
                            <li>
                                {{ $faltante['descripcion'] }}: se cotizaron {{ $faltante['solicitado'] }} piezas y hay {{ $faltante['disponible'] }} disponibles.
                            </li>
                        @endforeach
                    </ul>
                    <p>
                        El borrador puede guardarse, pero no podrá aceptarse hasta contar con las piezas necesarias.
                    </p>
                </section>
            @endif
