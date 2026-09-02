<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Importa los catálogos SUNAT usados activamente por v1 (sunat_03, sunat_09,
 * sunat_54, ubigeo) a partir de los dumps SQL de solo-datos copiados desde
 * system_brayan_v1/database/data. Los dumps originales usan sintaxis DDL
 * exclusiva de MySQL (ENGINE=MyISAM, etc.), por lo que aquí no se ejecutan
 * como SQL crudo: se extraen únicamente las tuplas de la sección VALUES y se
 * insertan con el query builder, compatible con SQLite y MySQL.
 */
class SunatCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->importKeyValueCatalog('sunat_03', '03_unidad_medida.sql');
        $this->importKeyValueCatalog('sunat_09', '09_tipo_nota_credito.sql');
        $this->importKeyValueCatalog('sunat_54', '54_bienes_servicios_detraccion.sql');
        $this->importUbigeo('ubigeo2017.sql');
    }

    private function importKeyValueCatalog(string $table, string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo' => $tuple[0],
            'descripcion' => $tuple[1],
        ], $tuples);

        DB::table($table)->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function importUbigeo(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(function (array $tuple) {
            [$ubigeo1, $dpto, $prov, $distrito, $ubigeo2, $orden] = $tuple;

            return [
                'ubigeo1' => $ubigeo1,
                'dpto' => $dpto,
                'prov' => $prov,
                'distrito' => $distrito,
                'ubigeo2' => $ubigeo2,
                'orden' => $orden,
                'texto_ubigeo' => "{$dpto} - {$prov} - {$distrito}",
            ];
        }, $tuples);

        DB::table('ubigeo')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('ubigeo')->insert($chunk);
        }
    }

    /**
     * A dump may split its data across several `INSERT ... VALUES` statements
     * (e.g. large catalogs like ubigeo), so every occurrence is parsed and merged.
     *
     * @return array<int, array<int, string>>
     */
    private function extractTuples(string $file): array
    {
        $path = database_path("data/{$file}");

        if (! File::exists($path)) {
            return [];
        }

        $sql = File::get($path);
        $tuples = [];
        $offset = 0;

        while (($valuesPos = stripos($sql, 'VALUES', $offset)) !== false) {
            $start = $valuesPos + strlen('VALUES');
            $tuples = array_merge($tuples, $this->parseTuples(substr($sql, $start)));
            $offset = $start;
        }

        return $tuples;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseTuples(string $sql): array
    {
        $len = strlen($sql);
        $i = 0;
        $tuples = [];

        while ($i < $len) {
            while ($i < $len && $sql[$i] !== '(') {
                $i++;
            }

            if ($i >= $len) {
                break;
            }

            $i++;
            $fields = [];
            $depth = 1;

            while ($i < $len && $depth > 0) {
                $ch = $sql[$i];

                if ($ch === "'") {
                    $i++;
                    $buf = '';
                    while ($i < $len) {
                        if ($sql[$i] === '\\' && $i + 1 < $len) {
                            $buf .= $sql[$i + 1];
                            $i += 2;

                            continue;
                        }
                        if ($sql[$i] === "'") {
                            if ($i + 1 < $len && $sql[$i + 1] === "'") {
                                $buf .= "'";
                                $i += 2;

                                continue;
                            }
                            $i++;
                            break;
                        }
                        $buf .= $sql[$i];
                        $i++;
                    }
                    $fields[] = $buf;
                } elseif ($ch === '(') {
                    $depth++;
                    $i++;
                } elseif ($ch === ')') {
                    $depth--;
                    $i++;
                } else {
                    $i++;
                }
            }

            $tuples[] = $fields;

            while ($i < $len && $sql[$i] !== '(' && $sql[$i] !== ';') {
                $i++;
            }

            if ($i < $len && $sql[$i] === ';') {
                break;
            }
        }

        return $tuples;
    }
}
