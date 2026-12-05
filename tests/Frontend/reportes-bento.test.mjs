import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const estilos = readFileSync('public/css/administracion.css', 'utf8');

test('el resumen usa un bento de doce columnas con una métrica dominante', () => {
    assert.match(estilos, /\.bento-reportes\s*\{[^}]*display:\s*grid/);
    assert.match(estilos, /\.bento-reportes\s*\{[^}]*grid-template-columns:\s*repeat\(12,/);
    assert.match(estilos, /\.bento-reportes__importe\s*\{[^}]*grid-column:\s*span 6/);
    assert.match(estilos, /\.bento-reportes__importe\s*\{[^}]*grid-row:\s*span 2/);
});

test('el bento se adapta a dos columnas y después a una sin desbordamiento', () => {
    assert.match(estilos, /@media \(max-width:\s*68rem\)[\s\S]*?\.bento-reportes\s*\{[^}]*grid-template-columns:\s*repeat\(2,/);
    assert.match(estilos, /@media \(max-width:\s*48rem\)[\s\S]*?\.bento-reportes\s*\{[^}]*grid-template-columns:\s*1fr/);
    assert.match(estilos, /\.bento-reportes\s*\{[^}]*min-width:\s*0/);
});

test('los importes del bento usan cifras tabulares', () => {
    assert.match(estilos, /\.bento-reportes \.tarjeta-indicador strong[^}]*font-variant-numeric:\s*tabular-nums/);
    assert.match(estilos, /\.bento-reportes__importe \.importe-indicador[^}]*white-space:\s*normal/);
});
