<?php

use App\Http\Controllers\ConversationController;
use App\Models\Interest;
use App\Models\Message;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;
use App\Notifications\InterestAcceptedMail;
use App\Notifications\NewMessageMail;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function talk(): Interest
{
    return Interest::factory()->accepted()->create();
}

test('the other person gets one email while there are unread messages, and another after reading', function () {
    Notification::fake();

    $interest = talk();
    $donor = $interest->item->user;
    $requester = $interest->user;

    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Um']);
    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Dois']);

    Notification::assertSentToTimes($requester, NewMessageMail::class, 1);
    Notification::assertNotSentTo($donor, NewMessageMail::class);

    $this->actingAs($requester)->get(route('conversations.show', $interest));
    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Três']);

    Notification::assertSentToTimes($requester, NewMessageMail::class, 2);

    // Sharing the phone does not send an email of its own.
    $donor->forceFill(['phone' => '912345678'])->save();
    $this->actingAs($donor)->post(route('conversations.phone', $interest));

    Notification::assertSentToTimes($requester, NewMessageMail::class, 2);
});

test('sharing the phone first does not swallow the email for the message that follows', function () {
    Notification::fake();

    $interest = talk();
    $donor = $interest->item->user;
    $donor->forceFill(['phone' => '912345678'])->save();

    $this->actingAs($donor)->post(route('conversations.phone', $interest));
    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Liga-me']);

    Notification::assertSentToTimes($interest->user, NewMessageMail::class, 1);
});

test('an email that was never sent does not silence the following ones for good', function () {
    Notification::fake();

    $interest = talk();
    $donor = $interest->item->user;

    // An old message still unread, whose email was dropped at the time (a block since undone, a mail failure).
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $donor->id, 'created_at' => now()->subDays(2)]);

    $this->actingAs($donor)->post(route('messages.store', $interest), ['body' => 'Ainda queres?']);

    Notification::assertSentToTimes($interest->user, NewMessageMail::class, 1);
});

test('the accepted email is dropped when the conversation it leads to no longer opens', function () {
    config(['queue.default' => 'database']);

    $interest = Interest::factory()->create();
    $this->actingAs($interest->item->user)->patch(route('interests.update', $interest), ['status' => 'aceite']);
    $interest->user->blockedUsers()->attach($interest->item->user_id, ['created_at' => now()]);

    Artisan::call('queue:work', ['--once' => true, '--tries' => 1, '--sleep' => 0]);

    expect(app('mailer')->getSymfonyTransport()->messages()->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

test('the message email waits a few minutes, so a live conversation sends none', function () {
    config(['queue.default' => 'database']);

    $interest = talk();
    $this->actingAs($interest->item->user)->post(route('messages.store', $interest), ['body' => 'Olá']);

    Artisan::call('queue:work', ['--once' => true, '--tries' => 1, '--sleep' => 0]);

    expect(app('mailer')->getSymfonyTransport()->messages()->count())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(1);
});

test('the message email is in portuguese, names the donation and never carries the text', function () {
    $interest = talk();
    $interest->item->update(['title' => 'Cama de solteiro']);
    $interest->item->user->update(['name' => 'Maria Santos']);
    $message = Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->item->user_id, 'body' => 'Texto secreto 912345678']);

    $mail = (new NewMessageMail($message))->toMail($interest->user);
    $html = view($mail->view['html'], $mail->viewData)->render();
    $text = view($mail->view['text'], $mail->viewData)->render();

    expect($mail->subject)->toBe('Tens uma mensagem nova sobre «Cama de solteiro»')
        ->and($html)->toContain('Maria escreveu-te')->toContain(route('conversations.show', $interest))->toContain(route('profile.edit'))
        ->not->toContain('Texto secreto')->not->toContain('912345678')->not->toContain('Santos')
        ->and($text)->toContain(route('conversations.show', $interest))->not->toContain('Texto secreto');
});

test('a queued message email is dropped once the message was read or the conversation is gone', function (Closure $change, bool $sent) {
    config(['queue.default' => 'database']);

    $interest = talk();
    $this->actingAs($interest->item->user)->post(route('messages.store', $interest), ['body' => 'Olá']);

    $change($interest);
    $this->travel(ConversationController::EMAIL_DELAY_MINUTES + 1)->minutes();

    Artisan::call('queue:work', ['--once' => true, '--tries' => 1, '--sleep' => 0]);

    expect(app('mailer')->getSymfonyTransport()->messages()->count())->toBe($sent ? 1 : 0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
})->with([
    'nothing changed' => [fn (Interest $interest) => null, true],
    'already read' => [fn (Interest $interest) => Message::query()->update(['read_at' => now()]), false],
    'blocked' => [fn (Interest $interest) => $interest->user->blockedUsers()->attach($interest->item->user_id, ['created_at' => now()]), false],
    'donation removed' => [fn (Interest $interest) => $interest->item->forceFill(['review_status' => 'removido'])->save(), false],
    'emails turned off' => [fn (Interest $interest) => $interest->user->forceFill(['email_notifications' => false])->save(), false],
]);

test('the accepted email now leads to the conversation', function () {
    $interest = talk();
    $mail = (new InterestAcceptedMail($interest))->toMail($interest->user);
    $html = view($mail->view['html'], $mail->viewData)->render();

    expect($html)->toContain(route('conversations.show', $interest))->toContain('Abrir conversa')->not->toContain('contacto');
});

test('either side can report the conversation, even after it was hidden', function () {
    $interest = talk();
    $donor = $interest->item->user;
    $requester = $interest->user;

    $this->actingAs($requester)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro', 'details' => 'Pediu dinheiro.'])
        ->assertSessionHasNoErrors();

    $requester->blockedUsers()->attach($donor->id, ['created_at' => now()]);

    $this->actingAs($donor)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro'])
        ->assertSessionHasNoErrors();

    expect(Report::count())->toBe(2)
        ->and(Report::query()->oldest('id')->first()->reportable->is($interest))->toBeTrue()
        ->and(Report::query()->oldest('id')->first()->reportable_type)->toBe('interest');
});

test('a conversation cannot be reported by outsiders or before the request is accepted', function () {
    $accepted = talk();
    $pending = Interest::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('reports.store'), ['type' => 'conversation', 'id' => $accepted->id, 'reason' => 'pede-dinheiro'])
        ->assertSessionHasErrors('reason');
    $this->actingAs($pending->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $pending->id, 'reason' => 'pede-dinheiro'])
        ->assertSessionHasErrors('reason');
    $this->actingAs($accepted->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => 999999, 'reason' => 'pede-dinheiro'])
        ->assertSessionHasErrors('reason');

    expect(Report::count())->toBe(0);
});

