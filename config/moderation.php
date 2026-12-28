<?php

return [

    /*
    | How many of an account's first donations are reviewed by a moderator
    | before they become public.
    */
    'review_first_items' => (int) env('MODERATION_REVIEW_FIRST_ITEMS', 1),

    // Daily limits per account.
    'daily_items' => (int) env('MODERATION_DAILY_ITEMS', 5),
    'daily_interests' => (int) env('MODERATION_DAILY_INTERESTS', 10),

    // A donation cannot be deleted for this many days after one of its requests was accepted.
    'keep_accepted_days' => (int) env('MODERATION_KEEP_ACCEPTED_DAYS', 30),

    // The copy of a reported conversation is erased this many days after its report is closed.
    'transcript_days' => (int) env('MODERATION_TRANSCRIPT_DAYS', 30),

    // Messages one account can send per hour, across all conversations.
    'hourly_messages' => (int) env('MODERATION_HOURLY_MESSAGES', 30),

    // Unanswered requests one account can have at a time, so nobody asks for everything.
    'max_pending_interests' => (int) env('MODERATION_MAX_PENDING_INTERESTS', 5),

    /*
    | A public donation reported by this many different accounts is hidden
    | until a moderator looks at it.
    */
    'reports_to_hide' => (int) env('MODERATION_REPORTS_TO_HIDE', 3),

    // Reports from accounts younger than this do not count towards hiding.
    'report_min_account_age_days' => (int) env('MODERATION_REPORT_MIN_ACCOUNT_AGE_DAYS', 2),

    /*
    | After a donation is removed or hidden by reports, every new donation
    | of that account is reviewed for this many days, even if the removed
    | one is deleted.
    */
    'review_after_removal_days' => (int) env('MODERATION_REVIEW_AFTER_REMOVAL_DAYS', 30),

    /*
    | Secret used to fingerprint the emails of suspended accounts that were
    | deleted. Changing it forgets every blocked email.
    */
    'blocked_email_key' => env('BLOCKED_EMAIL_KEY') ?: env('APP_KEY'),

    // Adding photos to a public donation sends it back to review.
    'review_photo_changes' => (bool) env('MODERATION_REVIEW_PHOTO_CHANGES', true),

    /*
    | Words and phrases that send a donation to review instead of publishing
    | it. Write them in lower case, without accents; matching ignores case,
    | accents, punctuation, spaced-out letters and digits used as letters.
    */
    'blocked_terms' => [
        // Drugs
        'droga', 'drogas', 'cocaina', 'heroina', 'haxixe', 'marijuana', 'canabis', 'cannabis',
        'ecstasy', 'mdma', 'lsd', 'anfetamina', 'anfetaminas', 'metanfetamina', 'crack', 'ganza',
        // Medicines
        'medicamento', 'medicamentos', 'comprimido', 'comprimidos', 'xanax', 'valium', 'viagra', 'tramadol',
        'morfina', 'oxicodona', 'fentanil',
        // Weapons and explosives
        'arma', 'armas', 'pistola', 'pistolas', 'revolver', 'espingarda', 'cacadeira', 'municao',
        'municoes', 'explosivo', 'explosivos', 'petardo', 'petardos', 'fogo de artificio',
        // Alcohol and tobacco
        'tabaco', 'cigarro', 'cigarros', 'bebidas alcoolicas',
        // Counterfeits and adult content
        'contrafeito', 'contrafeita', 'contrafacao', 'pornografia',
        // Signs that money is involved
        'vendo', 'vende-se', 'preco', 'euro', 'euros', 'mbway', 'mb way', 'paypal', 'pagamento', 'portes',
    ],

    /*
    | Words that put a safety warning under a message in a conversation. The
    | message is still delivered: the warning is for the person who reads it.
    */
    'message_warning_terms' => [
        'mbway', 'mb way', 'paypal', 'revolut', 'transferencia', 'transfere', 'transferir', 'iban',
        'pagamento', 'pagar', 'pagas', 'paga', 'pague', 'portes', 'transportadora', 'estafeta', 'caucao',
        'euro', 'euros', 'dinheiro', 'codigo', 'codigos', 'pin',
    ],

];
