<?php

use App\Enums\InterestStatus;
use App\Enums\ReviewStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use App\Notifications\DonationRemovedMail;
use App\Notifications\InterestAcceptedMail;
use App\Notifications\NewInterestMail;
use App\Notifications\PlatformMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

test('platform emails go through the queue', function () {
    Queue::fake();

    $item = Item::factory()->create();

    $this->actingAs(User::factory()->create())->post(route('interests.store', $item))->assertSessionHasNoErrors();

    expect(new NewInterestMail(Interest::sole()))->toBeInstanceOf(ShouldQueue::class);
    Queue::assertPushed(SendQueuedNotifications::class, 1);
});

test('a queued email is delivered with the portuguese subject and both parts', function () {
    $item = Item::factory()->create(['title' => 'Cama de solteiro']);

    $this->actingAs(User::factory()->create(['name' => 'Rui Costa']))->post(route('interests.store', $item));

    workQueue();

    $messages = app('mailer')->getSymfonyTransport()->messages();

    expect($messages)->toHaveCount(1);

    $email = $messages->first()->getOriginalMessage();

    expect($email->getSubject())->toBe('Tens um novo pedido para «Cama de solteiro»')
        ->and($email->getTo()[0]->getAddress())->toBe($item->user->email)
        ->and($email->getHtmlBody())->toContain('Rui enviou um pedido')->toContain('role="presentation"')
        ->and($email->getTextBody())->toContain('Rui enviou um pedido')->not->toContain('<table');
});

function sentMessages(): int
{
    return app('mailer')->getSymfonyTransport()->messages()->count();
}

function workQueue(): void
{
    Artisan::call('queue:work', ['--once' => true, '--tries' => 1, '--sleep' => 0]);
}

beforeEach(fn () => config(['queue.default' => 'database']));

test('a worker sends the queued email', function () {
    $interest = Interest::factory()->create();

    PlatformMail::deliver($interest->item->user, new NewInterestMail($interest));

    expect(DB::table('jobs')->count())->toBe(1)->and(sentMessages())->toBe(0);

    workQueue();

    expect(DB::table('jobs')->count())->toBe(0)->and(sentMessages())->toBe(1);
});

test('an email whose request was deleted in the meantime is dropped quietly', function () {
    $interest = Interest::factory()->create();

    PlatformMail::deliver($interest->item->user, new NewInterestMail($interest));
    $interest->delete();

    workQueue();

    expect(sentMessages())->toBe(0)
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
});

test('an email is not sent when it stopped being true or wanted while it waited', function (Closure $queue, Closure $change) {
    $queue();
    $change();

    workQueue();

    expect(sentMessages())->toBe(0)->and(DB::table('failed_jobs')->count())->toBe(0);
})->with([
    'the request was answered' => [
        fn () => PlatformMail::deliver(Interest::factory()->create()->item->user, new NewInterestMail(Interest::sole())),
        fn () => Interest::sole()->forceFill(['status' => InterestStatus::Declined])->save(),
    ],
    'the donation of an accepted request was removed' => [
        fn () => PlatformMail::deliver(Interest::factory()->accepted()->create()->user, new InterestAcceptedMail(Interest::sole())),
        fn () => Item::sole()->forceFill(['review_status' => ReviewStatus::Removed])->save(),
    ],
    'the removed donation was corrected and approved' => [
        fn () => PlatformMail::deliver(Item::factory()->removed()->create()->user, new DonationRemovedMail(Item::sole())),
        fn () => Item::sole()->forceFill(['review_status' => ReviewStatus::Approved, 'removal_reason' => null])->save(),
    ],
    'the person turned the emails off' => [
        fn () => PlatformMail::deliver(Interest::factory()->create()->item->user, new NewInterestMail(Interest::sole())),
        fn () => Item::sole()->user->forceFill(['email_notifications' => false])->save(),
    ],
    'the account was suspended' => [
        fn () => PlatformMail::deliver(Item::factory()->removed()->create()->user, new DonationRemovedMail(Item::sole())),
        fn () => Item::sole()->user->forceFill(['suspended_at' => now()])->save(),
    ],
    'the email address is no longer confirmed' => [
        fn () => PlatformMail::deliver(Interest::factory()->accepted()->create()->user, new InterestAcceptedMail(Interest::sole())),
        fn () => Interest::sole()->user->forceFill(['email_verified_at' => null])->save(),
    ],
]);

test('the removal email keeps the reason it was queued with', function () {
    $item = Item::factory()->removed()->create(['removal_reason' => 'Artigo proibido.']);
    $mail = new DonationRemovedMail($item);

    $item->forceFill(['removal_reason' => 'Outro motivo.'])->save();

    $restored = unserialize(serialize($mail))->toMail($item->user);

    expect(view($restored->view['html'], $restored->viewData)->render())->toContain('Motivo: Artigo proibido.');
});
