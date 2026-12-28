<?php

use App\Enums\ItemStatus;
use App\Enums\MessageKind;
use App\Http\Controllers\ConversationController;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

function acceptedRequest(array $donor = [], array $requester = []): Interest
{
    return Interest::factory()->accepted()
        ->for(Item::factory()->for(User::factory()->create($donor)))
        ->for(User::factory()->create($requester))
        ->create();
}

test('guests cannot open or write in a conversation', function () {
    $interest = acceptedRequest();

    $this->get(route('conversations.show', $interest))->assertRedirect(route('login'));
    $this->post(route('messages.store', $interest), ['body' => 'Olá'])->assertRedirect(route('login'));
    $this->post(route('conversations.phone', $interest))->assertRedirect(route('login'));

    expect(Message::count())->toBe(0);
});

test('unverified and suspended accounts cannot use a conversation', function () {
    $interest = acceptedRequest();
    $donor = $interest->item->user;

    $donor->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($donor)->get(route('conversations.show', $interest))->assertRedirect(route('verification.notice'));
    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Olá'])->assertRedirect(route('verification.notice'));

    $donor->forceFill(['email_verified_at' => now(), 'suspended_at' => now()])->save();
    $this->actingAs($donor)->get(route('conversations.show', $interest))->assertRedirect(route('account.suspended'));
    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Olá'])->assertRedirect(route('account.suspended'));

    // The other side loses the conversation with a suspended account.
    $this->actingAs($interest->user)->get(route('conversations.show', $interest))->assertNotFound();

    expect(Message::count())->toBe(0);
});

test('only the two sides of an accepted request have a conversation', function (string $state) {
    $interest = match ($state) {
        'pending' => Interest::factory()->create(),
        'declined' => Interest::factory()->declined()->create(),
        default => acceptedRequest(),
    };

    $people = $state === 'outsider'
        ? [User::factory()->create(), User::factory()->create(['is_admin' => true])]
        : [$interest->item->user, $interest->user];

    foreach ($people as $person) {
        $this->actingAs($person)->get(route('conversations.show', $interest))->assertNotFound();
        $this->actingAs($person)->post(route('messages.store', $interest), ['body' => 'Olá'])->assertNotFound();
        $this->actingAs($person)->post(route('conversations.phone', $interest))->assertNotFound();
    }

    expect(Message::count())->toBe(0);
})->with(['pending', 'declined', 'outsider']);

test('the two sides exchange messages and never see each other\'s contact details', function () {
    $interest = acceptedRequest(
        ['name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '912345678'],
        ['name' => 'Rui Costa', 'email' => 'rui@example.com', 'phone' => '961112233'],
    );
    $donor = $interest->item->user;
    $requester = $interest->user;

    $this->actingAs($donor)->from(route('conversations.show', $interest))
        ->post(route('messages.store', $interest), ['body' => "  Olá Rui!\nQuando vens buscar?  "])
        ->assertRedirect(route('conversations.show', $interest));

    $this->actingAs($requester)->post(route('messages.store', $interest), ['body' => 'Sábado de manhã.'])->assertSessionHasNoErrors();

    expect(Message::count())->toBe(2)
        ->and(Message::query()->oldest('id')->first()->body)->toBe("Olá Rui!\nQuando vens buscar?");

    $this->actingAs($requester)->get(route('conversations.show', $interest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('interests/Conversation')
            ->where('other', ['id' => $donor->id, 'name' => 'Maria', 'role' => 'doa este item'])
            ->where('isDonor', false)
            ->where('open', true)
            ->has('messages', 2)
            ->where('messages.0.mine', false)
            ->where('messages.0.author', 'Maria')
            ->where('messages.0.body', "Olá Rui!\nQuando vens buscar?")
            ->where('messages.0.phone', null)
            ->where('messages.1.mine', true)
            ->where('messages.1.read', false))
        ->assertDontSee('Santos')
        ->assertDontSee('maria@example.com')
        ->assertDontSee('912345678');

    $this->actingAs($donor)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page
            ->where('other.role', 'pediu esta doação')
            ->where('isDonor', true)
            // The requester opened the conversation above, so the donor's message was read.
            ->where('messages.0.read', true))
        ->assertDontSee('rui@example.com')
        ->assertDontSee('961112233');
});

test('opening the conversation marks only the other person\'s messages as read', function () {
    $interest = acceptedRequest();
    $fromDonor = Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->item->user_id]);
    $fromRequester = Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->user_id]);
    $elsewhere = Message::factory()->create();

    $this->actingAs($interest->user)->get(route('conversations.show', $interest))->assertOk();

    expect($fromDonor->refresh()->read_at)->not->toBeNull()
        ->and($fromRequester->refresh()->read_at)->toBeNull()
        ->and($elsewhere->refresh()->read_at)->toBeNull();
});

