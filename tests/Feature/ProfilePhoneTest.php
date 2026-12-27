<?php

use App\Models\User;

test('a user can register with an optional phone number', function () {
    $this->post(route('register.store'), [
        'name' => 'Ana Silva',
        'email' => 'ana@example.com',
        'phone' => '912 345 678',
        'password' => 'password',
        'password_confirmation' => 'password',
        'adult' => '1',
        'terms' => '1',
    ])->assertSessionHasNoErrors();

    expect(User::sole()->phone)->toBe('912 345 678');
});

test('the phone number can be updated or cleared in the profile', function () {
    $user = User::factory()->create(['phone' => '912345678']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'phone' => '+351 961 112 233'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->phone)->toBe('+351 961 112 233');

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'phone' => ''])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->phone)->toBeNull();
});

test('an invalid phone number is rejected', function (string $phone) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'phone' => $phone])
        ->assertSessionHasErrors('phone');
})->with(['letters' => ['liga-me'], 'too short' => ['12345'], 'too long' => ['+351 912 345 678 912 345 678']]);
