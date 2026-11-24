<?php

namespace App\Services;

use App\Models\Postcode;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;

class PostcodeLookupService
{
    public function lookup(string $postcode): ?Postcode
    {
        $postcode = $this->normalize($postcode);

        // Restore the canonical UK postcode format
        $postcode = substr($postcode, 0, -3) . ' ' . substr($postcode, -3);

        $record = Postcode::query()
            ->where('postcode', $postcode)
            ->first();

        if ($record && $record->fetched_at->gt(now()->subMonths(6))) {
            return $record;
        }

        $data = $this->fetchFromApi($postcode);

        if (!empty($data['postcode'])) {
            return $this->savePostcode($data);
        }

        return $record;
    }

    private function savePostcode(array $data): Postcode
    {
        return Postcode::updateOrCreate(
            [
                'postcode' => $data['postcode'],
            ],
            [
                'outcode' => $data['outcode'],
                'incode' => $data['incode'],

                'country' => $data['country'],
                'region' => $data['region'] ?? null,
                'admin_district' => $data['admin_district'] ?? null,
                'admin_district_code' => $data['codes']['admin_district'] ?? null,

                'lsoa' => $data['lsoa'] ?? null,
                'lsoa_code' => $data['codes']['lsoa'] ?? null,
                'msoa' => $data['msoa'] ?? null,
                'msoa_code' => $data['codes']['msoa'] ?? null,

                'parliamentary_constituency' =>
                    $data['parliamentary_constituency_2024']
                    ?? $data['parliamentary_constituency']
                    ?? null,

                'parliamentary_constituency_code' =>
                    $data['codes']['parliamentary_constituency_2024']
                    ?? $data['codes']['parliamentary_constituency']
                    ?? null,

                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'quality' => $data['quality'] ?? null,

                'fetched_at' => now(),
            ]
        );
    }
    
    private function fetchFromApi(string $postcode): ?array
    {
        $response = Http::acceptJson()
            ->connectTimeout(2)
            ->timeout(5)
            ->get("https://api.postcodes.io/postcodes/{$postcode}");

        if ($response->successful()) {
            return $response->json('result');
        }

        return null;
    }

    private function normalize(string $postcode): string
    {
        return strtoupper(
            preg_replace('/\s+/', '', trim($postcode))
        );
    }


}
