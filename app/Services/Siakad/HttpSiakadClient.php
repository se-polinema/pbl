<?php
namespace App\Services\Siakad;

use App\Contracts\SiakadClient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class HttpSiakadClient implements SiakadClient
{
    private const TIMEOUT = 10;

    public function verify(string $username, #[\SensitiveParameter] string $password): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT)
                ->acceptJson()
                ->post(config('services.siakad.login_url'), [
                    'memberId' => $username,
                    'password' => $password,
                ]);

            if ($response->json('success') === true) {
                $info = $response->json('user_info') ?? [];
                return [
                    'nim'  => $username,
                    'name' => $info['member_name'] ?? '',
                ];
            }

            return null;
        } catch (\Exception $e) {
            Log::warning('Library auth verification failed', [
                'username' => $username,
                'error'    => $e->getMessage(),
            ]);
            return null;
        }
    }
}
