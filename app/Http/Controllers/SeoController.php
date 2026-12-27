<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /** Search engines accept up to 50 000 addresses per sitemap; the newest donations are enough. */
    private const MAX_ITEMS = 5000;

    public function sitemap(): Response
    {
        $pages = collect(['home', 'items.index', 'about', 'legal.rules', 'legal.terms', 'legal.privacy'])
            ->map(fn (string $name): array => ['loc' => route($name), 'lastmod' => null]);

        $items = Item::query()->listed()->latest('updated_at')->limit(self::MAX_ITEMS)->get(['id', 'updated_at'])
            ->map(fn (Item $item): array => ['loc' => route('items.show', $item), 'lastmod' => $item->updated_at->toDateString()]);

        return response()
            ->view('seo.sitemap', ['urls' => $pages->concat($items)->all()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            ...array_map(
                fn (string $path): string => "Disallow: /{$path}",
                ['doar', 'minhas-doacoes', 'pedidos', 'moderacao', 'settings', 'conta-suspensa', 'fotos'],
            ),
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
