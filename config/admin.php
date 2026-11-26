<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Primeiro administrador
    |--------------------------------------------------------------------------
    |
    | Usado apenas pelo AdminUserSeeder. Nunca colocar credenciais reais no
    | repositório; definir estas variáveis no .env local ou no ambiente.
    |
    */

    'name' => env('ADMIN_NAME', 'Administrador Laudi Maison'),

    'email' => env('ADMIN_EMAIL'),

    'password' => env('ADMIN_PASSWORD'),

];
