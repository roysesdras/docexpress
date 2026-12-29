<?php

declare(strict_types=1);

namespace App\Documents\Administrative;

use App\Documents\DocumentTypeInterface;

final class ServiceOfferDocument implements DocumentTypeInterface
{
    public function type(): string { return 'service_offer'; }
    public function label(): string { return 'Offre de services'; }
    public function shortLabel(): string { return 'Offre de services'; }
    public function category(): string { return 'administrative'; }
    public function level(): string { return 'ai_assisted'; }
    public function prefix(): string { return 'OFS'; }
    public function pdfTemplate(): string { return 'administrative/editorial'; }
    public function convertibleTo(): ?string { return 'quote'; }
    public function conversionLabel(): ?string { return 'Convertir en devis'; }
    public function supportsWord(): bool { return true; }
    public function hasItems(): bool { return false; }
}
