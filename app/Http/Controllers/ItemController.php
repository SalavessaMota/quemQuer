<?php

namespace App\Http\Controllers;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Enums\InterestStatus;
use App\Exceptions\UnreadablePhotoException;
use App\Http\Requests\Items\ItemIndexRequest;
use App\Http\Requests\Items\StoreItemRequest;
use App\Http\Requests\Items\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Interest;
use App\Models\Item;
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

    public function __construct(private readonly PhotoSanitizer $sanitizer) {}

    public function index(ItemIndexRequest $request): Response
    {
        $filters = $request->filters();
        $shown = $request->shown();

        $query = Item::query()->listed()->filter($filters);
        $total = (clone $query)->count();

        $items = $query
            ->with('photos')
            ->orderBy('created_at', $filters['ordem'] === 'antigas' ? 'asc' : 'desc')
            ->orderBy('id', 'desc')
            ->limit($shown)
            ->get();

        $counts = Item::query()->listed()->toBase()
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

        /** @var Interest|null $interest */
        $interest = $user && ! $isOwner
            ? $item->interests()->where('user_id', $user->id)->first()
            : null;

        return Inertia::render('items/Show', [
            'item' => ItemResource::make($item)->resolve(),
            'isOwner' => $isOwner,
            'interest' => $interest ? [
                'id' => $interest->id,
                'status' => $interest->status->toOption(),
                // The donor's contact is only revealed once the request is accepted.
                'contact' => $interest->status === InterestStatus::Accepted ? $item->user->contact() : null,
            ] : null,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('items/Create', $this->formOptions());
    }

    public function store(StoreItemRequest $request): RedirectResponse
    {
        $item = $this->transaction(function () use ($request): Item {
            /** @var Item $item */
            $item = $request->user()->items()->create($request->safe()->except(['photos', 'rules']));

            $this->storePhotos($item, $request->file('photos', []));

            return $item;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'A tua doação foi publicada. Uma coisa a menos no lixo, uma compra a menos.']);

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
        $removedPaths = $this->transaction(function () use ($request, $item): array {
            $item->update($request->safe()->except(['photos', 'remove_photos']));

            $removed = $item->photos()->whereIn('id', $request->removedPhotoIds())->get();
            $item->photos()->whereIn('id', $removed->modelKeys())->delete();

            $this->storePhotos($item, $request->file('photos', []));

            return $removed->pluck('path')->all();
        });

        // Old files only go once the change is committed.
        Storage::disk('public')->delete($removedPaths);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Doação atualizada.']);

        return to_route('items.show', $item);
    }

    public function destroy(Item $item): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $item->deleteWithPhotos();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Doação apagada.']);

        return to_route('items.mine');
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

            if (! Storage::disk('public')->put($path, $photo['contents'])) {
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
