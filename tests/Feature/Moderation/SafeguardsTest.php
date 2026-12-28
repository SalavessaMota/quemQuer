<?php

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

function donationWithPhoto(User $owner, array $attributes = []): Item
{
    $item = Item::factory()->for($owner)->create($attributes);
    $path = UploadedFile::fake()->image('foto.jpg')->store($item->photoDirectory(), 'public');
    $item->photos()->create(['path' => $path, 'position' => 1]);

    return $item;
}

// ---- Requests on donations that are no longer public

test('a request cannot be accepted once the donation is not public, but it can be declined', function (string $state) {
    $item = Item::factory()->{$state}()->create();
    $interest = Interest::factory()->for($item)->create();

    $this->actingAs($item->user)
        ->patch(route('interests.update', $interest), ['status' => 'aceite'])
        ->assertSessionHasNoErrors();

    expect($interest->refresh()->status)->toBe(InterestStatus::Pending)
        ->and($item->refresh()->status)->toBe(ItemStatus::Available);

    $this->actingAs($item->user)->patch(route('interests.update', $interest), ['status' => 'recusado']);

    expect($interest->refresh()->status)->toBe(InterestStatus::Declined);
})->with(['removed', 'pendingReview']);

test('a request from an account suspended since cannot be accepted and is not listed', function () {
    $interest = Interest::factory()->for(User::factory()->create(['suspended_at' => now()]))->create();
    $donor = $interest->item->user;

    $this->actingAs($donor)->patch(route('interests.update', $interest), ['status' => 'aceite']);

    expect($interest->refresh()->status)->toBe(InterestStatus::Pending);

    $this->actingAs($donor)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page->has('received', 0)->where('pendingInterests', 0));
});

test('a requester sees nothing of a donation that stopped being public', function (Closure $hide) {
    $donor = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com']);
    $item = donationWithPhoto($donor, ['title' => 'Cama de solteiro']);
    $interest = Interest::factory()->for($item)->accepted()->create();

    $hide($item);

    $this->actingAs($interest->user)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sent', 1)
            ->where('sent.0.item.id', null)
            ->where('sent.0.item.title', 'Doação indisponível')
            ->where('sent.0.item.photo', null)
            ->where('sent.0.donor', null)
            ->where('sent.0.conversation', null));

    $this->actingAs($interest->user)->get(route('conversations.show', $interest))->assertNotFound();
})->with([
    'removed by a moderator' => [fn (Item $item) => $item->forceFill(['review_status' => 'removido'])->save()],
    'donor suspended' => [fn (Item $item) => $item->user->forceFill(['suspended_at' => now()])->save()],
]);

// ---- Photos of removed donations and suspended accounts

test('removing a donation takes its photos off the public disk', function () {
    $item = donationWithPhoto(User::factory()->create());
    $photo = $item->photos->first();

    Storage::disk('public')->assertExists($photo->path);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.remove', $item), ['reason' => 'Artigo proibido.']);

    $photo->refresh();

    expect($photo->disk)->toBe(ItemPhoto::PRIVATE_DISK)
        ->and($photo->url)->toBe(route('items.photos.show', $photo));

    Storage::disk('public')->assertMissing($photo->path);
    Storage::disk('local')->assertExists($photo->path);
});

test('a private photo is only served to the donor and to moderators', function () {
    $item = donationWithPhoto(User::factory()->create());
    $item->hidePhotos();
    $photo = $item->photos()->first();

    $this->get(route('items.photos.show', $photo))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('items.photos.show', $photo))->assertNotFound();

    $this->actingAs($item->user)
        ->get(route('items.photos.show', $photo))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('items.photos.show', $photo))->assertOk();
});

test('approving a corrected donation makes its photos public again', function () {
    $item = donationWithPhoto(User::factory()->create());
    $item->hidePhotos();
    $item->forceFill(['review_status' => 'em-revisao'])->save();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.approve', $item), ['version' => $item->refresh()->updated_at->toIso8601String()]);

    $photo = $item->photos()->first();

    expect($photo->disk)->toBe(ItemPhoto::PUBLIC_DISK);
    Storage::disk('public')->assertExists($photo->path);
    Storage::disk('local')->assertMissing($photo->path);
});

