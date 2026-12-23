<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Amministratore iniziale
    |--------------------------------------------------------------------------
    |
    | Credenziali usate dal seeder per creare l'account di accesso al back office.
    | Email e password si leggono solo dal file .env: nel codice non c'è alcun
    | valore predefinito. Senza password il seeder non crea l'account.
    |
    */

    'admin' => [
        'name' => env('BACKOFFICE_ADMIN_NAME', 'Amministratore'),
        'email' => env('BACKOFFICE_ADMIN_EMAIL'),
        'password' => env('BACKOFFICE_ADMIN_PASSWORD'),
    ],

];
