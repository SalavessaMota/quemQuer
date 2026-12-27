<?php

use App\Exceptions\UnreadablePhotoException;
use App\Models\Item;
use App\Models\User;
use App\Support\PhotoSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

/**
 * A JPEG carrying an EXIF orientation tag and a comment, as a phone camera would produce.
 */
function jpegWithMetadata(int $width, int $height, int $orientation = 1): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    // A red square in the top-left corner shows where each rotation sends it.
    imagefilledrectangle($image, 0, 0, 9, 9, imagecolorallocate($image, 255, 0, 0));

    ob_start();
    imagejpeg($image, null, 95);
    $jpeg = (string) ob_get_clean();

    $tiff = "II*\x00\x08\x00\x00\x00"."\x01\x00"."\x12\x01\x03\x00\x01\x00\x00\x00".pack('v', $orientation)."\x00\x00"."\x00\x00\x00\x00";
    $exif = "Exif\x00\x00".$tiff;
    $comment = 'GPS 38.7223,-9.1393';

    $segments = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif
        ."\xFF\xFE".pack('n', strlen($comment) + 2).$comment;

    return UploadedFile::fake()->createWithContent('foto.jpg', substr($jpeg, 0, 2).$segments.substr($jpeg, 2));
}

/**
 * @return array<string, mixed>
 */
function donationWith(UploadedFile ...$photos): array
{
    return [
        'title' => 'Cama de solteiro',
        'description' => 'Estrutura em pinho.',
        'category' => 'moveis',
        'condition' => 'usado',
        'district' => 'lisboa',
        'photos' => $photos,
        'rules' => '1',
    ];
}

function storedPhoto(): string
{
    return Storage::disk('public')->path(Item::sole()->photos->sole()->path);
}

test('published photos carry no metadata', function () {
    $upload = jpegWithMetadata(40, 20);

    expect($upload->getContent())->toContain('Exif')->toContain('GPS 38.7223');

    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith($upload))
        ->assertSessionHasNoErrors();

    $stored = file_get_contents(storedPhoto());

    expect($stored)->not->toContain('Exif')
        ->and($stored)->not->toContain('GPS 38.7223')
        ->and(getimagesize(storedPhoto())[2])->toBe(IMAGETYPE_JPEG);
});

test('the camera orientation is applied before the metadata is dropped', function (int $orientation, array $size, array $marker) {
    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith(jpegWithMetadata(40, 20, $orientation)))
        ->assertSessionHasNoErrors();

    $stored = imagecreatefromjpeg(storedPhoto());

    expect([imagesx($stored), imagesy($stored)])->toBe($size);

    // Only the corner the red square moved to is red.
    foreach ([[5, 5], [$size[0] - 5, 5], [5, $size[1] - 5], [$size[0] - 5, $size[1] - 5]] as $corner) {
        $colour = imagecolorsforindex($stored, imagecolorat($stored, ...$corner));
        $isRed = $colour['red'] > 180 && $colour['green'] < 80 && $colour['blue'] < 80;

        expect($isRed)->toBe($corner === $marker, 'corner '.implode(',', $corner));
    }
})->with([
    'upright' => [1, [40, 20], [5, 5]],
    'mirrored' => [2, [40, 20], [35, 5]],
    'upside down' => [3, [40, 20], [35, 15]],
    'flipped vertically' => [4, [40, 20], [5, 15]],
    'transposed' => [5, [20, 40], [5, 5]],
    'rotated right' => [6, [20, 40], [15, 5]],
    'transversed' => [7, [20, 40], [15, 35]],
    'rotated left' => [8, [20, 40], [5, 35]],
]);

test('large photos are scaled down and keep their proportions', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith(UploadedFile::fake()->image('grande.jpg', 3200, 1600)))
        ->assertSessionHasNoErrors();

    [$width, $height] = getimagesize(storedPhoto());

    expect([$width, $height])->toBe([PhotoSanitizer::MAX_SIDE, 800]);
});

test('photos keep their format', function (string $name, int $type, string $extension) {
    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith(UploadedFile::fake()->image($name, 30, 30)))
        ->assertSessionHasNoErrors();

    expect(getimagesize(storedPhoto())[2])->toBe($type)
        ->and(storedPhoto())->toEndWith('.'.$extension);
})->with([
    ['foto.jpg', IMAGETYPE_JPEG, 'jpg'],
    ['foto.png', IMAGETYPE_PNG, 'png'],
    ['foto.webp', IMAGETYPE_WEBP, 'webp'],
]);

