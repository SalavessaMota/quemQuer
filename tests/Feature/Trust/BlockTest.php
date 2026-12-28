<?php

use App\Enums\InterestStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

function blockBetween(User $blocker, User $blocked): void
{
    $blocker->blockedUsers()->attach($blocked->id, ['created_at' => now()]);
}

test('guests cannot block or unblock', function () {
    $user = User::factory()->create();

    $this->post(route('blocks.store', $user))->assertRedirect(route('login'));
    $this->delete(route('blocks.destroy', $user))->assertRedirect(route('login'));
});

test('only someone met through a request can be blocked', function () {
    $me = User::factory()->create();
    $stranger = User::factory()->create();

    $this->actingAs($me)->post(route('blocks.store', $stranger))->assertNotFound();
    $this->actingAs($me)->post(route('blocks.store', $me))->assertForbidden();

    expect(DB::table('blocks')->count())->toBe(0);
});

test('a donor can block a requester and the open request is declined', function () {
    $interest = Interest::factory()->create();
    $accepted = Interest::factory()->for($interest->user)->for(Item::factory()->for($interest->item->user))->accepted()->create();
    $unrelated = Interest::factory()->create();
    $donor = $interest->item->user;

    $this->actingAs($donor)->post(route('blocks.store', $interest->user))->assertRedirect();
    $this->actingAs($donor)->post(route('blocks.store', $interest->user))->assertRedirect();

    expect(DB::table('blocks')->count())->toBe(1)
        ->and($donor->hasBlockWith($interest->user))->toBeTrue()
        ->and($interest->user->hasBlockWith($donor))->toBeTrue()
        ->and($interest->refresh()->status)->toBe(InterestStatus::Declined)
        ->and($accepted->refresh()->status)->toBe(InterestStatus::Accepted)
        ->and($unrelated->refresh()->status)->toBe(InterestStatus::Pending);
});

test('a requester can block a donor', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->user)->post(route('blocks.store', $interest->item->user))->assertRedirect();

    // The request is kept, so the donor can still be reported from it.
    expect($interest->user->blockedUsers()->pluck('users.id')->all())->toBe([$interest->item->user_id])
        ->and($interest->refresh()->status)->toBe(InterestStatus::Declined);

    $this->actingAs($interest->user)->post(route('blocks.store', $interest->item->user))->assertRedirect();
});

test('a block hides donations both ways', function (bool $viewerBlocked) {
    $viewer = User::factory()->create();
    $donor = User::factory()->create();
    $hidden = Item::factory()->for($donor)->create(['title' => 'Hidden one']);
    Item::factory()->create(['title' => 'Visible one']);

    $viewerBlocked ? blockBetween($donor, $viewer) : blockBetween($viewer, $donor);

    $this->actingAs($viewer)->get(route('items.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('total', 1)
            ->where('items.0.title', 'Visible one')
            ->where('categories', fn ($categories) => collect($categories)->sum('count') === 1));

    $this->actingAs($viewer)->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->has('latest', 1)->where('latest.0.title', 'Visible one'));

    $this->actingAs($viewer)->get(route('items.show', $hidden))->assertNotFound();
    $this->actingAs($viewer)->post(route('interests.store', $hidden))->assertForbidden();

    expect(Interest::count())->toBe(0);
})->with([
    'the viewer blocked the donor' => [false],
    'the donor blocked the viewer' => [true],
]);

test('guests and moderators still see a donation of someone with blocks', function () {
    $item = Item::factory()->create();
    $admin = User::factory()->create(['is_admin' => true]);
    blockBetween($item->user, $admin);

    $this->get(route('items.show', $item))->assertOk();
    $this->actingAs($admin)->get(route('items.show', $item))->assertOk();
});

test('a request from a blocked person cannot be accepted', function () {
    $interest = Interest::factory()->create();
    blockBetween($interest->user, $interest->item->user);

    $this->actingAs($interest->item->user)->patch(route('interests.update', $interest), ['status' => 'aceite']);

    expect($interest->refresh()->status)->toBe(InterestStatus::Pending);
});

test('the conversation is gone for both sides once there is a block', function () {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;
    blockBetween($donor, $interest->user);

    $this->actingAs($donor)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('received.0.conversation', null)
            ->where('received.0.blocked', true));

    // The blocked person loses it too, and is not told who blocked.
    $this->actingAs($interest->user)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sent.0.conversation', null)
            // No link to a page that would answer 404.
            ->where('sent.0.item.id', null)
            ->where('sent.0.blocked', false));

    // Nor on the donation page, which a moderator can still open.
    $interest->user->forceFill(['is_admin' => true])->save();

    $this->actingAs($interest->user)->get(route('items.show', $interest->item))
        ->assertInertia(fn (Assert $page) => $page->where('interest.conversation', false));

    $this->actingAs($donor)->get(route('conversations.show', $interest))->assertNotFound();
    $this->actingAs($interest->user)->get(route('conversations.show', $interest))->assertNotFound();
    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Olá'])->assertNotFound();
});

test('a block can be undone and is listed in the profile', function () {
    $me = User::factory()->create();
    $other = User::factory()->create(['name' => 'Rui Costa']);
    blockBetween($me, $other);

    $this->actingAs($me)->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('blocked', 1)
            ->where('blocked.0', ['id' => $other->id, 'name' => 'Rui']));

    // Someone else's block is not mine to remove.
    $this->actingAs($other)->delete(route('blocks.destroy', $me))->assertRedirect();
    expect($me->hasBlockWith($other))->toBeTrue();

    $this->actingAs($me)->delete(route('blocks.destroy', $other))->assertRedirect();
    expect($me->hasBlockWith($other))->toBeFalse();

    // An id that does not exist answers the same way, so accounts cannot be counted.
    $this->actingAs($me)->delete(route('blocks.destroy', 999999))->assertRedirect();
    // Too long to be an id: refused by the router instead of failing as a server error.
    $this->actingAs($me)->delete('/bloqueios/99999999999999999999')->assertStatus(405);
});

test('blocks are deleted with the account', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    blockBetween($me, $other);
    blockBetween($other, $me);

    $me->delete();

    expect(DB::table('blocks')->count())->toBe(0);
});
