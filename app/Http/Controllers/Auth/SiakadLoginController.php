<?php
namespace App\Http\Controllers\Auth;

use App\Support\SiakadLogin;
use App\Enums\AuthProvider;
use App\Contracts\SiakadClient;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\DemoSiakadSignIn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SiakadLoginController extends Controller
{
    public function __construct(private SiakadClient $siakad) {}

    public function show(DemoSiakadSignIn $demo)
    {
        abort_unless(SiakadLogin::enabled(), 404);

        // The prop is absent, not empty, wherever the simulation is not on.
        return Inertia::render('Auth/SiakadLogin', $demo->enabled() ? ['demoStudents' => $demo->students()] : []);
    }

    /** One click in the chooser of the simulated SIAKAD: no password, demo students only. */
    public function demo(Request $request, DemoSiakadSignIn $demo)
    {
        abort_unless($demo->enabled(), 404);

        $nim = $request->validate(['nim' => 'required|string|max:20'])['nim'];

        return $this->signIn($nim, $demo->profile($nim) ?? abort(404));
    }

    public function login(Request $request)
    {
        abort_unless(SiakadLogin::enabled(), 404);

        $request->validate([
            'nim'      => 'required|string|max:20',
            'password' => 'required|string',
        ]);

        // Attempts are limited by the siakad-login rate limiter on the route.
        $nim = $request->input('nim');

        // Password used here and NEVER stored
        $studentData = $this->siakad->verify($nim, $request->input('password'));

        // Clear password from request immediately after use
        $request->replace($request->except('password'));

        if (! $studentData) {
            return back()->withErrors([
                'nim' => 'NIM atau password salah.',
            ])->onlyInput('nim');
        }

        return $this->signIn($nim, $studentData);
    }

    /** @param array{name?: ?string} $studentData what SIAKAD returned for a NIM it vouches for */
    private function signIn(string $nim, array $studentData)
    {
        // Only students sign in this way (D9).
        $user = User::where('nim', $nim)->first();

        if (! $user || ! $user->isStudent()) {
            return back()->withErrors([
                'nim' => 'Akun mahasiswa belum terdaftar. Hubungi koordinator.',
            ])->onlyInput('nim');
        }

        if (empty($user->name) && ! empty($studentData['name'])) {
            $user->update(['name' => $studentData['name'], 'auth_provider' => AuthProvider::Siakad]);
        }

        Auth::login($user, remember: false);

        // A full page load: the route list in the page depends on who is signed in.
        return Inertia::location(redirect()->intended(route('dashboard')));
    }
}
