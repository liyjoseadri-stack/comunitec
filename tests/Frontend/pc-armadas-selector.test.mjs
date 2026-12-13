import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../public/js/pc-armadas.js', import.meta.url), 'utf8');

function iniciarSelector(valor = '') {
    const opciones = [
        { value: '', dataset: {} },
        { value: '11', dataset: { tipo: 'memoria_ram' } },
        { value: '12', dataset: { tipo: 'memoria_ram' } },
        { value: '13', dataset: { tipo: 'procesador' } },
    ];
    const cambios = new Map();
    const selector = {
        value: valor,
        dataset: { productoInicial: valor },
        options: opciones,
        get selectedOptions() { return opciones.filter((opcion) => opcion.value === this.value); },
        querySelector: (consulta) => opciones.find((opcion) => consulta === `option[value="${opcion.value}"]`),
        addEventListener: (evento, accion) => cambios.set(evento, accion),
    };
    const tipo = { value: 'memoria_ram' };
    const fila = {
        closest: () => ({ dataset: { tiposPc: 'memoria_ram' } }),
        querySelector: (campo) => ({
            '[data-producto-componente]': selector,
            '[name$="[tipo_componente_pc]"]': tipo,
            '[data-eliminar-componente]': { addEventListener() {} },
        }[campo]),
    };
    const formulario = { querySelectorAll: (campo) => campo === '[data-componente]' ? [fila] : [] };

    runInNewContext(script, { document: { querySelector: () => formulario } });

    return { opciones, selector, tipo, seleccionar(nuevo) {
        selector.value = nuevo;
        cambios.get('change')();
    } };
}

test('editar una PC conserva el producto nuevo o la opción vacía en lugar de restaurar el inicial', () => {
    const editor = iniciarSelector('11');

    assert.equal(editor.selector.value, '11');
    editor.seleccionar('12');
    assert.equal(editor.selector.value, '12');
    assert.equal(editor.tipo.value, 'memoria_ram');
    editor.seleccionar('');
    assert.equal(editor.selector.value, '');
});

test('una fila nueva acepta productos de su apartado y filtra el resto', () => {
    const editor = iniciarSelector();

    assert.equal(editor.selector.value, '');
    assert.equal(editor.opciones[3].hidden, true);
    assert.equal(editor.opciones[3].disabled, true);
    editor.seleccionar('12');
    assert.equal(editor.selector.value, '12');
    editor.seleccionar('13');
    assert.equal(editor.selector.value, '');
});
