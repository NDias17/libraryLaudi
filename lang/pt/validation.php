<?php

/*
 * Regras usadas nos formulários e pedidos da aplicação, mais as de
 * `Password::defaults()`. As restantes usam o `APP_FALLBACK_LOCALE`.
 */
return [
    'array' => 'O campo :attribute tem de ser uma lista.',
    'between' => [
        'array' => 'O campo :attribute tem de ter entre :min e :max elementos.',
        'file' => 'O ficheiro :attribute tem de ter entre :min e :max kilobytes.',
        'numeric' => 'O campo :attribute tem de estar entre :min e :max.',
        'string' => 'O campo :attribute tem de ter entre :min e :max caracteres.',
    ],
    'boolean' => 'O campo :attribute tem de ser verdadeiro ou falso.',
    'confirmed' => 'A confirmação do campo :attribute não coincide.',
    'current_password' => 'A palavra-passe não está correcta.',
    'email' => 'O campo :attribute tem de ser um endereço de email válido.',
    'enum' => 'O valor escolhido para :attribute não é válido.',
    'exists' => 'O valor escolhido para :attribute não é válido.',
    'file' => 'O campo :attribute tem de ser um ficheiro.',
    'gt' => [
        'array' => 'O campo :attribute tem de ter mais de :value elementos.',
        'file' => 'O ficheiro :attribute tem de ter mais de :value kilobytes.',
        'numeric' => 'O campo :attribute tem de ser maior do que :value.',
        'string' => 'O campo :attribute tem de ter mais de :value caracteres.',
    ],
    'image' => 'O campo :attribute tem de ser uma imagem.',
    'in' => 'O valor escolhido para :attribute não é válido.',
    'integer' => 'O campo :attribute tem de ser um número inteiro.',
    'lowercase' => 'O campo :attribute tem de estar em minúsculas.',
    'max' => [
        'array' => 'O campo :attribute não pode ter mais de :max elementos.',
        'file' => 'O ficheiro :attribute não pode ter mais de :max kilobytes.',
        'numeric' => 'O campo :attribute não pode ser maior do que :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'mimes' => 'O campo :attribute tem de ser um ficheiro do tipo: :values.',
    'mimetypes' => 'O campo :attribute tem de ser um ficheiro do tipo: :values.',
    'min' => [
        'array' => 'O campo :attribute tem de ter pelo menos :min elementos.',
        'file' => 'O ficheiro :attribute tem de ter pelo menos :min kilobytes.',
        'numeric' => 'O campo :attribute tem de ser pelo menos :min.',
        'string' => 'O campo :attribute tem de ter pelo menos :min caracteres.',
    ],
    'numeric' => 'O campo :attribute tem de ser um número.',
    'password' => [
        'letters' => 'O campo :attribute tem de ter pelo menos uma letra.',
        'mixed' => 'O campo :attribute tem de ter pelo menos uma maiúscula e uma minúscula.',
        'numbers' => 'O campo :attribute tem de ter pelo menos um número.',
        'symbols' => 'O campo :attribute tem de ter pelo menos um símbolo.',
        'uncompromised' => 'Este valor do campo :attribute apareceu numa fuga de dados. Escolhe outro.',
    ],
    'regex' => 'O formato do campo :attribute não é válido.',
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute tem de ser texto.',
    'unique' => 'Este valor do campo :attribute já está a ser utilizado.',
    'uploaded' => 'Não foi possível carregar o ficheiro :attribute.',
    'url' => 'O campo :attribute tem de ser um endereço válido.',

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
