<?php

declare(strict_types=1);

namespace App\Documents\Commercial;

use App\Documents\DocumentTypeInterface;

final class InvoiceDocument implements DocumentTypeInterface
{
    public function type(): string { return 'invoice'; }
    public function label(): string { return 'Facture'; }
    public function shortLabel(): string { return 'Facture'; }
    public function category(): string { return 'commercial'; }
    public function level(): string { return 'structured'; }
    public function prefix(): string { return 'FAC'; }
    public function pdfTemplate(): string { return 'commercial/document'; }
    public function convertibleTo(): ?string { return 'receipt'; }
    public function conversionLabel(): ?string { return 'Générer un reçu de paiement'; }
    public function supportsWord(): bool { return false; }
    public function hasItems(): bool { return true; }
}
