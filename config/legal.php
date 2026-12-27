<?php

return [

    /*
    | Version of the terms a user accepts on registration. Bump it whenever
    | the terms or the donation rules change in substance.
    */
    'terms_version' => '2026-12-27',

    /*
    | While true, the legal pages show a notice saying the texts have not
    | been reviewed by a lawyer yet.
    */
    'draft' => ! in_array(env('LEGAL_DRAFT', true), [false, '0', 'no', 'off'], true),

    /*
    | Date the privacy policy last changed. It moves independently of the
    | terms, which users accept by version.
    */
    'privacy_updated' => '2026-12-27',

    'minimum_age' => 18,

    /*
    | Who runs the platform. Shown on the legal pages; values left empty
    | appear there as "to be defined".
    */
    'operator' => [
        'name' => env('LEGAL_OPERATOR_NAME') ?: null,
        'tax_id' => env('LEGAL_OPERATOR_TAX_ID') ?: null,
        'address' => env('LEGAL_OPERATOR_ADDRESS') ?: null,
        'email' => env('LEGAL_CONTACT_EMAIL') ?: null,
    ],

    'prohibited_items' => [
        'Drogas e qualquer substância ilegal',
        'Medicamentos e produtos de saúde sujeitos a receita',
        'Alimentos, bebidas alcoólicas e tabaco',
        'Armas, munições, réplicas e material pirotécnico',
        'Animais',
        'Químicos, combustíveis, botijas de gás e outros produtos perigosos',
        'Cadeiras auto e capacetes',
        'Produtos recolhidos pelo fabricante ou que não cumpram as normas de segurança',
        'Contrafações e cópias ilegais',
        'Veículos a motor',
        'Conteúdo para adultos',
        'Qualquer bem cuja posse ou entrega seja ilegal',
    ],

];
