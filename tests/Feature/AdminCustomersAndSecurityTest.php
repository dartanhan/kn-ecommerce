<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class AdminCustomersAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocks_fake_and_disposable_emails_on_registration(): void
    {
        $fakeEmails = [
            '1234@gmail.com',
            'abcd@gmail.com',
            'xyz@hotmail.com',
            'aaa@gmail.com',
            'cliente@mailinator.com',
            'teste@teste.com',
        ];

        foreach ($fakeEmails as $index => $email) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0." . ($index + 1)])
                ->post('/cadastro', [
                    'name' => 'Cliente Teste',
                    'email' => $email,
                    'phone' => '11999999999',
                    'password' => 'SenhaForte123',
                    'password_confirmation' => 'SenhaForte123',
                ])->assertSessionHasErrors('email');
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_blocks_too_fast_bot_submission(): void
    {
        $this->post('/cadastro', [
            'form_rendered_at' => Crypt::encryptString((string) now()->timestamp),
            'name' => 'Bot Rápido',
            'email' => 'bot.valido@empresa.com.br',
            'phone' => '11999999999',
            'password' => 'SenhaForte123',
            'password_confirmation' => 'SenhaForte123',
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_non_admin_cannot_access_admin_customers_panel(): void
    {
        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)
            ->get('/admin/clientes')
            ->assertForbidden();
    }

    public function test_admin_can_list_block_unblock_and_delete_customers(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create([
            'name' => 'Maria Silva',
            'email' => 'maria.silva@cliente.com.br',
            'is_admin' => false,
            'is_blocked' => false,
        ]);

        $this->actingAs($admin)
            ->get('/admin/clientes')
            ->assertOk()
            ->assertSee('Maria Silva');

        $this->actingAs($admin)
            ->patch("/admin/clientes/{$customer->id}/bloquear")
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->is_blocked);

        // Cliente bloqueado não consegue fazer login
        auth()->logout();
        $this->post('/login', [
            'email' => 'maria.silva@cliente.com.br',
            'password' => 'password',
        ])->assertSessionHas('error');
        $this->assertGuest();

        // Admin desbloqueia e depois exclui
        $this->actingAs($admin)
            ->patch("/admin/clientes/{$customer->id}/bloquear")
            ->assertRedirect();
        $this->assertFalse($customer->fresh()->is_blocked);

        $this->actingAs($admin)
            ->delete("/admin/clientes/{$customer->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    }
}
