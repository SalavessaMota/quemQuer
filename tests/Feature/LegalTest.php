<?php

use App\Models\Item;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, string>
 */
function registration(array $overrides = []): array
{
    return [
        'name' => 'Ana Silva',
        'email' => 'ana@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'adult' => '1',
        'terms' => '1',
        ...$overrides,
    ];
}

test('the rules, terms and privacy pages are public', function (string $route, string $component) {
    $this->get(route($route))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->has('operator')
            ->where('minimumAge', 18)
            ->where('updated', fn (string $updated) => str_contains($updated, ' de ')));
})->with([
    ['legal.rules', 'legal/Rules'],
    ['legal.terms', 'legal/Terms'],
    ['legal.privacy', 'legal/Privacy'],
]);

test('the legal pages show who runs the platform and whether the texts are still a draft', function () {
    config([
        'legal.draft' => false,
        'legal.operator' => ['name' => 'Quem Quer, Lda', 'tax_id' => '500000000', 'address' => 'Rua A, Lisboa', 'email' => 'ola@example.com'],
    ]);

    $this->get(route('legal.terms'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('draft', false)
            ->where('operator.name', 'Quem Quer, Lda')
            ->where('operator.tax_id', '500000000')
            ->where('operator.email', 'ola@example.com'));

    config(['legal.draft' => true, 'legal.operator.name' => null]);

    $this->get(route('legal.privacy'))
        ->assertInertia(fn (Assert $page) => $page->where('draft', true)->where('operator.name', null));
});

test('the rules page lists the prohibited items and the privacy page the session cookie', function () {
    $this->get(route('legal.rules'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('prohibitedItems', config('legal.prohibited_items'))
            ->where('prohibitedItems.0', 'Drogas e qualquer substância ilegal'));

    $this->get(route('legal.privacy'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sessionCookie', config('session.cookie'))
            ->where('sessionMinutes', (int) config('session.lifetime')));
});

test('registering records when and which terms were accepted', function () {
    config(['legal.terms_version' => '2030-01-15']);
    $this->freezeSecond();

    $this->post(route('register.store'), registration())->assertSessionHasNoErrors();

    $user = User::sole();

    expect($user->terms_version)->toBe('2030-01-15')
        ->and($user->terms_accepted_at->equalTo(now()))->toBeTrue();
});

test('an account cannot be created without confirming the age and accepting the terms', function (array $overrides, string $error) {
    $this->post(route('register.store'), registration($overrides))
        ->assertSessionHasErrors($error);

    $this->assertGuest();
    expect(User::count())->toBe(0);
})->with([
    'age not confirmed' => [['adult' => ''], 'adult'],
    'age refused' => [['adult' => '0'], 'adult'],
    'terms not accepted' => [['terms' => ''], 'terms'],
    'terms refused' => [['terms' => 'no'], 'terms'],
]);

test('the acceptance fields cannot be chosen by the client', function () {
    $this->post(route('register.store'), registration([
        'terms_accepted_at' => '2001-01-01 00:00:00',
        'terms_version' => 'forged',
    ]));

    expect(User::sole()->terms_version)->toBe(config('legal.terms_version'))
        ->and(User::sole()->terms_accepted_at->year)->toBe(now()->year);
});

test('a donation cannot be published without accepting the donation rules', function () {
    Storage::fake('public');

    $payload = [
        'title' => 'Cama de solteiro',
        'description' => 'Estrutura em pinho.',
        'category' => 'moveis',
        'condition' => 'usado',
        'district' => 'lisboa',
        'photos' => [UploadedFile::fake()->image('cama.jpg')],
    ];

    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), $payload)
        ->assertSessionHasErrors(['rules' => 'Para publicar tens de aceitar as Regras das doações.']);

    expect(Item::count())->toBe(0);

    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), [...$payload, 'rules' => '1'])
        ->assertSessionHasNoErrors();

    expect(Item::count())->toBe(1);
});

