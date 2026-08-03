<?php

namespace Tests\Feature\Auth;

use App\Mail\AuthVerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PublicAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function user_can_login_with_email_and_valid_captcha(): void
    {
        $password = 'SecurePass123!';
        $user = User::factory()->create([
            'role' => 'client',
            'email' => 'client@example.com',
            'phone' => '+212600000000',
            'password' => Hash::make($password),
        ]);

        $response = $this
            ->withSession(['auth.public.captcha' => 'ABCDE'])
            ->post(route('login', ['locale' => 'en']), [
                'login' => $user->email,
                'password' => $password,
                'captcha' => 'ABCDE',
            ]);

        $response->assertRedirect(localized_route('dashboard.client', [], 'en'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function guest_can_request_registration_verification_code(): void
    {
        Mail::fake();

        $response = $this->postJson(route('register.verification-code.send', ['locale' => 'en']), [
            'email' => 'new-user@example.com',
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'ok' => true,
            ]);

        $this->assertNotNull(session('auth.public.register_code'));

        Mail::assertSent(AuthVerificationCodeMail::class);
    }

    #[Test]
    public function user_can_register_with_matching_verification_code(): void
    {
        $response = $this
            ->withSession([
                'auth.public.register_code' => [
                    'email' => 'new-user@example.com',
                    'code_hash' => hash('sha256', '123456'),
                    'expires_at' => now()->addMinutes(10)->toIso8601String(),
                ],
            ])
            ->post(route('register', ['locale' => 'en']), [
                'name' => 'New User',
                'email' => 'new-user@example.com',
                'phone' => '+212611223344',
                'verification_code' => '123456',
                'user_type' => 'tasker',
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'terms' => '1',
            ]);

        $response->assertRedirect(localized_route('dashboard.tasker', [], 'en'));

        $this->assertDatabaseHas('users', [
            'email' => 'new-user@example.com',
            'phone' => '+212611223344',
            'role' => 'tasker',
        ]);
    }
}
