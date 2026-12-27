<?php

use App\Enums\ItemStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\ItemPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * @return array<string, mixed>
 */
function itemPayload(array $overrides = []): array
{
    return [
        'title' => 'Cama de solteiro',
        'description' => 'Estrutura em pinho, em bom estado.',
        'category' => 'moveis',
        'condition' => 'como-novo',
        'district' => 'lisboa',
        'locality' => 'Benfica',
        'photos' => [UploadedFile::fake()->image('cama.jpg')],
        'rules' => '1',
        ...$overrides,
    ];
}

function itemWithStoredPhotos(User $owner, int $photos = 1): Item
{
    $item = Item::factory()->for($owner)->create();

    foreach (range(1, $photos) as $position) {
        $path = UploadedFile::fake()->image("photo-{$position}.jpg")->store($item->photoDirectory(), 'public');
        $item->photos()->create(['path' => $path, 'position' => $position]);
    }

    return $item;
}

test('guests are sent to the login page', function (string $method, string $route) {
    $item = Item::factory()->create();
    $url = route($route, in_array($route, ['items.create', 'items.store', 'items.mine']) ? [] : $item);

    $this->{$method}($url)->assertRedirect(route('login'));
})->with([
    ['get', 'items.create'],
    ['post', 'items.store'],
    ['get', 'items.edit'],
    ['post', 'items.update'],
    ['delete', 'items.destroy'],
    ['patch', 'items.status'],
    ['get', 'items.mine'],
]);

test('users with an unverified email cannot donate', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(route('items.create'))->assertRedirect(route('verification.notice'));
    $this->actingAs($user)->post(route('items.store'), itemPayload())->assertRedirect(route('verification.notice'));

    expect(Item::count())->toBe(0);
});

test('the donation form is shown with its options', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('items.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('items/Create')
            ->has('categories', 8)
            ->has('conditions', 3)
            ->has('districts', 20)
            ->where('maxPhotos', Item::MAX_PHOTOS));
});

test('a user can publish a donation with photos', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('items.store'), itemPayload([
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
    ]));

    $item = Item::sole();

    $response->assertRedirect(route('items.show', $item));

    expect($item->user_id)->toBe($user->id)
        ->and($item->title)->toBe('Cama de solteiro')
        ->and($item->status)->toBe(ItemStatus::Available)
        ->and($item->photos)->toHaveCount(2);

    $item->photos->each(function (ItemPhoto $photo) use ($item) {
        expect($photo->path)->toStartWith("items/{$item->id}/");
        Storage::disk('public')->assertExists($photo->path);
    });
});

test('the owner and status of a new donation cannot be chosen by the client', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->post(route('items.store'), itemPayload([
        'user_id' => $other->id,
        'status' => 'doado',
    ]));

    expect(Item::sole()->user_id)->toBe($user->id)
        ->and(Item::sole()->status)->toBe(ItemStatus::Available);
});

test('a donation needs valid details and photos', function (array $overrides, string $error) {
    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), itemPayload($overrides))
        ->assertSessionHasErrors($error);

    expect(Item::count())->toBe(0);
})->with([
    'no title' => [['title' => ''], 'title'],
    'title too long' => [['title' => str_repeat('a', 121)], 'title'],
    'no description' => [['description' => ''], 'description'],
    'unknown category' => [['category' => 'carros'], 'category'],
    'unknown condition' => [['condition' => 'partido'], 'condition'],
    'unknown district' => [['district' => 'madrid'], 'district'],
    'no photos' => [['photos' => []], 'photos'],
    'rules not accepted' => [['rules' => '0'], 'rules'],
    'too many photos' => [['photos' => array_fill(0, 6, 'placeholder')], 'photos'],
    'not an image' => [fn () => ['photos' => [UploadedFile::fake()->create('notas.pdf', 100, 'application/pdf')]], 'photos.0'],
    'image too large' => [fn () => ['photos' => [UploadedFile::fake()->image('grande.jpg')->size(5121)]], 'photos.0'],
    'unsupported image type' => [fn () => ['photos' => [UploadedFile::fake()->image('animado.gif')]], 'photos.0'],
]);

test('only the owner can open the edit form', function () {
    $item = Item::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('items.edit', $item))->assertForbidden();

    $this->actingAs($item->user)
        ->get(route('items.edit', $item))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('items/Edit')->where('item.id', $item->id));
});