test('photos that are too big in pixels or cannot be read are rejected', function (Closure $photo) {
    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith($photo()))
        ->assertSessionHasErrors('photos.0');

    expect(Item::count())->toBe(0);
})->with([
    'too wide' => [fn () => UploadedFile::fake()->image('larga.jpg', 6001, 10)],
    'not really an image' => [fn () => UploadedFile::fake()->createWithContent('falsa.jpg', 'not an image')],
]);

test('nothing is kept when one of the photos cannot be processed', function () {
    $sanitizer = Mockery::mock(PhotoSanitizer::class);
    $sanitizer->shouldReceive('sanitize')->once()->andReturn(['contents' => 'first-photo', 'extension' => 'jpg']);
    $sanitizer->shouldReceive('sanitize')->once()->andThrow(new UnreadablePhotoException('broken'));
    $this->app->instance(PhotoSanitizer::class, $sanitizer);

    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith(
            UploadedFile::fake()->image('a.jpg'),
            UploadedFile::fake()->image('b.jpg'),
        ))
        ->assertSessionHasErrors('photos.1');

    expect(Item::count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('a failed update keeps the photos that were going to be removed', function () {
    $user = User::factory()->create();
    $item = Item::factory()->for($user)->create();
    $path = UploadedFile::fake()->image('antiga.jpg')->store($item->photoDirectory(), 'public');
    $photo = $item->photos()->create(['path' => $path, 'position' => 1]);

    $sanitizer = Mockery::mock(PhotoSanitizer::class);
    $sanitizer->shouldReceive('sanitize')->once()->andThrow(new UnreadablePhotoException('broken'));
    $this->app->instance(PhotoSanitizer::class, $sanitizer);

    $this->actingAs($user)
        ->post(route('items.update', $item), [
            ...donationWith(UploadedFile::fake()->image('nova.jpg')),
            'title' => 'Outro título',
            'remove_photos' => [$photo->id],
        ])
        ->assertSessionHasErrors('photos.0');

    expect($item->refresh()->title)->not->toBe('Outro título')
        ->and($item->photos()->count())->toBe(1);

    Storage::disk('public')->assertExists($path);
});

/**
 * A PNG whose header announces the given size, without the pixel data to match.
 */
function pngClaiming(int $width, int $height): UploadedFile
{
    ob_start();
    imagepng(imagecreatetruecolor(1, 1));
    $png = (string) ob_get_clean();

    // Bytes 16 to 23 of a PNG hold the width and height of the image header.
    return UploadedFile::fake()->createWithContent(
        'foto.png',
        substr($png, 0, 16).pack('N', $width).pack('N', $height).substr($png, 24),
    );
}

test('the sanitizer refuses photos with too many pixels before decoding them', function () {
    (new PhotoSanitizer)->sanitize(pngClaiming(6000, 6000));
})->throws(UnreadablePhotoException::class);

test('the sanitizer refuses files that cannot be decoded', function () {
    (new PhotoSanitizer)->sanitize(pngClaiming(20, 20));
})->throws(UnreadablePhotoException::class);

test('a photo within the pixel limit but over the old side limit is accepted', function () {
    expect(5712 * 4284)->toBeLessThanOrEqual(PhotoSanitizer::MAX_PIXELS);

    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith(UploadedFile::fake()->image('larga.jpg', 5712, 10)))
        ->assertSessionHasNoErrors();

    expect(getimagesize(storedPhoto())[0])->toBe(PhotoSanitizer::MAX_SIDE);
});

test('transparent photos stay transparent, also when scaled down', function (int $width, int $height) {
    $image = imagecreatetruecolor($width, $height);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));

    ob_start();
    imagepng($image);
    $upload = UploadedFile::fake()->createWithContent('transparente.png', (string) ob_get_clean());

    $result = (new PhotoSanitizer)->sanitize($upload);
    $stored = imagecreatefromstring($result['contents']);

    expect($result['extension'])->toBe('png')
        ->and((imagecolorat($stored, 1, 1) >> 24) & 0x7F)->toBe(127);
})->with([
    'as is' => [20, 20],
    'scaled down' => [2000, 20],
]);

test('nothing is kept when a photo cannot be written to disk', function () {
    $disk = Mockery::mock(Storage::disk('public'))->makePartial();
    $disk->shouldReceive('put')->andReturn(false);
    Storage::set('public', $disk);

    $this->actingAs(User::factory()->create())
        ->post(route('items.store'), donationWith(UploadedFile::fake()->image('a.jpg')))
        ->assertServerError();

    expect(Item::count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});
