<?php

namespace Tests;

use App\Models\ItemPhoto;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pages render without a built Vite manifest, so the suite needs no Node build.
        $this->withoutVite();

        // Tests never touch the real photo folders: deleting a donation removes its whole directory.
        Storage::fake(ItemPhoto::PUBLIC_DISK);
        Storage::fake(ItemPhoto::PRIVATE_DISK);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
