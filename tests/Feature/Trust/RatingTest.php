<?php

use App\Enums\RatingOutcome;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Rating;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot rate', function () {
    $interest = Interest::factory()->accepted()->create();

    $this->post(route('ratings.store', $interest), ['outcome' => 'correu-bem'])->assertRedirect(route('login'));

    expect(Rating::count())->toBe(0);
});

test('both sides of an accepted request can say how it went', function () {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;
    $requester = $interest->user;

    $this->actingAs($donor)->post(route('ratings.store', $interest), ['outcome' => 'nao-apareceu'])->assertRedirect();
    $this->actingAs($requester)->post(route('ratings.store', $interest), ['outcome' => 'correu-bem'])->assertRedirect();

    expect(Rating::count())->toBe(2)
        ->and(Rating::query()->where('user_id', $donor->id)->sole()->rated_id)->toBe($requester->id)
        ->and(Rating::query()->where('user_id', $requester->id)->sole()->rated_id)->toBe($donor->id)
        ->and($requester->reputation())->toBe(['good' => 0, 'no_show' => 1])
        ->and($donor->reputation())->toBe(['good' => 1, 'no_show' => 0]);
});

test('rating again replaces the earlier answer', function () {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;

    $this->actingAs($donor)->post(route('ratings.store', $interest), ['outcome' => 'nao-apareceu']);
    $this->actingAs($donor)->post(route('ratings.store', $interest), ['outcome' => 'correu-bem']);

    expect(Rating::sole()->outcome)->toBe(RatingOutcome::Good)
        ->and($interest->user->reputation())->toBe(['good' => 1, 'no_show' => 0]);
});

test('a request that was not accepted cannot be rated', function (string $state) {
    $interest = $state === 'pending' ? Interest::factory()->create() : Interest::factory()->declined()->create();

    $this->actingAs($interest->item->user)->post(route('ratings.store', $interest), ['outcome' => 'correu-bem'])->assertForbidden();
    $this->actingAs($interest->user)->post(route('ratings.store', $interest), ['outcome' => 'correu-bem'])->assertForbidden();

    expect(Rating::count())->toBe(0);
})->with(['pending', 'declined']);

test('someone outside the request cannot rate it', function () {
    $interest = Interest::factory()->accepted()->create();

    $this->actingAs(User::factory()->create())->post(route('ratings.store', $interest), ['outcome' => 'correu-bem'])->assertForbidden();

    expect(Rating::count())->toBe(0);
});

test('the outcome must be one of the known answers', function () {
    $interest = Interest::factory()->accepted()->create();

    $this->actingAs($interest->user)->post(route('ratings.store', $interest), ['outcome' => 'excelente'])->assertSessionHasErrors('outcome');
    $this->actingAs($interest->user)->post(route('ratings.store', $interest), [])->assertSessionHasErrors('outcome');

    expect(Rating::count())->toBe(0);
});

test('the requests page shows the requester reputation and the own answer only', function () {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;
    $requester = $interest->user;

    Rating::factory()->create(['rated_id' => $requester->id, 'outcome' => RatingOutcome::Good]);
    Rating::factory()->create(['rated_id' => $requester->id, 'outcome' => RatingOutcome::NoShow]);
    Rating::factory()->create(['rated_id' => $requester->id, 'outcome' => RatingOutcome::Bad]);
    Rating::factory()->create(['interest_id' => $interest->id, 'user_id' => $requester->id, 'rated_id' => $donor->id, 'outcome' => RatingOutcome::Bad]);

    $this->actingAs($donor)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('received.0.reputation', ['good' => 1, 'no_show' => 1])
            // What the other side answered about the donor is never sent to the donor.
            ->where('received.0.my_rating', null)
            ->has('ratingOutcomes', 3));

    $this->actingAs($requester)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sent.0.my_rating.value', 'correu-mal')
            ->missing('sent.0.reputation'));
});

