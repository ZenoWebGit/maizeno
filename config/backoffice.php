<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Amministratore iniziale
    |--------------------------------------------------------------------------
    |
    | Credenziali usate dal seeder per creare l'account di accesso al back office.
    | In produzione impostare valori dedicati nel file .env.
    |
    */

    'admin' => [
        'name' => env('BACKOFFICE_ADMIN_NAME', 'Amministratore'),
        'email' => env('BACKOFFICE_ADMIN_EMAIL', 'admin@maizeno.it'),
        'password' => env('BACKOFFICE_ADMIN_PASSWORD', 'MaizenoAdmin2026!'),
    ],

];