test('a moderator reads a reported conversation and the reading is logged', function () {
    $interest = talk();
    $interest->item->update(['title' => 'Cama de solteiro']);
    $interest->item->user->update(['name' => 'Maria Santos', 'phone' => '912345678']);
    $interest->user->update(['name' => 'Rui Costa']);
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->item->user_id, 'body' => 'Paga os portes por MB Way', 'flagged' => true]);
    $this->actingAs($interest->item->user)->post(route('conversations.phone', $interest));

    $this->actingAs($interest->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro']);
    $report = Report::sole();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->get(route('admin.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reports.0.conversation.title', 'Cama de solteiro')
            // The person reported is the other side, not the reporter.
            ->where('reports.0.conversation.user.name', 'Maria Santos')
            ->where('reports.0.item', null)
            ->where('reports.0.user', null));

    expect(ModerationAction::query()->where('action', 'conversation.viewed')->count())->toBe(0);

    $this->actingAs($admin)->get(route('admin.reports.conversation', $report))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Conversation')
            ->where('title', 'Cama de solteiro')
            ->where('donor.name', 'Maria Santos')
            ->where('requester.name', 'Rui Costa')
            ->has('messages', 2)
            ->where('messages.0.body', 'Paga os portes por MB Way')
            ->where('messages.0.flagged', true)
            ->where('messages.0.donor', true)
            ->where('messages.1.body', 'Partilhou o telefone.'))
        ->assertDontSee('912345678');

    $action = ModerationAction::query()->where('action', 'conversation.viewed')->sole();

    expect($action->user_id)->toBe($admin->id)->and($action->subject_id)->toBe($report->id);
});

test('nobody reads a conversation without a report on it', function () {
    $interest = talk();
    $itemReport = Report::factory()->create();
    $this->actingAs($interest->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro']);
    $conversationReport = Report::query()->where('reportable_type', 'interest')->sole();
    auth()->logout();

    $this->get(route('admin.reports.conversation', $conversationReport))->assertRedirect(route('login'));

    // A report about something else gives no way in.
    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.reports.conversation', $itemReport))->assertNotFound();

    // Nor does being one of the two people, or any other account.
    $this->actingAs($interest->user)->get(route('admin.reports.conversation', $conversationReport))->assertForbidden();

    expect(ModerationAction::query()->where('action', 'conversation.viewed')->count())->toBe(0);
});

test('a closed report no longer opens the conversation', function () {
    $interest = talk();
    $this->actingAs($interest->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro']);
    $report = Report::sole();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->get(route('admin.reports.conversation', $report))->assertOk();
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $report), ['status' => 'rejeitada'])->assertSessionHasNoErrors();
    $this->actingAs($admin)->get(route('admin.reports.conversation', $report))->assertNotFound();

    expect(ModerationAction::query()->where('action', 'conversation.viewed')->count())->toBe(1);
});

test('suspending an account answers the reports on its conversations', function () {
    $interest = talk();
    $other = talk();
    $this->actingAs($interest->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro']);
    $this->actingAs($other->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $other->id, 'reason' => 'pede-dinheiro']);
    // A report made by the account that ends up suspended is not answered by its own suspension.
    $this->actingAs($interest->item->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'ofensivo']);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->patch(route('admin.users.suspend', $interest->item->user), ['reason' => 'Pedia dinheiro.'])
        ->assertSessionHasNoErrors();

    expect(Report::query()->where('reportable_id', $interest->id)->where('user_id', $interest->user_id)->sole()->status->value)->toBe('resolvida')
        ->and(Report::query()->where('reportable_id', $interest->id)->where('user_id', $interest->item->user_id)->sole()->status->value)->toBe('aberta')
        ->and(Report::query()->where('reportable_id', $other->id)->sole()->status->value)->toBe('aberta');
});
