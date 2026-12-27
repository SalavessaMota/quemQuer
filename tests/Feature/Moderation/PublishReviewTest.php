<?php

use App\Enums\ReviewStatus;
use App\Http\Requests\Interests\StoreInterestRequest;
use App\Http\Requests\Items\StoreItemRequest;
use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * @return array<string, mixed>
 */
function newDonation(array $overrides = []): array
{
    return [
        'title' => 'Cama de solteiro',
        'description' => 'Estrutura em pinho, em bom estado.',
        'category' => 'moveis',
        'condition' => 'usado',
        'district' => 'lisboa',
        'photos' => [UploadedFile::fake()->image('cama.jpg')],
        'rules' => '1',
        ...$overrides,
    ];
}

function trustedDonor(): User
{
    $user = User::factory()->create();
    Item::factory()->for($user)->create(['created_at' => now()->subWeek()]);

    return $user;
}

test('the first donation of an account waits for review', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('items.store'), newDonation())->assertSessionHasNoErrors();

    $item = Item::sole();

    expect($item->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toBe('Primeiras doações da conta');
});

test('an account with an approved donation publishes directly', function () {
    $user = trustedDonor();

    $this->actingAs($user)->post(route('items.store'), newDonation())->assertSessionHasNoErrors();

    expect($user->items()->latest('id')->first()->review_status)->toBe(ReviewStatus::Approved);
});

test('the number of reviewed first donations is configurable', function () {
    config(['moderation.review_first_items' => 0]);

    $this->actingAs(User::factory()->create())->post(route('items.store'), newDonation());

    expect(Item::sole()->review_status)->toBe(ReviewStatus::Approved);
});

test('a donation with a blocked term waits for review even from a trusted account', function () {
    $user = trustedDonor();

    $this->actingAs($user)->post(route('items.store'), newDonation(['description' => 'Vendo por 20 euros.']));

    $item = $user->items()->latest('id')->first();

    expect($item->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toContain('vendo')->toContain('euros');
});

test('a moderator publishes directly', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('items.store'), newDonation(['title' => 'Arma de brincar']));

    expect(Item::sole()->review_status)->toBe(ReviewStatus::Approved);
});

test('the review state cannot be chosen by the client', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), newDonation(['review_status' => 'aprovado', 'reviewed_at' => now()->toDateTimeString()]));

    expect(Item::sole()->review_status)->toBe(ReviewStatus::Pending)
        ->and(Item::sole()->reviewed_at)->toBeNull();
});

test('editing in a blocked term sends an approved donation back to review', function () {
    $item = Item::factory()->create();
    $item->photos()->create(['path' => 'items/x/a.jpg', 'position' => 1]);

    $this->actingAs($item->user)
        ->post(route('items.update', $item), newDonation(['title' => 'Vendo cama', 'photos' => []]))
        ->assertSessionHasNoErrors();

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toContain('vendo');
});

test('editing a clean approved donation keeps it public', function () {
    $item = Item::factory()->create();
    $item->photos()->create(['path' => 'items/x/a.jpg', 'position' => 1]);

    $this->actingAs($item->user)->post(route('items.update', $item), newDonation(['title' => 'Cama com gavetas', 'photos' => []]));

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved);
});

test('editing a removed donation sends it back to review instead of publishing it', function () {
    $item = Item::factory()->removed()->create();
    $item->photos()->create(['path' => 'items/x/a.jpg', 'position' => 1]);

    $this->actingAs($item->user)->post(route('items.update', $item), newDonation(['photos' => []]));

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Pending);
});

test('donations that are not approved stay out of the public pages', function () {
    Item::factory()->create(['title' => 'Public']);
    Item::factory()->pendingReview()->create(['title' => 'Waiting', 'category' => 'livros']);
    Item::factory()->removed()->create(['title' => 'Removed']);
    Item::factory()->for(User::factory()->create(['suspended_at' => now()]))->create(['title' => 'Suspended donor']);

    $this->get(route('items.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('total', 1)
            ->where('items.0.title', 'Public')
            ->where('categories', fn ($categories) => collect($categories)->sum('count') === 1));

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->has('latest', 1));
});

test('a donation in review or removed is only visible to its donor and to moderators', function (string $state) {
    $item = Item::factory()->{$state}()->create();

    $this->get(route('items.show', $item))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('items.show', $item))->assertNotFound();

    $this->actingAs($item->user)
        ->get(route('items.show', $item))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('item.review.value', $item->review_status->value));

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('items.show', $item))->assertOk();
})->with(['pendingReview', 'removed']);

test('the donations of a suspended account are hidden from everyone else', function () {
    $item = Item::factory()->for(User::factory()->create(['suspended_at' => now()]))->create();

    $this->get(route('items.show', $item))->assertNotFound();
});

