@extends('layouts.aplicacion')

@section('titulo', 'Cotización '.$cotizacion->folio)
@section('clase_pagina', 'detalle-cotizacion')

@section('contexto_carga', 'formulario')
@section('contenido')

            @include('cotizaciones.parciales.detalle.resumen')
            @include('cotizaciones.parciales.detalle.notas')
            @include('cotizaciones.parciales.detalle.historial-correo')
            @include('cotizaciones.parciales.detalle.conceptos')
            @include('cotizaciones.parciales.detalle.seguimiento-acciones')

@endsection

@push('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-abrir-cotizacion]').forEach((boton) => {
                const panel = document.getElementById(boton.getAttribute('aria-controls'));
                if (!panel) {
                    return;
                }

                const mostrar = (abierto) => {
                    panel.hidden = !abierto;
                    boton.setAttribute('aria-expanded', String(abierto));
                    if (abierto) {
                        panel.querySelector('[data-foco-cotizacion]')?.focus();
                    } else {
                        boton.focus();
                    }
                };

                boton.addEventListener('click', () => mostrar(panel.hidden));
                panel.querySelector('[data-cerrar-cotizacion]')?.addEventListener('click', () => mostrar(false));
            });

            document.querySelectorAll('[data-entero]').forEach((campo) => {
                campo.addEventListener('keydown', (evento) => {
                    if (['.', ',', 'e', 'E', '+', '-'].includes(evento.key)) {
                        evento.preventDefault();
                    }
                });
                campo.addEventListener('paste', (evento) => {
                    const texto = evento.clipboardData?.getData('text').trim() ?? '';
                    if (!/^\d+$/.test(texto)) {
                        evento.preventDefault();
                    }
                });
            });

            const tipo = document.querySelector('#tipo-partida');
            const grupos = document.querySelectorAll('[data-catalogo-tipo]');

            if (!tipo || grupos.length === 0) {
                return;
            }

            const actualizar = () => {
                grupos.forEach((grupo) => {
                    const visible = grupo.dataset.catalogoTipo === tipo.value;
                    grupo.hidden = !visible;
                    grupo.querySelectorAll('input, select, textarea').forEach((campo) => {
                        campo.disabled = !visible;
                    });
                });
            };

            tipo.addEventListener('change', actualizar);
            actualizar();
        })();
    </script>
@endpush
