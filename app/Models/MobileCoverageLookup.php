<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class MobileCoverageLookup extends Model
{
    use MassPrunable;

    public $table = 'mobile_coverage_cache';

    public const RETENTION_DAYS = 30;

    protected $primaryKey = 'postcode';
    protected $keyType = 'string';

    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'postcode',
        'payload',
        'fetched_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'fetched_at' => 'datetime',
    ];

    public function prunable(): Builder
    {
        return static::query()->where(
            'fetched_at',
            '<=',
            now()->subDays(self::RETENTION_DAYS)
        );
    }
}