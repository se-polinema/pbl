<?php

namespace Database\Seeders\Demo;

use App\Enums\AuthProvider;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class IdentityDemoSeeder extends Seeder
{
    use GuardsEnvironment;

    private const FIRST_NAMES = ['Andi', 'Bunga', 'Cahya', 'Dimas', 'Eka', 'Fajar', 'Gita', 'Hendra', 'Intan', 'Joko', 'Kartika', 'Lukman', 'Mega', 'Nanda', 'Oki', 'Putri', 'Rizky', 'Sari', 'Taufik', 'Wulan'];

    private const LAST_NAMES = ['Pratama', 'Lestari', 'Nugraha', 'Permata', 'Saputra', 'Maharani', 'Wibowo', 'Anggraini'];

    public function run(DemoWorld $world): void
    {
        $this->guardEnvironment();

        $hash = Hash::make($world->password);

        $staff = [
            'admin'       => ['Admin Demo', 'admin'],
            'kajur'       => ['Ketua Jurusan Demo', 'kajur'],
            'kaprodi'     => ['Ketua Prodi Demo', 'kaprodi'],
            'coordinator' => ['Koordinator PBL Demo', 'program_coordinator'],
            'lecturer1'   => ['Dosen Rekayasa Demo', 'lecturer'],
            'lecturer2'   => ['Dosen Basis Data Demo', 'lecturer'],
            'lecturer3'   => ['Dosen Web Demo', 'lecturer'],
            'lecturer4'   => ['Dosen Pendamping Demo', 'lecturer'],
            'lecturer5'   => ['Dosen Sistem Informasi Demo', 'lecturer'],
        ];

        $number = 0;
        foreach ($staff as $key => [$name, $role]) {
            $this->account($world, $hash, $key, $role, [
                'name'          => $name,
                'nip'           => sprintf('99%016d', ++$number),
                'auth_provider' => AuthProvider::Local,
            ]);
        }

        for ($i = 1; $i <= DemoWorld::STUDENTS; $i++) {
            $this->account($world, $hash, 'student'.$i, 'student', [
                'name'          => self::FIRST_NAMES[($i - 1) % count(self::FIRST_NAMES)].' '
                    .self::LAST_NAMES[($i - 1) % count(self::LAST_NAMES)],
                'nim'           => DemoWorld::nim($i),
                'auth_provider' => AuthProvider::Siakad,
            ]);
        }

        Setting::set('siakad_login_enabled', '1');
    }

    private function account(DemoWorld $world, string $hash, string $key, string $role, array $attributes): void
    {
        // User logs every fillable attribute, password hash included (PRD-03), so creation is not logged.
        $user = activity()->withoutLogging(fn () => User::create($attributes + [
            'email'    => DemoWorld::email($key),
            'password' => $hash,
        ]));

        $user->forceFill(['email_verified_at' => now()])->saveQuietly();
        $user->assignRole($role);

        $world->users[$key] = $user;
    }
}
