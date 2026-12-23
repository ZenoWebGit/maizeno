<?php

namespace App\Enums;

enum ReviewAction: string
{
    case Approved = 'approved';
    case ApprovedWithoutActivation = 'approved_without_activation';
    case AutoApproved = 'auto_approved';
    case SentBack = 'sent_back';
    case Restored = 'restored';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Approvata e attivata',
            self::ApprovedWithoutActivation => 'Approvata senza attivare',
            self::AutoApproved => 'Attivata dal sistema',
            self::SentBack => 'Rimandata con nota',
            self::Restored => 'Ripristinato l\'originale',
        };
    }
}
