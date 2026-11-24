<?php

namespace App\Services;

use App\Models\PostcodeCoverage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

class CoverageService
{
    public function lookup(string $postcode): ?PostcodeCoverage
    {
        $postcode = $this->normalize($postcode);

        $data = $this->getfromDB($postcode);

        return $data;
    }

    
    private function getfromDB(string $postcode): ?PostcodeCoverage
    {
        $record = PostcodeCoverage::query()
            ->where('postcode', $postcode)
            ->orderByDesc('data_period')
            ->first();
        
        return $record;

    }

    private function normalize(string $postcode): string
    {
        $postcode = strtoupper(
            preg_replace('/\s+/', '', trim($postcode))
        );

        if (strlen($postcode) < 5 || strlen($postcode) > 7) {
            return $postcode;
        }
 
        return substr($postcode, 0, -3)
            . ' '
            . substr($postcode, -3);
    }


}
