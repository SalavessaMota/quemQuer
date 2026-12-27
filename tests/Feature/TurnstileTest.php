<?php

use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

const TURNSTILE_VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

function enableTurnstile(): void
{
    config([
        'services.turnstile.site_key' => 'site-key',
        'services.turnstile.secret_key' => 'secret-key',
    ]);
}

/**
 * A valid submission for each protected form, without the Turnstile token.
 *
 * @return array<string, mixed>
 */
function publicFormPayload(string $route): array
{
    if ($route === 'register.store') {
        return [
            'name' => 'Ana Silva',
            'email' => 'ana@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'adult' => '1',
            'terms' => '1',
        ];
    }

    $user = User::factory()->create();

    return match ($route) {
        'login.store' => ['email' => $user->email, 'password' => 'password'],
        'password.email' => ['email' => $user->email],
        'password.update' => [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ],
    };
}

dataset('protected forms', ['login.store', 'register.store', 'password.email', 'password.update']);

test('nothing is checked or sent while Turnstile is disabled', function (string $route) {
    Http::fake();

    $this->post(route($route), publicFormPayload($route))
        ->assertSessionDoesntHaveErrors();

    Http::assertNothingSent();
})->with('protected forms');

test('a single configured key keeps the protection off', function (array $keys) {
    config($keys);
    Http::fake();

    expect(Turnstile::enabled())->toBeFalse();

    $this->post(route('login.store'), publicFormPayload('login.store'))
        ->assertSessionDoesntHaveErrors();

    $this->assertAuthenticated();
    Http::assertNothingSent();
})->with([
    'site key only' => [['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => null]],
    'secret key only' => [['services.turnstile.site_key' => '', 'services.turnstile.secret_key' => 'secret-key']],
]);

test('a missing token is rejected without calling Cloudflare', function (string $route) {
    enableTurnstile();
    Http::fake();

    $this->post(route($route), publicFormPayload($route))
        ->assertSessionHasErrors([Turnstile::FIELD => Turnstile::MESSAGE]);

    $this->assertGuest();
    Http::assertNothingSent();
})->with('protected forms');

test('a valid token passes and is verified with the secret, token and IP', function (string $route) {
    enableTurnstile();
    Http::fake([TURNSTILE_VERIFY_URL => Http::response(['success' => true])]);

    $this->post(route($route), [...publicFormPayload($route), Turnstile::FIELD => 'valid-token'])
        ->assertSessionDoesntHaveErrors();

    Http::assertSent(fn (ClientRequest $request): bool => $request->url() === TURNSTILE_VERIFY_URL
        && $request['secret'] === 'secret-key'
        && $request['response'] === 'valid-token'
        && $request['remoteip'] === '127.0.0.1');
    Http::assertSentCount(1);
})->with('protected forms');

test('a token Cloudflare refuses is rejected', function () {
    enableTurnstile();
    Http::fake([TURNSTILE_VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

    $this->post(route('login.store'), [...publicFormPayload('login.store'), Turnstile::FIELD => 'bad-token'])
        ->assertSessionHasErrors([Turnstile::FIELD => Turnstile::MESSAGE]);

    $this->assertGuest();
});

test('the check fails closed when Cloudflare cannot be reached', function () {
    enableTurnstile();
    Http::fake(fn () => throw new ConnectionException('Connection timed out'));

    $this->post(route('login.store'), [...publicFormPayload('login.store'), Turnstile::FIELD => 'any-token'])
        ->assertSessionHasErrors(Turnstile::FIELD);

    $this->assertGuest();
});

test('malformed tokens are rejected without calling Cloudflare', function (mixed $token) {
    enableTurnstile();
    Http::fake();

    $this->post(route('register.store'), [...publicFormPayload('register.store'), Turnstile::FIELD => $token])
        ->assertSessionHasErrors(Turnstile::FIELD);

    $this->assertGuest();
    Http::assertNothingSent();
})->with([
    'array' => [['a', 'b']],
    'too long' => [str_repeat('a', 2049)],
]);

test('form posts are sent back with the error and JSON requests get a 422', function () {
    enableTurnstile();
    Http::fake();

    $this->from(route('login'))
        ->post(route('login.store'), publicFormPayload('login.store'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(Turnstile::FIELD);

    $this->postJson(route('login.store'), ['email' => 'ana@example.com', 'password' => 'password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([Turnstile::FIELD => Turnstile::MESSAGE]);
});

test('requests over the form limit never reach Cloudflare', function () {
    enableTurnstile();
    Http::fake([TURNSTILE_VERIFY_URL => Http::response(['success' => false])]);

    $payload = [...publicFormPayload('register.store'), Turnstile::FIELD => 'bad-token'];

    foreach (range(1, 6) as $attempt) {
        $this->post(route('register.store'), $payload)->assertSessionHasErrors(Turnstile::FIELD);
    }

    $this->post(route('register.store'), $payload)->assertTooManyRequests();

    Http::assertSentCount(6);
});

test('the login throttle runs before Turnstile', function () {
    enableTurnstile();
    Http::fake([TURNSTILE_VERIFY_URL => Http::response(['success' => false])]);

    $payload = [...publicFormPayload('login.store'), Turnstile::FIELD => 'bad-token'];

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), $payload)->assertSessionHasErrors(Turnstile::FIELD);
    }

    $this->post(route('login.store'), $payload)->assertTooManyRequests();

    Http::assertSentCount(5);
});

test('routes that are not public forms are left alone', function () {
    enableTurnstile();
    Http::fake();

    $this->actingAs(User::factory()->create())
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    Http::assertNothingSent();
});

test('the site key is only shared with the pages when Turnstile is enabled', function () {
    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('turnstileSiteKey', null));

    enableTurnstile();

    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('turnstileSiteKey', 'site-key'));
});
