<?php

use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Models\Item;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function moderator(): User
{
    return User::factory()->create(['is_admin' => true]);
}

test('only moderators reach the moderation routes', function (string $method, string $route, string $model) {
    $target = match ($model) {
        'item' => Item::factory()->pendingReview()->create(),
        'report' => Report::factory()->create(),
        'user' => User::factory()->create(),
        default => null,
    };
    $url = route($route, $target ? [$target] : []);

    $this->{$method}($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->{$method}($url)->assertForbidden();
    $this->actingAs(User::factory()->unverified()->create(['is_admin' => true]))->{$method}($url)->assertRedirect(route('verification.notice'));
})->with([
    ['get', 'admin.index', 'none'],
    ['patch', 'admin.items.approve', 'item'],
    ['patch', 'admin.items.remove', 'item'],
    ['patch', 'admin.reports.resolve', 'report'],
    ['patch', 'admin.users.suspend', 'user'],
    ['patch', 'admin.users.reinstate', 'user'],
]);

test('the panel lists donations in review, open reports and suspended accounts', function () {
    $pending = Item::factory()->pendingReview()->create(['title' => 'Waiting']);
    Item::factory()->create();
    $itemReport = Report::factory()->create(['created_at' => now()->subHour()]);
    $userReport = Report::factory()->forUser(User::factory()->create(['name' => 'Rui Costa']))->create();
    Report::factory()->create()->forceFill(['status' => ReportStatus::Dismissed])->save();
    User::factory()->create(['suspended_at' => now(), 'suspension_reason' => 'Pedia dinheiro.']);

    $this->actingAs(moderator())
        ->get(route('admin.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/Index')
            ->has('pending', 1)
            ->where('pending.0.title', 'Waiting')
            ->where('pending.0.note', 'Primeiras doações da conta')
            ->where('pending.0.donor.email', $pending->user->email)
            ->where('pending.0.version', $pending->updated_at->toIso8601String())
            ->has('reports', 2)
            ->where('reports.0.item.id', $itemReport->reportable_id)
            ->where('reports.0.user', null)
            ->where('reports.1.user.name', 'Rui Costa')
            ->where('reports.1.item', null)
            ->where('reports.1.reporter.email', $userReport->user->email)
            ->has('suspended', 1)
            ->where('suspended.0.reason', 'Pedia dinheiro.'));
});

test('a moderator can approve a donation', function () {
    $item = Item::factory()->pendingReview()->create();
    $report = Report::factory()->forItem($item)->create();
    $admin = moderator();

    $this->actingAs($admin)
        ->patch(route('admin.items.approve', $item), ['version' => $item->updated_at->toIso8601String()])
        ->assertSessionHasNoErrors();

    $item->refresh();

    expect($item->review_status)->toBe(ReviewStatus::Approved)
        ->and($item->review_note)->toBeNull()
        ->and($item->reviewed_at)->not->toBeNull()
        ->and($report->refresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($report->resolved_by)->toBe($admin->id)
        ->and(ModerationAction::sole()->action)->toBe('item.approved')
        ->and(ModerationAction::sole()->user_id)->toBe($admin->id);

    $this->app['auth']->forgetGuards();

    $this->get(route('items.show', $item))->assertOk();
});

test('a moderator can remove a donation and must say why', function () {
    $item = Item::factory()->create();
    $report = Report::factory()->forItem($item)->create();
    $other = Report::factory()->create();
    $admin = moderator();

    $this->actingAs($admin)->patch(route('admin.items.remove', $item), ['reason' => ''])->assertSessionHasErrors('reason');

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Approved);

    $this->actingAs($admin)->patch(route('admin.items.remove', $item), ['reason' => 'É um artigo proibido.'])->assertSessionHasNoErrors();

    $item->refresh();

    expect($item->review_status)->toBe(ReviewStatus::Removed)
        ->and($item->removal_reason)->toBe('É um artigo proibido.')
        ->and($report->refresh()->status)->toBe(ReportStatus::Resolved)
        ->and($other->refresh()->status)->toBe(ReportStatus::Open)
        ->and(ModerationAction::sole()->notes)->toBe('É um artigo proibido.');

    $this->app['auth']->forgetGuards();

    $this->get(route('items.show', $item))->assertNotFound();
});

test('a moderator can close a report without acting on it', function () {
    $report = Report::factory()->create();
    $admin = moderator();

    $this->actingAs($admin)->patch(route('admin.reports.resolve', $report), ['status' => 'aberta'])->assertSessionHasErrors('status');
    $this->actingAs($admin)->patch(route('admin.reports.resolve', $report), ['status' => 'rejeitada'])->assertSessionHasNoErrors();

    expect($report->refresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($report->resolved_at)->not->toBeNull()
        ->and($report->reportable->review_status)->toBe(ReviewStatus::Approved);
});

test('a moderator can suspend and reinstate an account', function () {
    $user = User::factory()->create();
    $item = Item::factory()->for($user)->create();
    $report = Report::factory()->forUser($user)->create();
    $admin = moderator();

    $this->actingAs($admin)->patch(route('admin.users.suspend', $user), ['reason' => ''])->assertSessionHasErrors('reason');
    $this->actingAs($admin)->patch(route('admin.users.suspend', $user), ['reason' => 'Pedia dinheiro.'])->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->isSuspended())->toBeTrue()
        ->and($user->suspension_reason)->toBe('Pedia dinheiro.')
        ->and($report->refresh()->status)->toBe(ReportStatus::Resolved)
        ->and(Item::query()->listed()->count())->toBe(0);

    $this->actingAs($admin)->patch(route('admin.users.reinstate', $user))->assertSessionHasNoErrors();

    expect($user->refresh()->isSuspended())->toBeFalse()
        ->and($user->suspension_reason)->toBeNull()
        ->and(ModerationAction::pluck('action')->all())->toBe(['user.suspended', 'user.reinstated'])
        ->and(Item::query()->listed()->pluck('id')->all())->toBe([$item->id]);
});

test('moderators cannot be suspended', function () {
    $admin = moderator();
    $other = moderator();

    $this->actingAs($admin)->patch(route('admin.users.suspend', $other), ['reason' => 'x'])->assertForbidden();
    $this->actingAs($admin)->patch(route('admin.users.suspend', $admin), ['reason' => 'x'])->assertForbidden();

    expect($other->refresh()->isSuspended())->toBeFalse();
});

test('a suspended account only reaches the page that explains the suspension', function () {
    $user = User::factory()->create(['suspended_at' => now(), 'suspension_reason' => 'Pedia dinheiro.']);
    $item = Item::factory()->for($user)->create();

    $this->actingAs($user)->get(route('items.mine'))->assertRedirect(route('account.suspended'));
    $this->actingAs($user)->get(route('home'))->assertRedirect(route('account.suspended'));

    // Writes are answered with 303, so the browser does not replay them on the page.
    $this->actingAs($user)->delete(route('items.destroy', $item))->assertStatus(303)->assertRedirect(route('account.suspended'));
    $this->actingAs($user)->patch(route('items.status', $item), ['status' => 'doado'])->assertStatus(303);

    expect(Item::find($item->id))->not->toBeNull();

    $this->actingAs($user)
        ->get(route('account.suspended'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/Suspended')->where('reason', 'Pedia dinheiro.'));
});

test('logging in with a suspended account leads to the suspension page', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->get(route('home'))->assertRedirect(route('account.suspended'));
});

test('the suspension page is not for active accounts or guests', function () {
    $this->get(route('account.suspended'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('account.suspended'))->assertRedirect(route('home'));
});

test('a suspended account can still download its data, sign out and delete itself', function () {
    $user = User::factory()->create(['email' => 'rui@example.com', 'suspended_at' => now(), 'suspension_reason' => 'Pedia dinheiro.']);

    $this->actingAs($user)
        ->get(route('profile.data'))
        ->assertOk()
        ->assertJsonPath('conta.motivo_da_suspensao', 'Pedia dinheiro.');

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');

    expect(User::find($user->id))->toBeNull();
});

test('the email of a suspended account that was deleted cannot be used again', function () {
    $user = User::factory()->create(['email' => 'rui@example.com', 'suspended_at' => now()]);
    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);
    $this->app['auth']->forgetGuards();

    $this->post(route('register.store'), [
        'name' => 'Rui', 'email' => 'RUI@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'adult' => '1', 'terms' => '1',
    ])->assertSessionHasErrors(['email' => 'Não é possível usar este endereço de email.']);

    $other = User::factory()->create();
    $this->actingAs($other)
        ->patch(route('profile.update'), ['name' => $other->name, 'email' => 'rui@example.com'])
        ->assertSessionHasErrors('email');

    expect(User::where('email', 'rui@example.com')->exists())->toBeFalse();
});

test('deleting an account in good standing does not block its email', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);
    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);
    $this->app['auth']->forgetGuards();

    $this->post(route('register.store'), [
        'name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'adult' => '1', 'terms' => '1',
    ])->assertSessionHasNoErrors();
});

