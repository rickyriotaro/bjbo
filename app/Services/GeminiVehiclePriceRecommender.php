<?php

namespace App\Services;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiVehiclePriceRecommender
{
    /**
     * @return array{price_min: int, price_ideal: int, price_max: int, explanation: string, market_label: string, cached: bool}
     */
    public function recommend(array $specification): array
    {
        $cacheKey = 'gemini.vehicle_price.'.sha1(json_encode($this->cacheableSpecification($specification)));

        $wasCached = Cache::has($cacheKey);
        $recommendation = Cache::remember(
            $cacheKey,
            now()->addDays(14),
            fn () => $this->requestRecommendation($specification)
        );

        $recommendation['market_label'] = $this->marketLabel(
            (int) ($specification['current_price'] ?? 0),
            (int) $recommendation['price_min'],
            (int) $recommendation['price_max']
        );
        $recommendation['cached'] = $wasCached;

        return $recommendation;
    }

    private function requestRecommendation(array $specification): array
    {
        $apiKey = config('services.gemini.api_key');
        if (! $apiKey) {
            throw new RuntimeException('GEMINI_API_KEY belum dikonfigurasi.');
        }

        $model = config('services.gemini.model', 'gemini-2.5-flash');
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post($endpoint, $this->payload($specification))
                ->throw()
                ->json();
        } catch (RequestException $exception) {
            throw new RuntimeException('Gemini API gagal memberi rekomendasi harga.', previous: $exception);
        }

        $text = Arr::get($response, 'candidates.0.content.parts.0.text');
        $decoded = json_decode((string) $text, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini API mengembalikan format rekomendasi yang tidak valid.');
        }

        return [
            'price_min' => (int) $decoded['price_min'],
            'price_ideal' => (int) $decoded['price_ideal'],
            'price_max' => (int) $decoded['price_max'],
            'explanation' => (string) $decoded['explanation'],
            'market_label' => 'Sesuai',
        ];
    }

    private function payload(array $specification): array
    {
        $vehicleType = $specification['vehicle_type'] === 'car' ? 'mobil' : 'motor';
        $documents = [
            'stnk' => 'STNK saja',
            'bpkb' => 'BPKB saja',
            'both' => 'STNK dan BPKB lengkap',
            'none' => 'tidak ada surat',
        ][$specification['documents']];

        $prompt = sprintf(
            'Estimasi harga pasar kendaraan bekas di Bengkalis, Riau. Jenis: %s. Merek: %s. Model: %s. Tahun: %s. Kapasitas mesin: %s CC. Kondisi skor 1-5: %s. Kelengkapan surat: %s. Berikan estimasi rupiah realistis untuk marketplace lokal. Jangan sertakan simbol mata uang.',
            $vehicleType,
            $specification['brand'],
            $specification['model'],
            $specification['year'],
            $specification['engine_capacity_cc'],
            $specification['condition_score'],
            $documents
        );

        return [
            'contents' => [[
                'parts' => [[
                    'text' => $prompt,
                ]],
            ]],
            'generationConfig' => [
                'temperature' => 0.2,
                'responseMimeType' => 'application/json',
                'responseJsonSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'price_min' => ['type' => 'integer', 'description' => 'Harga minimum pasar dalam rupiah.'],
                        'price_ideal' => ['type' => 'integer', 'description' => 'Harga ideal pasar dalam rupiah.'],
                        'price_max' => ['type' => 'integer', 'description' => 'Harga maksimum pasar dalam rupiah.'],
                        'explanation' => ['type' => 'string', 'description' => 'Penjelasan singkat maksimal dua kalimat dalam Bahasa Indonesia.'],
                    ],
                    'required' => ['price_min', 'price_ideal', 'price_max', 'explanation'],
                ],
            ],
        ];
    }

    private function cacheableSpecification(array $specification): array
    {
        return Arr::only($specification, [
            'vehicle_type',
            'brand',
            'model',
            'year',
            'engine_capacity_cc',
            'condition_score',
            'documents',
        ]);
    }

    private function marketLabel(int $currentPrice, int $priceMin, int $priceMax): string
    {
        if ($currentPrice > 0 && $currentPrice < $priceMin) {
            return 'Di bawah harga pasar';
        }

        if ($currentPrice > 0 && $currentPrice > $priceMax) {
            return 'Di atas harga pasar';
        }

        return 'Sesuai';
    }
}
