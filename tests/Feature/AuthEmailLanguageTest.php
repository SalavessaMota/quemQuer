<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;

test('the account emails are written in Portuguese', function () {
    $user = User::factory()->unverified()->create();

    $verify = (new VerifyEmail)->toMail($user);
    $reset = (new ResetPassword('token'))->toMail($user);

    expect($verify->subject)->toBe('Confirma o teu endereço de email')
        ->and($verify->actionText)->toBe('Confirmar endereço de email')
        ->and($reset->subject)->toBe('Redefinir a palavra-passe')
        ->and($reset->actionText)->toBe('Redefinir palavra-passe');
});

test('a wrong password on the confirmation screen is reported in Portuguese', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('password.confirm.store'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors(['password' => 'A palavra-passe está incorreta.']);
});
