<?php

namespace App\Http\Controllers;

use App\Enums\MessageKind;
use App\Enums\ReportReason;
use App\Models\Interest;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageMail;
use App\Notifications\PlatformMail;
use App\Support\ListingScreener;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ConversationController extends Controller
{
    public const EMAIL_DELAY_MINUTES = 5;

    public function __construct(private readonly ListingScreener $screener) {}

    public function show(Request $request, Interest $interest): Response
    {
        $user = $request->user();

        abort_unless($interest->conversationVisibleTo($user), 404);

        // Opening the conversation is what marks the other person's messages as read.
        $interest->messages()->where('user_id', '!=', $user->id)->whereNull('read_at')->update(['read_at' => now()]);

        $other = $interest->otherParty($user);
        $isDonor = $interest->item->isOwnedBy($user);

        return Inertia::render('interests/Conversation', [
            'interest' => [
                'id' => $interest->id,
                'accepted' => $interest->responded_at?->timezone((string) config('app.display_timezone'))->isoFormat('D MMM'),
                'item' => [
                    // A donation waiting for review has no public page for the requester to open.
                    'id' => $isDonor || $interest->item->isPublic() ? $interest->item->id : null,
                    'title' => $interest->item->title,
                    'photo' => $interest->item->photos->first()?->url,
                    'status' => $interest->item->status->toOption(),
                ],
            ],
            'other' => [
                'id' => $other->id,
                'name' => $other->firstName(),
                'role' => $isDonor ? 'pediu esta doação' : 'doa este item',
            ],
            'isDonor' => $isDonor,
            'messages' => $interest->messages()->with('user')->oldest('id')->get()
                ->map(fn (Message $message): array => $this->present($message, $user))
                ->all(),
            'open' => $interest->conversationOpen(),
            'canSharePhone' => $interest->conversationOpen() && ! $this->sharedPhone($interest, $user),
            'hasPhone' => filled($user->phone),
            'reportReasons' => ReportReason::options(),
        ]);
    }

    public function store(Request $request, Interest $interest): RedirectResponse
    {
        $user = $request->user();

        abort_unless($interest->conversationVisibleTo($user), 404);

        if (! $interest->conversationOpen()) {
            return $this->closed();
        }

        $body = trim((string) $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ], attributes: ['body' => 'mensagem'])['body']);

        if (RateLimiter::hit(self::hourlyKey($user), 3600) > (int) config('moderation.hourly_messages')) {
            throw ValidationException::withMessages(['body' => 'Enviaste muitas mensagens na última hora. Tenta mais tarde.']);
        }

        $message = $interest->messages()->create([
            'user_id' => $user->id,
            'body' => $body,
            'flagged' => $this->screener->looksLikeScam($body),
        ]);

        // The other person gets one email per batch of unread messages, not one per message.
        // Only recent ones count, so an email that was never sent does not silence the next ones for good.
        $alreadyWaiting = $interest->messages()
            ->where('user_id', $user->id)
            ->where('kind', MessageKind::Text)
            ->whereNull('read_at')
            ->where('id', '<', $message->id)
            ->where('created_at', '>', now()->subDay())
            ->exists();

        if (! $alreadyWaiting) {
            // Sent a little later and only if still unread, so two people talking live get no emails.
            PlatformMail::deliver($interest->otherParty($user), (new NewMessageMail($message))->delay(now()->addMinutes(self::EMAIL_DELAY_MINUTES)));
        }

        return back();
    }

    /**
     * Show the user's phone number in the conversation. Nothing is shared without this step.
     */
    public function sharePhone(Request $request, Interest $interest): RedirectResponse
    {
        $user = $request->user();

        abort_unless($interest->conversationVisibleTo($user), 404);

        if (! $interest->conversationOpen()) {
            return $this->closed();
        }

        if (blank($user->phone)) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => 'Ainda não tens um telefone no teu perfil.']);

            return back();
        }

        if (! $this->sharedPhone($interest, $user)) {
            $interest->messages()->create(['user_id' => $user->id, 'kind' => MessageKind::Phone, 'body' => $user->phone]);
        }

        return back();
    }

    /**
     * Dates are stored in UTC and shown in the site's own time.
     */
    public static function localTime(Message $message): CarbonInterface
    {
        return $message->created_at->timezone((string) config('app.display_timezone'));
    }

    public static function hourlyKey(User $user): string
    {
        return 'messages:'.$user->id;
    }

    /**
     * Whether the user's current number is already shown in the conversation.
     */
    private function sharedPhone(Interest $interest, User $user): bool
    {
        return $interest->messages()->where('user_id', $user->id)->where('kind', MessageKind::Phone)->whereNotNull('body')->exists();
    }

    private function closed(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'warning', 'message' => 'Esta conversa está fechada.']);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Message $message, User $viewer): array
    {
        $mine = $message->user_id === $viewer->id;

        return [
            'id' => $message->id,
            'mine' => $mine,
            'author' => $message->user->firstName(),
            'kind' => $message->kind->value,
            'body' => $message->kind === MessageKind::Text ? $message->body : null,
            // The number as it was shared; it is erased when the profile's number changes or is removed.
            'phone' => $message->kind === MessageKind::Phone ? $message->body : null,
            'warning' => $message->flagged && ! $mine,
            'time' => self::localTime($message)->isToday()
                ? self::localTime($message)->format('H:i')
                : self::localTime($message)->isoFormat('D MMM, HH:mm'),
            'read' => $mine && $message->read_at !== null,
        ];
    }
}
