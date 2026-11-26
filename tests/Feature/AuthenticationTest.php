<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Uji 1: Halaman login dapat dibuka oleh publik
     */
    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    /**
     * Uji 2: User dapat login dengan kredensial yang benar
     */
    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'tester@cargotrace.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email'    => 'tester@cargotrace.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/shipments');
    }

    /**
     * Uji 3: User DITOLAK login jika password salah (Security Check)
     */
    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email'    => 'tester@cargotrace.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email'    => 'tester@cargotrace.com',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    /**
     * Uji 4: REST API Login mengembalikan Sanctum Bearer Token (Slide 12)
     */
    public function test_api_login_returns_bearer_token(): void
    {
        User::factory()->create([
            'email'    => 'api.user@cargotrace.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'api.user@cargotrace.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['message', 'token', 'user']);
    }
}