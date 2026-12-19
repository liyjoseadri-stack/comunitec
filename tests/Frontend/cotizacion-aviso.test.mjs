import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const fuente = readFileSync(new URL('../../public/js/creador-cotizacion.js', import.meta.url), 'utf8');

function entorno() {
    const eventos = new Map();
    const ventana = {
        addEventListener(nombre, funcion) { eventos.set(nombre, funcion); },
        removeEventListener(nombre, funcion) { if (eventos.get(nombre) === funcion) eventos.delete(nombre); },
        requestAnimationFrame(funcion) { funcion(); },
        setTimeout() {},
        location: { assign() { navegaciones++; } },
        dispatchEvent(evento) { if (evento.type === 'cotizacion:salida-protegida') avisos++; },
    };
    const valores = new Map([['cliente_id', ''], ['area_solicitante', ''], ['notas', ''], ['porcentaje_descuento', '0']]);
    const datos = { clientes: [{ id: 1, nombre: 'Cliente', rfc: 'RFC' }], catalogo: [
        { id: 2, tipo: 'producto', nombre: 'Monitor', codigo: 'MON-01', categoria: 'Hardware', descripcion: 'Monitor' },
    ], pcArmadas: [] };
    let navegaciones = 0;
    let avisos = 0;
    let escenario = 'fallido';
    function elemento() {
        const listeners = new Map();
        const hijos = new Map();
        return {
            dataset: {}, children: [], value: '', hidden: true, textContent: '',
            setAttribute() {}, removeAttribute() {}, scrollIntoView() {}, focus() {}, select() {},
            addEventListener(nombre, funcion) {
                listeners.set(nombre, [...(listeners.get(nombre) ?? []), funcion]);
            },
            emitir(nombre, evento = {}) {
                return (listeners.get(nombre) ?? []).reduce((_, funcion) => funcion({ preventDefault() {}, currentTarget: this, ...evento }), undefined);
            },
            querySelector(selector) {
                if (!hijos.has(selector)) hijos.set(selector, elemento());
                return hijos.get(selector);
            },
            querySelectorAll() { return []; },
            append(...elementos) { this.children.push(...elementos); },
            replaceChildren(...elementos) { this.children = elementos; },
            remove() {},
        };
    }
    const raiz = elemento();
    raiz.querySelector('[data-datos-cotizacion]').textContent = JSON.stringify(datos);
    const formulario = raiz.querySelector('[data-formulario-cotizacion]');
    const cliente = raiz.querySelector('[data-cliente-id]');
    formulario.querySelector = (selector) => selector === '[data-cliente-id]' ? cliente : elemento();
    const modal = raiz.querySelector('[data-dialogo-pc-armada]');
    modal.open = false;
    modal.showModal = () => { modal.open = true; };
    modal.close = () => { modal.open = false; modal.emitir('close'); };
    const editor = raiz.querySelector('[data-editor-pc]');
    editor.querySelectorAll = (selector) => selector === 'input, select, textarea'
        ? ['[data-editor-nombre]', '[data-editor-cantidad]', '[data-editor-descripcion]'].map((campo) => editor.querySelector(campo))
        : [];
    const documento = { querySelector: () => raiz, createElement: () => elemento() };
    runInNewContext(fuente, {
        window: ventana, document: documento,
        Event: class { constructor(type) { this.type = type; } },
        Option: class {},
        FormData: class { get(nombre) { return valores.get(nombre) ?? null; } },
        fetch: async () => {
            if (escenario === 'red') throw new Error('Sin conexión');
            if (escenario === 'sin-confirmacion') return { ok: true, json: async () => ({}) };
            return { ok: escenario === 'guardado', json: async () => ({ cotizacion_id: 1, redireccion: '/cotizaciones/1', errors: { cliente: ['Error'] } }) };
        },
    });
    function intentarSalir() {
        const evento = { cancelado: false, preventDefault() { this.cancelado = true; } };
        eventos.get('beforeunload')?.(evento);
        return evento.cancelado;
    }
    function crearFila() {
        raiz.querySelector('[data-agregar-concepto]').emitir('click');
        return raiz.querySelector('[data-filas-cotizacion]').children.at(-1);
    }
    return {
        raiz, formulario, valores, cliente, editor, intentarSalir, crearFila,
        avisos: () => avisos, navegaciones: () => navegaciones,
        respuesta: (valor) => { escenario = valor; },
    };
}

