<?php

use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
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

test('an account can be deleted before its email is verified', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($user->id))->toBeNull();
});

test('deleting an account also removes its other sessions and reset tokens', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    foreach ([$user, $other] as $index => $owner) {
        DB::table('sessions')->insert([
            'id' => 'session-'.$index, 'user_id' => $owner->id, 'ip_address' => '203.0.113.7', 'user_agent' => 'Firefox', 'payload' => '', 'last_activity' => now()->timestamp,
        ]);
        Password::createToken($owner);
    }

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password']);

    expect(DB::table('sessions')->pluck('user_id')->all())->toBe([$other->id])
        ->and(DB::table('password_reset_tokens')->pluck('email')->all())->toBe([$other->email]);
});
