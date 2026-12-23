<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Historical = 'historical';
    case Excluded = 'excluded';
    case Detected = 'detected';
    case Queued = 'queued';
    case Processing = 'processing';
    case ProposalReady = 'proposal_ready';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Redo = 'redo';
    case Error = 'error';

    public function label(): string
    {
        return match ($this) {
            self::Historical => 'Storico',
            self::Excluded => 'Escluso',
            self::Detected => 'Rilevato',
            self::Queued => 'In coda',
            self::Processing => 'In elaborazione',
            self::ProposalReady => 'Proposta pronta',
            self::InReview => 'In revisione',
            self::Approved => 'Approvato',
            self::Redo => 'Da rifare',
            self::Error => 'Errore',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::ProposalReady, self::InReview => 'bg-amber-100 text-amber-800',
            self::Approved => 'bg-emerald-100 text-emerald-800',
            self::Error => 'bg-red-100 text-red-800',
            self::Redo => 'bg-orange-100 text-orange-800',
            default => 'bg-stone-100 text-stone-700',
        };
    }

    /**
     * States in which a person is expected to look at the proposal.
     *
     * @return list<self>
     */
    public static function awaitingReview(): array
    {
        return [self::ProposalReady, self::InReview];
    }

    public function isAwaitingReview(): bool
    {
        return in_array($this, self::awaitingReview(), true);
    }
}
