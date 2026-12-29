<?php

declare(strict_types=1);

namespace App\Documents\Commercial;

use App\Documents\DocumentTypeInterface;

final class PurchaseOrderDocument implements DocumentTypeInterface
{
    public function type(): string { return 'purchase_order'; }
    public function label(): string { return 'Bon de commande'; }
    public function shortLabel(): string { return 'Bon de commande'; }
    public function category(): string { return 'commercial'; }
    public function level(): string { return 'structured'; }
    public function prefix(): string { return 'BDC'; }
    public function pdfTemplate(): string { return 'commercial/document'; }
    public function convertibleTo(): ?string { return 'invoice'; }
    public function conversionLabel(): ?string { return 'Convertir en facture'; }
    public function supportsWord(): bool { return false; }
    public function hasItems(): bool { return true; }
}