test('the owner can update a donation, adding and removing photos', function () {
    $user = User::factory()->create();
    $item = itemWithStoredPhotos($user, photos: 2);
    [$kept, $removed] = $item->photos->all();

    $this->actingAs($user)
        ->post(route('items.update', $item), itemPayload([
            'title' => 'Cama com gavetas',
            'photos' => [UploadedFile::fake()->image('nova.jpg')],
            'remove_photos' => [$removed->id],
        ]))
        ->assertRedirect(route('items.show', $item));

    $item->refresh();

    expect($item->title)->toBe('Cama com gavetas')
        ->and($item->photos)->toHaveCount(2)
        ->and($item->photos->pluck('id'))->toContain($kept->id)->not->toContain($removed->id);

    Storage::disk('public')->assertMissing($removed->path);
    Storage::disk('public')->assertExists($kept->path);
});

test('a donation can be updated without touching its photos', function () {
    $user = User::factory()->create();
    $item = itemWithStoredPhotos($user);

    $this->actingAs($user)
        ->post(route('items.update', $item), itemPayload(['title' => 'Novo título', 'photos' => []]))
        ->assertSessionHasNoErrors();

    expect($item->refresh()->title)->toBe('Novo título')
        ->and($item->photos)->toHaveCount(1);
});

test('a donation cannot be left without photos or go over the limit', function () {
    $user = User::factory()->create();
    $item = itemWithStoredPhotos($user, photos: 4);

    $this->actingAs($user)
        ->post(route('items.update', $item), itemPayload([
            'photos' => [],
            'remove_photos' => $item->photos->pluck('id')->all(),
        ]))
        ->assertSessionHasErrors('photos');

    $this->actingAs($user)
        ->post(route('items.update', $item), itemPayload([
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ]))
        ->assertSessionHasErrors('photos');

    expect($item->photos()->count())->toBe(4);
});

test('photos of other donations cannot be removed through an update', function () {
    $user = User::factory()->create();
    $item = itemWithStoredPhotos($user);
    $foreign = itemWithStoredPhotos(User::factory()->create())->photos->first();

    $this->actingAs($user)
        ->post(route('items.update', $item), itemPayload(['photos' => [], 'remove_photos' => [$foreign->id]]))
        ->assertSessionHasNoErrors();

    expect(ItemPhoto::find($foreign->id))->not->toBeNull();
    Storage::disk('public')->assertExists($foreign->path);
});

test('other users cannot update, delete or change the status of a donation', function () {
    $item = itemWithStoredPhotos(User::factory()->create());
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->post(route('items.update', $item), itemPayload(['title' => 'Hacked']))->assertForbidden();
    $this->actingAs($intruder)->delete(route('items.destroy', $item))->assertForbidden();
    $this->actingAs($intruder)->patch(route('items.status', $item), ['status' => 'doado'])->assertForbidden();

    $item->refresh();

    expect($item->title)->not->toBe('Hacked')
        ->and($item->status)->toBe(ItemStatus::Available);
    Storage::disk('public')->assertExists($item->photos->first()->path);
});

test('the owner can delete a donation together with its photos and requests', function () {
    $user = User::factory()->create();
    $item = itemWithStoredPhotos($user, photos: 2);
    $paths = $item->photos->pluck('path');
    Interest::factory()->for($item)->create();

    $this->actingAs($user)
        ->delete(route('items.destroy', $item))
        ->assertRedirect(route('items.mine'));

    expect(Item::count())->toBe(0)
        ->and(ItemPhoto::count())->toBe(0)
        ->and(Interest::count())->toBe(0);

    $paths->each(fn (string $path) => Storage::disk('public')->assertMissing($path));
});

test('the owner can change the status of a donation', function () {
    $item = Item::factory()->create();

    $this->actingAs($item->user)
        ->from(route('items.mine'))
        ->patch(route('items.status', $item), ['status' => 'doado'])
        ->assertRedirect(route('items.mine'));

    expect($item->refresh()->status)->toBe(ItemStatus::Donated);

    $this->actingAs($item->user)
        ->patch(route('items.status', $item), ['status' => 'perdido'])
        ->assertSessionHasErrors('status');
});

test('my donations lists only the user\'s own items with their pending requests', function () {
    $user = User::factory()->create();
    $mine = Item::factory()->for($user)->create();
    Item::factory()->for($user)->donated()->create();
    Item::factory()->create();

    Interest::factory()->for($mine)->count(2)->create();
    Interest::factory()->for($mine)->declined()->create();

    $this->actingAs($user)
        ->get(route('items.mine'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('items/Mine')
            ->has('items', 2)
            ->where('items', fn ($items) => collect($items)->firstWhere('id', $mine->id)['pending_interests'] === 2)
            ->has('statuses', 3));
});
