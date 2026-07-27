<?php
namespace App\Services\Siakad;

use App\Contracts\SiakadClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HttpSiakadClient implements SiakadClient
{
    private const ENDPOINT = 'https://api.polinema.ac.id/siakad/biodata/login';
    private const TIMEOUT  = 10;

    public function verify(string $nim, #[\SensitiveParameter] string $password): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)
                ->post(self::ENDPOINT, [
                    'username' => $nim,
                    'password' => $password,
                ]);

            if ($response->successful() && $response->json('status') === true) {
                $data = $response->json('data') ?? [];
                return [
                    'nim'   => $data['nim']   ?? $nim,
                    'name'  => $data['nama']  ?? '',
                    'email' => $data['email'] ?? '',
                    'prodi' => $data['prodi'] ?? '',
                ];
            }

            return null;
        } catch (\Exception $e) {
            // Log exception type/message but NEVER the password
            Log::warning('SIAKAD verification failed', [
                'nim'   => $nim,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
