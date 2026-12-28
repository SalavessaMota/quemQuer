<?php

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests and unverified users cannot request a donation', function () {
    $item = Item::factory()->create();

    $this->post(route('interests.store', $item))->assertRedirect(route('login'));
    $this->get(route('interests.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('interests.store', $item))
        ->assertRedirect(route('verification.notice'));

    expect(Interest::count())->toBe(0);
});

test('a user can request an available donation', function () {
    $item = Item::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('items.show', $item))
        ->post(route('interests.store', $item), ['message' => 'Posso ir buscar ao sábado.'])
        ->assertRedirect(route('items.show', $item));

    $interest = Interest::sole();

    expect($interest->user_id)->toBe($user->id)
        ->and($interest->item_id)->toBe($item->id)
        ->and($interest->message)->toBe('Posso ir buscar ao sábado.')
        ->and($interest->status)->toBe(InterestStatus::Pending);
});

test('requesting the same donation twice keeps a single request', function () {
    $item = Item::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('interests.store', $item), ['message' => 'Primeira']);
    $this->actingAs($user)->post(route('interests.store', $item), ['message' => 'Segunda']);

    expect(Interest::count())->toBe(1)
        ->and(Interest::sole()->message)->toBe('Primeira');
});

test('a request cannot be made on your own, reserved or donated items', function () {
    $own = Item::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($own->user)->post(route('interests.store', $own))->assertForbidden();
    $this->actingAs($user)->post(route('interests.store', Item::factory()->reserved()->create()))->assertForbidden();
    $this->actingAs($user)->post(route('interests.store', Item::factory()->donated()->create()))->assertForbidden();

    expect(Interest::count())->toBe(0);
});

test('the request message is limited in length', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('interests.store', Item::factory()->create()), ['message' => str_repeat('a', 501)])
        ->assertSessionHasErrors('message');
});

test('the donor can accept a request, which reserves the donation', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->item->user)
        ->from(route('interests.index'))
        ->patch(route('interests.update', $interest), ['status' => 'aceite'])
        ->assertRedirect(route('interests.index'));

    $interest->refresh();

    expect($interest->status)->toBe(InterestStatus::Accepted)
        ->and($interest->responded_at)->not->toBeNull()
        ->and($interest->item->status)->toBe(ItemStatus::Reserved);
});

test('declining a request leaves the donation available', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->item->user)
        ->patch(route('interests.update', $interest), ['status' => 'recusado'])
        ->assertSessionHasNoErrors();

    expect($interest->refresh()->status)->toBe(InterestStatus::Declined)
        ->and($interest->item->status)->toBe(ItemStatus::Available);
});

test('accepting a request does not bring back an already donated item', function () {
    $interest = Interest::factory()->for(Item::factory()->donated())->create();

    $this->actingAs($interest->item->user)->patch(route('interests.update', $interest), ['status' => 'aceite']);

    expect($interest->item->refresh()->status)->toBe(ItemStatus::Donated);
});

test('only the donor can respond to a request', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->user)->patch(route('interests.update', $interest), ['status' => 'aceite'])->assertForbidden();
    $this->actingAs(User::factory()->create())->patch(route('interests.update', $interest), ['status' => 'aceite'])->assertForbidden();
    $this->patch(route('interests.update', $interest), ['status' => 'aceite']);

    expect($interest->refresh()->status)->toBe(InterestStatus::Pending);
});

test('a request can only be accepted or declined', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->item->user)
        ->patch(route('interests.update', $interest), ['status' => 'pendente'])
        ->assertSessionHasErrors('status');

    $this->actingAs($interest->item->user)
        ->patch(route('interests.update', $interest), ['status' => 'talvez'])
        ->assertSessionHasErrors('status');

    expect($interest->refresh()->status)->toBe(InterestStatus::Pending);
});

test('a request that was already answered cannot be changed', function () {
    $declined = Interest::factory()->declined()->create();
    $accepted = Interest::factory()->for(Item::factory()->reserved())->accepted()->create();

    $this->actingAs($declined->item->user)
        ->from(route('interests.index'))
        ->patch(route('interests.update', $declined), ['status' => 'aceite'])
        ->assertRedirect(route('interests.index'));

    $this->actingAs($accepted->item->user)
        ->from(route('interests.index'))
        ->patch(route('interests.update', $accepted), ['status' => 'recusado'])
        ->assertRedirect(route('interests.index'));

    expect($declined->refresh()->status)->toBe(InterestStatus::Declined)
        ->and($declined->item->status)->toBe(ItemStatus::Available)
        ->and($accepted->refresh()->status)->toBe(InterestStatus::Accepted)
        ->and($accepted->item->status)->toBe(ItemStatus::Reserved);
});

