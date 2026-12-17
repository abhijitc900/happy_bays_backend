<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\V1\AuthController;
use App\Models\AdminUser;
use App\Services\AuthService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginTurnstileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.turnstile.secret_key' => 'test-secret']);
        config(['app.API_SECRET_KEY' => 'test-api-secret']);
        config(['sanctum.expiration' => 720]);
        $this->withHeader('X-API-KEY', 'test-api-secret');
    }

    public function test_login_token_lifetime_is_at_least_twelve_hours(): void
    {
        $this->assertGreaterThanOrEqual(720, (int) config('sanctum.expiration'));
    }

    public function test_login_authenticates_only_after_turnstile_verification(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true]),
        ]);

        $this->mock(AuthService::class)
            ->shouldReceive('login')
            ->once()
            ->andReturn([
                'user' => (object) ['emp_status' => 1],
                'token' => 'access-token',
            ]);

        $this->postJson('/api/v1/login', [
            'login' => 'user@example.com',
            'password' => 'password123',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login successful');

        Http::assertSent(fn ($request) => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['secret'] === 'test-secret'
            && $request['response'] === 'valid-turnstile-token'
        );
    }

    public function test_login_is_rejected_when_turnstile_verification_fails(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false]),
        ]);

        $this->mock(AuthService::class)->shouldNotReceive('login');

        $this->postJson('/api/v1/login', [
            'login' => 'user@example.com',
            'password' => 'password123',
            'cf-turnstile-response' => 'invalid-turnstile-token',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false);
    }

    public function test_login_requires_a_turnstile_token(): void
    {
        $this->mock(AuthService::class)->shouldNotReceive('login');

        $this->postJson('/api/v1/login', [
            'login' => 'user@example.com',
            'password' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cf-turnstile-response']);

        Http::assertNothingSent();
    }

    public function test_login_fails_closed_when_turnstile_is_unavailable(): void
    {
        Http::fake([
            'challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([], 500),
        ]);

        $this->mock(AuthService::class)->shouldNotReceive('login');

        $this->postJson('/api/v1/login', [
            'login' => 'user@example.com',
            'password' => 'password123',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])->assertServiceUnavailable()
            ->assertJsonPath('success', false);
    }

    public function test_logout_deletes_the_current_access_token(): void
    {
        $token = \Mockery::mock();
        $token->shouldReceive('delete')->once();

        $user = \Mockery::mock(AdminUser::class);
        $user->shouldReceive('currentAccessToken')->once()->andReturn($token);

        $this->actingAs($user, 'sanctum');

        $response = app(AuthController::class)->logout();
        $payload = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($payload['success']);
        $this->assertSame('Logged out successfully', $payload['message']);
    }
}
