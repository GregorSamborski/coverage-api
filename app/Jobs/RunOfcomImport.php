<?php

namespace App\Jobs;

use App\Models\ImportRun;
use App\Services\OfcomImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunOfcomImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 7200;

    public function __construct(
        public int $importRunId
    ) {
        $this->onQueue('imports');
    }

    public function handle(OfcomImportService $importer): void
    {
        $run = ImportRun::findOrFail($this->importRunId);

        $run->update([
            'status' => ImportRun::STATUS_RUNNING,
            'started_at' => now(),
            'finished_at' => null,
            'error_message' => null,
            'processed_files' => 0,
            'processed_records' => 0,
            'current_file' => null,
        ]);

        $lastCount = 0;
        $lastSavedCount = 0;

        try {
            $result = $importer->importDirectory(
                $run->directory,

                // Progress within the current CSV file
                progress: function (
                    int $count,
                    string $filename
                ) use ($run, &$lastCount, &$lastSavedCount): void {
                    $run->processed_records += $count - $lastCount;
                    $run->current_file = $filename;

                    $lastCount = $count;

                    // Avoid updating MySQL after every batch
                    if ($run->processed_records - $lastSavedCount >= 10000) {
                        $run->save();
                        $lastSavedCount = $run->processed_records;
                    }
                },

                // One entire CSV file has finished
                fileCompleted: function (
                    string $filename,
                    int $count,
                    int $completedFiles,
                    int $totalFiles
                ) use ($run, &$lastCount, &$lastSavedCount): void {
                    $run->processed_records += $count - $lastCount;

                    $run->processed_files = $completedFiles;
                    $run->total_files = $totalFiles;
                    $run->current_file = $filename;

                    $run->save();

                    $lastCount = 0;
                    $lastSavedCount = $run->processed_records;
                }
            );

            $run->update([
                'status' => ImportRun::STATUS_COMPLETED,
                'total_files' => $result['files'],
                'processed_files' => $result['files'],
                'processed_records' => $result['records'],
                'current_file' => null,
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $this->markFailed($run, $e);
            throw $e;
        }
    }

    public function failed(?Throwable $exception): void
    {
        if ($exception === null) {
            return;
        }

        $run = ImportRun::find($this->importRunId);

        if ($run && $run->status !== ImportRun::STATUS_FAILED) {
            $this->markFailed($run, $exception);
        }
    }

    private function markFailed(ImportRun $run, Throwable $e): void
    {
        $run->update([
            'status' => ImportRun::STATUS_FAILED,
            'error_message' => mb_substr($e->getMessage(), 0, 5000),
            'finished_at' => now(),
        ]);
    }
}
