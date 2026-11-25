<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportLauaCoverage extends Command
{
    protected $signature = 'ofcom:import-laua {filename=202601_fixed_laua_coverage_r1.csv}';

    protected $description = 'Import an Ofcom fixed broadband LAUA r1 CSV';

    private const COLUMNS = [
        'laua' => 'laua',
        'laua_name' => 'laua_name',
        'All Premises' => 'all_premises',
        'All Matched Premises' => 'matched_premises',
        'SFBB availability (% premises)' => 'sfbb_pct',
        'UFBB (100Mbit/s) availability (% premises)' => 'ufbb_100_pct',
        'UFBB availability (% premises)' => 'ufbb_pct',
        'Full Fibre availability (% premises)' => 'full_fibre_pct',
        'Gigabit availability (% premises)' => 'gigabit_pct',
        '% of premises unable to receive 2Mbit/s' => 'unable_2_pct',
        '% of premises unable to receive 5Mbit/s' => 'unable_5_pct',
        '% of premises unable to receive 10Mbit/s' => 'unable_10_pct',
        '% of premises unable to receive 30Mbit/s' => 'unable_30_pct',
        '% of premises unable to receive decent broadband from fixed or FWA' => 'unable_decent_fixed_or_fwa_pct',
        '% of premises with NGA' => 'nga_pct',
        '% of premises able to receive decent broadband from FWA' => 'decent_fwa_pct',
        'Number of premises with SFBB availability' => 'sfbb_count',
        'Number of premises with UFBB (100Mbit/s) availability' => 'ufbb_100_count',
        'Number of premises with UFBB availability' => 'ufbb_count',
        'Number of premises with Full Fibre availability' => 'full_fibre_count',
        'Number of premises with Gigabit availability' => 'gigabit_count',
        'Number of premises unable to receive 2Mbit/s' => 'unable_2_count',
        'Number of premises unable to receive 5Mbit/s' => 'unable_5_count',
        'Number of premises unable to receive 10Mbit/s' => 'unable_10_count',
        'Number of premises unable to receive 30Mbit/s' => 'unable_30_count',
        'Number of premises unable to receive decent broadband from fixed or FWA' => 'unable_decent_fixed_or_fwa_count',
        'Number of premises with NGA' => 'nga_count',
        'Number of premises able to receive decent broadband from FWA' => 'decent_fwa_count',
        '% of premises with 30<300Mbit/s download speed' => 'speed_30_to_300_pct',
        '% of premises with >=300Mbit/s download speed' => 'speed_300_plus_pct',
        '% of premises with 0<2Mbit/s download speed' => 'speed_under_2_pct',
        '% of premises with 2<5Mbit/s download speed' => 'speed_2_to_5_pct',
        '% of premises with 5<10Mbit/s download speed' => 'speed_5_to_10_pct',
        '% of premises with 10<30Mbit/s download speed' => 'speed_10_to_30_pct',
        'Number of premises with 30<300Mbit/s download speed' => 'speed_30_to_300_count',
        'Number of premises with >=300Mbit/s download speed' => 'speed_300_plus_count',
        'Number of premises with 0<2Mbit/s download speed' => 'speed_under_2_count',
        'Number of premises with 2<5Mbit/s download speed' => 'speed_2_to_5_count',
        'Number of premises with 5<10Mbit/s download speed' => 'speed_5_to_10_count',
        'Number of premises with 10<30Mbit/s download speed' => 'speed_10_to_30_count',
    ];

    public function handle(): int
    {
        $filename = $this->argument('filename');
        if (!preg_match('/^(\d{4})(0[1-9]|1[0-2])_fixed_laua_coverage_r1\.csv$/D', $filename, $match)) {
            $this->error('Expected a filename like 202601_fixed_laua_coverage_r1.csv.');
            return self::FAILURE;
        }

        $period = "{$match[1]}-{$match[2]}-01";
        $path = base_path('datafiles/laua_coverage_r1/'.$filename);
        if (!is_file($path) || !is_readable($path) || !($stream = fopen($path, 'rb'))) {
            $this->error("Cannot read {$path}");
            return self::FAILURE;
        }

        try {
            $rows = $this->readRows($stream, $period);
            DB::transaction(function () use ($rows) {
                foreach (array_chunk($rows, 100) as $chunk) {
                    DB::table('laua_coverages')->upsert($chunk, ['data_period', 'laua']);
                }
            }, 3);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        } finally {
            fclose($stream);
        }

        $this->info(count($rows)." areas imported for {$period} (r1).");
        return self::SUCCESS;
    }

    private function readRows($stream, string $period): array
    {
        $header = fgetcsv($stream, escape: '');
        if (!$header) {
            throw new RuntimeException('Empty CSV.');
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        if (array_diff(array_keys(self::COLUMNS), $header) || count($header) !== count(array_unique($header))) {
            throw new RuntimeException('CSV headers are missing or duplicated.');
        }

        $rows = [];
        $line = 1;
        while (($values = fgetcsv($stream, escape: '')) !== false) {
            ++$line;
            if ($values === [null]) {
                continue;
            }
            if (count($values) !== count($header)) {
                throw new RuntimeException("Wrong number of fields in record {$line}.");
            }
            $fields = array_combine($header, $values);
            $code = trim($fields['laua']);
            $name = trim($fields['laua_name']);
            if (!preg_match('/^[ENSW][0-9]{8}$/D', $code) || $name === '' || isset($rows[$code])) {
                throw new RuntimeException("Invalid or duplicate area in record {$line}.");
            }

            $row = ['data_period' => $period, 'revision' => 1, 'laua' => $code,
                'laua_name' => mb_check_encoding($name, 'UTF-8') ? $name : mb_convert_encoding($name, 'UTF-8', 'Windows-1252')];
            foreach (self::COLUMNS as $source => $column) {
                if ($column === 'laua' || $column === 'laua_name') {
                    continue;
                }
                $value = trim($fields[$source]);
                if (str_ends_with($column, '_pct')) {
                    $valid = preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $value) && (float) $value <= 100;
                } else {
                    $valid = ctype_digit($value) && (float) $value <= 4294967295;
                }
                if (!$valid) {
                    throw new RuntimeException("Invalid {$source} in record {$line} ({$code}).");
                }
                $row[$column] = $value;
            }
            $rows[$code] = $row;
        }

        if (!$rows || !feof($stream)) {
            throw new RuntimeException('CSV is empty or could not be read completely.');
        }
        return array_values($rows);
    }
}
