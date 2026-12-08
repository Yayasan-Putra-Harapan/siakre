<?php

namespace Tests\Feature;

use App\Enums\Jenjang;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify guests see the unified SIAKRE landing + inline login page on both / and /login.
     */
    public function test_guest_sees_siakre_public_overview_page_before_login(): void
    {
        foreach (['/', '/login'] as $guestEntryPath) {
            $this->get($guestEntryPath)
                ->assertStatus(200)
                ->assertSee('Yayasan Putra Harapan')
                ->assertSee('Lembaga Pengembangan Anak')
                ->assertSee('logo-putra-harapan.png')
                ->assertSee(route('login.submit'), false)
                ->assertSee('Drive Sekolah Terpisah')
                ->assertSee('Pedoman BAN-PDM')
                ->assertSee('Simulasi &amp; Riwayat Prediksi', false)
                ->assertSee('TPA Putra Harapan')
                ->assertSee('PAUD Putra Harapan')
                ->assertSee('TK Putra Harapan')
                ->assertSee('SD Putra Harapan')
                ->assertSee('SMP Putra Harapan')
                ->assertSee('SMA Putra Harapan')
                ->assertSee('Alur Operator Sekolah')
                ->assertSee('Alur Administrator Yayasan')
                ->assertDontSee('logo-sd-putra-harapan.jpg');
        }
    }

    /**
     * Verify authenticated users visiting root redirect straight to their workspace.
     */
    public function test_authenticated_users_redirect_from_root_to_respective_dashboards(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Yayasan',
            'email' => 'admin.home@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'jenjang' => null,
            'is_active' => true,
        ]);

        $operator = User::factory()->create([
            'name' => 'Operator SD',
            'email' => 'op.home@test.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Operator,
            'jenjang' => Jenjang::Sd,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($operator)->get('/')->assertRedirect(route('operator.dashboard'));
    }
}