test('suspending an account hides its photos, and reinstating it shows them again except for removed donations', function () {
    $user = User::factory()->create();
    $public = donationWithPhoto($user);
    $removed = donationWithPhoto($user, ['review_status' => 'removido']);
    $removed->hidePhotos();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->patch(route('admin.users.suspend', $user), ['reason' => 'Pedia dinheiro.']);

    expect($public->photos()->first()->disk)->toBe(ItemPhoto::PRIVATE_DISK);
    Storage::disk('public')->assertMissing($public->photos()->first()->path);

    $this->actingAs($admin)->patch(route('admin.users.reinstate', $user));

    expect($public->photos()->first()->disk)->toBe(ItemPhoto::PUBLIC_DISK)
        ->and($removed->photos()->first()->disk)->toBe(ItemPhoto::PRIVATE_DISK);
    Storage::disk('public')->assertExists($public->photos()->first()->path);
});

test('deleting a donation or an account also deletes private photos', function () {
    $user = User::factory()->create();
    $item = donationWithPhoto($user);
    $item->hidePhotos();
    $path = $item->photos()->first()->path;

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

    Storage::disk('local')->assertMissing($path);
    expect(ItemPhoto::count())->toBe(0);
});

test('removing a private photo while editing deletes the right file', function () {
    $user = User::factory()->create();
    $item = donationWithPhoto($user, ['review_status' => 'removido']);
    $item->hidePhotos();
    $private = $item->photos()->first();

    $this->actingAs($user)->post(route('items.update', $item), [
        'title' => 'Cama', 'description' => 'Em pinho.', 'category' => 'moveis', 'condition' => 'usado', 'district' => 'lisboa',
        'photos' => [UploadedFile::fake()->image('nova.jpg')],
        'remove_photos' => [$private->id],
    ])->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($private->path);
    expect($item->photos()->count())->toBe(1)
        ->and($item->photos()->first()->disk)->toBe(ItemPhoto::PUBLIC_DISK);
});

// ---- Export, seeder, error pages

test('the data export includes the reports sent and what moderation recorded', function () {
    $user = User::factory()->create();
    Item::factory()->for($user)->removed()->create(['title' => 'Cama']);
    Report::factory()->for($user)->create(['details' => 'Pede dinheiro.']);
    Report::factory()->create(['details' => 'Denúncia de outra pessoa.']);

    $this->actingAs($user)
        ->get(route('profile.data'))
        ->assertOk()
        ->assertJsonPath('doacoes.0.revisao', 'Removida')
        ->assertJsonPath('doacoes.0.motivo_da_remocao', 'Artigo proibido.')
        ->assertJsonCount(1, 'denuncias_enviadas')
        ->assertJsonPath('denuncias_enviadas.0.detalhes', 'Pede dinheiro.')
        ->assertJsonPath('denuncias_enviadas.0.sobre', 'uma doação')
        ->assertJsonPath('conta.conta_suspensa_em', null);
});

test('the demo accounts are not seeded in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    // Run directly: db:seed would stop to ask for confirmation in production.
    app(DatabaseSeeder::class)->run();

    expect(User::count())->toBe(0);
});

test('the demo data includes a moderator outside production', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::where('is_admin', true)->pluck('email')->all())->toBe(['admin@example.com'])
        ->and(Item::count())->toBe(6);
});

test('missing pages and refused pages use the site\'s own error page', function () {
    $this->get('/isto-nao-existe')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404)->has('auth'));

    $this->get(route('items.show', 9999))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));

    $this->actingAs(User::factory()->create())
        ->get(route('admin.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 403));
});

test('requests that expect JSON keep a JSON error', function () {
    $this->getJson('/isto-nao-existe')->assertNotFound()->assertJsonStructure(['message']);
});
