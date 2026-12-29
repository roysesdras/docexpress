<?php

declare(strict_types=1);

use App\Services\Commercial\CalculationService;

/** @var array<string, mixed> $document */
/** @var array<string, mixed>|null $issuer */
/** @var array<string, mixed>|null $client */
/** @var string $docLabel */
/** @var string $primaryColor */
/** @var string|null $logoDataUri */
/** @var string|null $signatureDataUri */
/** @var string $baseCss */

$currency = (string) ($document['currency'] ?? 'XOF');
$payload = is_array($document['payload'] ?? null) ? $document['payload'] : [];
$items = is_array($document['items'] ?? null) ? $document['items'] : [];
$refDisplay = !empty($document['reference']) ? (string) $document['reference'] : 'BROUILLON';
$formatDate = static function (?string $date): string {
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    return $ts !== false ? date('d/m/Y', $ts) : $date;
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?= e($docLabel . ' ' . $refDisplay) ?></title>
    <style>
        <?= $baseCss ?>
        .accent-text { color: <?= e($primaryColor) ?>; }
        .accent-bg { background-color: <?= e($primaryColor) ?>; color: #ffffff; }
        .accent-border { border-color: <?= e($primaryColor) ?>; }
        .header-table { width: 100%; margin-bottom: 22px; border-bottom: 2px solid <?= e($primaryColor) ?>; padding-bottom: 14px; }
        .logo-img { max-height: 58px; max-width: 170px; margin-bottom: 6px; }
        .doc-title { font-size: 20pt; font-weight: bold; color: <?= e($primaryColor) ?>; text-transform: uppercase; letter-spacing: 0.5px; margin: 0 0 4px 0; }
        .doc-ref { font-size: 10.5pt; font-weight: bold; color: #111827; }
        .party-box { background-color: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 12px; }
        .party-label { font-size: 8pt; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px; margin-bottom: 4px; font-weight: bold; }
        .items-table { width: 100%; margin-top: 18px; border-collapse: collapse; }
        .items-table th { background-color: <?= e($primaryColor) ?>; color: #ffffff; font-size: 8.5pt; text-align: left; padding: 8px; }
        .items-table td { border-bottom: 1px solid #e2e8f0; padding: 8px; font-size: 9pt; }
        .items-table th.num, .items-table td.num { text-align: right; white-space: nowrap; }
        .totals-wrap { width: 100%; margin-top: 16px; }
        .totals-table { width: 270px; margin-left: auto; border-collapse: collapse; }
        .totals-table td { padding: 5px 8px; font-size: 9.5pt; }
        .totals-table tr.grand td { background-color: <?= e($primaryColor) ?>; color: #ffffff; font-weight: bold; font-size: 11pt; padding: 8px; }
        .notes-box { margin-top: 20px; padding: 10px 12px; border-left: 3px solid <?= e($primaryColor) ?>; background-color: #f8fafc; font-size: 9pt; }
        .sig-block { margin-top: 26px; text-align: right; }
        .sig-img { max-height: 60px; max-width: 180px; }
        .legal-footer { position: fixed; bottom: -10mm; left: 0; right: 0; text-align: center; font-size: 7.5pt; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 5px; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width:55%; padding:0;">
                <?php if ($logoDataUri !== null): ?>
                    <img src="<?= $logoDataUri ?>" alt="Logo" class="logo-img"><br>
                <?php endif; ?>
                <div style="font-size:13pt; font-weight:bold; color:#0f172a;"><?= e($issuer['company_name'] ?? 'Mon entreprise') ?></div>
                <?php if (!empty($issuer['tagline'])): ?>
                    <div class="muted"><?= e($issuer['tagline']) ?></div>
                <?php endif; ?>
                <div class="muted" style="margin-top:4px;">
                    <?php if (!empty($issuer['address'])): ?><?= e($issuer['address']) ?><br><?php endif; ?>
                    <?php if (!empty($issuer['city']) || !empty($issuer['country'])): ?>
                        <?= e(trim(($issuer['city'] ?? '') . (!empty($issuer['city']) && !empty($issuer['country']) ? ', ' : '') . ($issuer['country'] ?? ''))) ?><br>
                    <?php endif; ?>
                    <?php if (!empty($issuer['phone'])): ?>Tél : <?= e($issuer['phone']) ?><?php endif; ?>
                    <?php if (!empty($issuer['email'])): ?> · <?= e($issuer['email']) ?><?php endif; ?>
                    <?php if (!empty($issuer['tax_id'])): ?><br>ID fiscal : <?= e($issuer['tax_id']) ?><?php endif; ?>
                </div>
            </td>
            <td style="width:45%; padding:0; text-align:right; vertical-align:top;">
                <div class="doc-title"><?= e($docLabel) ?></div>
                <div class="doc-ref">N° <?= e($refDisplay) ?></div>
                <div class="muted" style="margin-top:6px;">
                    <?php if (!empty($document['issued_at'])): ?>
                        Date d'émission : <strong><?= e($formatDate((string) $document['issued_at'])) ?></strong><br>
                    <?php endif; ?>
                    <?php if (!empty($document['due_at'])): ?>
                        <?= $document['doc_type'] === 'quote' ? 'Valable jusqu\'au' : 'Échéance' ?> : <strong><?= e($formatDate((string) $document['due_at'])) ?></strong><br>
                    <?php endif; ?>
                    <?php if (!empty($payload['payment_method'])): ?>
                        Règlement : <?= e($payload['payment_method']) ?><br>
                    <?php endif; ?>
                    <?php if (!empty($payload['source_reference'])): ?>
                        Réf. origine : <?= e($payload['source_reference']) ?>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    </table>

    <!-- Bloc objet & client -->
    <table style="width:100%; margin-bottom:14px;">
        <tr>
            <td style="width:50%; padding:0 8px 0 0; vertical-align:top;">
                <div class="party-box">
                    <div class="party-label">Objet</div>
                    <div style="font-weight:bold; color:#0f172a;"><?= e($document['title']) ?></div>
                </div>
            </td>
            <td style="width:50%; padding:0 0 0 8px; vertical-align:top;">
                <div class="party-box">
                    <div class="party-label">Destinataire</div>
                    <?php if ($client !== null && !empty($client['name'])): ?>
                        <div style="font-weight:bold; color:#0f172a;"><?= e($client['name']) ?></div>
                        <div class="muted">
                            <?php if (!empty($client['contact_person'])): ?>Attn : <?= e($client['contact_person']) ?><br><?php endif; ?>
                            <?php if (!empty($client['address'])): ?><?= e($client['address']) ?><br><?php endif; ?>
                            <?php if (!empty($client['city']) || !empty($client['country'])): ?>
                                <?= e(trim(($client['city'] ?? '') . (!empty($client['city']) && !empty($client['country']) ? ', ' : '') . ($client['country'] ?? ''))) ?><br>
                            <?php endif; ?>
                            <?php if (!empty($client['phone'])): ?>Tél : <?= e($client['phone']) ?><?php endif; ?>
                            <?php if (!empty($client['email'])): ?> · <?= e($client['email']) ?><?php endif; ?>
                            <?php if (!empty($client['tax_id'])): ?><br>ID fiscal : <?= e($client['tax_id']) ?><?php endif; ?>
                            <?php if (!empty($client['registration_number'])): ?><br>Immatriculation : <?= e($client['registration_number']) ?><?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="muted">Client non renseigné</div>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    </table>

    <!-- Lignes -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width:44%;">Désignation</th>
                <th class="num" style="width:10%;">Qté</th>
                <th class="num" style="width:16%;">Prix unit. HT</th>
                <th class="num" style="width:10%;">TVA</th>
                <th class="num" style="width:20%;">Total HT</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <strong><?= e($item['name']) ?></strong>
                        <?php if (!empty($item['description'])): ?>
                            <div class="muted"><?= nl2br(e($item['description'])) ?></div>
                        <?php endif; ?>
                        <?php if ((float) ($item['discount_rate'] ?? 0) > 0): ?>
                            <div class="muted">Remise ligne : <?= e(number_format((float) $item['discount_rate'], 2, ',', ' ')) ?> %</div>
                        <?php endif; ?>
                    </td>
                    <td class="num"><?= e(rtrim(rtrim(number_format((float) $item['quantity'], 3, ',', ' '), '0'), ',')) ?> <?= e($item['unit']) ?></td>
                    <td class="num"><?= e(CalculationService::formatMoney($item['unit_price'], $currency)) ?></td>
                    <td class="num"><?= e(number_format((float) $item['tax_rate'], 2, ',', ' ')) ?> %</td>
                    <td class="num"><strong><?= e(CalculationService::formatMoney($item['line_total_ht'], $currency)) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totaux -->
    <div class="totals-wrap">
        <table class="totals-table">
            <tr>
                <td>Sous-total HT</td>
                <td class="text-right"><?= e(CalculationService::formatMoney($document['subtotal_ht'], $currency)) ?></td>
            </tr>
            <?php if ((float) $document['discount_amount'] > 0): ?>
                <tr>
                    <td>Remises</td>
                    <td class="text-right">- <?= e(CalculationService::formatMoney($document['discount_amount'], $currency)) ?></td>
                </tr>
            <?php endif; ?>
            <tr>
                <td>TVA</td>
                <td class="text-right"><?= e(CalculationService::formatMoney($document['tax_amount'], $currency)) ?></td>
            </tr>
            <tr class="grand">
                <td>Total TTC</td>
                <td class="text-right"><?= e(CalculationService::formatMoney($document['total_ttc'], $currency)) ?></td>
            </tr>
        </table>
    </div>

    <?php if (!empty($payload['payment_terms']) || !empty($payload['notes'])): ?>
        <div class="notes-box">
            <?php if (!empty($payload['payment_terms'])): ?>
                <div><strong>Conditions de paiement :</strong><br><?= nl2br(e($payload['payment_terms'])) ?></div>
            <?php endif; ?>
            <?php if (!empty($payload['notes'])): ?>
                <div style="margin-top:6px;"><strong>Notes :</strong><br><?= nl2br(e($payload['notes'])) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($signatureDataUri !== null): ?>
        <div class="sig-block">
            <div class="muted" style="margin-bottom:4px;">Signature / Cachet</div>
            <img src="<?= $signatureDataUri ?>" alt="Signature" class="sig-img">
        </div>
    <?php endif; ?>

    <?php if (!empty($issuer['legal_notice'])): ?>
        <div class="legal-footer"><?= nl2br(e($issuer['legal_notice'])) ?></div>
    <?php endif; ?>
</body>
</html>
