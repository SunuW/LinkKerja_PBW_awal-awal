<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    // Halaman awal mengarahkan pengunjung ke halaman masuk
    public function test_halaman_awal_mengarah_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
