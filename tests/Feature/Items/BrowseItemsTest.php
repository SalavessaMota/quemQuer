<?php

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Http\Requests\Items\ItemIndexRequest;
use App\Models\Item;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the home page shows the four latest listed donations', function () {
    Item::factory()->count(5)->create();
    Item::factory()->donated()->create(['title' => 'Already donated']);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->has('latest', 4)
            ->has('categories', count(Category::cases()))
            ->has('districts', count(District::cases())));
});

test('the listing shows available and reserved donations but not donated ones', function () {
    Item::factory()->create(['title' => 'Available']);
    Item::factory()->reserved()->create(['title' => 'Reserved']);
    Item::factory()->donated()->create(['title' => 'Donated']);

    $this->get(route('items.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('items/Index')
            ->where('total', 2)
            ->has('items', 2)
            ->where('items', fn ($items) => collect($items)->pluck('title')->sort()->values()->all() === ['Available', 'Reserved']));
});

test('donations are listed newest first by default and oldest first on request', function () {
    Item::factory()->create(['title' => 'Old', 'created_at' => now()->subDays(3)]);
    Item::factory()->create(['title' => 'New', 'created_at' => now()->subHour()]);

    $this->get(route('items.index'))
        ->assertInertia(fn (Assert $page) => $page->where('items.0.title', 'New')->where('filters.ordem', 'recentes'));

    $this->get(route('items.index', ['ordem' => 'antigas']))
        ->assertInertia(fn (Assert $page) => $page->where('items.0.title', 'Old'));
});

test('donations can be searched by title or description', function () {
    Item::factory()->create(['title' => 'Cama de solteiro', 'description' => 'Em pinho']);
    Item::factory()->create(['title' => 'Mesa', 'description' => 'Combina com a cama']);
    Item::factory()->create(['title' => 'Bicicleta', 'description' => 'Roda 20']);

    $this->get(route('items.index', ['q' => 'cama']))
        ->assertInertia(fn (Assert $page) => $page->where('total', 2)->where('filters.q', 'cama'));
});

test('search wildcards are treated as plain text', function () {
    Item::factory()->count(2)->create(['title' => 'Mesa', 'description' => 'Redonda']);
    Item::factory()->create(['title' => 'Desconto 100% algodão', 'description' => 'Camisola']);

    $this->get(route('items.index', ['q' => '%']))
        ->assertInertia(fn (Assert $page) => $page->where('total', 1));

    $this->get(route('items.index', ['q' => '_']))
        ->assertInertia(fn (Assert $page) => $page->where('total', 0));
});

test('donations can be filtered by category, condition and district', function () {
    Item::factory()->create(['category' => Category::Furniture, 'condition' => Condition::New, 'district' => District::Lisboa]);
    Item::factory()->create(['category' => Category::Furniture, 'condition' => Condition::Used, 'district' => District::Porto]);
    Item::factory()->create(['category' => Category::Books, 'condition' => Condition::Used, 'district' => District::Lisboa]);

    $this->get(route('items.index', ['categoria' => ['moveis']]))
        ->assertInertia(fn (Assert $page) => $page->where('total', 2));

    $this->get(route('items.index', ['categoria' => ['moveis', 'livros'], 'estado' => ['usado']]))
        ->assertInertia(fn (Assert $page) => $page->where('total', 2));

    $this->get(route('items.index', ['distrito' => 'lisboa', 'categoria' => ['livros']]))
        ->assertInertia(fn (Assert $page) => $page->where('total', 1)->where('filters.distrito', 'lisboa'));
});

test('reserved donations can be hidden', function () {
    Item::factory()->create();
    Item::factory()->reserved()->create();

    $this->get(route('items.index', ['reservados' => 0]))
        ->assertInertia(fn (Assert $page) => $page->where('total', 1)->where('filters.reservados', false));

    $this->get(route('items.index'))
        ->assertInertia(fn (Assert $page) => $page->where('filters.reservados', true));
});

test('invalid filters are rejected', function (array $query, string $error) {
    $this->get(route('items.index', $query))->assertSessionHasErrors($error);
})->with([
    'unknown category' => [['categoria' => ['carros']], 'categoria.0'],
    'unknown condition' => [['estado' => ['partido']], 'estado.0'],
    'unknown district' => [['distrito' => 'madrid'], 'distrito'],
    'unknown order' => [['ordem' => 'aleatoria'], 'ordem'],
    'search too long' => [['q' => str_repeat('a', 101)], 'q'],
]);

test('the listing shows one page of donations and more on request, up to a cap', function () {
    Item::factory()->count(ItemIndexRequest::PAGE_SIZE + 3)->create();

    $this->get(route('items.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', ItemIndexRequest::PAGE_SIZE)
            ->where('total', ItemIndexRequest::PAGE_SIZE + 3)
            ->where('shown', ItemIndexRequest::PAGE_SIZE)
            ->where('maxShown', ItemIndexRequest::MAX_SHOWN));

    $this->get(route('items.index', ['mostrar' => 24]))
        ->assertInertia(fn (Assert $page) => $page->has('items', ItemIndexRequest::PAGE_SIZE + 3)->where('shown', 24));

    $this->get(route('items.index', ['mostrar' => 100000]))
        ->assertInertia(fn (Assert $page) => $page->where('shown', ItemIndexRequest::MAX_SHOWN));

    $this->get(route('items.index', ['mostrar' => 1]))
        ->assertInertia(fn (Assert $page) => $page->where('shown', ItemIndexRequest::PAGE_SIZE));
});

test('category counts only include listed donations', function () {
    Item::factory()->count(2)->create(['category' => Category::Books]);
    Item::factory()->donated()->create(['category' => Category::Books]);

    $this->get(route('items.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories', fn ($categories) => collect($categories)->firstWhere('value', 'livros')['count'] === 2
                && collect($categories)->firstWhere('value', 'moveis')['count'] === 0));
});

test('anyone can see a donation, without the donor contact details', function () {
    $donor = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '912345678']);
    $item = Item::factory()->for($donor)->create(['title' => 'Cama']);

    $this->get(route('items.show', $item))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('items/Show')
            ->where('item.title', 'Cama')
            ->where('item.donor', ['id' => $donor->id, 'name' => 'Maria'])
            ->where('isOwner', false)
            ->where('interest', null));
});

test('the donor sees their own donation as its owner', function () {
    $item = Item::factory()->create();

    $this->actingAs($item->user)
        ->get(route('items.show', $item))
        ->assertInertia(fn (Assert $page) => $page->where('isOwner', true)->where('interest', null));
});

test('a donation that does not exist returns 404', function () {
    $this->get(route('items.show', 999))->assertNotFound();
});
