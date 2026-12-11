<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailPtBr;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthAndVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receives_email_verification(): void
    {
        Notification::fake();

        $response = $this->post('/cadastro', [
            'name' => 'Mariana Silveira',
            'email' => 'mariana@kncosmeticos.com.br',
            'phone' => '(11) 98765-4321',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
        ]);

        $response->assertRedirect('/email/verificar');

        $user = User::where('email', 'mariana@kncosmeticos.com.br')->firstOrFail();
        $this->assertSame('(11) 98765-4321', $user->phone);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmailPtBr::class);

        $verifyUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->get($verifyUrl)->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->put('/minha-conta', [
            'name' => 'Mariana Silveira Atualizada',
            'phone' => '(11) 99999-0000',
            'document' => '529.982.247-25',
            'address_zip' => '01418-100',
            'address_street' => 'Alameda Santos',
            'address_number' => '1200',
            'address_neighborhood' => 'Cerqueira César',
            'address_city' => 'São Paulo',
            'address_state' => 'SP',
        ])->assertRedirect();

        $this->assertSame('Mariana Silveira Atualizada', $user->fresh()->name);
        $this->assertSame('529.982.247-25', $user->fresh()->document);
        $this->assertSame('01418-100', $user->fresh()->address_zip);

        $this->put('/minha-conta', [
            'name' => 'Mariana',
            'phone' => '(11) 99999-0000',
            'document' => '111.111.111-11',
        ])->assertSessionHasErrors(['name', 'document']);
    }

    public function test_honeypot_blocks_bot_registration(): void
    {
        $this->post('/cadastro', [
            'website' => 'https://spam-bot.example',
            'name' => 'Bot Spam',
            'email' => 'bot@spam.example',
            'phone' => '11999999999',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_recaptcha_is_enforced_when_configured(): void
    {
        config([
            'services.recaptcha.site_key' => 'site-key',
            'services.recaptcha.secret_key' => 'secret-key',
        ]);

        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => false]),
        ]);

        $this->post('/cadastro', [
            'name' => 'Juliana Rocha',
            'email' => 'juliana.rocha@kncosmeticos.com.br',
            'phone' => '11999999999',
            'password' => 'SenhaForte123!',
            'password_confirmation' => 'SenhaForte123!',
            'g-recaptcha-response' => 'invalid-token',
        ])->assertSessionHasErrors('recaptcha');

        $this->assertDatabaseCount('users', 0);

        $this->post('/login', [
            'email' => 'juliana.rocha@kncosmeticos.com.br',
            'password' => 'SenhaForte123!',
            'g-recaptcha-response' => 'invalid-token',
        ])->assertSessionHasErrors('recaptcha');
    }

    public function test_login_rate_limits_excessive_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'cliente@kncosmeticos.com.br',
            'password' => 'SenhaForte123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'cliente@kncosmeticos.com.br',
                'password' => 'errada',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'cliente@kncosmeticos.com.br',
            'password' => 'errada',
        ])->assertSessionHas('error');
    }

    public function test_registration_can_be_disabled_via_config_flag(): void
    {
        config(['services.store.allow_registration' => false]);

        $this->get('/login')->assertOk()->assertDontSee('Criar conta grátis');
        $this->get('/cadastro')->assertRedirect('/login');

        $this->post('/cadastro', [
            'name' => 'Mariana Silveira',
            'email' => 'mariana.silveira@kncosmeticos.com.br',
            'phone' => '(11) 98765-4321',
            'password' => 'SenhaForte123',
            'password_confirmation' => 'SenhaForte123',
        ])->assertRedirect('/login');

        $this->assertDatabaseCount('users', 0);
    }
}
