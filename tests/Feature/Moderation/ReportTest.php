<?php

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function reportPayload(string $type, int $id, array $overrides = []): array
{
    return ['type' => $type, 'id' => $id, 'reason' => 'artigo-proibido', 'details' => 'Parece ilegal.', ...$overrides];
}

test('guests and unverified users cannot report', function () {
    $item = Item::factory()->create();

    $this->post(route('reports.store'), reportPayload('item', $item->id))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create())
        ->post(route('reports.store'), reportPayload('item', $item->id))
        ->assertRedirect(route('verification.notice'));

    expect(Report::count())->toBe(0);
});

test('a user can report a public donation of someone else', function () {
    $item = Item::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('items.show', $item))
        ->post(route('reports.store'), reportPayload('item', $item->id))
        ->assertRedirect(route('items.show', $item));

    $report = Report::sole();

    expect($report->user_id)->toBe($user->id)
        ->and($report->reportable->is($item))->toBeTrue()
        ->and($report->reason)->toBe(ReportReason::Prohibited)
        ->and($report->details)->toBe('Parece ilegal.');
});

test('reporting the same thing twice keeps one report', function () {
    $item = Item::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('reports.store'), reportPayload('item', $item->id));
    $this->actingAs($user)->post(route('reports.store'), reportPayload('item', $item->id, ['reason' => 'outro']));

    expect(Report::count())->toBe(1)
        ->and(Report::sole()->reason)->toBe(ReportReason::Prohibited);
});

test('some things cannot be reported', function (Closure $target) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('reports.store'), $target($user))
        ->assertSessionHasErrors();

    expect(Report::count())->toBe(0);
})->with([
    'own donation' => [fn (User $user) => reportPayload('item', Item::factory()->for($user)->create()->id)],
    'donation in review' => [fn () => reportPayload('item', Item::factory()->pendingReview()->create()->id)],
    'removed donation' => [fn () => reportPayload('item', Item::factory()->removed()->create()->id)],
    'missing donation' => [fn () => reportPayload('item', 9999)],
    'yourself' => [fn (User $user) => reportPayload('user', $user->id)],
    'a stranger' => [fn () => reportPayload('user', User::factory()->create()->id)],
    'unknown type' => [fn () => reportPayload('photo', 1)],
    'unknown reason' => [fn () => reportPayload('item', Item::factory()->create()->id, ['reason' => 'nao-gosto'])],
    'details too long' => [fn () => reportPayload('item', Item::factory()->create()->id, ['details' => str_repeat('a', 501)])],
]);

test('people who share a request can report each other', function () {
    $interest = Interest::factory()->create();
    $donor = $interest->item->user;
    $requester = $interest->user;

    $this->actingAs($donor)->post(route('reports.store'), reportPayload('user', $requester->id))->assertSessionHasNoErrors();
    $this->actingAs($requester)->post(route('reports.store'), reportPayload('user', $donor->id))->assertSessionHasNoErrors();

    expect(Report::count())->toBe(2)
        ->and(Report::where('reportable_type', 'user')->count())->toBe(2);
});

test('a donation reported by several accounts is hidden until it is reviewed', function () {
    config(['moderation.reports_to_hide' => 3]);

    $item = Item::factory()->create();

    $established = fn () => User::factory()->create(['created_at' => now()->subDays(10)]);

    foreach (range(1, 2) as $attempt) {
        $this->actingAs($established())->post(route('reports.store'), reportPayload('item', $item->id));
    }

    // Reports from brand-new and suspended accounts are recorded but do not count.
    $this->actingAs(User::factory()->create())->post(route('reports.store'), reportPayload('item', $item->id));
    Report::factory()->forItem($item)->for(User::factory()->create(['created_at' => now()->subDays(10), 'suspended_at' => now()]))->create();

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved)
        ->and(Report::count())->toBe(4);

    $this->actingAs($established())->post(route('reports.store'), reportPayload('item', $item->id));

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Pending)
        ->and($item->review_note)->toBe('Ocultada por denúncias');

    $this->app['auth']->forgetGuards();

    $this->get(route('items.show', $item))->assertNotFound();
});

test('the report reasons are offered on the donation and requests pages', function () {
    $interest = Interest::factory()->create();

    $this->actingAs($interest->user)
        ->get(route('items.show', $interest->item))
        ->assertInertia(fn (Assert $page) => $page->has('reportReasons', count(ReportReason::cases())));

    $this->actingAs($interest->user)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('reportReasons', count(ReportReason::cases()))
            ->where('sent.0.party_id', $interest->item->user_id));

    $this->actingAs($interest->item->user)
        ->get(route('interests.index'))
        ->assertInertia(fn (Assert $page) => $page->where('received.0.party_id', $interest->user_id));
});

test('reporting again after a report was closed opens it again with the new reason', function () {
    $item = Item::factory()->create();
    $user = User::factory()->create(['created_at' => now()->subDays(10)]);
    $report = Report::factory()->forItem($item)->for($user)->create();
    $report->forceFill(['status' => ReportStatus::Dismissed, 'resolved_at' => now(), 'resolved_by' => User::factory()->create()->id])->save();

    $this->actingAs($user)
        ->post(route('reports.store'), reportPayload('item', $item->id, ['reason' => 'pede-dinheiro', 'details' => 'Agora pede dinheiro.']))
        ->assertSessionHasNoErrors();

    $report->refresh();

    expect(Report::count())->toBe(1)
        ->and($report->status)->toBe(ReportStatus::Open)
        ->and($report->reason)->toBe(ReportReason::AsksForMoney)
        ->and($report->details)->toBe('Agora pede dinheiro.')
        ->and($report->resolved_at)->toBeNull()
        ->and($report->resolved_by)->toBeNull()
        ->and($report->reopened)->toBe(1);
});

test('reports opened again do not count towards hiding a donation', function () {
    config(['moderation.reports_to_hide' => 2]);

    $item = Item::factory()->create();

    foreach (range(1, 2) as $attempt) {
        Report::factory()->forItem($item)->for(User::factory()->create(['created_at' => now()->subDays(10)]))->create()
            ->forceFill(['reopened' => 1])->save();
    }

    $this->actingAs(User::factory()->create(['created_at' => now()->subDays(10)]))
        ->post(route('reports.store'), reportPayload('item', $item->id));

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved);
});

test('reports are rate limited', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user)->post(route('reports.store'), reportPayload('item', Item::factory()->create()->id))->assertSessionHasNoErrors();
    }

    $this->actingAs($user)->post(route('reports.store'), reportPayload('item', Item::factory()->create()->id))->assertTooManyRequests();
});
