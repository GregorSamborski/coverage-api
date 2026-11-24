<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportRun extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    public const TYPE_POSTCODE_COVERAGE = 'postcode_coverage';
    public const TYPE_REGIONAL_COVERAGE = 'regional_coverage';

    protected $fillable = [
        'type',
        'directory',
        'status',
        'total_files',
        'processed_files',
        'processed_records',
        'current_file',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'total_files' => 'integer',
            'processed_files' => 'integer',
            'processed_records' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function isRunning(): bool
    {
        return $this->status === self::STATUS_RUNNING;
    }

    public function isFinished(): bool
    {
        return in_array(
            $this->status,
            [self::STATUS_COMPLETED, self::STATUS_FAILED],
            true
        );
    }

    public function getProgressPercentageAttribute(): ?float
    {
        if ($this->total_files === 0) {
            return null;
        }

        return round(
            ($this->processed_files / $this->total_files) * 100,
            1
        );
    }
}
