<?php

namespace App\Services;

use App\Models\MobileCoverageLookup;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MobileCoverageLookupService
{
    private const REFRESH_DAYS = 21;

    public function lookup(string $postcode): MobileCoverageLookup
    {
        $record = MobileCoverageLookup::find($postcode);

        if ($this->isFresh($record)) {
            return $record;
        }

        try {
            return Cache::lock("ofcom:mobile:{$postcode}", 20)
                ->block(10, function () use ($postcode) {
                    $record = MobileCoverageLookup::find($postcode);

                    if ($this->isFresh($record)) {
                        return $record;
                    }

                    return $this->refresh($postcode, $record);
                });
        } catch (LockTimeoutException) {
            return $this->fallback(MobileCoverageLookup::find($postcode));
        }
    }

    private function isFresh(?MobileCoverageLookup $record): bool
    {
        return $record !== null
            && $record->fetched_at->gte(now()->subDays(self::REFRESH_DAYS));
    }

    private function refresh(
        string $postcode,
        ?MobileCoverageLookup $record
    ): MobileCoverageLookup {
        $url = str_replace(
            '{postcode}',
            $postcode,
            config('services.ofcom_mobile.url')
        );

        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'Ocp-Apim-Subscription-Key' => config('services.ofcom_mobile.key'),
                    'Cache-Control' => 'no-cache',
                ])
                ->connectTimeout(3)
                ->timeout(8)
                ->get($url);
        } catch (ConnectionException) {
            return $this->fallback($record);
        }

        if (!$response->successful()) {
            return $this->fallback($record, $response->status() === 404);
        }

        $payload = $response->json();

        if (
            !is_array($payload)
            || ($payload['PostCode'] ?? null) !== $postcode
            || !is_array($payload['Availability'] ?? null)
            || !array_is_list($payload['Availability'])
        ) {
            return $this->fallback($record);
        }

        if ($payload['Availability'] === []) {
            return $this->fallback($record, true);
        }

        return MobileCoverageLookup::updateOrCreate(
            ['postcode' => $postcode],
            ['payload' => $payload, 'fetched_at' => now()]
        );
    }

    private function fallback(
        ?MobileCoverageLookup $record,
        bool $notFound = false
    ): MobileCoverageLookup {
        if (
            $record !== null
            && $record->fetched_at->gt(
                now()->subDays(MobileCoverageLookup::RETENTION_DAYS)
            )
        ) {
            return $record;
        }

        if ($notFound) {
            throw new NotFoundHttpException('Mobile coverage data not found.');
        }

        throw new HttpException(503, 'Mobile coverage is temporarily unavailable.');
    }
}