test('the donation page shows how handovers with the donor went', function () {
    $item = Item::factory()->create();
    Rating::factory()->count(2)->create(['rated_id' => $item->user_id]);

    $this->get(route('items.show', $item))
        ->assertInertia(fn (Assert $page) => $page->where('donorReputation', ['good' => 2, 'no_show' => 0]));
});

test('deleting the donation or the request does not erase its ratings', function () {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;
    $requester = $interest->user;

    $this->actingAs($requester)->post(route('ratings.store', $interest), ['outcome' => 'nao-apareceu']);
    $this->actingAs($donor)->post(route('ratings.store', $interest), ['outcome' => 'correu-bem']);

    // A donation with a recently accepted request cannot be deleted; later it can.
    $this->travel(31)->days();
    $this->actingAs($donor)->delete(route('items.destroy', $interest->item))->assertRedirect();

    expect(Item::count())->toBe(0)
        ->and(Interest::count())->toBe(0)
        ->and(Rating::query()->whereNull('interest_id')->count())->toBe(2)
        ->and($donor->reputation())->toBe(['good' => 0, 'no_show' => 1])
        ->and($requester->reputation())->toBe(['good' => 1, 'no_show' => 0]);
});

test('a person who rates several handovers counts once and suspended accounts do not count', function () {
    $rated = User::factory()->create();
    $fan = User::factory()->create();
    $suspended = User::factory()->create(['suspended_at' => now()]);

    Rating::factory()->count(3)->create(['user_id' => $fan->id, 'rated_id' => $rated->id]);
    Rating::factory()->create(['rated_id' => $rated->id]);
    Rating::factory()->create(['user_id' => $suspended->id, 'rated_id' => $rated->id, 'outcome' => RatingOutcome::NoShow]);

    expect($rated->reputation())->toBe(['good' => 2, 'no_show' => 0])
        ->and(User::reputations([$rated->id, $fan->id]))->toBe([
            $rated->id => ['good' => 2, 'no_show' => 0],
            $fan->id => ['good' => 0, 'no_show' => 0],
        ]);
});

test('a block is not a way to escape a rating', function (bool $donorBlocks) {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;
    $requester = $interest->user;

    $donorBlocks
        ? $donor->blockedUsers()->attach($requester->id, ['created_at' => now()])
        : $requester->blockedUsers()->attach($donor->id, ['created_at' => now()]);

    $this->actingAs($donor)->post(route('ratings.store', $interest), ['outcome' => 'nao-apareceu'])->assertRedirect();

    expect($requester->reputation())->toBe(['good' => 0, 'no_show' => 1]);
})->with([true, false]);

test('unverified and suspended accounts cannot rate or block', function () {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;

    $donor->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($donor)->post(route('ratings.store', $interest), ['outcome' => 'correu-bem'])->assertRedirect(route('verification.notice'));
    $this->actingAs($donor)->post(route('blocks.store', $interest->user))->assertRedirect(route('verification.notice'));

    $donor->forceFill(['email_verified_at' => now(), 'suspended_at' => now()])->save();
    $this->actingAs($donor)->post(route('ratings.store', $interest), ['outcome' => 'correu-bem'])->assertRedirect(route('account.suspended'));
    $this->actingAs($donor)->post(route('blocks.store', $interest->user))->assertRedirect(route('account.suspended'));
    $this->actingAs($donor)->delete(route('blocks.destroy', $interest->user))->assertRedirect(route('account.suspended'));

    expect(Rating::count())->toBe(0)->and($donor->blockedUsers()->count())->toBe(0);
});

test('rating a request that no longer exists says so', function () {
    $this->actingAs(User::factory()->create())->post(route('ratings.store', 999), ['outcome' => 'correu-bem'])
        ->assertRedirect(route('interests.index'));
});

test('ratings are deleted with the account of either side', function () {
    $given = Rating::factory()->create();
    $received = Rating::factory()->create();

    $given->user->delete();
    User::findOrFail($received->rated_id)->delete();

    expect(Rating::count())->toBe(0);
});