test('editing a donation does not ask for the rules again', function () {
    Storage::fake('public');

    $item = Item::factory()->create();
    $path = UploadedFile::fake()->image('cama.jpg')->store($item->photoDirectory(), 'public');
    $item->photos()->create(['path' => $path, 'position' => 1]);

    $this->actingAs($item->user)
        ->post(route('items.update', $item), [
            'title' => 'Novo título',
            'description' => 'Estrutura em pinho.',
            'category' => 'moveis',
            'condition' => 'usado',
            'district' => 'lisboa',
        ])
        ->assertSessionHasNoErrors();

    expect($item->refresh()->title)->toBe('Novo título');
});

test('operator details left blank in the environment count as not set', function () {
    $keys = ['LEGAL_OPERATOR_NAME', 'LEGAL_OPERATOR_TAX_ID', 'LEGAL_OPERATOR_ADDRESS', 'LEGAL_CONTACT_EMAIL'];
    $previous = ['_ENV' => $_ENV, '_SERVER' => $_SERVER];

    foreach ($keys as $key) {
        $_ENV[$key] = '';
        $_SERVER[$key] = '';
    }

    try {
        $config = require config_path('legal.php');
    } finally {
        $_ENV = $previous['_ENV'];
        $_SERVER = $previous['_SERVER'];
    }

    expect($config['operator'])->toBe(['name' => null, 'tax_id' => null, 'address' => null, 'email' => null]);
});

test('the privacy page describes the remember-me cookie as the framework really sets it', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => 'on']);

    $recaller = auth()->guard('web')->getRecallerName();
    $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === $recaller);

    expect($cookie)->not->toBeNull();

    $days = (int) round(($cookie->getExpiresTime() - now()->timestamp) / 86400);

    $this->get(route('legal.privacy'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('rememberCookie', $recaller)
            ->where('rememberDays', $days));
});

test('the acceptance fields cannot be changed through the profile', function () {
    $user = User::factory()->create(['terms_version' => '2020-01-01', 'terms_accepted_at' => '2020-01-01 10:00:00']);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'terms_version' => 'forged',
            'terms_accepted_at' => '2030-01-01 00:00:00',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->terms_version)->toBe('2020-01-01')
        ->and($user->terms_accepted_at->year)->toBe(2020)
        ->and($user->isFillable('terms_version'))->toBeFalse()
        ->and($user->isFillable('terms_accepted_at'))->toBeFalse();
});

test('the privacy policy carries its own date, separate from the terms version', function () {
    config(['legal.terms_version' => '2030-01-15', 'legal.privacy_updated' => '2031-03-02']);

    $this->get(route('legal.terms'))->assertInertia(fn (Assert $page) => $page->where('updated', '15 de janeiro de 2030'));
    $this->get(route('legal.rules'))->assertInertia(fn (Assert $page) => $page->where('updated', '15 de janeiro de 2030'));
    $this->get(route('legal.privacy'))->assertInertia(fn (Assert $page) => $page->where('updated', '2 de março de 2031'));
});

test('the draft notice stays on unless it is switched off explicitly', function (mixed $value, bool $draft) {
    $previous = [$_ENV['LEGAL_DRAFT'] ?? null, $_SERVER['LEGAL_DRAFT'] ?? null];
    $_ENV['LEGAL_DRAFT'] = $_SERVER['LEGAL_DRAFT'] = $value;

    try {
        $config = require config_path('legal.php');
    } finally {
        foreach (['_ENV', '_SERVER'] as $index => $global) {
            if ($previous[$index] === null) {
                unset($GLOBALS[$global]['LEGAL_DRAFT']);
            } else {
                $GLOBALS[$global]['LEGAL_DRAFT'] = $previous[$index];
            }
        }
    }

    expect($config['draft'])->toBe($draft);
})->with([
    'blank' => ['', true],
    'true' => ['true', true],
    'false' => ['false', false],
    'zero' => ['0', false],
]);
