import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const layout = readFileSync('resources/views/layouts/aplicacion.blade.php', 'utf8');
const estilos = readFileSync('public/css/sistema-visual.css', 'utf8');
const boton = readFileSync('resources/views/components/boton.blade.php', 'utf8');
const base = readFileSync('public/css/administracion.css', 'utf8');

test('el logotipo de acceso queda centrado sin perder su separación inferior', () => {
    assert.match(base, /\.acceso__logotipo\s*\{[^}]*margin:\s*0 auto var\(--espacio-5\)/);
});

test('la interfaz usa el color del logotipo como acento sin oscurecer las superficies grandes', () => {
    assert.ok(base.includes('--marca-logo: #02686e'));
    assert.ok(base.includes('--marca-800: var(--marca-logo)'));
    assert.ok(estilos.includes('--marca-700: var(--marca-logo)'));
    assert.ok(estilos.includes('--marca-800: var(--marca-logo)'));
    assert.match(estilos, /\.navegacion-lateral\s*\{[^}]*background:\s*var\(--marca-50\)/);
    assert.match(estilos, /\.menu-administrativo a\[aria-current="page"\]\s*\{[^}]*background:\s*var\(--marca-logo\)/);
    assert.match(estilos, /\.bento-reportes__importe\s*\{[^}]*background:\s*var\(--marca-50\)/);
    assert.match(estilos, /\.navegacion-lateral__marca img\s*\{[^}]*filter:\s*none/);
});

test('el layout carga la capa visual compartida después de los estilos base', () => {
    const base = layout.indexOf("css/administracion.css");
    const sistema = layout.indexOf("css/sistema-visual.css");

    assert.ok(base >= 0);
    assert.ok(sistema > base);
});

test('el sistema visual aprovecha el espacio disponible sin perder un ancho de lectura estable', () => {
    assert.match(estilos, /\.pagina-administrativa\s*\{[^}]*width:\s*min\(calc\(100% - 4rem\),\s*112rem\)/);
    assert.match(estilos, /@media \(max-width:\s*64rem\)[\s\S]*?\.pagina-administrativa\s*\{[^}]*width:\s*min\(calc\(100% - 2rem\),\s*112rem\)/);
});

test('controles y tablas conservan una densidad profesional y accesible', () => {
    assert.match(estilos, /input:not\(\[type="checkbox"\]\):not\(\[type="radio"\]\),[\s\S]*?min-height:\s*46px/);
    assert.match(estilos, /\.tabla-registros thead th\s*\{[^}]*color:\s*var\(--texto-suave\)/);
    assert.match(estilos, /\.tabla-registros th,[\s\S]*?padding:\s*0\.7rem 0\.85rem/);
});

test('el diseño contempla móvil y reducción de movimiento', () => {
    assert.match(estilos, /@media \(max-width:\s*48rem\)/);
    assert.match(estilos, /@media \(prefers-reduced-motion:\s*reduce\)/);
    assert.match(layout, /viewport-fit=cover/);
    assert.match(estilos, /\.tabla-adaptable tbody tr\s*\{[^}]*grid-template-columns:\s*repeat\(2,/s);
    assert.match(estilos, /\.tabla-adaptable tbody th\[scope="row"\]\s*\{[^}]*grid-column:\s*1\s*\/\s*-1/s);
    assert.match(estilos, /\.tabla-adaptable \.acciones-tabla\s*\{[^}]*grid-column:\s*1\s*\/\s*-1/s);
    assert.match(estilos, /\.tabla-adaptable tbody th\[scope="row"\][\s\S]*text-overflow:\s*ellipsis/);
    assert.match(estilos, /@media \(pointer:\s*coarse\)[\s\S]*min-height:\s*44px/);
});

test('las acciones compactas de tabla muestran iconos sin perder su nombre accesible', () => {
    assert.match(boton, /class="boton__texto"/);
    assert.match(boton, /mb_strtolower\(trim\(strip_tags/);
    assert.match(boton, /\$contenidoPlano === 'ver'/);
    assert.match(boton, /'activar'\)\s*=>\s*'aceptar'/);
    assert.match(estilos, /\.acciones-tabla \.boton--compacto:has\(\.icono-interfaz\)/);
    assert.match(estilos, /\.acciones-tabla \.boton--compacto:has\(\.icono-interfaz\) \.boton__texto/);
    assert.match(estilos, /clip:\s*rect\(0, 0, 0, 0\)/);
});
