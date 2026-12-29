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
$showApprovalBox = in_array((string) ($document['doc_type'] ?? ''), ['quote', 'purchase_order'], true);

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
        .top-accent {
            height: 4px;
            background-color: <?= e($primaryColor) ?>;
            border-radius: 4px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            margin-bottom: 16px;
            border-bottom: 1.5px solid #e2e8f0;
            padding-bottom: 12px;
        }
        .logo-img {
            max-height: 54px;
            max-width: 165px;
            margin-bottom: 6px;
        }
        .company-name {
            font-size: 13.5pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }
        .doc-title {
            font-size: 21pt;
            font-weight: bold;
            color: <?= e($primaryColor) ?>;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 0 0 6px 0;
        }
        .ref-badge {
            display: inline-block;
            background-color: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 4px 10px;
            font-size: 9.5pt;
            font-weight: bold;
            color: #0f172a;
        }
        .cards-table {
            width: 100%;
            margin-bottom: 16px;
        }
        .party-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 11px 13px;
        }
        .party-label {
            font-size: 7.5pt;
            text-transform: uppercase;
            color: <?= e($primaryColor) ?>;
            letter-spacing: 0.6px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .meta-row {
            font-size: 8.5pt;
            color: #475569;
            margin-top: 3px;
        }
        .items-wrap {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            margin-top: 6px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        .items-table th {
            background-color: <?= e($primaryColor) ?>;
            color: #ffffff;
            font-size: 8.5pt;
            text-align: left;
            padding: 9px 10px;
            font-weight: bold;
        }
        .items-table td {
            border-bottom: 1px solid #eef2f6;
            padding: 9px 10px;
            font-size: 9pt;
        }
        .items-table tr.alt td {
            background-color: #f8fafc;
        }
        .items-table tr:last-child td {
            border-bottom: none;
        }
        .items-table th.num, .items-table td.num {
            text-align: right;
            white-space: nowrap;
        }
        .totals-wrap {
            width: 100%;
            margin-top: 14px;
        }
        .totals-box {
            width: 280px;
            margin-left: auto;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 6px 11px;
            font-size: 9pt;
            color: #334155;
        }
        .totals-table tr.grand td {
            background-color: <?= e($primaryColor) ?>;
            color: #ffffff;
            font-weight: bold;
            font-size: 11pt;
            padding: 9px 11px;
        }
        .notes-box {
            margin-top: 16px;
            padding: 11px 13px;
            border: 1px solid #e2e8f0;
            border-left: 3.5px solid <?= e($primaryColor) ?>;
            border-radius: 8px;
            background-color: #f8fafc;
            font-size: 8.8pt;
        }
        .sig-table {
            width: 100%;
            margin-top: 20px;
        }
        .sig-box {
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            min-height: 68px;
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
    <div class="top-accent"></div>

    <table class="header-table">
        <tr>
            <td style="width:58%; padding:0;">
                <?php if ($logoDataUri !== null): ?>
                    <img src="<?= $logoDataUri ?>" alt="Logo" class="logo-img"><br>
                <?php endif; ?>
                <div class="company-name"><?= e($issuer['company_name'] ?? 'Mon entreprise') ?></div>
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
                    <?php if (!empty($issuer['website'])): ?><br><?= e($issuer['website']) ?><?php endif; ?>
                    <?php if (!empty($issuer['tax_id'])): ?><br>ID fiscal : <?= e($issuer['tax_id']) ?><?php endif; ?>
                </div>
            </td>
            <td style="width:42%; padding:0; text-align:right; vertical-align:top;">
                <div class="doc-title"><?= e($docLabel) ?></div>
                <div class="ref-badge">N° <?= e($refDisplay) ?></div>
                <?php if (!empty($payload['source_reference'])): ?>
                    <div class="muted" style="margin-top:6px;">Réf. origine : <?= e($payload['source_reference']) ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- Deux cartes équilibrées : Détails du document à gauche, Destinataire à droite -->
    <table class="cards-table">
        <tr>
            <td style="width:49%; padding:0 7px 0 0; vertical-align:top;">
                <div class="party-box">
                    <div class="party-label">Informations du document</div>
                    <div style="font-weight:bold; color:#0f172a; font-size:9.5pt; margin-bottom:5px;"><?= e($document['title']) ?></div>
                    <?php if (!empty($document['issued_at'])): ?>
                        <div class="meta-row">Date d'émission : <strong><?= e($formatDate((string) $document['issued_at'])) ?></strong></div>
                    <?php endif; ?>
                    <?php if (!empty($document['due_at'])): ?>
                        <div class="meta-row"><?= $document['doc_type'] === 'quote' ? 'Valable jusqu\'au' : 'Échéance' ?> : <strong><?= e($formatDate((string) $document['due_at'])) ?></strong></div>
                    <?php endif; ?>
                    <?php if (!empty($payload['payment_method'])): ?>
                        <div class="meta-row">Règlement : <strong><?= e($payload['payment_method']) ?></strong></div>
                    <?php endif; ?>
                    <div class="meta-row">Devise : <strong><?= e($currency) ?></strong></div>
                </div>
            </td>
            <td style="width:51%; padding:0 0 0 7px; vertical-align:top;">
                <div class="party-box">
                    <div class="party-label">Destinataire</div>
                    <?php if ($client !== null && !empty($client['name'])): ?>
                        <div style="font-weight:bold; color:#0f172a; font-size:9.5pt;"><?= e($client['name']) ?></div>
                        <div class="muted" style="margin-top:3px;">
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

    <!-- Tableau des lignes avec encadrement arrondi -->
    <div class="items-wrap">
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:45%;">Désignation</th>
                    <th class="num" style="width:12%;">Quantité</th>
                    <th class="num" style="width:16%;">Prix unit. HT</th>
                    <th class="num" style="width:9%;">TVA</th>
                    <th class="num" style="width:18%;">Total HT</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $idx => $item): ?>
                    <tr class="<?= $idx % 2 === 1 ? 'alt' : '' ?>">
                        <td>
                            <strong style="color:#0f172a;"><?= e($item['name']) ?></strong>
                            <?php if (!empty($item['description'])): ?>
                                <div class="muted" style="margin-top:2px;"><?= nl2br(e($item['description'])) ?></div>
                            <?php endif; ?>
                            <?php if ((float) ($item['discount_rate'] ?? 0) > 0): ?>
                                <div class="muted" style="margin-top:2px;">Remise ligne : <?= e(number_format((float) $item['discount_rate'], 2, ',', ' ')) ?> %</div>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e(rtrim(rtrim(number_format((float) $item['quantity'], 3, ',', ' '), '0'), ',')) ?> <?= e($item['unit']) ?></td>
                        <td class="num"><?= e(CalculationService::formatMoney($item['unit_price'], $currency)) ?></td>
                        <td class="num"><?= e(number_format((float) $item['tax_rate'], 2, ',', ' ')) ?> %</td>
                        <td class="num"><strong style="color:#0f172a;"><?= e(CalculationService::formatMoney($item['line_total_ht'], $currency)) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Totaux dans une carte arrondie -->
    <div class="totals-wrap">
        <div class="totals-box">
            <table class="totals-table">
                <tr>
                    <td>Sous-total HT</td>
                    <td class="text-right font-bold"><?= e(CalculationService::formatMoney($document['subtotal_ht'], $currency)) ?></td>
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
    </div>

    <!-- Montant arrêté en toutes lettres -->
    <?php
    $amountWords = CalculationService::amountInWords($document['total_ttc'], $currency);
    $wordsIntro = match ((string) ($document['doc_type'] ?? 'quote')) {
        'invoice' => 'Arrêtée la présente facture à la somme de :',
        'receipt' => 'Reçu la somme de :',
        'purchase_order' => 'Arrêté le présent bon de commande à la somme de :',
        default => 'Arrêté le présent devis à la somme de :',
    };
    ?>
    <div style="margin-top:14px; padding:9px 13px; background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:9pt; color:#334155;">
        <?= e($wordsIntro) ?> <strong style="color:#0f172a;"><?= e($amountWords) ?> TTC.</strong>
    </div>

    <?php if (!empty($payload['payment_terms']) || !empty($payload['notes'])): ?>
        <div class="notes-box">
            <?php if (!empty($payload['payment_terms'])): ?>
                <div><strong style="color:#0f172a;">Conditions de paiement :</strong><br><?= nl2br(e($payload['payment_terms'])) ?></div>
            <?php endif; ?>
            <?php if (!empty($payload['notes'])): ?>
                <div style="<?= !empty($payload['payment_terms']) ? 'margin-top:7px;' : '' ?>"><strong style="color:#0f172a;">Notes :</strong><br><?= nl2br(e($payload['notes'])) ?></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Bloc signatures (Bon pour accord client sur Devis/BDC + Signature émetteur) -->
    <?php if ($showApprovalBox || $signatureDataUri !== null): ?>
        <table class="sig-table">
            <tr>
                <td style="width:50%; padding:0 8px 0 0; vertical-align:top;">
                    <?php if ($showApprovalBox): ?>
                        <div class="sig-box">
                            <div class="party-label" style="margin-bottom:4px;">Bon pour accord (Client)</div>
                            <div class="muted">Date, mention « Lu et approuvé » et signature :</div>
                        </div>
                    <?php endif; ?>
                </td>
                <td style="width:50%; padding:0 0 0 8px; vertical-align:top; text-align:right;">
                    <?php if ($signatureDataUri !== null): ?>
                        <div class="muted" style="margin-bottom:4px;">Pour <?= e($issuer['company_name'] ?? 'l\'émetteur') ?></div>
                        <img src="<?= $signatureDataUri ?>" alt="Signature" class="sig-img">
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    <?php endif; ?>

    <?php if (!empty($issuer['legal_notice'])): ?>
        <div class="legal-footer"><?= nl2br(e($issuer['legal_notice'])) ?></div>
    <?php endif; ?>
</body>
</html>
