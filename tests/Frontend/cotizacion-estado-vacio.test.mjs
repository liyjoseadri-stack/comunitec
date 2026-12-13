import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const estilos = readFileSync('public/css/administracion.css', 'utf8');

test('el estado vacío se oculta cuando la cotización ya contiene filas', () => {
    assert.match(
        estilos,
        /\.creador-cotizacion__vacio\[hidden\]\s*\{[^}]*display:\s*none/,
    );
});

test('las sugerencias del buscador mantienen el mismo margen con textos de cualquier largo', () => {
    const opcion = estilos.match(/\.lista-autocompletado button\s*\{([^}]+)\}/)?.[1] ?? '';

    assert.match(opcion, /display:\s*flex\s*;/);
    assert.match(opcion, /flex-direction:\s*column\s*;/);
    assert.match(opcion, /align-items:\s*stretch\s*;/);
    assert.match(opcion, /overflow-wrap:\s*anywhere\s*;/);
    assert.match(opcion, /text-align:\s*left\s*;/);
});
