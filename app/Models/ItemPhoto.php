<?php

namespace App\Models;

use Database\Factories\ItemPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * @property int $id
 * @property int $item_id
 * @property string $path
 * @property string|null $disk
 * @property int $position
 * @property-read string $url
 */
#[Fillable(['path', 'position'])]
class ItemPhoto extends Model
{
    /** @use HasFactory<ItemPhotoFactory> */
    use HasFactory;

    public const PUBLIC_DISK = 'public';

    /**
     * Where photos of removed donations and suspended accounts are kept.
     */
    public const PRIVATE_DISK = 'local';

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function diskName(): string
    {
        return $this->disk ?? self::PUBLIC_DISK;
    }

    /**
     * Move the file between the public and the private disk, keeping its path.
     */
    public function moveTo(string $disk): void
    {
        $source = Storage::disk($this->diskName());

        if ($this->diskName() === $disk) {
            return;
        }

        // The record only changes once the file is confirmed in its new place and gone from the old one.
        if ($source->exists($this->path)) {
            $contents = $source->get($this->path);

            if ($contents === null || ! Storage::disk($disk)->put($this->path, $contents)) {
                throw new RuntimeException("Unable to copy photo [{$this->path}] to the [{$disk}] disk.");
            }

            if (! $source->delete($this->path)) {
                throw new RuntimeException("Unable to remove photo [{$this->path}] from the [{$this->diskName()}] disk.");
            }
        }

        $this->forceFill(['disk' => $disk])->save();
    }

    /**
     * Public photos are served by the web server; private ones through a route
     * that only the donor and moderators can open.
     *
     * @return Attribute<string, never>
     */
    protected function url(): Attribute
    {
        return Attribute::get(fn (): string => $this->diskName() === self::PUBLIC_DISK
            ? Storage::disk(self::PUBLIC_DISK)->url($this->path)
            : route('items.photos.show', $this));
    }
}