test('a message must have text and fit the limit', function () {
    $interest = acceptedRequest();

    foreach ([[], ['body' => ''], ['body' => "  \n "], ['body' => str_repeat('a', 1001)], ['body' => ['x']]] as $payload) {
        $this->actingAs($interest->user)->post(route('messages.store', $interest), $payload)->assertSessionHasErrors('body');
    }

    $this->actingAs($interest->user)->post(route('messages.store', $interest), ['body' => str_repeat('a', 1000)])->assertSessionHasNoErrors();

    expect(Message::count())->toBe(1);
});

test('only so many messages can be sent in an hour', function () {
    config(['moderation.hourly_messages' => 2]);
    $interest = acceptedRequest();
    $user = $interest->user;

    $this->actingAs($user)->post(route('messages.store', $interest), ['body' => 'Um']);
    $this->actingAs($user)->post(route('messages.store', $interest), ['body' => 'Dois']);
    $this->actingAs($user)->post(route('messages.store', $interest), ['body' => 'Três'])->assertSessionHasErrors('body');

    // Invalid messages do not use up the allowance, and the other person has their own.
    expect(Message::count())->toBe(2)
        ->and(RateLimiter::attempts(ConversationController::hourlyKey($user)))->toBe(3);

    $this->actingAs($interest->item->user)->post(route('messages.store', $interest), ['body' => 'Olá'])->assertSessionHasNoErrors();
    $this->actingAs($interest->item->user)->post(route('messages.store', $interest), ['body' => ''])->assertSessionHasErrors('body');

    expect(RateLimiter::attempts(ConversationController::hourlyKey($interest->item->user)))->toBe(1);
});

test('a message about money or codes carries a warning for the person who reads it', function (string $body, bool $flagged) {
    $interest = acceptedRequest();

    $this->actingAs($interest->item->user)->post(route('messages.store', $interest), ['body' => $body]);

    expect(Message::sole()->flagged)->toBe($flagged);

    $this->actingAs($interest->user)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('messages.0.warning', $flagged));

    // The author is not told.
    $this->actingAs($interest->item->user)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('messages.0.warning', false));
})->with([
    ['Só tens de pagar os portes por MB Way.', true],
    ['Manda-me o c0d1go que recebeste por SMS', true],
    ['São 20 euros de sinal', true],
    ['Posso ir buscar no sábado às 10h?', false],
    ['Qual é o código postal da tua rua?', false],
    ['Diz-me o código-postal e transfere 5 para o IBAN', true],
    ['Fico perto do mercado de Benfica.', false],
]);

