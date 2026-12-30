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
$participants = trim((string) ($payload['participants'] ?? ''));

$formatDate = static function (?string $date): string {
    if (!$date) {
        return date('d/m/Y');
    }
    $ts = strtotime($date);
    return $ts !== false ? date('d/m/Y', $ts) : $date;
};
$dateDisplay = $formatDate($document['issued_at'] ?? null);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= e($docLabel . ' ' . $refDisplay) ?></title>
    <style>
        <?= $baseCss ?>
        .letterhead { width: 100%; border-bottom: 2px solid <?= e($primaryColor) ?>; padding-bottom: 12px; margin-bottom: 20px; }
        .logo-img { max-height: 54px; max-width: 160px; margin-bottom: 6px; }
        .doc-badge { font-size: 18pt; font-weight: bold; color: <?= e($primaryColor) ?>; text-transform: uppercase; letter-spacing: 0.6px; line-height: 1.2; }
        .meta-line { margin-bottom: 18px; text-align: right; font-size: 9.5pt; color: #334155; }
        .recipient-box { margin-bottom: 16px; padding: 10px 13px; background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 3.5px solid <?= e($primaryColor) ?>; border-radius: 8px; }
        .subject-box { margin-bottom: 18px; font-size: 12pt; color: #0f172a; }
        .body-content { font-size: 10pt; line-height: 1.65; color: #1e293b; text-align: justify; }
        .body-content p { margin: 0 0 11px 0; }
        .sig-block { margin-top: 28px; text-align: right; }
        .sig-img { max-height: 60px; max-width: 180px; }
        .legal-footer { position: fixed; bottom: -10mm; left: 0; right: 0; text-align: center; font-size: 7.5pt; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 5px; }
    </style>
</head>
<body>
    <table class="letterhead">
        <tr>
            <td style="width:60%; padding:0;">
                <?php if ($logoDataUri !== null): ?>
                    <img src="<?= $logoDataUri ?>" alt="Logo" class="logo-img"><br>
                <?php endif; ?>
                <div style="font-size:12.5pt; font-weight:bold; color:#0f172a;"><?= e($issuer['company_name'] ?? 'Émetteur') ?></div>
                <div class="muted" style="margin-top:3px;">
                    <?php if (!empty($issuer['address'])): ?><?= e($issuer['address']) ?><br><?php endif; ?>
                    <?php if (!empty($issuer['city']) || !empty($issuer['country'])): ?>
                        <?= e(trim(($issuer['city'] ?? '') . (!empty($issuer['city']) && !empty($issuer['country']) ? ', ' : '') . ($issuer['country'] ?? ''))) ?><br>
                    <?php endif; ?>
                    <?php if (!empty($issuer['phone'])): ?>Tél : <?= e($issuer['phone']) ?><?php endif; ?>
                    <?php if (!empty($issuer['email'])): ?> · <?= e($issuer['email']) ?><?php endif; ?>
                </div>
            </td>
            <td style="width:40%; padding:0; text-align:right; vertical-align:top;">
                <div class="doc-badge"><?= e($docLabel) ?></div>
                <div class="muted" style="margin-top:4px;">Réf. <?= e($refDisplay) ?></div>
            </td>
        </tr>
    </table>

    <div class="meta-line">
        <?= $location !== '' ? e($location) . ', le ' : 'Le ' ?><strong><?= e($dateDisplay) ?></strong>
    </div>

    <?php $isMeetingDoc = in_array((string) ($document['doc_type'] ?? ''), ['minutes_pv', 'meeting_report'], true); ?>
    <?php if ($recipientName !== '' || $recipientRole !== '' || $recipientAddress !== ''): ?>
        <div class="recipient-box">
            <div class="muted" style="text-transform:uppercase; font-size:7.5pt; font-weight:bold; margin-bottom:3px;">
                <?= $isMeetingDoc ? 'Instance / Organisation' : 'Destinataire' ?>
            </div>
            <?php if ($recipientName !== ''): ?><div style="font-weight:bold; color:#0f172a;"><?= e($recipientName) ?></div><?php endif; ?>
            <?php if ($recipientRole !== ''): ?>
                <div class="muted"><?= $isMeetingDoc ? 'Président / Animateur : ' : '' ?><?= e($recipientRole) ?></div>
            <?php endif; ?>
            <?php if ($recipientAddress !== ''): ?>
                <div class="muted"><?= $isMeetingDoc ? 'Secrétaire / Rapporteur : ' : '' ?><?= nl2br(e($recipientAddress)) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($participants !== ''): ?>
        <div class="recipient-box">
            <div class="muted" style="text-transform:uppercase; font-size:7.5pt; font-weight:bold; margin-bottom:3px;">Participants</div>
            <div style="font-size:9.5pt; color:#1e293b;"><?= nl2br(e($participants)) ?></div>
        </div>
    <?php endif; ?>

    <div class="subject-box">
        <strong>Objet :</strong> <?= e($document['title']) ?>
    </div>

    <div class="body-content">
        <?php
        $paragraphs = preg_split("/\R{2,}/", trim($bodyText)) ?: [];
        foreach ($paragraphs as $p):
            $trimmed = trim($p);
            if ($trimmed === '') {
                continue;
            }
        ?>
            <p><?= nl2br(e($trimmed)) ?></p>
        <?php endforeach; ?>
    </div>

    <div class="sig-block">
        <div style="font-weight:bold; color:#0f172a;"><?= e($issuer['company_name'] ?? '') ?></div>
        <?php if ($signatureDataUri !== null): ?>
            <div style="margin-top:6px;"><img src="<?= $signatureDataUri ?>" alt="Signature" class="sig-img"></div>
        <?php endif; ?>
    </div>

    <?php if (!empty($issuer['legal_notice'])): ?>
        <div class="legal-footer"><?= nl2br(e($issuer['legal_notice'])) ?></div>
    <?php endif; ?>
</body>
</html>
