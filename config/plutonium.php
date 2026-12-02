<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Plutonium server key modes
    |--------------------------------------------------------------------------
    |
    | Each key in the pool is tied to one bootstrapper mode. Values must match
    | the PLUTONIUM_MODE egg variable used at server startup.
    |
    */
    'modes' => [
        't6mp' => 'BO2 Multiplayer (t6mp)',
        't6zm' => 'BO2 Zombies (t6zm)',
        't5mp' => 'BO1 Multiplayer (t5mp)',
        't5sp' => 'BO1 Zombies (t5sp)',
        'iw5mp' => 'MW3 Multiplayer (iw5mp)',
    ],

    // Production egg uses PLUTONIUM_SERVER_KEY; newer egg JSON may use PLUTONIUM_KEY.
    'env_key' => env('PLUTONIUM_ENV_KEY', 'PLUTONIUM_SERVER_KEY'),
    'env_key_aliases' => ['PLUTONIUM_SERVER_KEY', 'PLUTONIUM_KEY'],
    'env_mode' => 'PLUTONIUM_MODE',
];
