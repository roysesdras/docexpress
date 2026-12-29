<?php

declare(strict_types=1);

namespace App\Documents\Administrative;

use App\Documents\DocumentTypeInterface;

final class InternshipLetterDocument implements DocumentTypeInterface
{
    public function type(): string { return 'internship_letter'; }
    public function label(): string { return 'Lettre de demande de stage'; }
    public function shortLabel(): string { return 'Demande de stage'; }
    public function category(): string { return 'administrative'; }
    public function level(): string { return 'ai_assisted'; }
    public function prefix(): string { return 'LDS'; }
    public function pdfTemplate(): string { return 'administrative/editorial'; }
    public function convertibleTo(): ?string { return null; }
    public function conversionLabel(): ?string { return null; }
    public function supportsWord(): bool { return true; }
    public function hasItems(): bool { return false; }
}
