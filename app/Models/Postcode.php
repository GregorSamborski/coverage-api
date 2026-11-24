<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Postcode extends Model
{
    protected $fillable = [
        'postcode',
        'outcode',
        'incode',
        'country',
        'region',
        'admin_district',
        'admin_district_code',
        'lsoa',
        'lsoa_code',
        'msoa',
        'msoa_code',
        'parliamentary_constituency',
        'parliamentary_constituency_code',
        'latitude',
        'longitude',
        'quality',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'quality' => 'integer',
            'fetched_at' => 'datetime',
        ];
    }
}
