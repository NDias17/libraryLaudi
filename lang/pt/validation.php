<?php

/*
 * Só as regras usadas nos formulários de autenticação e perfil. As restantes
 * continuam a usar o idioma de recurso (`APP_FALLBACK_LOCALE`).
 */
return [
    'confirmed' => 'A confirmação do campo :attribute não coincide.',
    'current_password' => 'A palavra-passe não está correcta.',
    'email' => 'O campo :attribute tem de ser um endereço de email válido.',
    'lowercase' => 'O campo :attribute tem de estar em minúsculas.',
    'max' => [
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'min' => [
        'string' => 'O campo :attribute tem de ter pelo menos :min caracteres.',
    ],
    'required' => 'O campo :attribute é obrigatório.',
    'unique' => 'Este valor do campo :attribute já está a ser utilizado.',

    'attributes' => [
        'body' => 'texto',
        'color' => 'cor',
        'current_password' => 'palavra-passe actual',
        'email' => 'email',
        'name' => 'nome',
        'password' => 'palavra-passe',
        'password_confirmation' => 'confirmação da palavra-passe',
    ],
];
