<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Concerns\FakesLoginCaptcha;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'isAdmin' => true,
            'password' => bcrypt('password'),
        ]);

        $this->fakeLoginCaptcha();
        $response = $this->post('/login', [
            'email' => $user->email,
            'recaptcha_token' => 'synthetic',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard.index', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->fakeLoginCaptcha();
        $this->post('/login', [
            'email' => $user->email,
            'recaptcha_token' => 'synthetic',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_strict_login_denies_low_score_and_service_unavailability(): void
    {
        config(['security.strict_auth' => true, 'services.recaptcha.min_score' => 0.5]);
        $user = User::factory()->create(['isAdmin' => true, 'password' => bcrypt('synthetic')]);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        \Illuminate\Support\Facades\Http::fakeSequence('https://www.google.com/recaptcha/api/siteverify')
            ->push(['success' => true, 'action' => 'login', 'score' => 0.1])
            ->push([], 503);

        foreach (['low', 'offline'] as $token) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'synthetic',
                'recaptcha_token' => $token,
            ])->assertSessionHasErrors('email')->assertSessionMissing('pending_login');
            $this->assertGuest();
        }
        \Illuminate\Support\Facades\Http::assertSentCount(2);
    }

}
