                <section id="captura-concepto-cotizacion" class="panel-captura-cotizacion" aria-labelledby="titulo-agregar-concepto" @if (! $abrirCaptura) hidden @endif>
                    @php($tipoInicial = old('tipo', 'producto'))
                    <h3 id="titulo-agregar-concepto">Agregar producto o servicio</h3>
                    <form class="formulario-administrativo formulario-concepto" method="post" action="{{ route('cotizaciones.partidas.guardar', $cotizacion) }}">
                        @csrf
                        <input type="hidden" name="formulario_cotizacion" value="agregar-concepto">
                        <div class="campo-formulario">
                            <label for="tipo-partida">Tipo</label>
                            <select id="tipo-partida" name="tipo" data-foco-cotizacion>
                                <option value="producto" @selected($tipoInicial === 'producto')>Producto</option>
                                <option value="servicio" @selected($tipoInicial === 'servicio')>Servicio</option>
                                <option value="otro" @selected($tipoInicial === 'otro')>Otro</option>
                            </select>
                        </div>
                        <div class="campo-formulario" data-catalogo-tipo="producto" @if ($tipoInicial !== 'producto') hidden @endif>
                            <label for="producto-partida">Producto del inventario</label>
                            <select id="producto-partida" name="producto_id" required @disabled($tipoInicial !== 'producto')>
                                <option value="">Selecciona un producto</option>
                                @foreach ($productos as $producto)
                                    <option value="{{ $producto->id }}" @selected($abrirCaptura && old('producto_id') == $producto->id)>
                                        {{ $producto->codigo }} · {{ $producto->nombre }} · {{ $producto->categoria?->nombre ?? 'Sin categoría' }} · ${{ number_format((float) $producto->precio, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="campo-formulario" data-catalogo-tipo="servicio" @if ($tipoInicial !== 'servicio') hidden @endif>
                            <label for="servicio-partida">Servicio</label>
                            <select id="servicio-partida" name="servicio_id" required @disabled($tipoInicial !== 'servicio')>
                                <option value="">Selecciona un servicio</option>
                                @foreach ($servicios as $servicio)
                                    <option value="{{ $servicio->id }}" @selected($abrirCaptura && old('servicio_id') == $servicio->id)>
                                        {{ $servicio->codigo }} · {{ $servicio->nombre }} · {{ $servicio->categoria?->nombre ?? 'Sin categoría' }} · ${{ number_format((float) $servicio->precio, 2) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="campo-formulario" data-catalogo-tipo="otro" @if ($tipoInicial !== 'otro') hidden @endif>
                            <label for="descripcion-partida">Concepto libre</label>
                            <input id="descripcion-partida" name="descripcion" value="{{ old('descripcion') }}" required @disabled($tipoInicial !== 'otro')>
                        </div>
                        <div class="campo-formulario">
                            <label for="cantidad-partida">Cantidad</label>
                            <input id="cantidad-partida" name="cantidad" type="number" value="{{ $abrirCaptura ? old('cantidad') : 1 }}" step="1" min="1" inputmode="numeric" data-entero required>
                        </div>
                        <div class="campo-formulario" data-catalogo-tipo="otro" @if ($tipoInicial !== 'otro') hidden @endif>
                            <label for="precio-partida">Precio unitario con IVA</label>
                            <input id="precio-partida" name="precio_unitario" type="number" step="0.01" min="0" value="{{ old('precio_unitario') }}" required @disabled($tipoInicial !== 'otro')>
                        </div>
                        <input type="hidden" name="porcentaje_descuento" value="0">
                        <div class="acciones-formulario">
                            <x-boton variante="contorno" data-cerrar-cotizacion>Cerrar</x-boton>
                            <x-boton tipo="submit">Agregar a la cotización</x-boton>
                        </div>
                    </form>
                </section>
