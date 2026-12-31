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
                ->asForm()
                ->acceptJson()
                ->withHeader('X-Requested-With', 'XMLHttpRequest')
                ->post(config('services.siakad.login_url'), [
                    'username' => $username,
                    'password' => $password,
                    'kd_group' => config('services.siakad.group'), // 3 = MAHASISWA
                    'aksi'     => 'login-cek',
                ]);

            $success = $response->json('success');
            Log::debug('SKKM auth response', [
                'username' => $username,
                'status'   => $response->status(),
                'success'  => $success,
                'body'     => $response->json() ?? $response->body(),
            ]);

            if ($success === true) {
                $data = $response->json('data') ?? [];
                return [
                    'nim'           => $username,
                    'name'          => $data['mhsnama'] ?? '',
                    'study_program' => $data['nm_jenjang_prodi'] ?? '',
                ];
            }

            return null;
        } catch (\Exception $e) {
            Log::warning('SKKM auth verification failed', [
                'username' => $username,
                'error'    => $e->getMessage(),
            ]);
            return null;
        }
    }
}
