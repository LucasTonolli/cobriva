<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('user:disable-two-factor')]
#[Description('Disable two-factor authentication for the single user (access recovery)')]
class DisableUserTwoFactor extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = User::query()->first();

        if ($user === null) {
            $this->components->error('Nenhum usuário encontrado. Crie um com user:create.');

            return self::FAILURE;
        }

        if (! $this->confirm("Desativar a autenticação em dois fatores de {$user->email}?")) {
            $this->components->warn('Nada foi alterado.');

            return self::FAILURE;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->components->info('Autenticação em dois fatores desativada.');

        return self::SUCCESS;
    }
}
