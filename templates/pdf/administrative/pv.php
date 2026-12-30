<?php

declare(strict_types=1);

/** @var array<string, mixed> $document */
/** @var array<string, mixed>|null $issuer */
/** @var array<string, mixed>|null $client */
/** @var string $docLabel */
/** @var string $primaryColor */
/** @var string|null $logoDataUri */
/** @var string|null $signatureDataUri */
/** @var string $baseCss */

$payload = is_array($document['payload'] ?? null) ? $document['payload'] : [];
$refDisplay = !empty($document['reference']) ? (string) $document['reference'] : 'BROUILLON';
$bodyText = (string) ($payload['body'] ?? '');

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

$formatFrenchDate = static function (?string $date): string {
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
};
$dateDisplay = $formatFrenchDate($document['issued_at'] ?? null);

$horaires = '';
if ($startTime !== '' && $endTime !== '') {
    $horaires = 'De ' . $startTime . ' à ' . $endTime;
} elseif ($startTime !== '') {
    $horaires = 'Ouverture à ' . $startTime;
} elseif ($endTime !== '') {
    $horaires = 'Clôture à ' . $endTime;
}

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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= e($docLabel . ' ' . $refDisplay) ?></title>
    <style>
        @page {
            margin: 14mm 12mm 16mm 12mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5pt;
            color: #111827;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .pv-header {
            text-align: center;
            border-bottom: 2px solid <?= e($primaryColor) ?>;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .logo-img {
            max-height: 46px;
            max-width: 140px;
            margin-bottom: 6px;
        }
        .doc-title {
            font-size: 17pt;
            font-weight: bold;
            color: <?= e($primaryColor) ?>;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }
        .meeting-type-badge {
            font-size: 10pt;
            font-weight: bold;
            color: #334155;
            margin-top: 3px;
        }
        .muted {
            color: #64748b;
            font-size: 8.5pt;
        }
        .session-title {
            font-size: 11.5pt;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 12px 0;
        }
        .meta-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 12px;
        }
        .meta-table td {
            padding: 3px 6px 3px 0;
            vertical-align: top;
            font-size: 9pt;
        }
        .meta-label {
            color: #475569;
            font-weight: bold;
            width: 24%;
        }
        .section-heading {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: <?= e($primaryColor) ?>;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
            page-break-after: avoid;
        }
        .info-list {
            margin: 0 0 6px 0;
            font-size: 9.2pt;
            color: #1e293b;
        }
        .body-content {
            font-size: 9.5pt;
            line-height: 1.55;
            color: #111827;
            text-align: justify;
        }
        .body-content p {
            margin: 0 0 9px 0;
        }
        .body-content p.point-heading {
            font-weight: bold;
            color: #0f172a;
            margin-top: 12px;
            margin-bottom: 5px;
            text-align: left;
            page-break-after: avoid;
        }
        .closing-line {
            margin-top: 16px;
            font-size: 9.2pt;
            color: #334155;
            font-style: italic;
        }
        .sig-table {
            margin-top: 22px;
            page-break-inside: avoid;
        }
        .sig-table td {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }
        .sig-role {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
            margin-bottom: 4px;
        }
        .sig-person {
            font-size: 10pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 8px;
        }
        .sig-space {
            height: 46px;
        }
        .sig-img {
            max-height: 48px;
            max-width: 150px;
        }
        .legal-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7.5pt;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="pv-header">
        <?php if ($logoDataUri !== null): ?>
            <img src="<?= $logoDataUri ?>" alt="Logo" class="logo-img"><br>
        <?php endif; ?>
        <div class="doc-title">Procès-verbal</div>
        <div class="meeting-type-badge"><?= e($meetingType) ?></div>
        <div class="muted" style="margin-top: 3px;">Réf. <?= e($refDisplay) ?></div>
    </div>

    <div class="session-title">Objet : <?= e($document['title']) ?></div>

    <div class="meta-card">
        <table class="meta-table">
            <?php if ($orgName !== ''): ?>
                <tr>
                    <td class="meta-label">Organisation / Instance :</td>
                    <td colspan="3"><strong><?= e($orgName) ?></strong></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td class="meta-label">Date de la séance :</td>
                <td style="width: 28%;"><?= e($dateDisplay) ?></td>
                <td class="meta-label">Président de séance :</td>
                <td><?= e($presidentName !== '' ? $presidentName : 'Non précisé') ?></td>
            </tr>
            <tr>
                <td class="meta-label">Lieu :</td>
                <td><?= e($location !== '' ? $location : 'Non précisé') ?></td>
                <td class="meta-label">Secrétaire de séance :</td>
                <td><?= e($secretaryName !== '' ? $secretaryName : 'Non précisé') ?></td>
            </tr>
            <?php if ($horaires !== '' || $quorumInfo !== ''): ?>
                <tr>
                    <td class="meta-label">Horaires :</td>
                    <td><?= e($horaires !== '' ? $horaires : 'Non précisés') ?></td>
                    <td class="meta-label">Quorum :</td>
                    <td><?= e($quorumInfo !== '' ? $quorumInfo : 'Non précisé') ?></td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <?php if ($participants !== '' || $absents !== '' || $proxies !== ''): ?>
        <div class="section-heading">Feuille de présence et participants</div>
        <?php if ($participants !== ''): ?>
            <div class="info-list"><strong>Présents :</strong> <?= nl2br(e($participants)) ?></div>
        <?php endif; ?>
        <?php if ($absents !== ''): ?>
            <div class="info-list"><strong>Absents (excusés / non excusés) :</strong> <?= nl2br(e($absents)) ?></div>
        <?php endif; ?>
        <?php if ($proxies !== ''): ?>
            <div class="info-list"><strong>Procurations / Représentations :</strong> <?= nl2br(e($proxies)) ?></div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($agenda !== ''): ?>
        <div class="section-heading">Ordre du jour</div>
        <div class="info-list"><?= nl2br(e($agenda)) ?></div>
    <?php endif; ?>

    <div class="section-heading">Déroulement des débats et décisions</div>
    <div class="body-content">
        <?php
        $paragraphs = preg_split("/\R{2,}/", trim($bodyText)) ?: [];
        foreach ($paragraphs as $p):
            $trimmed = trim($p);
            if ($trimmed === '') {
                continue;
            }
            $lines = preg_split("/\R/", $trimmed) ?: [$trimmed];
            if (count($lines) === 1 && $isPointHeading($lines[0])):
        ?>
            <p class="point-heading"><?= e($lines[0]) ?></p>
        <?php elseif (count($lines) > 1 && $isPointHeading($lines[0])): ?>
            <p class="point-heading"><?= e(array_shift($lines)) ?></p>
            <p><?= nl2br(e(implode("\n", $lines))) ?></p>
        <?php else: ?>
            <p><?= nl2br(e($trimmed)) ?></p>
        <?php endif; endforeach; ?>
    </div>

    <div class="closing-line">
        Fait <?= $location !== '' ? 'à ' . e($location) . ', ' : '' ?>le <?= e($dateDisplay) ?><?= $endTime !== '' ? ' (séance levée à ' . e($endTime) . ')' : '' ?>.
    </div>

    <table class="sig-table">
        <tr>
            <td style="padding-right: 10px;">
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px;">
                    <div class="sig-role">Le Président de séance</div>
                    <div class="sig-person"><?= e($presidentName !== '' ? $presidentName : '______________________') ?></div>
                    <div class="sig-space"></div>
                </div>
            </td>
            <td style="padding-left: 10px;">
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px;">
                    <div class="sig-role">Le Secrétaire de séance</div>
                    <div class="sig-person"><?= e($secretaryName !== '' ? $secretaryName : '______________________') ?></div>
                    <?php if ($signatureDataUri !== null): ?>
                        <div><img src="<?= $signatureDataUri ?>" alt="Signature" class="sig-img"></div>
                    <?php else: ?>
                        <div class="sig-space"></div>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    </table>

    <?php if (!empty($issuer['legal_notice'])): ?>
        <div class="legal-footer"><?= nl2br(e($issuer['legal_notice'])) ?></div>
    <?php endif; ?>
</body>
</html>