test('a donation edited after the panel was opened is not approved unseen', function () {
    $item = Item::factory()->pendingReview()->create(['updated_at' => now()->subHour()]);
    $version = $item->updated_at->toIso8601String();
    $admin = moderator();

    $item->update(['description' => 'Texto novo que ninguém viu.']);

    $this->actingAs($admin)->patch(route('admin.items.approve', $item), ['version' => $version])->assertSessionHasNoErrors();

    expect($item->refresh()->review_status)->toBe(ReviewStatus::Pending)
        ->and(ModerationAction::count())->toBe(0);

    $this->actingAs($admin)->patch(route('admin.items.approve', $item))->assertSessionHasErrors('version');
});

test('stale moderation actions change nothing', function () {
    $admin = moderator();
    $removed = Item::factory()->removed()->create();
    $closed = Report::factory()->create();
    $closed->forceFill(['status' => ReportStatus::Resolved, 'resolved_by' => $admin->id])->save();

    // Approving or removing again something another moderator already removed.
    $this->actingAs(moderator())
        ->patch(route('admin.items.approve', $removed), ['version' => $removed->updated_at->toIso8601String()]);
    $this->actingAs(moderator())->patch(route('admin.items.remove', $removed), ['reason' => 'Outro motivo.']);
    $this->actingAs(moderator())->patch(route('admin.reports.resolve', $closed), ['status' => 'rejeitada']);

    expect($removed->refresh()->review_status)->toBe(ReviewStatus::Removed)
        ->and($removed->removal_reason)->toBe('Artigo proibido.')
        ->and($closed->refresh()->status)->toBe(ReportStatus::Resolved)
        ->and($closed->resolved_by)->toBe($admin->id)
        ->and(ModerationAction::count())->toBe(0);
});

