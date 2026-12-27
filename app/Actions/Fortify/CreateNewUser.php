<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...collect($this->profileRules())->except('email_notifications')->all(),
            'password' => $this->passwordRules(),
            'adult' => ['accepted'],
            'terms' => ['accepted'],
        ], [
            'adult.accepted' => 'Só podes criar conta se tiveres '.config('legal.minimum_age').' anos ou mais.',
            'terms.accepted' => 'Para criar conta tens de aceitar os Termos e as Regras das doações.',
        ])->validate();

        $user = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'phone' => $input['phone'] ?? null,
            'password' => $input['password'],
        ]);

        $user->forceFill([
            'terms_accepted_at' => now(),
            'terms_version' => config('legal.terms_version'),
        ])->save();

        return $user;
    }
}
