<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostcodeCoverage extends Model
{
    protected $fillable = [
        'postcode',
        'data_period',
        'source_revision',

        // Broadband availability
        'sfbb_pct',
        'ufbb_100_pct',
        'ufbb_300_pct',
        'gigabit_pct',
        'nga_pct',

        // Download speed ranges
        'speed_0_2_pct',
        'speed_2_5_pct',
        'speed_5_10_pct',
        'speed_10_30_pct',
        'speed_30_300_pct',
        'speed_300_plus_pct',

        // Premises unable to receive minimum speeds
        'unable_2_pct',
        'unable_5_pct',
        'unable_10_pct',
        'unable_30_pct',

        // Fixed wireless access
        'unable_decent_fixed_fwa_pct',
        'decent_fwa_pct',
    ];

    protected function casts(): array
    {
        return [
            'data_period' => 'string',

            'sfbb_pct' => 'decimal:2',
            'ufbb_100_pct' => 'decimal:2',
            'ufbb_300_pct' => 'decimal:2',
            'gigabit_pct' => 'decimal:2',
            'nga_pct' => 'decimal:2',

            'speed_0_2_pct' => 'decimal:2',
            'speed_2_5_pct' => 'decimal:2',
            'speed_5_10_pct' => 'decimal:2',
            'speed_10_30_pct' => 'decimal:2',
            'speed_30_300_pct' => 'decimal:2',
            'speed_300_plus_pct' => 'decimal:2',

            'unable_2_pct' => 'decimal:2',
            'unable_5_pct' => 'decimal:2',
            'unable_10_pct' => 'decimal:2',
            'unable_30_pct' => 'decimal:2',

            'unable_decent_fixed_fwa_pct' => 'decimal:2',
            'decent_fwa_pct' => 'decimal:2',
        ];
    }
}
