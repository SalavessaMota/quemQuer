<?php

use App\Enums\ReportStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Message;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{Interest, Report}
 */
function reportedConversation(): array
{
    $donor = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '912345678']);
    $requester = User::factory()->create(['name' => 'Rui Costa', 'email' => 'rui@example.com']);
    $item = Item::factory()->for($donor)->create(['title' => 'Cama de solteiro']);
    $interest = Interest::factory()->for($item)->for($requester)->accepted()->create();

    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $donor->id, 'body' => 'Paga os portes por MB Way', 'flagged' => true]);
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $requester->id, 'body' => 'Não pago nada.']);
    test()->actingAs($donor)->post(route('conversations.phone', $interest));
    test()->actingAs($requester)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro']);

    return [$interest, Report::sole()];
}

test('a donation with a recently accepted request cannot be deleted by the donor', function () {
    $interest = Interest::factory()->accepted()->create();
    $donor = $interest->item->user;

    $this->actingAs($donor)->from(route('items.mine'))->delete(route('items.destroy', $interest->item))->assertRedirect(route('items.mine'));

    expect(Item::count())->toBe(1)->and(Interest::count())->toBe(1);

    $this->travel(config('moderation.keep_accepted_days') + 1)->days();

    $this->actingAs($donor)->delete(route('items.destroy', $interest->item))->assertRedirect(route('items.mine'));

    expect(Item::count())->toBe(0);
});

test('pending and declined requests do not stop a donation from being deleted', function () {
    $item = Item::factory()->create();
    Interest::factory()->for($item)->create();
    Interest::factory()->for($item)->declined()->create();

    $this->actingAs($item->user)->delete(route('items.destroy', $item))->assertRedirect(route('items.mine'));

    expect(Item::count())->toBe(0);
});

test('deleting the donor account keeps a copy of a conversation with an open report', function () {
    [$interest, $report] = reportedConversation();

    $interest->item->user->delete();
    $report->refresh();

    expect(Message::count())->toBe(0)
        ->and(Interest::count())->toBe(0)
        ->and($report->transcript['title'])->toBe('Cama de solteiro')
        ->and($report->transcript['donor'])->toBe('Maria')
        ->and($report->transcript['requester'])->toBe('Rui')
        ->and($report->transcript['messages'])->toHaveCount(3)
        ->and($report->transcript['messages'][0])->toMatchArray(['author' => 'Maria', 'donor' => true, 'body' => 'Paga os portes por MB Way', 'flagged' => true])
        ->and($report->transcript['messages'][2]['body'])->toBe('Partilhou o telefone.')
        // First names only: nothing that identifies or reaches the deleted account.
        ->and(json_encode($report->transcript))->not->toContain('Santos')->not->toContain('maria@example.com')->not->toContain('912345678');

    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->get(route('admin.index'))
        ->assertInertia(fn (Assert $page) => $page
            // The reported donor's account is gone, so there is nobody left to act on.
            ->where('reports.0.conversation', ['title' => 'Cama de solteiro', 'user' => null]));

    $this->actingAs($admin)->get(route('admin.reports.conversation', $report))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('kept', true)
            ->where('donor', ['name' => 'Maria', 'email' => null])
            // The reporter's account still exists and is shown in full.
            ->where('requester', ['name' => 'Rui Costa', 'email' => 'rui@example.com'])
            ->has('messages', 3)
            ->where('messages.1.body', 'Não pago nada.'));

    expect(ModerationAction::query()->where('action', 'conversation.viewed')->count())->toBe(1);
});

