<?php

use App\Enums\InterestStatus;
use App\Enums\ReviewStatus;
use App\Models\BlockedEmail;
use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;
use App\Support\ListingScreener;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
});

function itemWithPublicPhoto(?User $owner = null, array $attributes = []): Item
{
    $item = Item::factory()->for($owner ?? User::factory()->create())->create($attributes);
    $path = UploadedFile::fake()->image('foto.jpg')->store($item->photoDirectory(), 'public');
    $item->photos()->create(['path' => $path, 'position' => 1]);

    return $item;
}

/**
 * @return array<string, mixed>
 */
function editPayload(array $overrides = []): array
{
    return [
        'title' => 'Cama de solteiro',
        'description' => 'Estrutura em pinho.',
        'category' => 'moveis',
        'condition' => 'usado',
        'district' => 'lisboa',
        ...$overrides,
    ];
}

function failingDisk(string $name, string $method): void
{
    $disk = Mockery::mock(Storage::disk($name))->makePartial();
    $disk->shouldReceive($method)->andReturn(false);
    Storage::set($name, $disk);
}

// ---- Moving photos between the public and the private disk

test('a photo that cannot be copied stays where it was', function () {
    $photo = itemWithPublicPhoto()->photos->first();
    failingDisk('local', 'put');

    expect(fn () => $photo->moveTo(ItemPhoto::PRIVATE_DISK))->toThrow(RuntimeException::class);

    expect($photo->refresh()->diskName())->toBe(ItemPhoto::PUBLIC_DISK);
    Storage::disk('public')->assertExists($photo->path);
});

test('a photo that cannot be deleted from the old disk is not recorded as moved', function () {
    $photo = itemWithPublicPhoto()->photos->first();
    failingDisk('public', 'delete');

    expect(fn () => $photo->moveTo(ItemPhoto::PRIVATE_DISK))->toThrow(RuntimeException::class);

    expect($photo->refresh()->diskName())->toBe(ItemPhoto::PUBLIC_DISK);
});

test('a donation is not marked as removed when its photos cannot be hidden', function () {
    $item = itemWithPublicPhoto();
    failingDisk('local', 'put');

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.remove', $item), ['reason' => 'Artigo proibido.'])
        ->assertServerError();

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved)
        ->and(ModerationAction::count())->toBe(0);
});

test('removing again a donation whose photos stayed public finishes hiding them', function () {
    $item = itemWithPublicPhoto(attributes: ['review_status' => 'removido', 'removal_reason' => 'Artigo proibido.']);
    $photo = $item->photos->first();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.remove', $item), ['reason' => 'Outra vez.'])
        ->assertSessionHasNoErrors();

    expect($photo->refresh()->diskName())->toBe(ItemPhoto::PRIVATE_DISK)
        ->and($item->refresh()->removal_reason)->toBe('Artigo proibido.');
    Storage::disk('public')->assertMissing($photo->path);
});

test('a public photo opened through the private route is redirected, and a missing file is a 404', function () {
    $item = itemWithPublicPhoto();
    $photo = $item->photos->first();

    $this->actingAs($item->user)
        ->get(route('items.photos.show', $photo))
        ->assertRedirect(Storage::disk('public')->url($photo->path));

    $photo->forceFill(['disk' => ItemPhoto::PRIVATE_DISK])->save();

    $this->actingAs($item->user)->get(route('items.photos.show', $photo))->assertNotFound();
});

test('approving a donation of a suspended account keeps its photos private', function () {
    $user = User::factory()->create(['suspended_at' => now()]);
    $item = itemWithPublicPhoto($user, ['review_status' => 'em-revisao']);
    $item->hidePhotos();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.approve', $item), ['version' => $item->refresh()->updated_at->toIso8601String()]);

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved)
        ->and($item->photos()->first()->diskName())->toBe(ItemPhoto::PRIVATE_DISK);
});

