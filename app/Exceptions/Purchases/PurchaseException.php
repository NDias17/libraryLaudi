<?php

namespace App\Exceptions\Purchases;

use DomainException;

final class PurchaseException extends DomainException
{
    public static function ebookNotPublished(): self
    {
        return new self('O Ebook não está publicado.');
    }

    public static function alreadyOwned(): self
    {
        return new self('Já tem este Ebook.');
    }

    public static function activePurchaseExists(): self
    {
        return new self('Já existe uma compra em curso para este Ebook.');
    }

    public static function notAwaitingProof(): self
    {
        return new self('A compra não está a aguardar um comprovativo.');
    }

    public static function proofTypeNotAllowed(): self
    {
        return new self('O comprovativo tem de ser PDF, JPG ou PNG.');
    }

    public static function proofTooLarge(int $maxKb): self
    {
        return new self(sprintf('O comprovativo não pode ter mais de %d KB.', $maxKb));
    }

    public static function proofUploadFailed(): self
    {
        return new self('Não foi possível guardar o comprovativo.');
    }

    public static function couponNotOwned(): self
    {
        return new self('Este cupão não está disponível para a tua conta.');
    }

    public static function couponWrongEbook(): self
    {
        return new self('Este cupão não é válido para este Ebook.');
    }

    public static function couponExpired(): self
    {
        return new self('Este cupão terminou a validade.');
    }

    public static function couponUnavailable(): self
    {
        return new self('Este cupão já foi usado ou está reservado noutra compra.');
    }

    public static function couponNotYetValid(): self
    {
        return new self('Este cupão ainda não está válido.');
    }

    public static function couponReservationMismatch(): self
    {
        return new self('A reserva do cupão desta compra já não é válida.');
    }

    public static function purchaseExpired(): self
    {
        return new self('O prazo para submeter o comprovativo terminou. Inicia uma nova compra.');
    }
}
