<?php

use App\Support\ListingScreener;

beforeEach(function () {
    config(['moderation.blocked_terms' => ['cocaina', 'arma', 'vende-se', 'fogo de artificio', 'euros']]);
});

test('blocked terms are found despite the usual disguises', function (string $text, array $expected) {
    expect((new ListingScreener)->flaggedTerms($text))->toBe($expected);
})->with([
    'plain' => ['Tenho cocaina para dar', ['cocaina']],
    'accents and capitals' => ['COCAÍNA de boa qualidade', ['cocaina']],
    'digits as letters' => ['c0c41n4 barata', ['cocaina']],
    'spaced out letters' => ['dou c o c a i n a hoje', ['cocaina']],
    'punctuation between letters' => ['c.o.c.a.i.n.a', ['cocaina']],
    'hyphenated term' => ['Vende-se sofá', ['vende-se']],
    'phrase' => ['Caixa de fogo de artifício', ['fogo de artificio']],
    'several terms once each' => ['Arma e mais uma arma por 50 euros', ['arma', 'euros']],
    'euro sign' => ['Sofá por 50€', ['euros']],
    'invisible characters' => ["coca\u{200B}ina", ['cocaina']],
    'soft hyphen' => ["co\u{00AD}caina", ['cocaina']],
]);

test('ordinary donations are not flagged', function (string $text) {
    expect((new ListingScreener)->flaggedTerms($text))->toBe([]);
})->with([
    'word that contains a term' => ['Armário de duas portas'],
    'numbers stay numbers' => ['Bicicleta de criança, roda 20'],
    'single letters' => ['Roupa de inverno, tamanhos M e L'],
    'empty' => [''],
]);

test('the title and the description are screened together', function () {
    expect((new ListingScreener)->flaggedTerms('Sofá', 'Custa 20 euros'))->toBe(['euros']);
});

test('the shipped list catches the usual ways of asking for money', function (string $text) {
    config(['moderation.blocked_terms' => (require config_path('moderation.php'))['blocked_terms']]);

    expect((new ListingScreener)->flaggedTerms($text))->not->toBe([]);
})->with(['Aceito MB Way', 'mbway', '1 euro', '20 Euros', '15€', 'Vende-se', 'pago os portes']);
