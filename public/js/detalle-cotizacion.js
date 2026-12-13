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

    document.querySelectorAll('[data-precio-historico]').forEach((campo) => {
        const actualizarPrecio = () => {
            const conservaPrecio = campo.valueAsNumber === Number(campo.dataset.precioHistorico);
            const minimo = Number(campo.dataset.precioMinimo);
            campo.step = conservaPrecio ? 'any' : '1';
            campo.min = conservaPrecio ? Math.min(minimo, campo.valueAsNumber) : minimo;
        };
        campo.addEventListener('input', actualizarPrecio);
        actualizarPrecio();
    });

    const tipo = document.querySelector('#tipo-partida');
    const grupos = document.querySelectorAll('[data-catalogo-tipo]');
    const precioNuevo = document.querySelector('#precio-partida');

    if (!tipo || grupos.length === 0) {
        return;
    }

    const actualizar = () => {
        if (precioNuevo) {
            precioNuevo.min = tipo.value === 'otro' ? '0' : '1';
        }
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
