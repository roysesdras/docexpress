<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Documents\DocumentTypeInterface;
use App\Services\Storage\FileStorageService;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

final class WordExportService
{
    public function __construct(
        private readonly FileStorageService $storage = new FileStorageService()
    ) {
    }

    /**
     * Génère un fichier Word (.docx) en mémoire pour les documents rédactionnels.
     *
     * @param array<string, mixed> $document
     * @param array<string, mixed>|null $issuer
     * @param array<string, mixed>|null $client
     */
    public function generateDocxBytes(array $document, ?array $issuer, ?array $client, DocumentTypeInterface $docType): string
    {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(11);

        $primaryHex = ltrim((string) ($issuer['primary_color'] ?? '#065F46'), '#');
        if (!preg_match('/^[0-9A-Fa-f]{6}$/', $primaryHex)) {
            $primaryHex = '065F46';
        }

        $section = $phpWord->addSection([
            'marginTop' => 1100,
            'marginBottom' => 1100,
            'marginLeft' => 1150,
            'marginRight' => 1150,
        ]);

        // Logo optionnel
        if (!empty($issuer['logo_path'])) {
            $resolved = $this->storage->resolveLogo((string) $issuer['logo_path']);
            if ($resolved !== null && in_array($resolved['mime'], ['image/png', 'image/jpeg'], true)) {
                $section->addImage($resolved['path'], ['height' => 48]);
            }
        }

        // En-tête émetteur
        $section->addText((string) ($issuer['company_name'] ?? 'DocExpress'), ['bold' => true, 'size' => 14, 'color' => $primaryHex]);
        $issuerCoords = array_filter([
            $issuer['address'] ?? null,
            trim(($issuer['city'] ?? '') . (!empty($issuer['city']) && !empty($issuer['country']) ? ', ' : '') . ($issuer['country'] ?? '')) ?: null,
            !empty($issuer['phone']) ? 'Tél : ' . $issuer['phone'] : null,
            $issuer['email'] ?? null,
        ]);
        if ($issuerCoords !== []) {
            $section->addText(implode(' | ', $issuerCoords), ['size' => 9, 'color' => '64748B']);
        }

        $section->addTextBreak(1);

        // Type & date
        $payload = is_array($document['payload'] ?? null) ? $document['payload'] : [];
        $location = trim((string) ($payload['location'] ?? ($issuer['city'] ?? '')));
        $dateStr = !empty($document['issued_at']) ? date('d/m/Y', strtotime((string) $document['issued_at']) ?: time()) : date('d/m/Y');
        $section->addText(
            ($location !== '' ? $location . ', le ' : 'Le ') . $dateStr,
            ['size' => 10, 'color' => '334155'],
            ['alignment' => Jc::END]
        );

        $ref = !empty($document['reference']) ? (string) $document['reference'] : 'BROUILLON';
        $section->addText(mb_strtoupper($docType->shortLabel()) . ' (' . $ref . ')', ['bold' => true, 'size' => 16, 'color' => $primaryHex]);

        // Destinataire ou Instance (selon type de document)
        $isMeetingDoc = in_array($docType->type(), ['minutes_pv', 'meeting_report'], true);
        $recipientName = trim((string) ($payload['recipient_name'] ?? ($client['name'] ?? '')));
        $recipientRole = trim((string) ($payload['recipient_role'] ?? ''));
        $recipientAddress = trim((string) ($payload['recipient_address'] ?? ($client['address'] ?? '')));
        if ($recipientName !== '' || $recipientRole !== '' || $recipientAddress !== '') {
            $section->addTextBreak(1);
            $section->addText($isMeetingDoc ? 'Instance / Organisation :' : 'Destinataire :', ['bold' => true, 'size' => 10, 'color' => '475569']);
            if ($recipientName !== '') {
                $section->addText($recipientName, ['bold' => true, 'size' => 11]);
            }
            if ($recipientRole !== '') {
                $section->addText(($isMeetingDoc ? 'Président / Animateur : ' : '') . $recipientRole, ['size' => 10, 'color' => '475569']);
            }
            if ($recipientAddress !== '') {
                $section->addText(($isMeetingDoc ? 'Secrétaire / Rapporteur : ' : '') . $recipientAddress, ['size' => 10, 'color' => '475569']);
            }
        }

        $participants = trim((string) ($payload['participants'] ?? ''));
        if ($participants !== '') {
            $section->addTextBreak(1);
            $section->addText('Participants : ' . $participants, ['size' => 10, 'color' => '334155']);
        }

        // Objet
        $section->addTextBreak(1);
        $titleRun = $section->addTextRun();
        $titleRun->addText('Objet : ', ['bold' => true, 'size' => 12.5]);
        $titleRun->addText((string) ($document['title'] ?? ''), ['bold' => true, 'size' => 12.5]);
        $section->addTextBreak(1);

        // Corps du document
        $body = trim((string) ($payload['body'] ?? ''));
        $paragraphs = preg_split("/\R{2,}/", $body) ?: [];
        foreach ($paragraphs as $paragraph) {
            $clean = trim($paragraph);
            if ($clean === '') {
                continue;
            }
            $lines = preg_split("/\R/", $clean) ?: [$clean];
            $run = $section->addTextRun(['spaceAfter' => 140]);
            foreach ($lines as $idx => $line) {
                if ($idx > 0) {
                    $run->addTextBreak();
                }
                $run->addText($line, ['size' => 11, 'color' => '1E293B']);
            }
        }

        // Pied de page légal
        if (!empty($issuer['legal_notice'])) {
            $footer = $section->addFooter();
            $footer->addText((string) $issuer['legal_notice'], ['size' => 8, 'color' => '64748B'], ['alignment' => Jc::CENTER]);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'docexpress_docx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Impossible de créer un fichier temporaire Word.');
        }

        try {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tmpFile);
            $bytes = file_get_contents($tmpFile);
            return is_string($bytes) ? $bytes : '';
        } finally {
            @unlink($tmpFile);
        }
    }
}
