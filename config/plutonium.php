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

    'env_key' => 'PLUTONIUM_KEY',
    'env_mode' => 'PLUTONIUM_MODE',
];
