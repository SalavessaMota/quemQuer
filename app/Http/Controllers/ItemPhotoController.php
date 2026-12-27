<?php

namespace App\Http\Controllers;

use App\Models\ItemPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ItemPhotoController extends Controller
{
    /**
     * Serve a photo that is no longer public to its donor or to a moderator.
     */
    public function show(Request $request, ItemPhoto $photo): StreamedResponse|RedirectResponse
    {
        $user = $request->user();

        abort_unless($photo->item->isOwnedBy($user) || $user->is_admin, 404);

        if ($photo->diskName() === ItemPhoto::PUBLIC_DISK) {
            return redirect($photo->url);
        }

        abort_unless(Storage::disk($photo->diskName())->exists($photo->path), 404);

        return Storage::disk($photo->diskName())->response($photo->path, headers: ['Cache-Control' => 'no-store, private']);
    }
}
