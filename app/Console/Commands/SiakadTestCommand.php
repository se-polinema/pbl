<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Diagnostic command: POST a username+password to the SIAKAD endpoint and
 * dump the raw HTTP status + response body so we can inspect the API
 * contract before touching the real login flow.
 *
 * SECURITY: the password is read via an interactive hidden prompt and is
 * NEVER stored, logged, or echoed. It lives only in a local variable that
 * is released when the command returns.
 *
 * Usage:
 *   php artisan siakad:test <username>
 *
 * Runs in the local environment only, against the configured endpoint only.
 *
 * This command can be deleted once the login flow is updated and tested.
 */
class SiakadTestCommand extends Command
{
    protected $signature = 'siakad:test
        {username : The username to test (e.g. NIM or portal username like dian.subhi)}
        {--group= : Override kd_group (default: config siakad.group = 3 MAHASISWA)}';

    protected $description = 'Probe the SIAKAD API with given credentials and dump the raw response (diagnostic only)';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('siakad:test sends real credentials and prints the reply; it runs in the local environment only.');

            return self::FAILURE;
        }

        $username = $this->argument('username');
        $endpoint = config('services.siakad.login_url');
        $group    = (int) ($this->option('group') ?? config('services.siakad.group'));

        // Hidden interactive prompt — password never captured in shell history
        $password = $this->secret('SIAKAD password (input hidden)');

        if (blank($password)) {
            $this->error('Password cannot be empty.');
            return self::FAILURE;
        }

        $this->line('');
        $this->line("  <fg=cyan>Endpoint:</> {$endpoint}");
        $this->line("  <fg=cyan>Username:</> {$username}");
        $this->line("  <fg=cyan>kd_group:</> {$group}");
        $this->line('  Sending request...');
        $this->line('');

        try {
            $response = Http::timeout(10)
                ->asForm()
                ->acceptJson()
                ->withHeader('X-Requested-With', 'XMLHttpRequest')
                ->post($endpoint, [
                    'username' => $username,
                    'password' => $password,
                    'kd_group' => $group,
                    'aksi'     => 'login-cek',
                ]);

            // Release the password from memory immediately
            unset($password);

            $statusColor = $response->successful() ? 'green' : 'red';
            $this->line(sprintf(
                '  <fg=%s>HTTP %d</> — %s',
                $statusColor,
                $response->status(),
                $response->successful() ? 'OK' : 'Failed',
            ));
            $this->line('');

            $apiSuccess = $response->json('success');
            if ($apiSuccess !== null) {
                $flag = $apiSuccess ? '<fg=green>true</>' : '<fg=red>false</>';
                $this->line("  <fg=cyan>success field:</> {$flag}");
                $this->line('');
            }

            // Full body — pretty JSON if possible, raw text otherwise
            $body = $response->json();
            if ($body !== null) {
                $this->line('  <fg=cyan>Response body (JSON):</>');
                $this->line(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            } else {
                $this->line('  <fg=cyan>Response body (raw):</>');
                $this->line($response->body());
            }

        } catch (\Exception $e) {
            unset($password);
            $this->error('Request failed: ' . $e::class . ' — ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->line('');

        return self::SUCCESS;
    }
}
