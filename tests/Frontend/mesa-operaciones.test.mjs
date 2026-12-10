import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';
import postcss from 'postcss';

const leer = (ruta) => readFileSync(new URL('../../' + ruta, import.meta.url), 'utf8');
const cotizacion = leer('resources/views/cotizaciones/crear.blade.php');
const captura = leer('public/js/creador-cotizacion.js');
const estilos = postcss.parse(leer('public/css/sistema-visual.css'));

test('el borrador separa los datos informativos de los campos editables y no duplica el total', () => {
    assert.match(cotizacion, /<dl class="cotizacion-metadatos">/);
    assert.doesNotMatch(cotizacion, /data-total-bruto/);
    assert.doesNotMatch(captura, /data-total-bruto/);
    for (const campo of ['data-total-subtotal', 'data-total-iva', 'data-total-final']) {
        assert.ok(cotizacion.includes(campo) && captura.includes(campo));
    }
});

test('la descripción pertenece al concepto y la partida tiene su propio importe', () => {
    assert.doesNotMatch(cotizacion, /<th[^>]*>Descripción<\/th>/);
    assert.match(captura, /<td[^>]+data-label="Concepto"[\s\S]*?class="captura-descripcion" hidden[\s\S]*?<\/td>/);
    assert.match(captura, /fila\.subtotal\.textContent\s*=\s*moneda\.format\(/);
});

test('la captura se adapta al espacio del bloque, no al ancho total de la pantalla', () => {
    let contenedor = false;
    let adaptacion = false;
    estilos.walkRules('.creador-cotizacion__seccion--conceptos', (regla) => {
        regla.walkDecls('container-type', ({ value }) => { contenedor ||= value === 'inline-size'; });
    });
    estilos.walkAtRules('container', (regla) => {
        if (regla.params.startsWith('captura ')) adaptacion = true;
    });
    assert.ok(contenedor && adaptacion);
});

test('el importe usa el precio editable de la cotización y no interpreta el texto localizado', () => {
    const calculo = captura.match(/    function importeFila\([\s\S]*?(?=\n    const etiquetasComponentesModal)/)?.[0];
    assert.ok(calculo, 'debe existir el cálculo monetario de la partida');
    const importeFila = runInNewContext(calculo + '\nimporteFila');
    assert.equal(importeFila({
        cantidad: { value: '2' },
        precio: { value: '16750.00' },
        elemento: { precio: '1.00' },
    }), 33500);
});

test('una plantilla abre el editor para cotizar sus componentes en vez de añadirla con precio de catálogo', () => {
    assert.match(captura, /'Definir precios'[\s\S]*?abrirEditorPcModal\(null, boton, \{/);
    assert.match(captura, /estado\.esPlantilla \? 'Editar precios' : 'Editar PC'/);
    assert.doesNotMatch(captura, /elemento\.precio(?!\w)/);
});
