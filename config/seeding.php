<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeder Password
    |--------------------------------------------------------------------------
    |
    | Password default untuk user contoh di environment local/testing.
    | Nilai ini hanya dipakai oleh database seeder, bukan autentikasi.
    |
    */

    'user_password' => env('SEED_USER_PASSWORD', 'password'),

];
