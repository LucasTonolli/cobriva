<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\UserValidationRules;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('user:create {--name= : The user name} {--email= : The e-mail used to log in}')]
#[Description('Create the single user of the application')]
class CreateUser extends Command
{
    use PasswordValidationRules, UserValidationRules;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->components->error('Já existe um usuário. O Cobriva tem um único usuário.');

            return self::FAILURE;
        }

        $input = [
            'name' => $this->option('name') ?? $this->ask('Nome'),
            'email' => Str::lower((string) ($this->option('email') ?? $this->ask('E-mail'))),
            'password' => $this->secret('Senha'),
            'password_confirmation' => $this->secret('Confirme a senha'),
        ];

        $validator = Validator::make($input, [
            ...$this->userRules(),
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        User::create($validator->safe()->only(['name', 'email', 'password']));

        $this->components->info('Usuário criado.');

        return self::SUCCESS;
    }
}
