<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/admin/pengguna')->assertRedirect('/login');
    }

    public function test_pengguna_biasa_ditolak(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/pengguna')->assertForbidden();
    }

    public function test_admin_bisa_membuka_data_pengguna(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->get('/admin/pengguna')->assertOk()->assertSee($admin->email);
    }

    public function test_pendaftar_tidak_bisa_menjadikan_dirinya_admin(): void
    {
        $this->post('/register', ['name' => 'Uji', 'email' => 'uji@example.com', 'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123', 'role' => 'admin']);

        $this->assertSame('user', User::where('email', 'uji@example.com')->first()->role);
    }
}
