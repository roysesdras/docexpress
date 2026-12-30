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
$recipientName = trim((string) ($payload['recipient_name'] ?? ($client['name'] ?? '')));
$recipientRole = trim((string) ($payload['recipient_role'] ?? ''));
$recipientAddress = trim((string) ($payload['recipient_address'] ?? ($client['address'] ?? '')));
$location = trim((string) ($payload['location'] ?? ($issuer['city'] ?? '')));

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

$issuerCityCountry = trim(
    ($issuer['city'] ?? '')
    . (!empty($issuer['city']) && !empty($issuer['country']) ? ', ' : '')
    . ($issuer['country'] ?? '')
);

$formattedRole = $recipientRole;
if ($formattedRole !== '' && !preg_match('/^[àa]\s+l[\'’]attention/iu', $formattedRole)) {
    $formattedRole = "À l'attention de " . $formattedRole;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= e($docLabel . ' ' . $refDisplay) ?></title>
    <style>
        @page {
            margin: 18mm 20mm 18mm 20mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            color: #111827;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }
        .sender-block {
            width: 55%;
            text-align: left;
            margin-bottom: 14px;
            line-height: 1.42;
        }
        .sender-name {
            font-weight: bold;
            color: #0f172a;
        }
        .recipient-block {
            width: 100%;
            text-align: right;
            margin-top: 6px;
            margin-bottom: 28px;
            line-height: 1.42;
        }
        .recipient-name {
            font-weight: bold;
            color: #0f172a;
        }
        .subject-line {
            text-align: left;
            margin-bottom: 20px;
            color: #0f172a;
        }
        .date-line {
            text-align: left;
            margin-bottom: 22px;
            color: #111827;
        }
        .body-content {
            font-size: 10pt;
            line-height: 1.55;
            color: #111827;
            text-align: justify;
        }
        .body-content p {
            margin: 0 0 11px 0;
            text-indent: 28px;
        }
        .body-content p.no-indent {
            text-indent: 0;
        }
        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 26px;
        }
        .sig-table td {
            padding: 0;
            vertical-align: top;
        }
        .sig-name {
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .sig-img {
            max-height: 58px;
            max-width: 175px;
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
    <div class="sender-block">
        <div class="sender-name"><?= e($issuer['company_name'] ?? 'Émetteur') ?></div>
        <?php if (!empty($issuer['address'])): ?>
            <div><?= nl2br(e($issuer['address'])) ?></div>
        <?php endif; ?>
        <?php if ($issuerCityCountry !== ''): ?>
            <div><?= e($issuerCityCountry) ?></div>
        <?php endif; ?>
        <?php if (!empty($issuer['phone'])): ?>
            <div><?= e($issuer['phone']) ?></div>
        <?php endif; ?>
        <?php if (!empty($issuer['email'])): ?>
            <div><?= e($issuer['email']) ?></div>
        <?php endif; ?>
    </div>

    <?php if ($recipientName !== '' || $formattedRole !== '' || $recipientAddress !== ''): ?>
        <div class="recipient-block">
            <?php if ($recipientName !== ''): ?>
                <div class="recipient-name"><?= e($recipientName) ?></div>
            <?php endif; ?>
            <?php if ($formattedRole !== ''): ?>
                <div><?= e($formattedRole) ?></div>
            <?php endif; ?>
            <?php if ($recipientAddress !== ''): ?>
                <div><?= nl2br(e($recipientAddress)) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="subject-line">
        <strong>Objet :</strong> <?= e($document['title']) ?>
    </div>

    <div class="date-line">
        <?= $location !== '' ? e($location) . ', le ' : 'Le ' ?><?= e($dateDisplay) ?>
    </div>

    <div class="body-content">
        <?php
        $paragraphs = preg_split("/\R{2,}/", trim($bodyText)) ?: [];
        foreach ($paragraphs as $p):
            $trimmed = trim($p);
            if ($trimmed === '') {
                continue;
            }
            $isList = (bool) preg_match('/^([-*•]|\d+[\.\)])\s+/u', $trimmed);
        ?>
            <p<?= $isList ? ' class="no-indent"' : '' ?>><?= nl2br(e($trimmed)) ?></p>
        <?php endforeach; ?>
    </div>

    <table class="sig-table">
        <tr>
            <td style="width: 58%;"></td>
            <td style="width: 42%; text-align: left;">
                <div class="sig-name"><?= e($issuer['company_name'] ?? '') ?></div>
                <?php if ($signatureDataUri !== null): ?>
                    <div><img src="<?= $signatureDataUri ?>" alt="Signature" class="sig-img"></div>
                <?php else: ?>
                    <div style="color: #64748b; font-size: 9pt; margin-top: 4px;">Signature</div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <?php if (!empty($issuer['legal_notice'])): ?>
        <div class="legal-footer"><?= nl2br(e($issuer['legal_notice'])) ?></div>
    <?php endif; ?>
</body>
</html>
