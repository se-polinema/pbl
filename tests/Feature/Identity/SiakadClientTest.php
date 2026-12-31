<?php

use App\Services\Siakad\HttpSiakadClient;
use Illuminate\Support\Facades\Http;

it('maps the external study program field to an English key', function () {
    Http::fake(['*' => Http::response(['success' => true, 'data' => ['mhsnama' => 'Ani', 'nm_jenjang_prodi' => 'D4 TI']])]);

    expect((new HttpSiakadClient)->verify('111', 'secret'))
        ->toBe(['nim' => '111', 'name' => 'Ani', 'study_program' => 'D4 TI']);
});
