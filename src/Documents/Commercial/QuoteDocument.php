<?php

declare(strict_types=1);

namespace App\Documents\Commercial;

use App\Documents\DocumentTypeInterface;

final class QuoteDocument implements DocumentTypeInterface
{
    public function type(): string { return 'quote'; }
    public function label(): string { return 'Devis professionnel'; }
    public function shortLabel(): string { return 'Devis'; }
    public function category(): string { return 'commercial'; }
    public function level(): string { return 'structured'; }
    public function prefix(): string { return 'DEV'; }
    public function pdfTemplate(): string { return 'commercial/document'; }
    public function convertibleTo(): ?string { return 'invoice'; }
    public function conversionLabel(): ?string { return 'Convertir en facture'; }
    public function supportsWord(): bool { return false; }
    public function hasItems(): bool { return true; }
}
