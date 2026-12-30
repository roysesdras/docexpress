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

        $isFormalLetter = in_array($docType->type(), ['internship_letter', 'job_letter', 'admin_letter'], true);
        if ($isFormalLetter) {
            $this->buildFormalLetterSection($phpWord, $document, $issuer, $client);
        } elseif ($docType->type() === 'minutes_pv') {
            $this->buildMinutesPvSection($phpWord, $document, $issuer, $client);
        } else {
            $this->buildEditorialSection($phpWord, $document, $issuer, $client, $docType);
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

    /**
     * Mise en page classique française pour les lettres (stage, emploi, administrative).
     *
     * @param array<string, mixed> $document
     * @param array<string, mixed>|null $issuer
     * @param array<string, mixed>|null $client
     */
    private function buildFormalLetterSection(PhpWord $phpWord, array $document, ?array $issuer, ?array $client): void
    {
        $section = $phpWord->addSection([
            'marginTop' => 800,
            'marginBottom' => 900,
            'marginLeft' => 700,
            'marginRight' => 700,
        ]);

        $payload = is_array($document['payload'] ?? null) ? $document['payload'] : [];
        $issuerCityCountry = trim(
            ($issuer['city'] ?? '')
            . (!empty($issuer['city']) && !empty($issuer['country']) ? ', ' : '')
            . ($issuer['country'] ?? '')
        );
        $senderName = trim((string) ($payload['sender_name'] ?? '')) ?: (string) ($issuer['company_name'] ?? 'Émetteur');
        $senderAddress = array_key_exists('sender_address', $payload)
            ? trim((string) $payload['sender_address'])
            : trim((string) ($issuer['address'] ?? ''));
        $senderCity = array_key_exists('sender_city', $payload)
            ? trim((string) $payload['sender_city'])
            : $issuerCityCountry;
        $senderPhone = array_key_exists('sender_phone', $payload)
            ? trim((string) $payload['sender_phone'])
            : trim((string) ($issuer['phone'] ?? ''));
        $senderEmail = array_key_exists('sender_email', $payload)
            ? trim((string) $payload['sender_email'])
            : trim((string) ($issuer['email'] ?? ''));

        // 1. Bloc émetteur en haut à gauche
        $section->addText($senderName, ['bold' => true, 'size' => 11, 'color' => '111827'], ['spaceAfter' => 20]);
        if ($senderAddress !== '') {
            foreach (preg_split("/\R/", $senderAddress) ?: [$senderAddress] as $line) {
                $line = trim($line);
                if ($line !== '') {
                    $section->addText($line, ['size' => 10.5, 'color' => '111827'], ['spaceAfter' => 20]);
                }
            }
        }
        if ($senderCity !== '') {
            $section->addText($senderCity, ['size' => 10.5, 'color' => '111827'], ['spaceAfter' => 20]);
        }
        if ($senderPhone !== '') {
            $section->addText($senderPhone, ['size' => 10.5, 'color' => '111827'], ['spaceAfter' => 20]);
        }
        if ($senderEmail !== '') {
            $section->addText($senderEmail, ['size' => 10.5, 'color' => '111827'], ['spaceAfter' => 120]);
        }

        // 2. Bloc destinataire aligné à droite en dessous
        $recipientName = trim((string) ($payload['recipient_name'] ?? ($client['name'] ?? '')));
        $recipientRole = trim((string) ($payload['recipient_role'] ?? ''));
        $recipientAddress = trim((string) ($payload['recipient_address'] ?? ($client['address'] ?? '')));
        if ($recipientRole !== '' && !preg_match('/^[àa]\s+l[\'’]attention/iu', $recipientRole)) {
            $recipientRole = "À l'attention de " . $recipientRole;
        }
        if ($recipientName !== '' || $recipientRole !== '' || $recipientAddress !== '') {
            if ($recipientName !== '') {
                $section->addText($recipientName, ['bold' => true, 'size' => 11, 'color' => '111827'], ['alignment' => Jc::END, 'spaceAfter' => 20]);
            }
            if ($recipientRole !== '') {
                $section->addText($recipientRole, ['size' => 10.5, 'color' => '111827'], ['alignment' => Jc::END, 'spaceAfter' => 20]);
            }
            if ($recipientAddress !== '') {
                foreach (preg_split("/\R/", $recipientAddress) ?: [$recipientAddress] as $addrLine) {
                    $addrLine = trim($addrLine);
                    if ($addrLine !== '') {
                        $section->addText($addrLine, ['size' => 10.5, 'color' => '111827'], ['alignment' => Jc::END, 'spaceAfter' => 20]);
                    }
                }
            }
        }

        $section->addTextBreak(1);

        // 3. Objet aligné à gauche
        $subjectRun = $section->addTextRun(['spaceAfter' => 180]);
        $subjectRun->addText('Objet : ', ['bold' => true, 'size' => 11, 'color' => '111827']);
        $subjectRun->addText((string) ($document['title'] ?? ''), ['size' => 11, 'color' => '111827']);

        // 4. Lieu et date alignés à gauche
        $location = trim((string) ($payload['location'] ?? ($issuer['city'] ?? '')));
        $dateStr = $this->formatFrenchDate($document['issued_at'] ?? null);
        $section->addText(
            ($location !== '' ? $location . ', le ' : 'Le ') . $dateStr,
            ['size' => 10.5, 'color' => '111827'],
            ['spaceAfter' => 240]
        );

        // 5. Corps avec alinéa de première ligne et justification
        $body = trim((string) ($payload['body'] ?? ''));
        $paragraphs = preg_split("/\R{2,}/", $body) ?: [];
        foreach ($paragraphs as $paragraph) {
            $clean = trim($paragraph);
            if ($clean === '') {
                continue;
            }
            $isList = (bool) preg_match('/^([-*•]|\d+[\.\)])\s+/u', $clean);
            $lines = preg_split("/\R/", $clean) ?: [$clean];
            $pStyle = [
                'alignment' => Jc::BOTH,
                'spaceAfter' => 140,
                'lineHeight' => 1.25,
            ];
            if (!$isList) {
                $pStyle['indentation'] = ['firstLine' => 450];
            }
            $run = $section->addTextRun($pStyle);
            foreach ($lines as $idx => $line) {
                if ($idx > 0) {
                    $run->addTextBreak();
                }
                $run->addText($line, ['size' => 11, 'color' => '111827']);
            }
        }

        // 6. Signature alignée à droite
        $section->addTextBreak(1);
        $sigStyle = ['alignment' => Jc::END, 'spaceAfter' => 60];
        $section->addText($senderName, ['bold' => true, 'size' => 11, 'color' => '111827'], $sigStyle);

        if (!empty($issuer['signature_path'])) {
            $resolved = $this->storage->resolveLogo((string) $issuer['signature_path']);
            if ($resolved !== null && in_array($resolved['mime'], ['image/png', 'image/jpeg'], true)) {
                $section->addImage($resolved['path'], ['height' => 48, 'alignment' => Jc::END]);
            }
        }

        if (!empty($issuer['legal_notice'])) {
            $footer = $section->addFooter();
            $footer->addText((string) $issuer['legal_notice'], ['size' => 8, 'color' => '64748B'], ['alignment' => Jc::CENTER]);
        }
    }

    /**
     * Mise en page officielle pour les Procès-verbaux (PV).
     *
     * @param array<string, mixed> $document
     * @param array<string, mixed>|null $issuer
     * @param array<string, mixed>|null $client
     */
    private function buildMinutesPvSection(PhpWord $phpWord, array $document, ?array $issuer, ?array $client): void
    {
        $primaryHex = ltrim((string) ($issuer['primary_color'] ?? '#065F46'), '#');
        if (!preg_match('/^[0-9A-Fa-f]{6}$/', $primaryHex)) {
            $primaryHex = '065F46';
        }

        $section = $phpWord->addSection([
            'marginTop' => 800,
            'marginBottom' => 900,
            'marginLeft' => 700,
            'marginRight' => 700,
        ]);

        $payload = is_array($document['payload'] ?? null) ? $document['payload'] : [];
        $orgName = trim((string) ($payload['recipient_name'] ?? ''));
        $meetingType = trim((string) ($payload['meeting_type'] ?? 'Réunion officielle'));
        $location = trim((string) ($payload['location'] ?? ($issuer['city'] ?? '')));
        $startTime = trim((string) ($payload['start_time'] ?? ''));
        $endTime = trim((string) ($payload['end_time'] ?? ''));
        $presidentName = trim((string) ($payload['president_name'] ?? ($payload['recipient_role'] ?? '')));
        $secretaryName = trim((string) ($payload['secretary_name'] ?? ($payload['recipient_address'] ?? '')));
        $quorumInfo = trim((string) ($payload['quorum_info'] ?? ''));
        $participants = trim((string) ($payload['participants'] ?? ''));
        $absents = trim((string) ($payload['absents'] ?? ''));
        $proxies = trim((string) ($payload['proxies'] ?? ''));
        $agenda = trim((string) ($payload['agenda'] ?? ''));
        $ref = !empty($document['reference']) ? (string) $document['reference'] : 'BROUILLON';
        $dateStr = $this->formatFrenchDate($document['issued_at'] ?? null);

        if (!empty($issuer['logo_path'])) {
            $resolved = $this->storage->resolveLogo((string) $issuer['logo_path']);
            if ($resolved !== null && in_array($resolved['mime'], ['image/png', 'image/jpeg'], true)) {
                $section->addImage($resolved['path'], ['height' => 44, 'alignment' => Jc::CENTER]);
            }
        }

        $section->addText('PROCÈS-VERBAL', ['bold' => true, 'size' => 17, 'color' => $primaryHex], ['alignment' => Jc::CENTER, 'spaceAfter' => 40]);
        $section->addText($meetingType, ['bold' => true, 'size' => 11, 'color' => '334155'], ['alignment' => Jc::CENTER, 'spaceAfter' => 20]);
        $section->addText('Réf. ' . $ref, ['size' => 9, 'color' => '64748B'], ['alignment' => Jc::CENTER, 'spaceAfter' => 160]);

        $titleRun = $section->addTextRun(['spaceAfter' => 140]);
        $titleRun->addText('Objet : ', ['bold' => true, 'size' => 12]);
        $titleRun->addText((string) ($document['title'] ?? ''), ['bold' => true, 'size' => 12]);

        $metaLines = array_filter([
            $orgName !== '' ? 'Organisation / Instance : ' . $orgName : null,
            'Date : ' . $dateStr,
            $location !== '' ? 'Lieu : ' . $location : null,
            ($startTime !== '' || $endTime !== '') ? 'Horaires : ' . trim(($startTime !== '' ? 'de ' . $startTime : '') . ($endTime !== '' ? ' à ' . $endTime : '')) : null,
            $quorumInfo !== '' ? 'Quorum : ' . $quorumInfo : null,
            $presidentName !== '' ? 'Président de séance : ' . $presidentName : null,
            $secretaryName !== '' ? 'Secrétaire de séance : ' . $secretaryName : null,
        ]);
        foreach ($metaLines as $line) {
            $section->addText($line, ['size' => 10, 'color' => '334155'], ['spaceAfter' => 40]);
        }

        if ($participants !== '' || $absents !== '' || $proxies !== '') {
            $section->addTextBreak(1);
            $section->addText('FEUILLE DE PRÉSENCE ET PARTICIPANTS', ['bold' => true, 'size' => 10.5, 'color' => $primaryHex], ['spaceAfter' => 60]);
            if ($participants !== '') {
                $r = $section->addTextRun(['spaceAfter' => 50]);
                $r->addText('Présents : ', ['bold' => true, 'size' => 10]);
                $r->addText($participants, ['size' => 10]);
            }
            if ($absents !== '') {
                $r = $section->addTextRun(['spaceAfter' => 50]);
                $r->addText('Absents : ', ['bold' => true, 'size' => 10]);
                $r->addText($absents, ['size' => 10]);
            }
            if ($proxies !== '') {
                $r = $section->addTextRun(['spaceAfter' => 50]);
                $r->addText('Procurations : ', ['bold' => true, 'size' => 10]);
                $r->addText($proxies, ['size' => 10]);
            }
        }

        if ($agenda !== '') {
            $section->addTextBreak(1);
            $section->addText('ORDRE DU JOUR', ['bold' => true, 'size' => 10.5, 'color' => $primaryHex], ['spaceAfter' => 60]);
            foreach (preg_split("/\R/", $agenda) ?: [$agenda] as $aLine) {
                $aLine = trim($aLine);
                if ($aLine !== '') {
                    $section->addText($aLine, ['size' => 10, 'color' => '1E293B'], ['spaceAfter' => 40]);
                }
            }
        }

        $section->addTextBreak(1);
        $section->addText('DÉROULEMENT DES DÉBATS ET DÉCISIONS', ['bold' => true, 'size' => 10.5, 'color' => $primaryHex], ['spaceAfter' => 80]);

        $isPointHeading = static function (string $line): bool {
            $line = trim($line);
            if ($line === '' || mb_strlen($line) > 140) {
                return false;
            }
            if (preg_match('/^(\d+[\.\)]\s+|[IVX]+[\.\)]\s+|Point\s+\d+\s*[:\-\.]?\s+|Résolution\s+\d+\s*[:\-\.]?\s+)/iu', $line)) {
                return !str_ends_with($line, '.');
            }
            return false;
        };

        $body = trim((string) ($payload['body'] ?? ''));
        foreach (preg_split("/\R{2,}/", $body) ?: [] as $paragraph) {
            $clean = trim($paragraph);
            if ($clean === '') {
                continue;
            }
            $lines = preg_split("/\R/", $clean) ?: [$clean];
            if (count($lines) === 1 && $isPointHeading($lines[0])) {
                $section->addText($lines[0], ['bold' => true, 'size' => 10.5, 'color' => '0F172A'], ['spaceBefore' => 140, 'spaceAfter' => 60, 'keepNext' => true]);
                continue;
            }
            if (count($lines) > 1 && $isPointHeading($lines[0])) {
                $section->addText(array_shift($lines), ['bold' => true, 'size' => 10.5, 'color' => '0F172A'], ['spaceBefore' => 140, 'spaceAfter' => 60, 'keepNext' => true]);
            }
            $run = $section->addTextRun(['alignment' => Jc::BOTH, 'spaceAfter' => 120]);
            foreach ($lines as $idx => $line) {
                if ($idx > 0) {
                    $run->addTextBreak();
                }
                $run->addText($line, ['size' => 10.5, 'color' => '111827']);
            }
        }

        $section->addTextBreak(1);
        $section->addText(
            'Fait ' . ($location !== '' ? 'à ' . $location . ', ' : '') . 'le ' . $dateStr . ($endTime !== '' ? ' (séance levée à ' . $endTime . ')' : '') . '.',
            ['italic' => true, 'size' => 10, 'color' => '334155'],
            ['spaceAfter' => 180]
        );

        $sigTable = $section->addTable(['borderSize' => 6, 'borderColor' => 'CBD5E1', 'cellMargin' => 120]);
        $sigTable->addRow();
        $cellLeft = $sigTable->addCell(4800);
        $cellLeft->addText('LE PRÉSIDENT DE SÉANCE', ['bold' => true, 'size' => 9, 'color' => '475569'], ['spaceAfter' => 40]);
        $cellLeft->addText($presidentName !== '' ? $presidentName : '______________________', ['bold' => true, 'size' => 10.5]);
        $cellLeft->addTextBreak(2);

        $cellRight = $sigTable->addCell(4800);
        $cellRight->addText('LE SECRÉTAIRE DE SÉANCE', ['bold' => true, 'size' => 9, 'color' => '475569'], ['spaceAfter' => 40]);
        $cellRight->addText($secretaryName !== '' ? $secretaryName : '______________________', ['bold' => true, 'size' => 10.5]);
        $cellRight->addTextBreak(2);

        if (!empty($issuer['legal_notice'])) {
            $footer = $section->addFooter();
            $footer->addText((string) $issuer['legal_notice'], ['size' => 8, 'color' => '64748B'], ['alignment' => Jc::CENTER]);
        }
    }

    /**
     * Mise en page structurée pour offres de service, PV et comptes rendus.
     *
     * @param array<string, mixed> $document
     * @param array<string, mixed>|null $issuer
     * @param array<string, mixed>|null $client
     */
    private function buildEditorialSection(PhpWord $phpWord, array $document, ?array $issuer, ?array $client, DocumentTypeInterface $docType): void
    {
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

        if (!empty($issuer['logo_path'])) {
            $resolved = $this->storage->resolveLogo((string) $issuer['logo_path']);
            if ($resolved !== null && in_array($resolved['mime'], ['image/png', 'image/jpeg'], true)) {
                $section->addImage($resolved['path'], ['height' => 48]);
            }
        }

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

        $section->addTextBreak(1);
        $titleRun = $section->addTextRun();
        $titleRun->addText('Objet : ', ['bold' => true, 'size' => 12.5]);
        $titleRun->addText((string) ($document['title'] ?? ''), ['bold' => true, 'size' => 12.5]);
        $section->addTextBreak(1);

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

        if (!empty($issuer['legal_notice'])) {
            $footer = $section->addFooter();
            $footer->addText((string) $issuer['legal_notice'], ['size' => 8, 'color' => '64748B'], ['alignment' => Jc::CENTER]);
        }
    }

    private function formatFrenchDate(?string $date): string
    {
        $months = [
            1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril',
            5 => 'mai', 6 => 'juin', 7 => 'juillet', 8 => 'août',
            9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
        ];
        $ts = $date ? strtotime($date) : time();
        if ($ts === false) {
            return (string) $date;
        }
        $day = (int) date('j', $ts);
        $dayStr = $day === 1 ? '1er' : (string) $day;
        $month = $months[(int) date('n', $ts)] ?? date('m', $ts);
        return $dayStr . ' ' . $month . ' ' . date('Y', $ts);
    }
}
