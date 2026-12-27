<?php

use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('guests cannot download personal data', function () {
    $this->get(route('profile.data'))->assertRedirect(route('login'));
});

test('a user can download a copy of their own data', function () {
    $user = User::factory()->create(['name' => 'Maria Santos', 'email' => 'maria@example.com', 'phone' => '912345678']);
    $item = Item::factory()->for($user)->create(['title' => 'Cama de solteiro', 'description' => 'Colchão não incluído.']);
    $item->photos()->create(['path' => 'items/1/cama.jpg', 'position' => 1]);

    $requester = User::factory()->create(['name' => 'Rui Costa', 'email' => 'rui@example.com', 'phone' => '961112233']);
    Interest::factory()->for($item)->for($requester)->create(['message' => 'Posso ir buscar.']);

    $otherItem = Item::factory()->create(['title' => 'Mesa de jantar']);
    Interest::factory()->for($otherItem)->for($user)->accepted()->create(['message' => 'Ainda está disponível?']);

    DB::table('sessions')->insert([
        'id' => 'abc', 'user_id' => $user->id, 'ip_address' => '203.0.113.7', 'user_agent' => 'Firefox', 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    $response = $this->actingAs($user)->get(route('profile.data'));

    $response->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="quem-quer-os-meus-dados.json"')
        ->assertJsonPath('conta.nome', 'Maria Santos')
        ->assertJsonPath('conta.email', 'maria@example.com')
        ->assertJsonPath('conta.telefone', '912345678')
        ->assertJsonPath('conta.versao_dos_termos', config('legal.terms_version'))
        ->assertJsonCount(1, 'doacoes')
        ->assertJsonPath('doacoes.0.titulo', 'Cama de solteiro')
        ->assertJsonCount(1, 'doacoes.0.fotos')
        ->assertJsonCount(1, 'pedidos_enviados')
        ->assertJsonPath('pedidos_enviados.0.doacao', 'Mesa de jantar')
        ->assertJsonPath('pedidos_enviados.0.estado', 'Aceite')
        ->assertJsonCount(1, 'pedidos_recebidos')
        ->assertJsonPath('pedidos_recebidos.0.de', 'Rui')
        ->assertJsonPath('pedidos_recebidos.0.mensagem', 'Posso ir buscar.')
        ->assertJsonPath('sessoes.0.endereco_ip', '203.0.113.7');

    // The export is readable as it is, without escaped accents.
    expect($response->getContent())->toContain('"doacoes"')->toContain('Colchão não incluído.');
});

test('the export never contains other people\'s contact details or data', function () {
    $user = User::factory()->create(['name' => 'Maria Santos']);
    $item = Item::factory()->for($user)->create(['title' => 'Cama', 'description' => 'Em pinho.', 'locality' => 'Benfica']);

    $requester = User::factory()->create(['name' => 'Rui Costa', 'email' => 'rui@example.com', 'phone' => '961112233']);
    Interest::factory()->for($item)->for($requester)->accepted()->create(['message' => 'Posso ir buscar.']);

    $donor = User::factory()->create(['name' => 'Joana Lopes', 'email' => 'joana@example.com', 'phone' => '930000000']);
    Interest::factory()->for(Item::factory()->for($donor)->state(['title' => 'Mesa', 'locality' => 'Almada']))->for($user)->accepted()->create(['message' => 'Olá']);

    Item::factory()->for($donor)->create(['title' => 'Mesa de outra pessoa']);
    DB::table('sessions')->insert([
        'id' => 'xyz', 'user_id' => $donor->id, 'ip_address' => '198.51.100.9', 'user_agent' => 'Safari', 'payload' => '', 'last_activity' => now()->timestamp,
    ]);

    $content = $this->actingAs($user)->get(route('profile.data'))->getContent();

    expect($content)
        ->not->toContain('rui@example.com')
        ->not->toContain('961112233')
        ->not->toContain('Costa')
        ->not->toContain('joana@example.com')
        ->not->toContain('930000000')
        ->not->toContain('Lopes')
        ->not->toContain('Mesa de outra pessoa')
        ->not->toContain('198.51.100.9');
});

test('the export is available before the email is verified and is never cached', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('profile.data'))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertJsonPath('conta.email_confirmado_em', null);
});

test('downloading the data does not use up the limit of other actions', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->actingAs($user)->get(route('profile.data'))->assertOk();
    }

    $this->actingAs($user)->get(route('profile.data'))->assertTooManyRequests();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();
});
