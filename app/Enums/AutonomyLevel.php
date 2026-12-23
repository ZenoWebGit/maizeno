<?php

namespace App\Enums;

enum AutonomyLevel: int
{
    case Simulation = 0;
    case FullReview = 1;
    case SampleReview = 2;
    case AnomaliesOnly = 3;

    public function label(): string
    {
        return match ($this) {
            self::Simulation => 'L0 · Simulazione',
            self::FullReview => 'L1 · Revisione totale',
            self::SampleReview => 'L2 · Revisione a campione',
            self::AnomaliesOnly => 'L3 · Solo anomalie',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Simulation => 'Produce la proposta e la mostra in console. Non scrive nulla sul negozio.',
            self::FullReview => 'Scrive sul prodotto disattivato. Una persona rivede e attiva ogni scheda.',
            self::SampleReview => 'Attiva da solo le schede con punteggio alto e senza dubbi. Le altre vanno in revisione.',
            self::AnomaliesOnly => 'Attiva tutto tranne i casi segnalati.',
        };
    }

    public function writesToShop(): bool
    {
        return $this !== self::Simulation;
    }

    public function canActivateWithoutReview(): bool
    {
        return $this->value >= self::SampleReview->value;
    }
}
