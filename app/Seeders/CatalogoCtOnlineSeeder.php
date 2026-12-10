<?php

namespace App\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Servicio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CatalogoCtOnlineSeeder extends Seeder
{
    private const ARCHIVO = 'catalogo-ct-online.csv';

    private const SECCIONES = [
        'hardware' => 'Hardware',
        'software' => 'Software',
        'soluciones' => 'Soluciones',
    ];

    public function run(): void
    {
        $archivo = Storage::disk('local')->readStream(self::ARCHIVO);

        if (! is_resource($archivo)) {
            throw new RuntimeException('No se encontró el CSV del catálogo de CT Online en storage/app/private.');
        }

        try {
            $registros = $this->leerRegistros($archivo);
        } finally {
            fclose($archivo);
        }

        $nuevos = DB::transaction(function () use ($registros): int {
            $categorias = [];
            $nuevos = 0;

            foreach ($registros as $sku => [$tipo, $categoria, $atributos]) {
                $sku = (string) $sku;
                $modelo = $tipo === 'producto' ? Producto::class : Servicio::class;

                if ($modelo::where('codigo', $sku)->exists()) {
                    continue;
                }

                $categoriaId = $categoria === null
                    ? null
                    : ($categorias[$categoria] ??= Categoria::firstOrCreate(['nombre' => $categoria])->id);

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

    /** @param resource $archivo */
    private function leerRegistros($archivo): array
    {
        $encabezados = fgetcsv($archivo, escape: '');

        if ($encabezados === false) {
            throw new RuntimeException('El CSV del catálogo de CT Online está vacío.');
        }

        $encabezados[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $encabezados[0]);
        $encabezados = array_map(static fn ($valor) => strtolower(trim((string) $valor)), $encabezados);

        if (count(array_unique($encabezados)) !== count($encabezados)
            || array_diff(['seccion', 'tipo', 'sku', 'nombre'], $encabezados) !== []) {
            throw new RuntimeException('El CSV requiere encabezados únicos: seccion, tipo, sku y nombre.');
        }

        $registros = [];
        $seccionesEncontradas = [];
        $numero = 1;

        while (($valores = fgetcsv($archivo, escape: '')) !== false) {
            $numero++;
            if ($valores === [null]) {
                continue;
            }

            if (count($valores) !== count($encabezados)) {
                throw new RuntimeException("Registro CSV {$numero}: el número de columnas no coincide.");
            }

            $fila = array_combine($encabezados, array_map(static fn ($valor) => trim((string) $valor), $valores));
            $seccion = self::SECCIONES[strtolower($fila['seccion'])] ?? null;

            if ($seccion === null) {
                continue;
            }

            $sku = strtoupper($this->campo($fila, 'sku', 255, $numero) ?? '');
            if ($sku === '') {
                throw new RuntimeException("Registro CSV {$numero}: se requiere el SKU de CT Online.");
            }

            $registro = $this->normalizarRegistro($fila, $seccion, $numero);

            if (isset($registros[$sku]) && $registros[$sku] !== $registro) {
                throw new RuntimeException("Registro CSV {$numero}: SKU repetido con datos distintos.");
            }

            $seccionesEncontradas[$seccion] = true;
            $registros[$sku] = $registro;
        }

        $faltantes = array_diff(self::SECCIONES, array_keys($seccionesEncontradas));
        if ($faltantes !== []) {
            throw new RuntimeException('El CSV no incluye registros de: '.implode(', ', $faltantes).'.');
        }

        return $registros;
    }

    private function normalizarRegistro(array $fila, string $seccion, int $numero): array
    {
        $tipo = strtolower($fila['tipo']);
        $nombre = $this->campo($fila, 'nombre', 255, $numero);

        if ($nombre === null || ! in_array($tipo, ['producto', 'servicio'], true)) {
            throw new RuntimeException("Registro CSV {$numero}: se requiere un nombre y un tipo producto o servicio.");
        }

        $categoria = $this->campo($fila, 'familia', 255, $numero);
        $unidadPredeterminada = match (true) {
            $tipo === 'servicio' => 'servicio',
            $seccion === 'Software' => 'licencia',
            default => 'pieza',
        };

        $atributos = [
            'nombre' => $nombre,
            'descripcion' => $this->campo($fila, 'descripcion', 2000, $numero),
            'unidad' => $this->campo($fila, 'unidad', 50, $numero) ?? $unidadPredeterminada,
        ];

        if ($tipo === 'producto') {
            $tipoComponente = $fila['tipo_componente_pc'] ?? '';
            $requiereSerie = $fila['requiere_numero_serie'] ?? '';

            if ($tipoComponente !== '' && ! in_array($tipoComponente, Producto::tiposComponentesPc(), true)) {
                throw new RuntimeException("Registro CSV {$numero}: el tipo de componente de PC no es válido.");
            }

            if (! in_array($requiereSerie, ['', '0', '1'], true)) {
                throw new RuntimeException("Registro CSV {$numero}: el indicador de número de serie debe ser 0 o 1.");
            }

            $atributos += [
                'marca' => $this->campo($fila, 'marca', 255, $numero),
                'modelo' => $this->campo($fila, 'modelo', 255, $numero),
                'tipo_componente_pc' => $tipoComponente !== '' ? $tipoComponente : null,
                'requiere_numero_serie' => $requiereSerie === '1',
            ];
        }

        return [$tipo, $categoria, $atributos];
    }

    private function campo(array $fila, string $clave, int $maximo, int $numero): ?string
    {
        $valor = $fila[$clave] ?? '';

        if (! mb_check_encoding($valor, 'UTF-8') || mb_strlen($valor, 'UTF-8') > $maximo) {
            throw new RuntimeException("Registro CSV {$numero}: {$clave} debe estar en UTF-8 y tener hasta {$maximo} caracteres.");
        }

        return $valor !== '' ? $valor : null;
    }
}
