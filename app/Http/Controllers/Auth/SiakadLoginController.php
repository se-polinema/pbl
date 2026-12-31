<?php
namespace App\Http\Controllers\Auth;

use App\Enums\AuthProvider;
use App\Contracts\SiakadClient;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

class SiakadLoginController extends Controller
{
    public function __construct(private SiakadClient $siakad) {}

    public function show()
    {
        abort_unless(config('services.siakad.enabled'), 404);

        return Inertia::render('Auth/SiakadLogin');
    }

    public function login(Request $request)
    {
        abort_unless(config('services.siakad.enabled'), 404);

        $request->validate([
            'nim'      => 'required|string|max:20',
            'password' => 'required|string',
        ]);

        $nim = $request->input('nim');
        $key = 'siakad-login:' . $nim;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()->withErrors([
                'nim' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        // Password used here and NEVER stored
        $studentData = $this->siakad->verify($nim, $request->input('password'));

        // Clear password from request immediately after use
        $request->replace($request->except('password'));

        if (! $studentData) {
            RateLimiter::hit($key, 60);
            return back()->withErrors([
                'nim' => 'NIM atau password salah.',
            ])->onlyInput('nim');
        }

        RateLimiter::clear($key);

        $user = User::where('nim', $nim)->first();

        if (! $user) {
            return back()->withErrors([
                'nim' => 'Akun mahasiswa belum terdaftar. Hubungi koordinator.',
            ])->onlyInput('nim');
        }

        if (empty($user->name) && ! empty($studentData['name'])) {
            $user->update(['name' => $studentData['name'], 'auth_provider' => AuthProvider::Siakad]);
        }

        Auth::login($user, remember: false);

        return redirect()->intended(route('dashboard'));
    }
}