function capturaValida(e) {
    e.valores.set('cliente_id', '1');
    e.cliente.value = '1';
    e.raiz.querySelector('#busqueda-cliente').value = 'Cliente';
    const fila = e.crearFila();
    fila.sectionRowIndex = 0;
    fila.querySelector('.captura-tipo').value = 'producto';
    const busqueda = fila.querySelector('.captura-concepto');
    busqueda.value = 'Monitor';
    busqueda.emitir('input');
    fila.querySelector('.lista-autocompletado').children[0].emitir('click');
    fila.querySelector('.captura-cantidad').value = '1';
    fila.querySelector('.captura-precio').value = '100';
}

test('la captura intacta no advierte, pero protege datos de cabecera y búsquedas sin seleccionar', () => {
    const e = entorno();
    assert.equal(e.intentarSalir(), false);
    e.valores.set('notas', 'Información aún sin guardar');
    assert.equal(e.intentarSalir(), true);
    assert.equal(e.intentarSalir(), true);
    assert.equal(e.avisos(), 2);
    e.valores.set('notas', '');
    assert.equal(e.intentarSalir(), false);
    e.raiz.querySelector('#busqueda-cliente').value = 'Cliente';
    assert.equal(e.intentarSalir(), true);
});

test('agregar o modificar filas protege la captura y quitar la única fila vuelve a dejarla limpia', () => {
    const e = entorno();
    const fila = e.crearFila();
    assert.equal(e.intentarSalir(), true);
    fila.querySelector('.captura-concepto').value = 'Producto sin confirmar';
    assert.equal(e.intentarSalir(), true);
    fila.querySelector('.captura-eliminar').emitir('click');
    assert.equal(e.intentarSalir(), false);
});

test('ni un rechazo local ni un error del servidor o de red desactivan el aviso', async () => {
    const e = entorno();
    e.valores.set('notas', 'Texto sin guardar');
    await e.formulario.emitir('submit');
    assert.equal(e.intentarSalir(), true);
    capturaValida(e);
    for (const fallo of ['fallido', 'red', 'sin-confirmacion']) {
        e.respuesta(fallo);
        await e.formulario.emitir('submit');
        assert.equal(e.intentarSalir(), true, fallo);
    }
    assert.equal(e.navegaciones(), 0);
});

test('guardar correctamente permite ir al detalle sin advertir ni bloquear la navegación', async () => {
    const e = entorno();
    capturaValida(e);
    assert.equal(e.intentarSalir(), true);
    e.respuesta('guardado');
    await e.formulario.emitir('submit');
    assert.equal(e.navegaciones(), 1);
    assert.equal(e.intentarSalir(), false);
});

test('editar la PC todavía sin agregar protege únicamente el borrador activo', () => {
    const e = entorno();
    e.raiz.querySelector('[data-abrir-personalizar-pc]').emitir('click');
    assert.equal(e.intentarSalir(), false);
    e.editor.querySelector('[data-editor-nombre]').value = 'Mi equipo nuevo';
    assert.equal(e.intentarSalir(), true);
    e.raiz.querySelector('[data-cancelar-edicion-pc]').emitir('click');
    assert.equal(e.intentarSalir(), false);
});

test('el aviso permanece después de cancelar la navegación por segunda vez', () => {
    const e = entorno();
    e.valores.set('area_solicitante', 'Ventas');
    assert.equal(e.intentarSalir(), true);
    assert.equal(e.intentarSalir(), true);
});
