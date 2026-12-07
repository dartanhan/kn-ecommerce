<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdminUserCommand extends Command
{
    protected $signature = 'ecommerce:make-admin {email : E-mail do usuário que receberá acesso administrativo}';

    protected $description = 'Promove um usuário cadastrado no e-commerce para administrador.';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $user = User::where('email', $email)->first();

        if (! $user) {
            $this->error("Usuário {$email} não encontrado.");
            return self::FAILURE;
        }

        $user->update([
            'is_admin' => true,
            'is_blocked' => false,
            'blocked_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        $this->info("Usuário {$user->name} ({$user->email}) promovido a administrador.");
        return self::SUCCESS;
    }
}
