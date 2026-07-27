<?php

it('returns a successful response', function () {
    $manifest = public_path('build/manifest.json');
    $version  = file_exists($manifest) ? hash_file('xxh128', $manifest) : '';

    $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version])
         ->get('/')
         ->assertStatus(200);
});
