<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Claude
    |--------------------------------------------------------------------------
    |
    | La chiave sta solo nel file .env del server. Il modello e la profondità
    | di ragionamento si impostano passo per passo.
    |
    */

    'claude' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('HUB_CLAUDE_MODEL', 'claude-opus-5-5'),
        'fallbacks' => (bool) env('HUB_CLAUDE_FALLBACKS', true),
        'timeout' => (int) env('HUB_CLAUDE_TIMEOUT', 300),
        'max_continuations' => 4,
        'steps' => [
            'research' => ['effort' => 'medium', 'max_tokens' => 8000, 'max_searches' => 5],
            'facts' => ['effort' => 'low', 'max_tokens' => 4000],
            'write' => ['effort' => 'medium', 'max_tokens' => 8000],
            'evaluate' => ['effort' => 'low', 'max_tokens' => 4000],
        ],
        // Tetto giornaliero di token per negozio (ingresso + uscita). Null = nessun tetto.
        'daily_token_limit' => env('HUB_DAILY_TOKEN_LIMIT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Scambio con il negozio
    |--------------------------------------------------------------------------
    */

    'shop' => [
        'timeout' => (int) env('HUB_SHOP_TIMEOUT', 20),
        'events_per_poll' => 200,
        // Secondi senza nuovi eventi prima di elaborare un prodotto appena creato.
        'settle_seconds' => (int) env('HUB_SETTLE_SECONDS', 120),
        // Prodotti letti a ogni giro per i negozi in sola lettura.
        'collect_per_poll' => 25,
    ],

    /*
    |--------------------------------------------------------------------------
    | Regole di scrittura controllate dal codice
    |--------------------------------------------------------------------------
    */

    'rules' => [
        'name_max_length' => 128,
        'summary_min_lines' => 4,
        'summary_max_lines' => 10,
        'description_min_length' => 850,
        'description_max_length' => 1250,
        'description_max_paragraphs' => 2,
        'description_max_bold' => 2,
        // Parole che i testi ripetono troppo: quante volte al massimo in una descrizione.
        'overused_words' => ['guardaroba' => 1],
        'meta_description_min_length' => 120,
        'meta_description_max_length' => 155,
        'composition_prefix' => 'Composizione:',
        'weight_phrases' => ['Peso invernale', 'Mezza stagione', 'Peso estivo'],
        'forbidden_phrases' => [
            'spedizione gratuita',
            'spedizione gratis',
            'reso gratuito',
            'reso gratis',
            'originale garantito',
            'miglior prezzo',
            'prezzo più basso',
            'consegna in 24',
        ],
        // Oltre questa percentuale due descrizioni sono considerate troppo simili.
        'similarity_threshold' => 80,
        'opening_compare_length' => 60,
        'recent_descriptions' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Autonomia
    |--------------------------------------------------------------------------
    */

    'autonomy' => [
        // Punteggio minimo perché a L2 una scheda venga attivata senza revisione.
        'auto_activation_score' => 85,
    ],

    // Quante schede già scritte riceve il modello a ogni richiesta: prima quelle della stessa marca.
    'examples_per_request' => 100,

    /*
    |--------------------------------------------------------------------------
    | Esempi presi dal catalogo
    |--------------------------------------------------------------------------
    |
    | Le schede già scritte sul negozio fanno da modello. Quelle ancora grezze
    | (nome in maiuscolo, riepilogo senza righe) restano fuori.
    |
    */

    'examples' => [
        'page_size' => 100,
        'min_summary_lines' => 3,
        // Sotto questa lunghezza la descrizione è della vecchia generazione: non viene mostrata come modello.
        'full_description_min_length' => 800,
        // Se tra gli esempi ci sono meno descrizioni lunghe di così, se ne aggiungono da altre schede del negozio.
        'min_with_description' => 10,
    ],

];