test('the phone is shown only after its owner shares it, once', function () {
    $interest = acceptedRequest(['phone' => '912345678'], ['phone' => null]);
    $donor = $interest->item->user;
    $requester = $interest->user;

    $this->actingAs($requester)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('canSharePhone', true)->where('hasPhone', false))
        ->assertDontSee('912345678');

    // Someone without a phone in the profile has nothing to share.
    $this->actingAs($requester)->post(route('conversations.phone', $interest))->assertRedirect();
    expect(Message::count())->toBe(0);

    $this->actingAs($donor)->post(route('conversations.phone', $interest))->assertRedirect();
    $this->actingAs($donor)->post(route('conversations.phone', $interest))->assertRedirect();

    expect(Message::count())->toBe(1)
        ->and(Message::sole()->kind)->toBe(MessageKind::Phone)
        ->and(Message::sole()->body)->toBe('912345678');

    $this->actingAs($donor)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('canSharePhone', false)->where('hasPhone', true));

    $this->actingAs($requester)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.kind', 'phone')
            ->where('messages.0.body', null)
            ->where('messages.0.phone', '912345678'));

    // A new number is not handed to people who were given the old one.
    $donor->forceFill(['phone' => '930000000'])->save();

    $this->actingAs($requester)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('messages.0.phone', null))
        ->assertDontSee('912345678')
        ->assertDontSee('930000000');

    $this->actingAs($donor)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('canSharePhone', true));

    $this->actingAs($donor)->post(route('conversations.phone', $interest));

    $this->actingAs($requester)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('messages.0.phone', null)->where('messages.1.phone', '930000000'));

    // Taking the number out of the profile takes it out of the conversation.
    $donor->forceFill(['phone' => null])->save();

    $this->actingAs($requester)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('messages.0.phone', null)->where('messages.1.phone', null))
        ->assertDontSee('930000000');

    // Nothing of it is kept, so putting the same number back does not show it again without a new share.
    expect(Message::query()->whereNotNull('body')->count())->toBe(0);

    $donor->forceFill(['phone' => '930000000'])->save();

    $this->actingAs($requester)->get(route('conversations.show', $interest))->assertDontSee('930000000');
    $this->actingAs($donor)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page->where('canSharePhone', true));
});

test('a conversation closes when the item is handed over but stays readable', function () {
    $interest = acceptedRequest(['phone' => '912345678']);
    Message::factory()->create(['interest_id' => $interest->id, 'body' => 'Até sábado!']);
    $interest->item->update(['status' => ItemStatus::Donated]);

    $this->actingAs($interest->user)->get(route('conversations.show', $interest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('open', false)
            ->where('canSharePhone', false)
            ->where('messages.0.body', 'Até sábado!'));

    $this->actingAs($interest->user)->post(route('messages.store', $interest), ['body' => 'Mais uma'])->assertRedirect();
    $this->actingAs($interest->item->user)->post(route('conversations.phone', $interest))->assertRedirect();

    expect(Message::count())->toBe(1);
});

test('the requests page shows the unread count and the last message', function () {
    $interest = acceptedRequest(['name' => 'Maria Santos', 'phone' => '912345678'], ['name' => 'Rui Costa']);
    $donor = $interest->item->user;
    $requester = $interest->user;

    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $donor->id, 'body' => 'Primeira']);
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $donor->id, 'body' => "Fico  em\nBenfica. ".str_repeat('texto ', 30)]);

    $this->actingAs($requester)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('sent.0.conversation.unread', 2)
            ->where('sent.0.conversation.last', fn (string $last) => str_starts_with($last, 'Maria: "Fico em Benfica. texto') && str_ends_with($last, '"') && mb_strlen($last) <= 92)
            ->where('unreadMessages', 2));

    $this->actingAs($donor)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('received.0.conversation.unread', 0)
            ->where('received.0.conversation.last', fn (string $last) => str_starts_with($last, 'Tu: "Fico em Benfica.'))
            ->where('unreadMessages', 0));

    $this->actingAs($donor)->post(route('conversations.phone', $interest));

    $this->actingAs($requester)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page->where('sent.0.conversation.last', 'Maria: partilhou o telefone'));

    $this->actingAs($donor)->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page->where('received.0.conversation.last', 'Tu: partilhaste o telefone'));
});

