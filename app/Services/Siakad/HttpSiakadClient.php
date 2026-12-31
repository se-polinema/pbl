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
            // SEC-24: no response body and no NIM in clear; both are personal data.
            Log::debug('SKKM auth response', [
                'nim_hash' => $this->hash($username),
                'status'   => $response->status(),
                'success'  => $success === true,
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
            // The message of an HTTP exception can quote the request or response.
            Log::warning('SKKM auth verification failed', [
                'nim_hash' => $this->hash($username),
                'error'    => $e::class,
            ]);
            return null;
        }
    }

    /** Keyed, because a plain hash of a ten-digit NIM is easy to reverse. */
    private function hash(string $nim): string
    {
        return hash_hmac('sha256', $nim, (string) config('app.key'));
    }
}
