<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ofcom:import {directory}')]
#[Description('Import Ofcom postcode coverage CSV files')]
class ImportOfcomCoverage extends Command
{
    /**
     * Execute the console command.
     * Docker example: docker compose exec app php artisan ofcom:import /app/datafiles/postcode_res_files_r1
     */
    public function handle(
        \App\Services\OfcomImportService $importer
    ): int {
        $directory = $this->argument('directory');

        $this->info("Importing Ofcom data from: {$directory}");

        $result = $importer->importDirectory(
            $directory,
            function (int $count, string $filename): void {
                $this->line("{$filename}: {$count} records");
            }
        );

        $this->info("Files: {$result['files']}");
        $this->info("Records processed: {$result['records']}");

        return self::SUCCESS;
    }
}
