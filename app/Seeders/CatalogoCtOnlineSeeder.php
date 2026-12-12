<?php

namespace App\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Servicio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CatalogoCtOnlineSeeder extends Seeder
{
    public function run(): void
    {
        $registros = $this->leerRegistros();

        $nuevos = DB::transaction(function () use ($registros): int {
            $categorias = [];
            $nuevos = 0;

            foreach ($registros as $sku => [$tipo, $categoria, $atributos]) {
                $sku = (string) $sku;
                $modelo = $tipo === 'producto' ? Producto::class : Servicio::class;

                if ($modelo::where('codigo', $sku)->exists()) {
                    continue;
                }

                $categoriaId = $categorias[$categoria] ??= Categoria::firstOrCreate(['nombre' => $categoria])->id;

                $registro = $modelo::firstOrCreate(
                    ['codigo' => $sku],
                    ['categoria_id' => $categoriaId, ...$atributos],
                );

                if ($registro->wasRecentlyCreated) {
                    $nuevos++;
                }
            }

            return $nuevos;
        });

        $existentes = count($registros) - $nuevos;
        $this->command?->info("CT Online: {$nuevos} registros nuevos y {$existentes} existentes sin cambios.");
    }

    private function leerRegistros(): array
    {
        $datos = require database_path('seeders/data/catalogo-ct-online.php');
        $campos = ['tipo', 'sku', 'nombre', 'familia', 'marca', 'modelo', 'descripcion', 'unidad', 'tipo_componente_pc', 'fuente'];

        if (($datos['campos'] ?? null) !== $campos || empty($datos['registros'])) {
            throw new RuntimeException('Los datos de la semilla de CT Online no tienen el formato esperado.');
        }

        $registros = [];
        foreach ($datos['registros'] as $indice => $valores) {
            $numero = $indice + 1;
            if (count($valores) !== count($campos)) {
                throw new RuntimeException("Registro {$numero}: faltan campos de la semilla.");
            }

            $fila = array_combine($campos, $valores);
            $sku = strtoupper($this->campo($fila, 'sku', 255, $numero) ?? '');
            if ($sku === '' || isset($registros[$sku])) {
                throw new RuntimeException("Registro {$numero}: SKU vacío o repetido en la semilla.");
            }

            $registros[$sku] = $this->normalizarRegistro($fila, $numero);
        }

        return $registros;
    }

    private function normalizarRegistro(array $fila, int $numero): array
    {
        $tipo = strtolower($fila['tipo']);
        $nombre = $this->campo($fila, 'nombre', 255, $numero);

        if ($nombre === null || ! in_array($tipo, ['producto', 'servicio'], true)) {
            throw new RuntimeException("Registro {$numero}: se requiere un nombre y un tipo producto o servicio.");
        }

        $categoria = $this->campo($fila, 'familia', 255, $numero);
        $unidad = $this->campo($fila, 'unidad', 50, $numero);

        if ($categoria === null || $unidad === null) {
            throw new RuntimeException("Registro {$numero}: se requiere una categoría y una unidad.");
        }

        $atributos = [
            'nombre' => $nombre,
            'descripcion' => $this->campo($fila, 'descripcion', 2000, $numero),
            'unidad' => $unidad,
        ];

        if ($tipo === 'producto') {
            $tipoComponente = $fila['tipo_componente_pc'] ?? '';

            if ($tipoComponente !== '' && ! in_array($tipoComponente, Producto::tiposComponentesPc(), true)) {
                throw new RuntimeException("Registro {$numero}: el tipo de componente de PC no es válido.");
            }

            $atributos += [
                'marca' => $this->campo($fila, 'marca', 255, $numero),
                'modelo' => $this->campo($fila, 'modelo', 255, $numero),
                'tipo_componente_pc' => $tipoComponente !== '' ? $tipoComponente : null,
                'requiere_numero_serie' => false,
            ];
        }

        return [$tipo, $categoria, $atributos];
    }

    private function campo(array $fila, string $clave, int $maximo, int $numero): ?string
    {
        $valor = $fila[$clave] ?? '';

        if (! mb_check_encoding($valor, 'UTF-8') || mb_strlen($valor, 'UTF-8') > $maximo) {
            throw new RuntimeException("Registro {$numero}: {$clave} debe estar en UTF-8 y tener hasta {$maximo} caracteres.");
        }

        return $valor !== '' ? $valor : null;
    }
}
