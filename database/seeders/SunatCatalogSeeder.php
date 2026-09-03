<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Importa todos los catálogos SUNAT de v1 (todas las tablas sunat_XX +
 * sunat_errors + ubigeo) a partir de los dumps SQL de solo-datos copiados
 * desde system_brayan_v1/database/data. Los dumps originales usan sintaxis
 * DDL exclusiva de MySQL (ENGINE=MyISAM, etc.), por lo que aquí no se
 * ejecutan como SQL crudo: se extraen únicamente las tuplas de la sección
 * VALUES y se insertan con el query builder, compatible con SQLite y MySQL.
 *
 * El tokenizer de extractTuples()/parseTuples() solo captura tokens entre
 * comillas simples; dos dumps (02_tipo_moneda.sql, 22_regimen_percepciones.sql)
 * tenían literales sin comillas (NULL, enteros, decimales) que se perdían al
 * parsear. Se normalizaron esas dos copias en database/data (NULL -> '',
 * números -> 'número') para que el tokenizer los capture igual que cualquier
 * otro campo; importTipoMoneda() restituye las cadenas vacías a null al
 * insertar. El resto de los dumps ya usa comillas en todos sus valores.
 */
class SunatCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->importKeyValueCatalog('sunat_errors', '00_errors_sunat.sql');
        $this->importKeyValueCatalog('sunat_01', '01_tipo_documento_emitido.sql');
        $this->importTipoMoneda('02_tipo_moneda.sql');
        $this->importKeyValueCatalog('sunat_03', '03_unidad_medida.sql');
        $this->importCodigoPais('04_codigo_pais.sql');
        $this->importTipoTributo('05_tipo_tributo_otros.sql');
        $this->importTipoDocumentoIdentidad('06_tipo_documento_identidad.sql');
        $this->importTipoAfectacion('07_tipo_afectacion.sql');
        $this->importKeyValueCatalog('sunat_08', '08_tipo_sistema_calculo.sql');
        $this->importKeyValueCatalog('sunat_09', '09_tipo_nota_credito.sql');
        $this->importKeyValueCatalog('sunat_10', '10_tipo_nota_debito.sql');
        $this->importKeyValueCatalog('sunat_11', '11_tipo_valor_venta.sql');
        $this->importKeyValueCatalog('sunat_12', '12_documento_relacionado_tribitario.sql');
        $this->importKeyValueCatalog('sunat_14', '14_otros_documento_tributario.sql');
        $this->importKeyValueCatalog('sunat_15', '15_elemento_factura_boleta.sql');
        $this->importKeyValueCatalog('sunat_16', '16_tipo_precio_venta_unitario.sql');
        $this->importKeyValueCatalog('sunat_17', '17_tipo_operacion.sql');
        $this->importKeyValueCatalog('sunat_18', '18_modalidad_transporte.sql');
        $this->importKeyValueCatalog('sunat_19', '19_estado_item_resumen_diario.sql');
        $this->importKeyValueCatalog('sunat_20', '20_motivo_traslado.sql');
        $this->importKeyValueCatalog('sunat_21', '21_documento_relacionado_guia_remision.sql');
        $this->importRegimenPercepcion('22_regimen_percepciones.sql');
        $this->importKeyValueCatalog('sunat_23', '23_regimen_retenciones.sql');
        $this->importTarifaServicioPublico('24_tarifa_servicios_publicos.sql');
        $this->importKeyValueCatalog('sunat_25', '26_tipo_prestamo_credito_hipotecario.sql');
        $this->importKeyValueCatalog('sunat_27', '27_indicador_primera_vivienda.sql');
        $this->importTipoOperacion51('51_tipo_operacion.sql');
        $this->importKeyValueCatalog('sunat_52', '52_leyendas.sql');
        $this->importCargoDescuentoDeduccion('53_cargos_descuentos_deducciones.sql');
        $this->importKeyValueCatalog('sunat_54', '54_bienes_servicios_detraccion.sql');
        $this->importKeyValueCatalog('sunat_55', '55_identificacion_concepto_tributario.sql');
        $this->importKeyValueCatalog('sunat_56', '56_tipo_servicio_publico.sql');
        $this->importKeyValueCatalog('sunat_57', '57_tipo_servicio_publico_telecomunicaciones.sql');
        $this->importKeyValueCatalog('sunat_58', '58_tipo_medidor.sql');
        $this->importKeyValueCatalog('sunat_59', '59_medios_pago.sql');
        $this->importKeyValueCatalog('sunat_60', '60_tipo_direccion.sql');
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

    private function importTipoMoneda(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        // El dump codifica los NULL originales del catálogo ISO 4217 como
        // cadenas vacías (normalizado al copiar, ya que el tokenizer genérico
        // solo captura tokens entre comillas, no literales NULL/numéricos sin
        // comillas); se restituyen aquí a null antes de insertar.
        $rows = array_map(fn (array $tuple) => [
            'CountryName' => $tuple[0] !== '' ? $tuple[0] : null,
            'CurrencyName' => $tuple[1] !== '' ? $tuple[1] : null,
            'Currency' => $tuple[2] !== '' ? $tuple[2] : null,
            'CurrencyNumber' => $tuple[3] !== '' ? (int) $tuple[3] : null,
            'CurrencyMeasurementUnits' => $tuple[4] !== '' ? $tuple[4] : null,
        ], $tuples);

        DB::table('sunat_02')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_02')->insert($chunk);
        }
    }

    private function importCodigoPais(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'Country' => $tuple[0],
            'A2' => $tuple[1],
            'A3' => $tuple[2],
            'Number' => $tuple[3],
        ], $tuples);

        DB::table('sunat_04')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_04')->insert($chunk);
        }
    }

    private function importTipoTributo(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo' => $tuple[0],
            'descripcion' => $tuple[1],
            'codigo_internacional' => $tuple[2],
            'nombre' => $tuple[3],
        ], $tuples);

        DB::table('sunat_05')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_05')->insert($chunk);
        }
    }

    private function importTipoDocumentoIdentidad(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo' => $tuple[0],
            'descripcion' => $tuple[1],
            'sigla' => $tuple[2],
        ], $tuples);

        DB::table('sunat_06')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_06')->insert($chunk);
        }
    }

    private function importTipoAfectacion(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo' => $tuple[0],
            'descripcion' => $tuple[1],
            'codigo_de_tributo' => $tuple[2],
        ], $tuples);

        DB::table('sunat_07')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_07')->insert($chunk);
        }
    }

    private function importRegimenPercepcion(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo' => $tuple[0],
            'descripcion' => $tuple[1],
            'porcentaje' => $tuple[2],
        ], $tuples);

        DB::table('sunat_22')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_22')->insert($chunk);
        }
    }

    private function importTarifaServicioPublico(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo_de_tarifa' => $tuple[0],
            'codigo' => $tuple[1],
            'servicio_aplicable' => $tuple[2],
        ], $tuples);

        DB::table('sunat_24')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_24')->insert($chunk);
        }
    }

    private function importTipoOperacion51(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo' => $tuple[0],
            'descripcion' => $tuple[1],
            'tipo_de_comprobante_asociado' => $tuple[2],
        ], $tuples);

        DB::table('sunat_51')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_51')->insert($chunk);
        }
    }

    private function importCargoDescuentoDeduccion(string $file): void
    {
        $tuples = $this->extractTuples($file);

        if ($tuples === []) {
            return;
        }

        $rows = array_map(fn (array $tuple) => [
            'codigo' => $tuple[0],
            'descripcion' => $tuple[1],
            'nivel' => $tuple[2],
        ], $tuples);

        DB::table('sunat_53')->delete();
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('sunat_53')->insert($chunk);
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