test('the requester can only talk to the donor once the request is accepted, and never gets the contact details', function () {
    $donor = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '912345678']);
    $item = Item::factory()->for($donor)->create();
    $interest = Interest::factory()->for($item)->create();

    $this->actingAs($interest->user)
        ->get(route('items.show', $item))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interest.status.value', 'pendente')
            ->where('interest.conversation', false));

    $interest->update(['status' => InterestStatus::Accepted]);

    $this->actingAs($interest->user)
        ->get(route('items.show', $item))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interest.status.value', 'aceite')
            ->where('interest.conversation', true))
        ->assertDontSee('Santos')
        ->assertDontSee('maria@example.com')
        ->assertDontSee('912345678');
});

test('a declined requester cannot talk to the donor', function () {
    $interest = Interest::factory()->declined()->create();

    $this->actingAs($interest->user)
        ->get(route('items.show', $interest->item))
        ->assertInertia(fn (Assert $page) => $page->where('interest.conversation', false));
});

test('the requests page separates received and sent requests and gates the conversation', function () {
    $donor = User::factory()->create();
    $requester = User::factory()->create(['name' => 'Rui Costa', 'email' => 'rui@example.com', 'phone' => null]);
    $item = Item::factory()->for($donor)->create();

    $pending = Interest::factory()->for($item)->for($requester)->create();
    $accepted = Interest::factory()->for($item)->accepted()->create();
    Interest::factory()->create();

    $this->actingAs($donor)
        ->get(route('interests.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('interests/Index')
            ->has('received', 2)
            ->has('sent', 0)
            ->where('received', function ($received) use ($pending, $accepted) {
                $byId = collect($received)->keyBy('id');

                return $byId[$pending->id]['conversation'] === null
                    && $byId[$pending->id]['requester'] === 'Rui'
                    && $byId[$accepted->id]['conversation'] === ['unread' => 0, 'last' => null];
            })
            ->missing('received.0.contact'))
        ->assertDontSee('rui@example.com')
        ->assertDontSee($accepted->user->email);

    $this->actingAs($requester)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('received', 0)
            ->has('sent', 1)
            ->where('sent.0.conversation', null)
            ->where('sent.0.item.title', $item->title));
});

test('the number of pending requests is shared with every page', function () {
    $donor = User::factory()->create();
    $item = Item::factory()->for($donor)->create();

    Interest::factory()->for($item)->count(2)->create();
    Interest::factory()->for($item)->accepted()->create();
    Interest::factory()->create();

    $this->actingAs($donor)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingInterests', 2));

    $this->app['auth']->forgetGuards();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('pendingInterests', 0));
});

test('a requester can cancel a request that has not been answered', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->user)
        ->from(route('items.show', $interest->item))
        ->delete(route('interests.destroy', $interest))
        ->assertRedirect(route('items.show', $interest->item));

    expect(Interest::count())->toBe(0)
        ->and($interest->item->refresh()->status)->toBe(ItemStatus::Available);
});

test('only the requester can cancel a request, and only while it is pending', function () {
    $pending = Interest::factory()->create();
    $accepted = Interest::factory()->for(Item::factory()->reserved())->accepted()->create();
    $declined = Interest::factory()->declined()->create();

    $this->delete(route('interests.destroy', $pending))->assertRedirect(route('login'));
    $this->actingAs($pending->item->user)->delete(route('interests.destroy', $pending))->assertForbidden();
    $this->actingAs(User::factory()->create())->delete(route('interests.destroy', $pending))->assertForbidden();

    // An answered request stays: the requester gets a message, not an error.
    $this->actingAs($accepted->user)
        ->from(route('interests.index'))
        ->delete(route('interests.destroy', $accepted))
        ->assertRedirect(route('interests.index'));
    $this->actingAs($declined->user)->delete(route('interests.destroy', $declined))->assertRedirect();

    expect(Interest::count())->toBe(3)
        ->and($accepted->refresh()->status)->toBe(InterestStatus::Accepted)
        ->and($accepted->item->status)->toBe(ItemStatus::Reserved);
});

test('answering or cancelling a request that no longer exists leads back to the requests page', function () {
    $interest = Interest::factory()->create();
    $donor = $interest->item->user;
    $requester = $interest->user;
    $url = route('interests.update', $interest);

    $interest->delete();

    $this->actingAs($donor)->patch($url, ['status' => 'aceite'])->assertRedirect(route('interests.index'));
    $this->actingAs($requester)->delete($url)->assertRedirect(route('interests.index'));
});

test('the item page tells the requester which request is theirs', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->user)
        ->get(route('items.show', $interest->item))
        ->assertInertia(fn (Assert $page) => $page->where('interest.id', $interest->id));
});
