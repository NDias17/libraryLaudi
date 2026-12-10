<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case AguardaComprovativo = 'aguarda_comprovativo';
    case EmValidacao = 'em_validacao';
    case Aprovada = 'aprovada';
    case Rejeitada = 'rejeitada';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::AguardaComprovativo => 'Aguarda comprovativo',
            self::EmValidacao => 'Em validação',
            self::Aprovada => 'Aprovada',
            self::Rejeitada => 'Rejeitada',
            self::Cancelada => 'Cancelada',
        };
    }

    /**
     * Cor usada pelos badges do painel.
     */
    public function color(): string
    {
        return match ($this) {
            self::AguardaComprovativo => 'gray',
            self::EmValidacao => 'warning',
            self::Aprovada => 'success',
            self::Rejeitada => 'danger',
            self::Cancelada => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Aprovada, self::Cancelada], true);
    }

    public function canSubmitProof(): bool
    {
        return in_array($this, [self::AguardaComprovativo, self::Rejeitada], true);
    }

    public function canBeReviewed(): bool
    {
        return $this === self::EmValidacao;
    }

    public function canBeCancelled(): bool
    {
        return in_array($this, [
            self::AguardaComprovativo,
            self::EmValidacao,
            self::Rejeitada,
        ], true);
    }
}
