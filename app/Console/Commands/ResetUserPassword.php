<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('user:reset-password')]
#[Description('Set a new password for the single user (access recovery)')]
class ResetUserPassword extends Command
{
    use PasswordValidationRules;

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

        $validator = Validator::make([
            'password' => $this->secret('Nova senha'),
            'password_confirmation' => $this->secret('Confirme a nova senha'),
        ], [
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => $validator->validated()['password'],
            'remember_token' => null,
        ])->save();

        $this->components->info("Senha redefinida para {$user->email}.");

        return self::SUCCESS;
    }
}
