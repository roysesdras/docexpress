<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Documents\DocumentTypeInterface;
use App\Services\Storage\FileStorageService;
use Dompdf\Dompdf;
use Dompdf\Options;

final class PdfExportService
{
    public function __construct(
        private readonly FileStorageService $storage = new FileStorageService()
    ) {
    }

    /**
     * @param array<string, mixed> $document
     * @param array<string, mixed>|null $issuer
     * @param array<string, mixed>|null $client
     */
    public function renderHtml(array $document, ?array $issuer, ?array $client, DocumentTypeInterface $docType): string
    {
        $templatesDir = (string) config('app.paths.templates');
        $baseCssFile = $templatesDir . '/pdf/base.css';
        $baseCss = is_file($baseCssFile) ? (string) file_get_contents($baseCssFile) : '';

        $primaryColor = (string) ($issuer['primary_color'] ?? '#065F46');
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $primaryColor)) {
            $primaryColor = '#065F46';
        }

        $logoDataUri = $this->toDataUri($issuer['logo_path'] ?? null);
        $signatureDataUri = $this->toDataUri($issuer['signature_path'] ?? null);
        $docLabel = $docType->shortLabel();

        $templateFile = $templatesDir . '/pdf/' . $docType->pdfTemplate() . '.php';

        ob_start();
        require $templateFile;
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $document
     * @param array<string, mixed>|null $issuer
     * @param array<string, mixed>|null $client
     */
    public function generatePdfBytes(array $document, ?array $issuer, ?array $client, DocumentTypeInterface $docType): string
    {
        $html = $this->renderHtml($document, $issuer, $client, $docType);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function toDataUri(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }

        $resolved = $this->storage->resolveLogo($filename);
        if ($resolved === null) {
            return null;
        }

        $bytes = @file_get_contents($resolved['path']);
        if (!is_string($bytes) || $bytes === '') {
            return null;
        }

        return 'data:' . $resolved['mime'] . ';base64,' . base64_encode($bytes);
    }
}
