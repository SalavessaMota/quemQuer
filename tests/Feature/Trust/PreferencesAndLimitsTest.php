<?php

use App\Enums\RatingOutcome;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Rating;
use App\Models\User;

test('email notifications are on by default and can be turned off and on in the profile', function () {
    $user = User::factory()->create();

    expect($user->refresh()->email_notifications)->toBeTrue();

    $profile = ['name' => $user->name, 'email' => $user->email];

    $this->actingAs($user)->patch(route('profile.update'), [...$profile, 'email_notifications' => '0'])->assertSessionHasNoErrors();
    expect($user->refresh()->email_notifications)->toBeFalse();

    // Leaving the field out keeps the choice.
    $this->actingAs($user)->patch(route('profile.update'), $profile)->assertSessionHasNoErrors();
    expect($user->refresh()->email_notifications)->toBeFalse();

    $this->actingAs($user)->patch(route('profile.update'), [...$profile, 'email_notifications' => '1'])->assertSessionHasNoErrors();
    expect($user->refresh()->email_notifications)->toBeTrue();

    $this->actingAs($user)->patch(route('profile.update'), [...$profile, 'email_notifications' => 'talvez'])
        ->assertSessionHasErrors('email_notifications');
});

test('the notification choice cannot be set while registering', function () {
    $this->post(route('register.store'), [
        'name' => 'Rui Costa',
        'email' => 'rui@example.com',
        'password' => 'Str0ng-passw0rd!',
        'password_confirmation' => 'Str0ng-passw0rd!',
        'adult' => '1',
        'terms' => '1',
        'email_notifications' => '0',
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'rui@example.com')->sole()->email_notifications)->toBeTrue();
});

test('only a few requests can wait for an answer at the same time', function () {
    config(['moderation.max_pending_interests' => 2]);

    $user = User::factory()->create();
    Interest::factory()->count(2)->for($user)->create();
    Interest::factory()->for($user)->accepted()->create();
    $item = Item::factory()->create();

    config(['moderation.daily_interests' => 1]);

    // Refused attempts do not use up the daily allowance.
    $this->actingAs($user)->post(route('interests.store', $item))->assertSessionHasErrors('message');
    $this->actingAs($user)->post(route('interests.store', $item))->assertSessionHasErrors('message');
    expect($user->interests()->count())->toBe(3);

    // Cancelling one makes room again.
    $user->interests()->where('status', 'pendente')->first()->delete();

    $this->actingAs($user)->post(route('interests.store', $item))->assertSessionHasNoErrors();
    expect($user->interests()->count())->toBe(3);
});

test('the data export has the ratings, the blocks count and the notification choice', function () {
    $user = User::factory()->create(['email_notifications' => false]);
    $other = User::factory()->create(['name' => 'Rui Costa', 'email' => 'rui@example.com']);

    Rating::factory()->create(['user_id' => $user->id, 'rated_id' => $other->id, 'outcome' => RatingOutcome::NoShow]);
    Rating::factory()->create(['user_id' => $other->id, 'rated_id' => $user->id, 'outcome' => RatingOutcome::Good]);
    $user->blockedUsers()->attach($other->id, ['created_at' => now()]);

    $response = $this->actingAs($user)->get(route('profile.data'));

    $response->assertOk()
        ->assertJsonPath('conta.avisos_por_email', false)
        ->assertJsonCount(1, 'avaliacoes_feitas')
        ->assertJsonPath('avaliacoes_feitas.0.resultado', 'Não apareceu')
        // Totals only, so nothing points to the person who gave each one.
        ->assertJsonPath('avaliacoes_recebidas', ['Correu bem' => 1, 'Não apareceu' => 0, 'Correu mal' => 0])
        ->assertJsonPath('pessoas_bloqueadas', 1);

    // Nothing that identifies who rated or who was blocked.
    expect($response->getContent())->not->toContain('Rui')->not->toContain('rui@example.com');
});