test('reinstating an account does not republish photos of a donation that was removed and then edited', function () {
    $user = User::factory()->create();
    $edited = itemWithPublicPhoto($user, ['review_status' => 'em-revisao', 'removal_reason' => 'Artigo proibido.']);
    $edited->hidePhotos();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->patch(route('admin.users.suspend', $user), ['reason' => 'Pedia dinheiro.']);
    $this->actingAs($admin)->patch(route('admin.users.reinstate', $user));

    expect($edited->photos()->first()->diskName())->toBe(ItemPhoto::PRIVATE_DISK);
});

// ---- Approval against edits

test('a photo-only change to a held donation invalidates the version the moderator saw', function () {
    $item = itemWithPublicPhoto(attributes: ['review_status' => 'em-revisao', 'updated_at' => now()->subHour()]);
    $version = $item->updated_at->toIso8601String();

    $this->actingAs($item->user)
        ->post(route('items.update', $item), editPayload(['title' => $item->title, 'description' => $item->description, 'photos' => [UploadedFile::fake()->image('nova.jpg')]]))
        ->assertSessionHasNoErrors();

    expect($item->refresh()->updated_at->toIso8601String())->not->toBe($version);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.approve', $item), ['version' => $version]);

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Pending);
});

test('an edit that needs review ends up held even if the donation is approved while it is being saved', function () {
    $item = itemWithPublicPhoto(attributes: ['review_status' => 'em-revisao']);

    // A moderator approves between the moment the donor's request loads the donation and the moment it saves.
    Item::updating(function (Item $saving) {
        DB::table('items')->where('id', $saving->id)->update(['review_status' => 'aprovado']);
    });

    $this->actingAs($item->user)
        ->post(route('items.update', $item), editPayload(['description' => 'Vendo por 20 euros.']))
        ->assertSessionHasNoErrors();

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toContain('vendo');
});

// ---- The account review period

test('after a removal the account is reviewed for a while, even if it deletes the donation', function () {
    config(['moderation.review_after_removal_days' => 30, 'moderation.review_first_items' => 0]);

    $user = User::factory()->create();
    Item::factory()->for($user)->create(['created_at' => now()->subMonth()]);
    $bad = itemWithPublicPhoto($user);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.remove', $bad), ['reason' => 'Artigo proibido.']);

    expect($user->refresh()->isUnderReview())->toBeTrue();

    $this->actingAs($user)->delete(route('items.destroy', $bad));
    $this->actingAs($user)->post(route('items.store'), [...editPayload(), 'photos' => [UploadedFile::fake()->image('a.jpg')], 'rules' => '1']);

    $item = $user->items()->latest('id')->first();

    expect($item->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toBe('Conta em observação depois de uma remoção');

    $this->travel(31)->days();

    $this->actingAs($user)->delete(route('items.destroy', $item));
    $this->actingAs($user)->post(route('items.store'), [...editPayload(), 'photos' => [UploadedFile::fake()->image('b.jpg')], 'rules' => '1']);

    expect($user->items()->latest('id')->first()->review_status)->toBe(ReviewStatus::Approved);
});

test('a donation hidden by reports also puts the account under review', function () {
    config(['moderation.reports_to_hide' => 1]);

    $item = Item::factory()->create();

    $this->actingAs(User::factory()->create(['created_at' => now()->subDays(10)]))
        ->post(route('reports.store'), ['type' => 'item', 'id' => $item->id, 'reason' => 'artigo-proibido']);

    expect($item->user->refresh()->isUnderReview())->toBeTrue();
});

test('the review period is not sent to the pages', function () {
    $user = User::factory()->create(['review_until' => now()->addMonth()]);

    $this->actingAs($user)->get(route('home'))->assertInertia(fn (Assert $page) => $page->missing('auth.user.review_until'));
});

test('the moderator note keeps the newest reason when it gets long', function () {
    $old = implode(' | ', array_map(fn (int $index): string => "Nota antiga número {$index} com algum texto", range(1, 12)));
    $item = itemWithPublicPhoto(attributes: ['review_status' => 'em-revisao', 'review_note' => $old]);

    $this->actingAs($item->user)->post(route('items.update', $item), editPayload(['title' => 'Vendo cama']));
    $this->actingAs($item->user)->post(route('items.update', $item), editPayload(['title' => 'Vendo cama']));

    $note = $item->refresh()->review_note;

    expect(strlen($note))->toBeLessThanOrEqual(490)
        ->and($note)->toEndWith('Termos a rever: vendo')
        ->and(substr_count($note, 'Termos a rever: vendo'))->toBe(1)
        ->and($note)->not->toContain('Nota antiga número 1 ');
});

// ---- Contacts and hidden cases

test('an accepted requester keeps the conversation while the donation is only waiting for review', function () {
    $donor = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com']);
    $item = itemWithPublicPhoto($donor, ['title' => 'Cama de solteiro', 'review_status' => 'em-revisao']);
    $accepted = Interest::factory()->for($item)->accepted()->create();
    $waiting = Interest::factory()->for($item)->create();

    $this->actingAs($accepted->user)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sent.0.item.title', 'Cama de solteiro')
            ->where('sent.0.item.id', null)
            ->where('sent.0.donor', 'Maria')
            ->where('sent.0.conversation', ['unread' => 0, 'last' => null]));

    $this->actingAs($accepted->user)->get(route('conversations.show', $accepted))->assertOk();

    // Someone whose request was not accepted yet sees nothing of it.
    $this->actingAs($waiting->user)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sent.0.item.title', 'Doação indisponível')
            ->where('sent.0.conversation', null));

    $this->actingAs($waiting->user)->get(route('conversations.show', $waiting))->assertNotFound();
});

