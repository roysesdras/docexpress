<?php

declare(strict_types=1);

namespace App\Documents\Organizational;

use App\Documents\DocumentTypeInterface;

final class MinutesPvDocument implements DocumentTypeInterface
{
    public function type(): string { return 'minutes_pv'; }
    public function label(): string { return 'Procès-verbal (PV)'; }
    public function shortLabel(): string { return 'Procès-verbal'; }
    public function category(): string { return 'organizational'; }
    public function level(): string { return 'ai_assisted'; }
    public function prefix(): string { return 'PV'; }
    public function pdfTemplate(): string { return 'administrative/editorial'; }
    public function convertibleTo(): ?string { return null; }
    public function conversionLabel(): ?string { return null; }
    public function supportsWord(): bool { return true; }
    public function hasItems(): bool { return false; }
}
