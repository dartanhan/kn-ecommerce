<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordPtBr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_returns_neutral_message_for_existing_and_missing_email(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'cliente@exemplo.com.br',
        ]);

        $responseExisting = $this->post('/recuperar-senha', [
            'email' => 'cliente@exemplo.com.br',
        ]);

        $responseMissing = $this->post('/recuperar-senha', [
            'email' => 'naoexiste@exemplo.com.br',
        ]);

        $expected = 'Se este e-mail estiver cadastrado, enviaremos um link para redefinir sua senha.';
        $responseExisting->assertRedirect()->assertSessionHas('status', $expected);
        $responseMissing->assertRedirect()->assertSessionHas('status', $expected);

        Notification::assertSentTo($user, ResetPasswordPtBr::class);
    }

    public function test_forgot_password_requires_valid_recaptcha_when_configured(): void
    {
        Notification::fake();

        config([
            'services.recaptcha.site_key' => 'test-site-key',
            'services.recaptcha.secret_key' => 'test-secret-key',
        ]);

        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false], 200),
        ]);

        $user = User::factory()->create(['email' => 'cliente@exemplo.com.br']);

        $this->post('/recuperar-senha', [
            'email' => 'cliente@exemplo.com.br',
            'g-recaptcha-response' => 'invalid-token',
        ])->assertSessionHasErrors('recaptcha');

        Notification::assertNotSentTo($user, ResetPasswordPtBr::class);
    }

    public function test_blocked_user_does_not_receive_reset_link(): void
    {
        Notification::fake();

        $blocked = User::factory()->create([
            'email' => 'bloqueada@exemplo.com.br',
            'is_blocked' => true,
        ]);

        $this->post('/recuperar-senha', [
            'email' => 'bloqueada@exemplo.com.br',
        ])->assertRedirect()->assertSessionHas('status');

        Notification::assertNotSentTo($blocked, ResetPasswordPtBr::class);
    }

    public function test_user_can_reset_password_once_and_token_cannot_be_used_for_another_email(): void
    {
        $user = User::factory()->create([
            'email' => 'aluna@exemplo.com.br',
            'password' => 'SenhaAntiga123',
            'remember_token' => 'old-remember-token',
        ]);

        $other = User::factory()->create([
            'email' => 'outra@exemplo.com.br',
            'password' => 'OutraSenha123',
        ]);

        $token = Password::createToken($user);

        // Token de um usuário não funciona para o e-mail de outro
        $this->post('/redefinir-senha', [
            'token' => $token,
            'email' => $other->email,
            'password' => 'NovaSenha123',
            'password_confirmation' => 'NovaSenha123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('OutraSenha123', $other->fresh()->password));

        // Redefinição válida para a dona da conta
        $this->post('/redefinir-senha', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NovaSenha123',
            'password_confirmation' => 'NovaSenha123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('NovaSenha123', $user->password));
        $this->assertFalse(Hash::check('SenhaAntiga123', $user->password));
        $this->assertNotSame('old-remember-token', $user->remember_token);

        // Token de uso único: não pode ser reutilizado
        $this->post('/redefinir-senha', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'OutraNova123',
            'password_confirmation' => 'OutraNova123',
        ])->assertSessionHasErrors('email');
    }
}
