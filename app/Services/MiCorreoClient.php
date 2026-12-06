<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MiCorreoClient
{
    public function enabled(): bool
    {
        $config = config('correo.micorreo');

        return filled($config['user'] ?? null)
            && filled($config['password'] ?? null)
            && filled($config['customer_id'] ?? null);
    }

    /**
     * @param  array{weight:int,height:int,width:int,length:int}  $dimensions
     */
    public function lowestRate(string $destinationPostalCode, array $dimensions): ?float
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $token = $this->token();
            if ($token === null) {
                return null;
            }

            $response = Http::timeout(8)
                ->acceptJson()
                ->withToken($token)
                ->post(config('correo.micorreo.base_url').'/rates', [
                    'customerId' => (string) config('correo.micorreo.customer_id'),
                    'postalCodeOrigin' => (string) config('correo.micorreo.origin_postal_code'),
                    'postalCodeDestination' => $destinationPostalCode,
                    'deliveredType' => 'D',
                    'dimensions' => [
                        'weight' => $dimensions['weight'],
                        'height' => $dimensions['height'],
                        'width' => $dimensions['width'],
                        'length' => $dimensions['length'],
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('MiCorreo no respondió al cotizar.', ['message' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('MiCorreo rechazó la cotización.', ['status' => $response->status()]);

            return null;
        }

        $prices = [];
        foreach ($response->json('rates') ?? [] as $rate) {
            if (! is_array($rate)) {
                continue;
            }
            $price = $rate['price'] ?? null;
            if (is_numeric($price)) {
                $prices[] = (float) $price;
            }
        }

        return $prices === [] ? null : min($prices);
    }

    private function token(): ?string
    {
        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withBasicAuth(
                    (string) config('correo.micorreo.user'),
                    (string) config('correo.micorreo.password'),
                )
                ->post(config('correo.micorreo.base_url').'/token');
        } catch (ConnectionException $e) {
            Log::warning('MiCorreo no respondió al pedir el token.', ['message' => $e->getMessage()]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('MiCorreo rechazó el token.', ['status' => $response->status()]);

            return null;
        }

        $token = $response->json('token') ?? $response->json('access_token');

        return is_string($token) && $token !== '' ? $token : null;
    }
}
