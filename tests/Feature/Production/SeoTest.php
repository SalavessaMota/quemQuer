<?php

use App\Models\Item;
use App\Models\User;

test('the sitemap lists the public pages and donations only', function () {
    $listed = Item::factory()->create(['updated_at' => '2026-12-20 10:00:00']);
    $pending = Item::factory()->pendingReview()->create();
    $removed = Item::factory()->removed()->create();
    $suspended = Item::factory()->for(User::factory()->create(['suspended_at' => now()]))->create();

    $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xml = simplexml_load_string($response->getContent());
    $locations = [];

    foreach ($xml->url as $url) {
        $locations[] = (string) $url->loc;
    }

    expect($xml)->not->toBeFalse()
        ->and($locations)->toContain(route('home'), route('items.index'), route('about'), route('legal.rules'), route('legal.terms'), route('legal.privacy'), route('items.show', $listed))
        ->not->toContain(route('items.show', $pending))
        ->not->toContain(route('items.show', $removed))
        ->not->toContain(route('items.show', $suspended))
        ->and($response->getContent())->toContain('<lastmod>2026-12-20</lastmod>');
});

test('robots.txt points to the sitemap and keeps private areas out', function () {
    expect(file_exists(public_path('robots.txt')))->toBeFalse();

    $this->get('/robots.txt')->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('User-agent: *')
        ->assertSee('Disallow: /pedidos')
        ->assertSee('Disallow: /moderacao')
        ->assertSee('Disallow: /settings')
        ->assertSee('Sitemap: '.route('sitemap'))
        ->assertDontSee('Disallow: /doacoes');
});

test('pages carry a default link preview written by the server', function () {
    $this->get(route('home'))->assertOk()
        ->assertSee('<meta property="og:title" content="'.e(config('app.name')).'">', false)
        ->assertSee('<meta property="og:image" content="'.url('/images/logo-mark.png').'">', false)
        ->assertSee('<meta name="twitter:card" content="summary">', false)
        ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
        ->assertSee('<meta name="description" content="O que está parado em tua casa', false)
        ->assertDontSee('noindex');
});

test('a donation has its own link preview with title, text and photo', function () {
    $item = Item::factory()->create([
        'title' => 'Cama "de" solteiro <b>',
        'description' => "Em bom estado.\n\n".str_repeat('Muito texto. ', 40),
    ]);
    $item->photos()->create(['path' => 'items/1/cama.jpg', 'position' => 1]);

    $response = $this->get(route('items.show', $item))->assertOk();

    $response
        ->assertSee('<meta property="og:title" content="Cama &quot;de&quot; solteiro &lt;b&gt; · '.e(config('app.name')).'">', false)
        ->assertSee('<meta property="og:description" content="Em bom estado. Muito texto.', false)
        ->assertSee('items/1/cama.jpg">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<link rel="canonical" href="'.route('items.show', $item).'">', false)
        ->assertDontSee('noindex');

    preg_match('/og:description" content="([^"]*)"/', $response->getContent(), $match);
    expect(mb_strlen(html_entity_decode($match[1])))->toBeLessThanOrEqual(163);

    preg_match('/og:image" content="([^"]*)"/', $response->getContent(), $match);
    expect($match[1])->toStartWith('http');
});

test('a donation that is not public gives nothing away and is kept out of search engines', function () {
    $item = Item::factory()->pendingReview()->create(['title' => 'Segredo', 'description' => 'Ainda por rever.']);

    $this->actingAs($item->user)->get(route('items.show', $item))->assertOk()
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertSee('<meta property="og:title" content="'.e(config('app.name')).'">', false)
        ->assertDontSee('og:description" content="Ainda por rever.', false);
});
