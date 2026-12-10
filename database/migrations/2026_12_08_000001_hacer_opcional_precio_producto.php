<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $conexion = Schema::getConnection();
        if ($conexion->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE productos MODIFY precio DECIMAL(12, 2) NULL');

            return;
        }
        if ($conexion->getDriverName() !== 'sqlite') {
            return;
        }

        $triggers = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'trigger' AND sql IS NOT NULL");
        foreach ($triggers as $trigger) {
            DB::statement('DROP TRIGGER IF EXISTS "'.str_replace('"', '""', $trigger->name).'"');
        }
        Schema::table('productos', function (Blueprint $tabla): void {
            $tabla->decimal('precio', 12, 2)->nullable()->change();
        });
        foreach ($triggers as $trigger) {
            DB::statement($trigger->sql);
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }
        if (DB::table('productos')->whereNull('precio')->exists()) {
            throw new RuntimeException('No se puede revertir: existen productos sin precio de referencia.');
        }

        Schema::table('productos', function (Blueprint $tabla): void {
            $tabla->decimal('precio', 12, 2)->nullable(false)->change();
        });
    }
};
