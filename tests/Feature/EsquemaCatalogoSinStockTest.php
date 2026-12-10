<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EsquemaCatalogoSinStockTest extends TestCase
{
    private const MIGRACION = 'database/migrations/2026_12_09_000001_retirar_existencias_y_precios_del_catalogo.php';

    public function test_una_instalacion_nueva_no_tiene_stock_ni_precios_fijos_en_el_catalogo(): void
    {
        $this->artisan('migrate')->assertSuccessful();

        $this->comprobarCatalogoSinStockNiPrecios();
        DB::table('productos')->insert(['nombre' => 'Producto por pedido', 'codigo' => 'POR-PEDIDO', 'unidad' => 'pieza']);
        DB::table('servicios')->insert(['nombre' => 'Servicio por cotización', 'codigo' => 'POR-COTIZACION', 'unidad' => 'hora']);

        $this->assertDatabaseHas('productos', ['codigo' => 'POR-PEDIDO']);
        $this->assertDatabaseHas('servicios', ['codigo' => 'POR-COTIZACION']);
    }

    public function test_la_actualizacion_conserva_los_datos_comerciales_y_sus_protecciones(): void
    {
        $this->migrarHastaElEsquemaAnterior();
        $this->guardarHistorial();

        $tablas = ['clientes', 'cotizaciones', 'partidas_cotizacion', 'ventas', 'partidas_venta', 'piezas_inventario', 'movimientos_existencias'];
        $historial = collect($tablas)->mapWithKeys(fn (string $tabla): array => [$tabla => DB::table($tabla)->first()]);
        $triggers = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'trigger' ORDER BY name");
        $llaves = collect([...$tablas, 'productos', 'servicios'])
            ->mapWithKeys(fn (string $tabla): array => [$tabla => Schema::getForeignKeys($tabla)]);

        $this->artisan('migrate', ['--path' => [self::MIGRACION]])->assertSuccessful();

        $this->comprobarCatalogoSinStockNiPrecios();
        foreach ($historial as $tabla => $fila) {
            $this->assertNotNull($fila);
            $this->assertEquals($fila, DB::table($tabla)->first(), $tabla.' cambió durante una migración de catálogo.');
        }
        $this->assertDatabaseHas('productos', ['id' => 1, 'codigo' => 'LEGADO-P']);
        $this->assertDatabaseHas('servicios', ['id' => 1, 'codigo' => 'LEGADO-S']);
        $this->assertEquals($triggers, DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'trigger' ORDER BY name"));
        foreach ($llaves as $tabla => $definicion) {
            $this->assertEquals($definicion, Schema::getForeignKeys($tabla), $tabla.' cambió sus llaves foráneas.');
        }
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('dominio_piezas_relaciones_update');
        DB::table('piezas_inventario')->where('id', 1)->update(['partida_venta_id' => null]);
    }

    public function test_la_reversion_restituye_el_esquema_anterior_sin_inventar_valores_de_catalogo(): void
    {
        $this->migrarHastaElEsquemaAnterior();
        $this->guardarHistorial();
        $this->artisan('migrate', ['--path' => [self::MIGRACION]])->assertSuccessful();

        $this->artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();

        $this->assertDatabaseHas('productos', ['id' => 1, 'precio' => null, 'existencias' => 0]);
        $this->assertDatabaseHas('servicios', ['id' => 1, 'precio' => 0]);
        $this->assertDatabaseHas('partidas_venta', ['id' => 1, 'precio_unitario' => 450.5, 'cantidad' => 2]);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    private function comprobarCatalogoSinStockNiPrecios(): void
    {
        $this->assertFalse(Schema::hasColumn('productos', 'precio'));
        $this->assertFalse(Schema::hasColumn('productos', 'existencias'));
        $this->assertFalse(Schema::hasColumn('servicios', 'precio'));
        $this->assertTrue(Schema::hasColumns('partidas_cotizacion', ['cantidad', 'precio_unitario']));
        $this->assertTrue(Schema::hasColumns('partidas_venta', ['cantidad', 'precio_unitario']));
    }

    private function migrarHastaElEsquemaAnterior(): void
    {
        $rutas = glob(database_path('migrations/*.php'));
        $anteriores = array_values(array_filter($rutas, fn (string $ruta): bool => strcmp(basename($ruta), basename(self::MIGRACION)) < 0));

        $this->artisan('migrate', ['--realpath' => true, '--path' => $anteriores])->assertSuccessful();
    }

    private function guardarHistorial(): void
    {
        DB::table('usuarios')->insert(['id' => 1, 'nombre' => 'Comercial', 'correo' => 'comercial@example.test', 'contrasena' => 'fixture']);
        DB::table('clientes')->insert([
            'id' => 1, 'tipo' => 'moral', 'nombre' => 'Cliente de prueba', 'rfc' => 'XAXX010101000',
            'correo' => 'cliente@example.test', 'telefono' => '9610000000', 'direccion' => 'Prueba', 'codigo_postal' => '29000',
        ]);
        DB::table('productos')->insert([
            'id' => 1, 'nombre' => 'Producto histórico', 'codigo' => 'LEGADO-P', 'unidad' => 'pieza',
            'precio' => 120, 'existencias' => 12, 'requiere_numero_serie' => true,
        ]);
        DB::table('servicios')->insert([
            'id' => 1, 'nombre' => 'Servicio histórico', 'codigo' => 'LEGADO-S', 'unidad' => 'hora', 'precio' => 100,
        ]);
        DB::table('cotizaciones')->insert([
            'id' => 1, 'cliente_id' => 1, 'usuario_id' => 1, 'folio' => 'COT-HISTORICA', 'estado' => 'aceptada', 'total' => 901,
        ]);
        DB::table('partidas_cotizacion')->insert([
            'id' => 1, 'cotizacion_id' => 1, 'producto_id' => 1, 'tipo' => 'producto', 'descripcion' => 'Histórica',
            'nombre_concepto' => 'Producto histórico', 'cantidad' => 2, 'precio_unitario' => 450.5, 'subtotal' => 901,
        ]);
        DB::table('ventas')->insert([
            'id' => 1, 'folio' => 'VEN-HISTORICA', 'cotizacion_id' => 1, 'cliente_id' => 1, 'usuario_id' => 1,
            'tipo_cliente' => 'moral', 'nombre_cliente' => 'Cliente de prueba', 'rfc_cliente' => 'XAXX010101000',
            'correo_cliente' => 'cliente@example.test', 'telefono_cliente' => '9610000000', 'direccion_cliente' => 'Prueba',
            'codigo_postal_cliente' => '29000', 'nombre_responsable' => 'Comercial', 'correo_responsable' => 'comercial@example.test',
            'vendida_en' => '2026-01-01 12:00:00', 'metodo_pago' => 'efectivo', 'subtotal' => 901, 'porcentaje_descuento' => 0, 'total' => 901,
        ]);
        DB::table('partidas_venta')->insert([
            'id' => 1, 'venta_id' => 1, 'partida_cotizacion_id' => 1, 'producto_id' => 1, 'tipo' => 'producto',
            'descripcion' => 'Histórica', 'nombre_concepto' => 'Producto histórico', 'cantidad' => 2,
            'precio_unitario' => 450.5, 'subtotal' => 901,
        ]);
        DB::table('piezas_inventario')->insert([
            'id' => 1, 'producto_id' => 1, 'partida_venta_id' => 1, 'estado' => 'entregada', 'numero_serie' => 'SERIE-HISTORICA',
        ]);
        DB::table('movimientos_existencias')->insert([
            'producto_id' => 1, 'usuario_id' => 1, 'existencias_anteriores' => 10, 'existencias_nuevas' => 12, 'motivo' => 'Ajuste histórico',
        ]);
    }
}