test('the removal reason is only sent to the donor and to moderators', function () {
    $item = Item::factory()->removed()->create();

    $this->actingAs($item->user)
        ->get(route('items.mine'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('items.0.review.value', 'removido')
            ->where('items.0.removal_reason', 'Artigo proibido.'));

    $public = Item::factory()->create(['removal_reason' => 'Old note']);

    $this->get(route('items.show', $public))->assertInertia(fn (Assert $page) => $page->missing('item.removal_reason'));
    $this->actingAs(User::factory()->create())
        ->get(route('items.show', $public))
        ->assertInertia(fn (Assert $page) => $page->missing('item.removal_reason'));
});

test('a donation that is not public cannot be requested', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('interests.store', Item::factory()->pendingReview()->create()))->assertForbidden();
    $this->actingAs($user)->post(route('interests.store', Item::factory()->removed()->create()))->assertForbidden();

    expect(Interest::count())->toBe(0);
});

test('an account can only publish so many donations a day, even if it deletes them', function () {
    config(['moderation.daily_items' => 2, 'moderation.review_first_items' => 0]);

    $user = User::factory()->create();

    $this->actingAs($user)->post(route('items.store'), newDonation())->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('items.store'), newDonation())->assertSessionHasNoErrors();

    // Deleting one does not give the slot back.
    $this->actingAs($user)->delete(route('items.destroy', $user->items()->first()));

    $this->actingAs($user)
        ->post(route('items.store'), newDonation())
        ->assertSessionHasErrors(['limit' => 'Podes publicar até 2 doações por dia. Volta a tentar amanhã.']);

    expect($user->items()->count())->toBe(1);

    $this->travel(25)->hours();

    $this->actingAs($user)->post(route('items.store'), newDonation())->assertSessionHasNoErrors();
});

test('a rejected donation does not use up the daily limit', function () {
    config(['moderation.daily_items' => 1]);

    $user = User::factory()->create();

    $this->actingAs($user)->post(route('items.store'), newDonation(['title' => '']))->assertSessionHasErrors('title');

    expect(RateLimiter::attempts(StoreItemRequest::dailyKey($user)))->toBe(0);

    $this->actingAs($user)->post(route('items.store'), newDonation())->assertSessionHasNoErrors();
});

test('an account can only send so many requests a day, even if it cancels them', function () {
    config(['moderation.daily_interests' => 2]);

    $user = User::factory()->create();

    foreach (range(1, 2) as $attempt) {
        $this->actingAs($user)->post(route('interests.store', Item::factory()->create()))->assertSessionHasNoErrors();
    }

    $this->actingAs($user)->delete(route('interests.destroy', $user->interests()->first()));

    $this->actingAs($user)
        ->post(route('interests.store', Item::factory()->create()))
        ->assertSessionHasErrors('message');

    // The refused attempt is counted too: attempts are counted before they are checked.
    expect($user->interests()->count())->toBe(1)
        ->and(RateLimiter::attempts(StoreInterestRequest::dailyKey($user)))->toBe(3);
});

test('an account with a removed or held donation does not publish around it', function (string $state) {
    $user = trustedDonor();
    Item::factory()->for($user)->{$state}()->create();

    $this->actingAs($user)->post(route('items.store'), newDonation());

    $item = $user->items()->latest('id')->first();

    expect($item->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toBe('Conta com doações removidas ou em revisão');
})->with(['removed', 'pendingReview']);

test('adding photos to a public donation sends it back to review', function () {
    $item = Item::factory()->create(['updated_at' => now()->subHour()]);
    $item->photos()->create(['path' => 'items/x/a.jpg', 'position' => 1]);
    $before = $item->updated_at;

    $this->actingAs($item->user)
        ->post(route('items.update', $item), newDonation(['title' => $item->title, 'description' => $item->description]));

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toBe('Fotos novas')
        ->and($item->updated_at->gt($before))->toBeTrue();
});

test('photo changes can be left out of the review', function () {
    config(['moderation.review_photo_changes' => false]);

    $item = Item::factory()->create();
    $item->photos()->create(['path' => 'items/x/a.jpg', 'position' => 1]);

    $this->actingAs($item->user)->post(route('items.update', $item), newDonation());

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved);
});

test('a moderator editing their own donation keeps it public', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $item = Item::factory()->for($admin)->create();
    $item->photos()->create(['path' => 'items/x/a.jpg', 'position' => 1]);

    $this->actingAs($admin)->post(route('items.update', $item), newDonation(['title' => 'Arma de brincar']));

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved);
});

test('the notes for the moderator add up instead of replacing each other', function () {
    $item = Item::factory()->pendingReview()->create(['review_note' => 'Ocultada por denúncias']);
    $item->photos()->create(['path' => 'items/x/a.jpg', 'position' => 1]);

    $this->actingAs($item->user)->post(route('items.update', $item), newDonation(['title' => 'Vendo cama', 'photos' => []]));

    expect($item->refresh()->review_note)->toBe('Ocultada por denúncias | Termos a rever: vendo');
});

test('the locality is screened too', function () {
    $user = trustedDonor();

    $this->actingAs($user)->post(route('items.store'), newDonation(['locality' => 'Vendo em Lisboa']));

    expect($user->items()->latest('id')->first()->review_status)->toBe(ReviewStatus::Pending);
});
