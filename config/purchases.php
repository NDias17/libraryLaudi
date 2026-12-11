<?php

use App\Enums\UserRole;

return [

    /*
    |--------------------------------------------------------------------------
    | Comprovativos de compra
    |--------------------------------------------------------------------------
    |
    | O comprovativo é guardado no disco privado `proofs`. O limite é em
    | quilobytes e o tipo é validado pelo conteúdo, não pela extensão.
    |
    */

    'proof_max_kb' => (int) env('PURCHASE_PROOF_MAX_KB', 5120),

    /*
    | Prazo para submeter o comprovativo, em horas. Uma compra em
    | `aguarda_comprovativo` que o ultrapasse é cancelada automaticamente e
    | liberta o cupão reservado. O valor é configurável porque é uma decisão
    | de produto, não uma regra dos cupões.
    */
    'proof_deadline_hours' => (int) env('PURCHASE_PROOF_DEADLINE_HOURS', 48),

    'proof_mime_types' => [
        'application/pdf',
        'image/jpeg',
        'image/jpg',
        'image/png',
    ],

    /*
    |--------------------------------------------------------------------------
    | Destinatários das notificações de revisão
    |--------------------------------------------------------------------------
    |
    | A equipa é resolvida por papel, não por emails fixos no código.
    |
    */

    'review_roles' => [UserRole::Admin->value, UserRole::Developer->value],

    /*
    |--------------------------------------------------------------------------
    | Dados de pagamento manual
    |--------------------------------------------------------------------------
    |
    | Os dados bancários não são inventados nem versionados. Preenche as
    | variáveis de ambiente com os dados reais antes de abrir as compras.
    | Os campos vazios não aparecem na interface.
    |
    */

    'payment' => [
        'instructions' => env(
            'PURCHASE_PAYMENT_INSTRUCTIONS',
            'Paga por Multicaixa Express ou transferência bancária e envia o comprovativo. A validação demora até 24 horas.',
        ),
        'bank_name' => env('PURCHASE_PAYMENT_BANK_NAME'),
        'account_name' => env('PURCHASE_PAYMENT_ACCOUNT_NAME'),
        'iban' => env('PURCHASE_PAYMENT_IBAN'),
        'phone' => env('PURCHASE_PAYMENT_PHONE'),
        'support_hours' => env('PURCHASE_SUPPORT_HOURS'),
        'whatsapp' => env('PURCHASE_SUPPORT_WHATSAPP'),
    ],

];
