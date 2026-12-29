<?php

declare(strict_types=1);

namespace App\Documents\Organizational;

use App\Documents\DocumentTypeInterface;

final class MeetingReportDocument implements DocumentTypeInterface
{
    public function type(): string { return 'meeting_report'; }
    public function label(): string { return 'Compte rendu de réunion'; }
    public function shortLabel(): string { return 'Compte rendu'; }
    public function category(): string { return 'organizational'; }
    public function level(): string { return 'ai_assisted'; }
    public function prefix(): string { return 'CR'; }
    public function pdfTemplate(): string { return 'administrative/editorial'; }
    public function convertibleTo(): ?string { return null; }
    public function conversionLabel(): ?string { return null; }
    public function supportsWord(): bool { return true; }
    public function hasItems(): bool { return false; }
}