test('unread messages of conversations that can no longer be opened are not counted', function (Closure $hide) {
    $interest = acceptedRequest();
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->item->user_id]);

    $this->actingAs($interest->user)->get(route('about'))->assertInertia(fn (Assert $page) => $page->where('unreadMessages', 1));

    $hide($interest);

    $this->actingAs($interest->user->refresh())->get(route('about'))->assertInertia(fn (Assert $page) => $page->where('unreadMessages', 0));
})->with([
    'blocked' => [fn (Interest $interest) => $interest->item->user->blockedUsers()->attach($interest->user_id, ['created_at' => now()])],
    'donation removed' => [fn (Interest $interest) => $interest->item->forceFill(['review_status' => 'removido'])->save()],
    'author suspended' => [fn (Interest $interest) => $interest->item->user->forceFill(['suspended_at' => now()])->save()],
]);

test('blocking from the conversation leads back to the requests page, not to a missing page', function () {
    $interest = acceptedRequest();

    $this->actingAs($interest->user)->from(route('conversations.show', $interest))
        ->post(route('blocks.store', $interest->item->user))
        ->assertRedirect(route('interests.index'));

    $this->actingAs($interest->user)->get(route('interests.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('sent.0.conversation', null)->where('sent.0.status.value', 'aceite'));
});

test('times are shown in the site\'s own time, not in UTC', function () {
    $this->travelTo('2026-07-10 23:30:00');

    $interest = acceptedRequest();
    Message::factory()->create(['interest_id' => $interest->id, 'created_at' => '2026-07-10 22:15:00']);
    Message::factory()->create(['interest_id' => $interest->id, 'created_at' => '2026-07-09 09:05:00']);

    // Lisbon is one hour ahead of UTC in summer, so it is already the 11th there.
    $this->actingAs($interest->item->user)->get(route('conversations.show', $interest))
        ->assertInertia(fn (Assert $page) => $page
            ->where('messages.0.time', fn (string $time) => str_contains($time, '23:15') && str_starts_with($time, '10 '))
            ->where('messages.1.time', fn (string $time) => str_contains($time, '10:05') && str_starts_with($time, '9 ')));
});

test('messages are deleted with the request and with the account', function () {
    $interest = acceptedRequest();
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->item->user_id]);
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->user_id]);
    $other = Message::factory()->create();

    $interest->user->delete();

    expect(Message::query()->pluck('id')->all())->toBe([$other->id]);

    $other->interest->delete();

    expect(Message::count())->toBe(0);
});

test('the data export has the messages the user wrote, not the ones received', function () {
    $interest = acceptedRequest(['phone' => '912345678']);
    $donor = $interest->item->user;
    $interest->item->update(['title' => 'Cama de solteiro']);

    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $donor->id, 'body' => 'Escrita por mim']);
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->user_id, 'body' => 'Escrita pelo outro']);
    $this->actingAs($donor)->post(route('conversations.phone', $interest));

    $response = $this->actingAs($donor)->get(route('profile.data'));

    $response->assertOk()
        ->assertJsonCount(2, 'mensagens_enviadas')
        ->assertJsonPath('mensagens_enviadas.0.doacao', 'Cama de solteiro')
        ->assertJsonPath('mensagens_enviadas.0.texto', 'Escrita por mim')
        ->assertJsonPath('mensagens_enviadas.1.texto', 'Partilhaste o teu telefone: 912345678');

    expect($response->getContent())->not->toContain('Escrita pelo outro');

    // The requester's export hides the title in the same cases as the requests page.
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->user_id, 'body' => 'Do requerente']);
    $interest->item->forceFill(['review_status' => 'removido'])->save();

    $this->actingAs($interest->user)->get(route('profile.data'))
        ->assertJsonPath('mensagens_enviadas.0.doacao', 'Doação indisponível');
    $this->actingAs($donor)->get(route('profile.data'))
        ->assertJsonPath('mensagens_enviadas.0.doacao', 'Cama de solteiro');
});
