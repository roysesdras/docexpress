<?php

declare(strict_types=1);

namespace App\Documents;

interface DocumentTypeInterface
{
    public function type(): string;

    public function label(): string;

    public function shortLabel(): string;

    public function category(): string;

    public function level(): string;

    public function prefix(): string;

    public function pdfTemplate(): string;

    public function convertibleTo(): ?string;

    public function conversionLabel(): ?string;

    public function supportsWord(): bool;

    public function hasItems(): bool;
}