test('after a removal neither side can open the conversation', function () {
    $item = Item::factory()->removed()->create();
    $interest = Interest::factory()->for($item)->accepted()->create();

    $this->actingAs($item->user)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page->has('received', 1)->where('received.0.conversation', null));

    $this->actingAs($item->user)->get(route('conversations.show', $interest))->assertNotFound();
    $this->actingAs($interest->user)->get(route('conversations.show', $interest))->assertNotFound();

    $this->actingAs($interest->user)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page->where('sent.0.conversation', null)->where('sent.0.item.title', 'Doação indisponível'));
});

test('the data export hides the same cases as the requests page', function () {
    $user = User::factory()->create();
    $removed = Item::factory()->removed()->create(['title' => 'Titulo removido']);
    Interest::factory()->for($removed)->for($user)->create();

    $mine = Item::factory()->for($user)->create();
    Interest::factory()->for($mine)->for(User::factory()->create(['name' => 'Rui Suspenso', 'suspended_at' => now()]))->create(['message' => 'Mensagem de conta suspensa']);
    Interest::factory()->for($mine)->for(User::factory()->create(['name' => 'Ana Ativa']))->create();

    $response = $this->actingAs($user)->get(route('profile.data'));

    $response->assertJsonPath('pedidos_enviados.0.doacao', 'Doação indisponível')
        ->assertJsonCount(1, 'pedidos_recebidos')
        ->assertJsonPath('pedidos_recebidos.0.de', 'Ana');

    expect($response->getContent())
        ->not->toContain('Titulo removido')
        ->not->toContain('Mensagem de conta suspensa');
});

test('requests from suspended accounts are not counted on my donations', function () {
    $item = Item::factory()->create();
    Interest::factory()->for($item)->create();
    Interest::factory()->for($item)->for(User::factory()->create(['suspended_at' => now()]))->create();

    $this->actingAs($item->user)
        ->get(route('items.mine'))
        ->assertInertia(fn (Assert $page) => $page->where('items.0.pending_interests', 1));
});

// ---- Blocked emails