test('the number of open cases is only shared with moderators', function () {
    Item::factory()->pendingReview()->create();
    Report::factory()->count(2)->create();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('moderationQueue', null));

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('moderationQueue', null)->where('auth.user.is_admin', false));

    $this->actingAs(moderator())
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('moderationQueue', 3)->where('auth.user.is_admin', true));
});

test('the suspension reason is not sent to the pages', function () {
    $user = User::factory()->create(['suspension_reason' => 'Old reason']);

    $this->actingAs($user)
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->missing('auth.user.suspension_reason'));
});

test('the moderator role cannot be taken through the profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'is_admin' => true]);

    expect($user->refresh()->is_admin)->toBeFalse()
        ->and($user->isFillable('is_admin'))->toBeFalse()
        ->and($user->isFillable('suspended_at'))->toBeFalse();
});

test('the make-admin command gives and takes away the moderator role', function () {
    $user = User::factory()->create(['email' => 'maria@example.com']);

    $this->artisan('app:make-admin', ['email' => 'maria@example.com'])->assertSuccessful();
    expect($user->refresh()->is_admin)->toBeTrue();

    $this->artisan('app:make-admin', ['email' => 'maria@example.com', '--revoke' => true])->assertSuccessful();
    expect($user->refresh()->is_admin)->toBeFalse();

    $this->artisan('app:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
});
