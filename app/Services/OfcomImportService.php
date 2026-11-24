<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use SplFileObject;

class OfcomImportService
{
    private const BATCH_SIZE = 500;

    private const COLUMNS = [
        'SFBB availability (% premises)' => 'sfbb_pct',
        'UFBB (100Mbit/s) availability (% premises)' => 'ufbb_100_pct',
        'UFBB availability (% premises)' => 'ufbb_300_pct',
        'Gigabit availability (% premises)' => 'gigabit_pct',
        '% of premises with NGA' => 'nga_pct',

        '% of premises with 0<2Mbit/s download speed' => 'speed_0_2_pct',
        '% of premises with 2<5Mbit/s download speed' => 'speed_2_5_pct',
        '% of premises with 5<10Mbit/s download speed' => 'speed_5_10_pct',
        '% of premises with 10<30Mbit/s download speed' => 'speed_10_30_pct',
        '% of premises with 30<300Mbit/s download speed' => 'speed_30_300_pct',
        '% of premises with >=300Mbit/s download speed' => 'speed_300_plus_pct',

        '% of premises unable to receive 2Mbit/s' => 'unable_2_pct',
        '% of premises unable to receive 5Mbit/s' => 'unable_5_pct',
        '% of premises unable to receive 10Mbit/s' => 'unable_10_pct',
        '% of premises unable to receive 30Mbit/s' => 'unable_30_pct',

        '% of premises unable to receive decent broadband from fixed or FWA'
            => 'unable_decent_fixed_fwa_pct',

        '% of premises able to receive decent broadband from FWA'
            => 'decent_fwa_pct',
    ];

    /**
     * @param callable(int, string): void|null $progress
     */
    public function importDirectory(
        string $directory,
        ?callable $progress = null,
        ?callable $fileCompleted = null
    ): array {
        if (!is_dir($directory) || !is_readable($directory)) {
            throw new RuntimeException("Invalid directory: {$directory}");
        }

        $files = glob(
            rtrim($directory, '/') .
            '/*_fixed_pc_coverage_res_r*_*.csv'
        );

        if (!$files) {
            throw new RuntimeException('No matching Ofcom CSV files found.');
        }

        sort($files);

        $total = 0;
        $completedFiles = 0;

        foreach ($files as $path) {
            $count = $this->importFile($path, $progress);

            $total += $count;
            $completedFiles++;

            if ($fileCompleted) {
                $fileCompleted(
                    basename($path),
                    $count,
                    $completedFiles,
                    count($files)
                );
            }
        }

        return [
            'files' => count($files),
            'records' => $total,
        ];
    }

    private function importFile(
        string $path,
        ?callable $progress
    ): int {
        $filename = basename($path);

        if (!preg_match(
            '/^(\d{6})_fixed_pc_coverage_res_(r\d+)_([A-Z]+)\.csv$/',
            $filename,
            $matches
        )) {
            throw new RuntimeException("Invalid filename: {$filename}");
        }

        $period = $matches[1];
        $revision = $matches[2];

        $file = new SplFileObject($path, 'r');
        $file->setFlags(SplFileObject::READ_CSV);
        $firstLine = $file->fgets();

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',')
            ? ';'
            : ',';

        $file->rewind();
        $file->setCsvControl($delimiter, '"', '');

        $headers = $file->fgetcsv();

        if (!$headers || $headers === [null]) {
            throw new RuntimeException("Empty CSV: {$filename}");
        }

        // Remove UTF-8 BOM.
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);

        $indexes = array_flip($headers);


        $required = [
            'postcode',
            ...array_keys(self::COLUMNS),
        ];

        foreach ($required as $column) {
            if (!array_key_exists($column, $indexes)) {
                throw new RuntimeException(
                    "Missing column '{$column}' in {$filename}"
                );
            }
        }

        $batch = [];
        $count = 0;
        $now = now()->toDateTimeString();

        while (!$file->eof()) {
            $row = $file->fgetcsv();

            if (!$row || $row === [null]) {
                continue;
            }

            $postcode = strtoupper(
                preg_replace(
                    '/\s+/',
                    '',
                    trim($row[$indexes['postcode']] ?? '')
                )
            );

            if ($postcode === '') {
                continue;
            }

            $record = [
                'postcode' => substr($postcode, 0, -3)
                    . ' ' . substr($postcode, -3),
                'data_period' => $period,
                'source_revision' => $revision,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            foreach (self::COLUMNS as $csvColumn => $databaseColumn) {
                $value = $row[$indexes[$csvColumn]] ?? null;

                $record[$databaseColumn] =
                    $value === null || trim($value) === ''
                        ? null
                        : trim($value);
            }

            $batch[] = $record;
            $count++;

            if (count($batch) >= self::BATCH_SIZE) {
                $this->saveBatch($batch);
                $batch = [];

                if ($progress) {
                    $progress($count, $filename);
                }
            }
        }

        if ($batch) {
            $this->saveBatch($batch);

            if ($progress) {
                $progress($count, $filename);
            }
        }

        return $count;
    }

    private function saveBatch(array $batch): void
    {
        DB::table('postcode_coverages')->upsert(
            $batch,
            ['postcode', 'data_period'],
            [
                'source_revision',
                ...array_values(self::COLUMNS),
                'updated_at',
            ]
        );
    }
}