test('blocked emails are stored as a keyed fingerprint and can be unblocked', function () {
    config(['moderation.blocked_email_key' => 'first-key']);

    BlockedEmail::block(' Rui@Example.com ');

    expect(BlockedEmail::sole()->email_hash)->not->toBe(hash('sha256', 'rui@example.com'))
        ->and(BlockedEmail::isBlocked('rui@example.com'))->toBeTrue()
        ->and(BlockedEmail::isBlocked('ana@example.com'))->toBeFalse();

    // Without the key the fingerprint cannot be reproduced.
    config(['moderation.blocked_email_key' => 'another-key']);
    expect(BlockedEmail::isBlocked('rui@example.com'))->toBeFalse();

    config(['moderation.blocked_email_key' => 'first-key']);

    $this->artisan('app:unblock-email', ['email' => 'rui@example.com'])->assertSuccessful();
    $this->artisan('app:unblock-email', ['email' => 'rui@example.com'])->assertFailed();

    expect(BlockedEmail::count())->toBe(0);
});

// ---- Suspended accounts, error pages, panel

test('a suspended account cannot change its profile but can open its own private photos', function () {
    $user = User::factory()->create(['name' => 'Rui', 'suspended_at' => now()]);
    $item = itemWithPublicPhoto($user);
    $item->hidePhotos();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Outro', 'email' => $user->email])
        ->assertStatus(303)
        ->assertRedirect(route('account.suspended'));

    expect($user->refresh()->name)->toBe('Rui');

    $this->actingAs($user)->get(route('items.photos.show', $item->photos()->first()))->assertOk();
});

test('the error page knows who is signed in even when the address has no match', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('items.show', 9999))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('auth.user.id', $user->id)
            ->where('name', config('app.name')));

    $this->app['auth']->forgetGuards();

    $this->get(route('items.show', 9999))
        ->assertInertia(fn (Assert $page) => $page->where('auth.user', null)->where('name', config('app.name')));
});

test('the panel copes with a report about something that was deleted', function () {
    $report = Report::factory()->create();
    Item::query()->whereKey($report->reportable_id)->delete();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->get(route('admin.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('reports', 1)->where('reports.0.item', null)->where('reports.0.user', null));
});

test('approving is refused once another moderator has removed the donation', function () {
    $item = Item::factory()->pendingReview()->create();
    $version = $item->updated_at->toIso8601String();

    // Same second, so the version still matches; only the state differs.
    DB::table('items')->where('id', $item->id)->update(['review_status' => 'removido', 'removal_reason' => 'Artigo proibido.']);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.approve', $item), ['version' => $version]);

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Removed)
        ->and($item->removal_reason)->toBe('Artigo proibido.');
});

test('a spelled-out term is found next to a one-letter word', function () {
    config(['moderation.blocked_terms' => ['cocaina']]);

    expect(app(ListingScreener::class)->flaggedTerms('isto é c o c a i n a pura'))->toBe(['cocaina'])
        ->and(app(ListingScreener::class)->flaggedTerms('tamanhos S M L e XL'))->toBe([]);
});

test('an accepted request on a held donation can still be declined but a pending one cannot be accepted', function () {
    $item = Item::factory()->pendingReview()->create();
    $interest = Interest::factory()->for($item)->create();

    $this->actingAs($item->user)->patch(route('interests.update', $interest), ['status' => 'aceite']);

    expect($interest->refresh()->status)->toBe(InterestStatus::Pending);
});

test('the donor still gets a link to their own donation on the requests page when it is not public', function (string $state) {
    $item = Item::factory()->{$state}()->create(['title' => 'Cama de solteiro']);
    Interest::factory()->for($item)->create();

    $this->actingAs($item->user)
        ->get(route('interests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('received', 1)
            ->where('received.0.item.id', $item->id)
            ->where('received.0.item.title', 'Cama de solteiro'));
})->with(['removed', 'pendingReview']);
