<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNAS_RETIRADAS = [
        'productos' => ['precio', 'existencias'],
        'servicios' => ['precio'],
    ];

    public function up(): void
    {
        $this->ejecutarCambio(function (): void {
            foreach (self::COLUMNAS_RETIRADAS as $tabla => $columnas) {
                $existentes = array_values(array_filter(
                    $columnas,
                    static fn (string $columna): bool => Schema::hasColumn($tabla, $columna)
                ));

                // MySQL confirma DDL por tabla; una reanudación omite las columnas ya retiradas.
                if ($existentes !== []) {
                    Schema::table($tabla, fn (Blueprint $definicion) => $definicion->dropColumn($existentes));
                }
            }
        });
    }

    public function down(): void
    {
        // El rollback recupera la estructura, no los datos de catálogo retirados.
        $this->ejecutarCambio(function (): void {
            $precioProducto = Schema::hasColumn('productos', 'precio');
            $existencias = Schema::hasColumn('productos', 'existencias');
            if (! $precioProducto || ! $existencias) {
                Schema::table('productos', function (Blueprint $tabla) use ($precioProducto, $existencias): void {
                    if (! $precioProducto) {
                        $tabla->decimal('precio', 12, 2)->nullable();
                    }
                    if (! $existencias) {
                        $tabla->unsignedInteger('existencias')->default(0);
                    }
                });
            }

            if (! Schema::hasColumn('servicios', 'precio')) {
                Schema::table('servicios', fn (Blueprint $tabla) => $tabla->decimal('precio', 12, 2)->default(0));
            }
        });
    }

    private function ejecutarCambio(Closure $cambio): void
    {
        $conexion = Schema::getConnection();
        if ($conexion->getDriverName() === 'sqlite') {
            if (version_compare($conexion->getServerVersion(), '3.35.5', '<')) {
                throw new RuntimeException('Para retirar columnas del catálogo sin reconstruir tablas se requiere SQLite 3.35.5 o posterior.');
            }

            // DROP COLUMN nativo conserva las llaves y los triggers sin reconstruir tablas.
            DB::transaction($cambio);

            return;
        }

        if ($conexion->getDriverName() !== 'mysql') {
            throw new RuntimeException('El retiro de columnas del catálogo requiere MySQL, MariaDB o SQLite.');
        }

        $cambio();
    }
};
