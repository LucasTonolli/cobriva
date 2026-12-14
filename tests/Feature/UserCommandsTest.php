<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

describe('user:create', function () {
    test('creates the single user with a lowercase e-mail', function () {
        $this->artisan('user:create', ['--name' => 'Ana', '--email' => 'Ana@Example.com'])
            ->expectsQuestion('Senha', 'correct-horse-battery')
            ->expectsQuestion('Confirme a senha', 'correct-horse-battery')
            ->assertSuccessful();

        $user = User::sole();
        expect($user->name)->toBe('Ana')
            ->and($user->email)->toBe('ana@example.com')
            ->and(Hash::check('correct-horse-battery', $user->password))->toBeTrue();
    });

    test('asks for the name and e-mail when they are not given as options', function () {
        $this->artisan('user:create')
            ->expectsQuestion('Nome', 'Ana')
            ->expectsQuestion('E-mail', 'ana@example.com')
            ->expectsQuestion('Senha', 'correct-horse-battery')
            ->expectsQuestion('Confirme a senha', 'correct-horse-battery')
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['name' => 'Ana', 'email' => 'ana@example.com']);
    });

    test('refuses to create a second user', function () {
        User::factory()->create();

        $this->artisan('user:create', ['--name' => 'Ana', '--email' => 'ana@example.com'])
            ->expectsOutputToContain('Já existe um usuário')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    });

    test('rejects invalid input', function (string $email, string $password, string $confirmation) {
        $this->artisan('user:create', ['--name' => 'Ana', '--email' => $email])
            ->expectsQuestion('Senha', $password)
            ->expectsQuestion('Confirme a senha', $confirmation)
            ->assertFailed();

        $this->assertDatabaseEmpty('users');
    })->with([
        'invalid e-mail' => ['not-an-email', 'correct-horse-battery', 'correct-horse-battery'],
        'short password' => ['ana@example.com', 'short', 'short'],
        'password confirmation mismatch' => ['ana@example.com', 'correct-horse-battery', 'another-password'],
    ]);
});

describe('user:reset-password', function () {
    test('sets a new password for the user', function () {
        $user = User::factory()->create();

        $this->artisan('user:reset-password')
            ->expectsQuestion('Nova senha', 'correct-horse-battery')
            ->expectsQuestion('Confirme a nova senha', 'correct-horse-battery')
            ->assertSuccessful();

        expect(Hash::check('correct-horse-battery', $user->refresh()->password))->toBeTrue();
    });

    test('keeps the current password when the new one is invalid', function () {
        $user = User::factory()->create();

        $this->artisan('user:reset-password')
            ->expectsQuestion('Nova senha', 'correct-horse-battery')
            ->expectsQuestion('Confirme a nova senha', 'another-password')
            ->assertFailed();

        expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
    });

    test('fails when there is no user', function () {
        $this->artisan('user:reset-password')
            ->expectsOutputToContain('Nenhum usuário encontrado')
            ->assertFailed();
    });
});

describe('user:disable-two-factor', function () {
    test('disables two factor authentication after confirmation', function () {
        $user = User::factory()->withTwoFactor()->create();

        $this->artisan('user:disable-two-factor')
            ->expectsConfirmation("Desativar a autenticação em dois fatores de {$user->email}?", 'yes')
            ->assertSuccessful();

        $user->refresh();
        expect($user->two_factor_secret)->toBeNull()
            ->and($user->two_factor_recovery_codes)->toBeNull()
            ->and($user->two_factor_confirmed_at)->toBeNull();
    });

    test('keeps two factor authentication when not confirmed', function () {
        $user = User::factory()->withTwoFactor()->create();

        $this->artisan('user:disable-two-factor')
            ->expectsConfirmation("Desativar a autenticação em dois fatores de {$user->email}?", 'no')
            ->assertFailed();

        expect($user->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
    });

    test('fails when there is no user', function () {
        $this->artisan('user:disable-two-factor')
            ->expectsOutputToContain('Nenhum usuário encontrado')
            ->assertFailed();
    });
});
