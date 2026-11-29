<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example verifying login page loads successfully.
     */
    public function test_the_application_redirects_guest_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Yayasan Putra Harapan')
            ->assertSee('Lembaga Pengembangan Anak')
            ->assertSee('logo-putra-harapan.png')
            ->assertDontSee('logo-sd-putra-harapan.jpg');
    }
}
