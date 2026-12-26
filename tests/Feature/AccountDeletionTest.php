<?php

use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('deleting an account removes its donations, photo files and requests', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $item = Item::factory()->for($user)->create();
    $path = UploadedFile::fake()->image('cama.jpg')->store($item->photoDirectory(), 'public');
    $item->photos()->create(['path' => $path, 'position' => 1]);

    Interest::factory()->for($item)->create();
    $sent = Interest::factory()->for($user)->create();

    $otherItem = Item::factory()->create();
    $otherPath = UploadedFile::fake()->image('mesa.jpg')->store($otherItem->photoDirectory(), 'public');
    $otherItem->photos()->create(['path' => $otherPath, 'position' => 1]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($user->id))->toBeNull()
        ->and(Item::find($item->id))->toBeNull()
        ->and(Interest::count())->toBe(0)
        ->and(Interest::find($sent->id))->toBeNull()
        ->and(ItemPhoto::count())->toBe(1);

    Storage::disk('public')->assertMissing($path);
    Storage::disk('public')->assertExists($otherPath);
});
