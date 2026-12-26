<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ForgotPasswordHelpTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_halaman_login_menautkan_panduan_lupa_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa password?')
            ->assertSee(route('password.help'), false);

        $this->get(route('password.help'))
            ->assertOk()
            ->assertSee('Pengelola Fasilitas')
            ->assertSee('Akun saya')
            ->assertSee(route('login'), false);
    }
}
