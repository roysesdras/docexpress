<?php

declare(strict_types=1);

namespace App\Documents\Commercial;

use App\Documents\DocumentTypeInterface;

final class ReceiptDocument implements DocumentTypeInterface
{
    public function type(): string { return 'receipt'; }
    public function label(): string { return 'Reçu de paiement'; }
    public function shortLabel(): string { return 'Reçu'; }
    public function category(): string { return 'commercial'; }
    public function level(): string { return 'structured'; }
    public function prefix(): string { return 'REC'; }
    public function pdfTemplate(): string { return 'commercial/document'; }
    public function convertibleTo(): ?string { return null; }
    public function conversionLabel(): ?string { return null; }
    public function supportsWord(): bool { return false; }
    public function hasItems(): bool { return true; }
}