test('a reported requester who deletes the account leaves the copy behind', function () {
    $interest = Interest::factory()->accepted()->create();
    Message::factory()->create(['interest_id' => $interest->id, 'user_id' => $interest->user_id, 'body' => 'Dá-me o teu código']);
    $this->actingAs($interest->item->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro']);

    $interest->user->delete();

    $report = Report::sole();

    expect(Message::count())->toBe(0)
        ->and($report->transcript['messages'][0])->toMatchArray(['donor' => false, 'body' => 'Dá-me o teu código'])
        ->and($report->transcript['requester_id'])->toBe((string) $interest->user_id);
});

test('deleting only the donation does not hide the account behind it', function () {
    [$interest, $report] = reportedConversation();
    $donor = $interest->item->user;
    $admin = User::factory()->create(['is_admin' => true]);

    $this->travel(config('moderation.keep_accepted_days') + 1)->days();
    $this->actingAs($donor)->delete(route('items.destroy', $interest->item));

    $this->actingAs($admin)->get(route('admin.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('reports.0.conversation.user.id', $donor->id)
            ->where('reports.0.conversation.user.email', 'maria@example.com'));

    $this->actingAs($admin)->get(route('admin.reports.conversation', $report))
        ->assertInertia(fn (Assert $page) => $page
            ->where('kept', true)
            ->where('donor', ['name' => 'Maria Santos', 'email' => 'maria@example.com']));

    // Suspending that account answers the report, although the request it pointed to is gone.
    $this->actingAs($admin)->patch(route('admin.users.suspend', $donor), ['reason' => 'Pedia dinheiro.'])->assertSessionHasNoErrors();

    expect($report->refresh()->status)->toBe(ReportStatus::Resolved);

    // Closed: the copy stays for a while but can no longer be opened.
    $this->actingAs($admin)->get(route('admin.reports.conversation', $report))->assertNotFound();
    expect($report->transcript)->not->toBeNull();
});

test('deleting the donation and then the account leaves the first copy intact', function () {
    [$interest, $report] = reportedConversation();
    $donor = $interest->item->user;

    $this->travel(config('moderation.keep_accepted_days') + 1)->days();
    $this->actingAs($donor)->delete(route('items.destroy', $interest->item));
    $donor->delete();

    expect($report->refresh()->transcript['messages'])->toHaveCount(3);
});

test('suspending the requester of a kept conversation answers its report, and only that one', function () {
    $interest = Interest::factory()->accepted()->create();
    $requester = $interest->user;
    $this->actingAs($interest->item->user)->post(route('reports.store'), ['type' => 'conversation', 'id' => $interest->id, 'reason' => 'pede-dinheiro']);

    // The donor's account stays; only the donation goes, which leaves the kept copy.
    $this->travel(config('moderation.keep_accepted_days') + 1)->days();
    $this->actingAs($interest->item->user)->delete(route('items.destroy', $interest->item));

    $report = Report::sole();
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)->patch(route('admin.users.suspend', User::factory()->create()), ['reason' => 'Outro caso.']);
    expect($report->refresh()->status)->toBe(ReportStatus::Open);

    $this->actingAs($admin)->patch(route('admin.users.suspend', $requester), ['reason' => 'Pedia códigos.']);
    expect($report->refresh()->status)->toBe(ReportStatus::Resolved);
});

test('the account deletion page keeps the copy as well', function () {
    [$interest, $report] = reportedConversation();
    $donor = $interest->item->user;

    $this->actingAs($donor)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    expect(User::query()->whereKey($donor->id)->exists())->toBeFalse()
        ->and($report->refresh()->transcript['messages'])->toHaveCount(3);
});

test('a reporter who deletes their own account takes the report and the conversation with them', function () {
    [$interest] = reportedConversation();

    $interest->user->delete();

    expect(Report::count())->toBe(0)->and(Message::count())->toBe(0);
});

test('deleting the donation keeps the copy too, once the waiting period is over', function () {
    [$interest, $report] = reportedConversation();

    $this->travel(config('moderation.keep_accepted_days') + 1)->days();
    $this->actingAs($interest->item->user)->delete(route('items.destroy', $interest->item));

    expect(Item::count())->toBe(0)
        ->and($report->refresh()->transcript['messages'])->toHaveCount(3);
});

test('no copy is kept without an open report', function () {
    [$interest, $report] = reportedConversation();
    $report->forceFill(['status' => ReportStatus::Dismissed, 'resolved_at' => now()])->save();
    $unreported = Message::factory()->create();

    $interest->item->user->delete();
    $unreported->interest->user->delete();

    expect($report->refresh()->transcript)->toBeNull()->and(Message::count())->toBe(0);
});

test('a live conversation is read from the messages, not from a copy', function () {
    [, $report] = reportedConversation();

    $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('admin.reports.conversation', $report))
        ->assertInertia(fn (Assert $page) => $page
            ->where('kept', false)
            ->where('donor', ['name' => 'Maria Santos', 'email' => 'maria@example.com']));

    expect($report->refresh()->transcript)->toBeNull();
});

test('kept copies are erased some days after the report is closed', function () {
    [$interest, $report] = reportedConversation();
    $interest->item->user->delete();

    $this->artisan('app:purge-transcripts')->assertSuccessful();
    expect($report->refresh()->transcript)->not->toBeNull();

    // Still open after a long time: kept until someone looks at it.
    $this->travel(90)->days();
    $this->artisan('app:purge-transcripts');
    expect($report->refresh()->transcript)->not->toBeNull();

    $report->forceFill(['status' => ReportStatus::Resolved, 'resolved_at' => now()])->save();

    $this->travel(config('moderation.transcript_days') - 1)->days();
    $this->artisan('app:purge-transcripts');
    expect($report->refresh()->transcript)->not->toBeNull();

    $this->travel(2)->days();
    $this->artisan('app:purge-transcripts')->expectsOutputToContain('Erased 1');
    expect($report->refresh()->transcript)->toBeNull();
});

test('the purge runs every day', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'app:purge-transcripts'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('0 0 * * *');
});
