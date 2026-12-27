<?php

use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use App\Notifications\DonationRemovedMail;
use App\Notifications\InterestAcceptedMail;
use App\Notifications\NewInterestMail;
use App\Notifications\PlatformMail;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

test('the donor is emailed about a new request, once', function () {
    $item = Item::factory()->create(['title' => 'Cama de solteiro']);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('interests.store', $item), ['message' => 'Posso ir buscar.']);
    $this->actingAs($user)->post(route('interests.store', $item), ['message' => 'Outra vez.']);

    Notification::assertSentToTimes($item->user, NewInterestMail::class, 1);
    Notification::assertNotSentTo($user, NewInterestMail::class);
});

test('the requester is emailed when the request is accepted, not when it is declined', function () {
    $accepted = Interest::factory()->create();
    $declined = Interest::factory()->create();

    $this->actingAs($accepted->item->user)->patch(route('interests.update', $accepted), ['status' => 'aceite']);
    $this->actingAs($declined->item->user)->patch(route('interests.update', $declined), ['status' => 'recusado']);

    Notification::assertSentToTimes($accepted->user, InterestAcceptedMail::class, 1);
    Notification::assertNotSentTo($declined->user, InterestAcceptedMail::class);
});

test('the donor is emailed when a moderator removes the donation', function () {
    $item = Item::factory()->create();

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.items.remove', $item), ['reason' => 'É um artigo proibido.']);

    Notification::assertSentToTimes($item->user, DonationRemovedMail::class, 1);
});

test('a removal is emailed even to someone who turned the other emails off', function () {
    $donor = User::factory()->create(['email_notifications' => false]);
    $item = Item::factory()->for($donor)->create(['removal_reason' => 'Artigo proibido.']);

    PlatformMail::deliver($donor, new DonationRemovedMail($item));
    PlatformMail::deliver(User::factory()->unverified()->create(), new DonationRemovedMail($item));

    Notification::assertSentToTimes($donor, DonationRemovedMail::class, 1);
    Notification::assertCount(1);

    $mail = (new DonationRemovedMail($item))->toMail($donor);

    expect(view($mail->view['html'], $mail->viewData)->render())
        ->toContain('Este aviso é sempre enviado')->not->toContain(route('profile.edit'))
        ->and(view($mail->view['text'], $mail->viewData)->render())
        ->toContain('Este aviso é sempre enviado')->not->toContain(route('profile.edit'));
});

test('no email goes to someone who turned them off, is unverified or suspended', function (array $state) {
    $donor = User::factory()->create($state);
    $item = Item::factory()->for($donor)->create();

    PlatformMail::deliver($donor, new NewInterestMail(Interest::factory()->for($item)->create()));

    Notification::assertNothingSent();
})->with([
    'turned off' => [['email_notifications' => false]],
    'unverified' => [['email_verified_at' => null]],
    'suspended' => [['suspended_at' => '2026-01-01 10:00:00']],
]);

test('a mail failure is reported and does not break the request', function () {
    Exceptions::fake();
    Notification::shouldReceive('send')->andThrow(new RuntimeException('smtp down'));

    $item = Item::factory()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('items.show', $item))
        ->post(route('interests.store', $item))
        ->assertRedirect(route('items.show', $item));

    expect(Interest::count())->toBe(1);
    Exceptions::assertReported(RuntimeException::class);
});

test('the emails are in portuguese and carry no contact details', function () {
    $donor = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '912345678']);
    $requester = User::factory()->create(['name' => 'Rui Costa', 'email' => 'rui@example.com', 'phone' => '961112233']);
    $item = Item::factory()->for($donor)->create(['title' => 'Cama <b>de</b> solteiro', 'removal_reason' => 'Artigo proibido.']);
    $interest = Interest::factory()->for($item)->for($requester)->create(['message' => 'Posso ir buscar.']);

    $new = (new NewInterestMail($interest))->toMail($donor);
    $accepted = (new InterestAcceptedMail($interest))->toMail($requester);
    $removed = (new DonationRemovedMail($item))->toMail($donor);

    expect($new->subject)->toBe('Tens um novo pedido para «Cama <b>de</b> solteiro»')
        ->and($accepted->subject)->toBe('O teu pedido para «Cama <b>de</b> solteiro» foi aceite')
        ->and($removed->subject)->toBe('A tua doação «Cama <b>de</b> solteiro» foi removida');

    foreach ([$new, $accepted, $removed] as $mail) {
        $html = view($mail->view['html'], $mail->viewData)->render();
        $text = view($mail->view['text'], $mail->viewData)->render();

        expect($html)->toContain('role="presentation"')
            ->not->toContain('Posso ir buscar.')
            ->toContain('Cama &lt;b&gt;de&lt;/b&gt; solteiro')
            ->not->toContain('<b>de</b>')
            ->not->toContain('Costa')->not->toContain('Santos')
            ->not->toContain('example.com')->not->toContain('912345678')->not->toContain('961112233')
            ->toContain('<!--[if mso]>')
            // The plain text part is not HTML, so nothing is escaped in it.
            ->and($text)->toContain('Cama <b>de</b> solteiro')
            ->not->toContain('example.com')->not->toContain('912345678')->not->toContain('961112233');
    }

    expect(view($new->view['html'], $new->viewData)->render())->toContain('Rui enviou um pedido')->toContain(route('profile.edit'))
        ->and(view($accepted->view['html'], $accepted->viewData)->render())->toContain('Maria aceitou o teu pedido')->toContain(route('interests.index'))
        ->and(view($removed->view['html'], $removed->viewData)->render())->toContain('Artigo proibido.')->toContain(route('items.mine'));
});
