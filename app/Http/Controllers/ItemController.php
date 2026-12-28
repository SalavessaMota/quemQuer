<?php

namespace App\Http\Controllers;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Enums\ReportReason;
use App\Enums\ReviewStatus;
use App\Exceptions\UnreadablePhotoException;
use App\Http\Requests\Items\ItemIndexRequest;
use App\Http\Requests\Items\StoreItemRequest;
use App\Http\Requests\Items\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\User;
use App\Support\ListingScreener;
use App\Support\PhotoSanitizer;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class ItemController extends Controller
{
    /**
     * Photo files written during the current request.
     *
     * @var list<string>
     */
    private array $written = [];

    public function __construct(
        private readonly PhotoSanitizer $sanitizer,
        private readonly ListingScreener $screener,
    ) {}

    public function index(ItemIndexRequest $request): Response
    {
        $filters = $request->filters();
        $shown = $request->shown();

        $query = Item::query()->listed()->withoutBlocked($request->user())->filter($filters);
        $total = (clone $query)->count();

        $items = $query
            ->with('photos')
            ->orderBy('created_at', $filters['ordem'] === 'antigas' ? 'asc' : 'desc')
            ->orderBy('id', 'desc')
            ->limit($shown)
            ->get();

        $counts = Item::query()->listed()->withoutBlocked($request->user())->toBase()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return Inertia::render('items/Index', [
            'items' => ItemResource::collection($items)->resolve(),
            'total' => $total,
            'shown' => $shown,
            'pageSize' => ItemIndexRequest::PAGE_SIZE,
            'maxShown' => ItemIndexRequest::MAX_SHOWN,
            'filters' => $filters,
            'categories' => array_map(
                fn (array $option): array => [...$option, 'count' => (int) ($counts[$option['value']] ?? 0)],
                Category::options(),
            ),
            'conditions' => Condition::options(),
            'districts' => District::options(),
        ]);
    }

    public function show(Request $request, Item $item): Response
    {
        $item->load(['photos', 'user']);

        $user = $request->user();
        $isOwner = $item->isOwnedBy($user);

        // Donations waiting for review or removed are only shown to the donor and moderators.
        abort_unless($item->isPublic() || $isOwner || $user?->is_admin, 404);

        // A block cuts contact both ways.
        abort_if($user !== null && ! $user->is_admin && $user->hasBlockWith($item->user), 404);

        /** @var Interest|null $interest */
        $interest = $user && ! $isOwner
            ? $item->interests()->where('user_id', $user->id)->first()
            : null;

        return Inertia::render('items/Show', [
            'item' => ItemResource::make($item)->resolve(),
            'isOwner' => $isOwner,
            'donorReputation' => $item->user->reputation(),
            'reportReasons' => ReportReason::options(),
            'interest' => $interest ? [
                'id' => $interest->id,
                'status' => $interest->status->toOption(),
                // The two sides talk on the site once the request is accepted.
                'conversation' => $interest->conversationVisibleTo($user),
            ] : null,
        ])->withViewData('meta', $this->socialMeta($item));
    }

    /**
     * What a link to the donation shows when it is shared. A donation that is not public is kept out of search engines.
     *
     * @return array<string, mixed>
     */
    private function socialMeta(Item $item): array
    {
        if (! $item->isPublic()) {
            return ['noindex' => true];
        }

        $photo = $item->photos->first();

        return [
            'title' => $item->title.' · '.config('app.name'),
            'description' => Str::limit(Str::squish($item->description), 160),
            ...($photo ? ['image' => url($photo->url)] : []),
        ];
    }

    public function create(): Response
    {
        return Inertia::render('items/Create', $this->formOptions());
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $review = $this->reviewFor($request->user(), $this->screenedText($request));

        $item = $this->transaction(function () use ($request, $review): Item {
            /** @var Item $item */
            $item = $request->user()->items()->make($request->safe()->except(['photos', 'rules']));
            $item->forceFill($review)->save();

            $this->storePhotos($item, $request->file('photos', []));

            return $item;
        });

        Inertia::flash('toast', $item->review_status === ReviewStatus::Approved
            ? ['type' => 'success', 'message' => 'A tua doação foi publicada. Uma coisa a menos no lixo, uma compra a menos.']
            : ['type' => 'info', 'message' => 'Recebemos a tua doação. Fica visível assim que a nossa equipa a rever.']);

        return to_route('items.show', $item);
    }

    public function edit(Item $item): Response
    {
        Gate::authorize('update', $item);

        return Inertia::render('items/Edit', [
            'item' => ItemResource::make($item->load('photos'))->resolve(),
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item): RedirectResponse
    {
        $newPhotos = $request->file('photos', []);

        // A changed text is screened again; new photos and held or removed donations go back to review.
        $flagged = $this->screener->flaggedTerms(...$this->screenedText($request));
        $reason = match (true) {
            $flagged !== [] => 'Termos a rever: '.implode(', ', $flagged),
            $item->review_status !== ReviewStatus::Approved => 'Editada depois de retida ou removida',
            $newPhotos !== [] && config('moderation.review_photo_changes') => 'Fotos novas',
            default => null,
        };

        $removedPhotos = $this->transaction(function () use ($request, $item, $reason, $newPhotos): array {
            $item->fill($request->safe()->except(['photos', 'remove_photos']));

            $item->save();

            if ($reason !== null && ! $request->user()->is_admin) {
                // Written directly so it holds even if a moderator approved the donation a moment ago.
                $item->newQuery()->whereKey($item->id)->update([
                    'review_status' => ReviewStatus::Pending,
                    'review_note' => $this->noteWith($item->review_note, $reason),
                    'updated_at' => now(),
                ]);
                $item->refresh();
            }

            $removed = $item->photos()->whereIn('id', $request->removedPhotoIds())->get();
            $item->photos()->whereIn('id', $removed->modelKeys())->delete();

            $this->storePhotos($item, $newPhotos);

            if ($removed->isNotEmpty() || $newPhotos !== []) {
                // Moderators compare this date to know the donation changed under them.
                $item->touch();
            }

            return $removed->all();
        });

        // Old files only go once the change is committed.
        foreach ($removedPhotos as $photo) {
            Storage::disk($photo->diskName())->delete($photo->path);
        }

        Inertia::flash('toast', $item->review_status === ReviewStatus::Approved
            ? ['type' => 'success', 'message' => 'Doação atualizada.']
            : ['type' => 'info', 'message' => 'Alterações guardadas. A doação fica visível assim que a nossa equipa a rever.']);

        return to_route('items.show', $item);
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        if ($item->hasRecentAcceptedRequest()) {
            $days = (int) config('moderation.keep_accepted_days');

            Inertia::flash('toast', ['type' => 'warning', 'message' => "Esta doação tem um pedido aceite. Só pode ser apagada {$days} dias depois de o aceitares."]);

            return back();
        }

        $item->deleteWithPhotos();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Doação apagada.']);

        return to_route('items.mine');
    }

    /**
     * Decide whether a new donation goes public or waits for a moderator.
     *
     * @param  list<string>  $texts
     * @return array{review_status: ReviewStatus, review_note: string|null}
     */
    private function reviewFor(User $user, array $texts): array
    {
        if ($user->is_admin) {
            return ['review_status' => ReviewStatus::Approved, 'review_note' => null];
        }

        $flagged = $this->screener->flaggedTerms(...$texts);

        if ($flagged !== []) {
            return ['review_status' => ReviewStatus::Pending, 'review_note' => 'Termos a rever: '.implode(', ', $flagged)];
        }

        // An account with a removed or held donation does not publish around it,
        // and deleting that donation does not lift the restriction.
        if ($user->isUnderReview()) {
            return ['review_status' => ReviewStatus::Pending, 'review_note' => 'Conta em observação depois de uma remoção'];
        }

        if ($user->items()->whereIn('review_status', [ReviewStatus::Removed, ReviewStatus::Pending])->exists()) {
            return ['review_status' => ReviewStatus::Pending, 'review_note' => 'Conta com doações removidas ou em revisão'];
        }

        // The first donations of an account are looked at before they go public.
        $approved = $user->items()->where('review_status', ReviewStatus::Approved)->count();

        if ($approved < config('moderation.review_first_items')) {
            return ['review_status' => ReviewStatus::Pending, 'review_note' => 'Primeiras doações da conta'];
        }

        return ['review_status' => ReviewStatus::Approved, 'review_note' => null];
    }

    /**
     * Add a reason to the moderator's note, keeping the newest ones when it gets long.
     */
    private function noteWith(?string $note, string $reason): string
    {
        $parts = array_values(array_unique([...array_filter(explode(' | ', (string) $note)), $reason]));

        while (count($parts) > 1 && strlen(implode(' | ', $parts)) > 490) {
            array_shift($parts);
        }

        return Str::limit(implode(' | ', $parts), 490, '');
    }

    /**
     * Every free-text field the public can read.
     *
     * @return list<string>
     */
    private function screenedText(StoreItemRequest|UpdateItemRequest $request): array
    {
        return [
            (string) $request->validated('title'),
            (string) $request->validated('description'),
            (string) $request->validated('locality'),
        ];
    }

    /**
     * Run database work in a transaction and remove the files it wrote if it fails.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function transaction(Closure $work): mixed
    {
        try {
            return DB::transaction($work);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($this->written);

            throw $exception;
        }
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storePhotos(Item $item, array $files): void
    {
        $position = (int) $item->photos()->max('position');

        foreach ($files as $index => $file) {
            try {
                $photo = $this->sanitizer->sanitize($file);
            } catch (UnreadablePhotoException) {
                throw ValidationException::withMessages([
                    "photos.{$index}" => 'Não foi possível ler esta foto ou é demasiado grande. Experimenta outra imagem.',
                ]);
            }

            $path = $item->photoDirectory().'/'.Str::random(40).'.'.$photo['extension'];

            // Tracked before writing so a partial file is cleaned up too.
            $this->written[] = $path;

            if (! Storage::disk(ItemPhoto::PUBLIC_DISK)->put($path, $photo['contents'])) {
                throw new RuntimeException("Unable to store photo [{$path}].");
            }

            $item->photos()->create(['path' => $path, 'position' => ++$position]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => Category::options(),
            'conditions' => Condition::options(),
            'districts' => District::options(),
            'maxPhotos' => Item::MAX_PHOTOS,
        ];
    }
}
