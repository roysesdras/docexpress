<?php
$isEdit = $document !== null && !empty($document['uuid']);
$payload = $document['payload'] ?? [];
$selectedProfileId = $document['business_profile_id'] ?? ($defaultProfile['id'] ?? null);
$selectedCurrency = $document['currency'] ?? ($defaultProfile['default_currency'] ?? 'XOF');
$defaultTaxRate = (float) ($defaultProfile['default_tax_rate'] ?? 0);
$items = $document['items'] ?? [];
if ($items === []) {
    $items = [[
        'name' => '',
        'description' => '',
        'quantity' => '1',
        'unit' => 'unité',
        'unit_price' => '0',
        'discount_rate' => '0',
        'tax_rate' => (string) $defaultTaxRate,
    ]];
}
$manualClient = is_array($payload['client_manual'] ?? null) ? $payload['client_manual'] : [];
$currencies = ['XOF', 'XAF', 'EUR', 'USD', 'MAD', 'CAD', 'GBP'];
$hasClients = !empty($clients);
?>
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-3xl sm:text-4xl text-slate-900"><?= e($docType->label()) ?></h1>
        <p class="text-sm text-slate-500">
            Les totaux sont recalculés côté serveur à chaque enregistrement.
            <span id="autosave-status" class="ml-2 text-xs font-medium text-brand-700"></span>
        </p>
    </div>
    <div class="flex items-center gap-3 text-sm">
        <?php if ($isEdit): ?>
            <a href="/documents/<?= e($document['uuid']) ?>" class="rounded-xl bg-white px-4 py-2 text-xs font-medium text-slate-700 shadow-sm hover:shadow transition">
                Aperçu
            </a>
        <?php endif; ?>
        <a href="/documents" class="text-xs font-medium text-slate-600 hover:text-slate-900">Retour aux documents</a>
    </div>
</div>

<?php if (!$hasClients): ?>
    <div class="mb-6 rounded-2xl bg-amber-50 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-start gap-3">
            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-800 shrink-0">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/>
                </svg>
            </span>
            <div class="text-sm text-amber-950">
                <p class="font-semibold">Veuillez ajouter d'abord un client</p>
                <p class="text-xs text-amber-800 mt-0.5">
                    Enregistrez au moins un client dans votre carnet avant de créer un <?= e(mb_strtolower($docType->shortLabel())) ?>.
                </p>
            </div>
        </div>
        <a href="/clients/create" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-900 px-5 py-2.5 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition shrink-0">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Ajouter un client</span>
        </a>
    </div>
<?php endif; ?>

<form id="commercial-doc-form" method="POST" action="<?= e($action) ?>" class="space-y-6" data-csrf="<?= e(csrf_token()) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="doc_type" value="<?= e($docType->type()) ?>">
    <input type="hidden" id="submit-action-input" name="submit_action" value="draft">
    <fieldset <?= !$hasClients ? 'disabled' : '' ?> class="space-y-6 <?= !$hasClients ? 'opacity-50 pointer-events-none select-none' : '' ?>">

    <!-- Informations générales & émetteur -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="text-base font-semibold text-slate-900 mb-4">Informations générales</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="sm:col-span-2">
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Objet ou titre du document *</label>
                <input type="text" id="title" name="title"
                       value="<?= e($document['title'] ?? ($docType->shortLabel() . ' du ' . date('d/m/Y'))) ?>" required
                       placeholder="ex. Devis création site web"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>

            <div>
                <label for="business_profile_id" class="block text-sm font-medium text-slate-700 mb-1">Profil émetteur *</label>
                <select id="business_profile_id" name="business_profile_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-600 outline-none">
                    <?php foreach ($profiles as $p): ?>
                        <option value="<?= (int) $p['id'] ?>"
                                data-currency="<?= e($p['default_currency']) ?>"
                                data-tax="<?= e($p['default_tax_rate']) ?>"
                                <?= (string) $selectedProfileId === (string) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['profile_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="currency" class="block text-sm font-medium text-slate-700 mb-1">Devise</label>
                <select id="currency" name="currency"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-600 outline-none">
                    <?php foreach ($currencies as $code): ?>
                        <option value="<?= e($code) ?>" <?= $selectedCurrency === $code ? 'selected' : '' ?>><?= e($code) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="issued_at" class="block text-sm font-medium text-slate-700 mb-1">Date d'émission</label>
                <input type="date" id="issued_at" name="issued_at" value="<?= e($document['issued_at'] ?? date('Y-m-d')) ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 outline-none">
            </div>

            <div>
                <label for="due_at" class="block text-sm font-medium text-slate-700 mb-1">
                    <?= $docType->type() === 'quote' ? 'Valable jusqu\'au' : 'Date d\'échéance' ?>
                </label>
                <input type="date" id="due_at" name="due_at" value="<?= e($document['due_at'] ?? date('Y-m-d', strtotime('+30 days'))) ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 outline-none">
            </div>

            <div>
                <label for="payment_method" class="block text-sm font-medium text-slate-700 mb-1">Mode de règlement</label>
                <input type="text" id="payment_method" name="payment_method" value="<?= e($payload['payment_method'] ?? '') ?>"
                       placeholder="ex. Virement, Mobile Money, Espèces"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
            </div>

            <div>
                <label for="global_discount_rate" class="block text-sm font-medium text-slate-700 mb-1">Remise globale (%)</label>
                <input type="number" id="global_discount_rate" name="global_discount_rate" step="0.01" min="0" max="100"
                       value="<?= e($payload['global_discount_rate'] ?? '0') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 outline-none">
            </div>
        </div>
    </div>

    <!-- Client -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <h3 class="text-base font-semibold text-slate-900">Client destinataire</h3>
            <a href="/clients/create" target="_blank" class="text-xs font-medium text-brand-700 hover:underline">Gérer le carnet clients</a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label for="client_id" class="block text-sm font-medium text-slate-700 mb-1">Choisir un client enregistré</label>
                <select id="client_id" name="client_id"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 outline-none">
                    <option value="">Saisie libre (nouveau client)</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (string) ($document['client_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?><?= !empty($c['city']) ? ' (' . e($c['city']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div id="manual-client-fields" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 <?= !empty($document['client_id']) ? 'hidden' : '' ?>">
            <div>
                <label for="client_name" class="block text-xs font-medium text-slate-600 mb-1">Nom ou entreprise</label>
                <input type="text" id="client_name" name="client_name" value="<?= e($manualClient['name'] ?? '') ?>" placeholder="ex. Société Horizon"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
            </div>
            <div>
                <label for="client_email" class="block text-xs font-medium text-slate-600 mb-1">Email client</label>
                <input type="email" id="client_email" name="client_email" value="<?= e($manualClient['email'] ?? '') ?>" placeholder="ex. client@domaine.com"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
            </div>
            <div>
                <label for="client_phone" class="block text-xs font-medium text-slate-600 mb-1">Téléphone</label>
                <input type="tel" id="client_phone" name="client_phone" value="<?= e($manualClient['phone'] ?? '') ?>" placeholder="ex. +229 01 97 00 00 00"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
            </div>
            <div class="sm:col-span-2">
                <label for="client_address" class="block text-xs font-medium text-slate-600 mb-1">Adresse</label>
                <input type="text" id="client_address" name="client_address" value="<?= e($manualClient['address'] ?? '') ?>" placeholder="Adresse postale du client"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
            </div>
            <div>
                <label for="client_city" class="block text-xs font-medium text-slate-600 mb-1">Ville</label>
                <input type="text" id="client_city" name="client_city" value="<?= e($manualClient['city'] ?? '') ?>" placeholder="ex. Cotonou"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
            </div>
            <div class="sm:col-span-3">
                <label class="inline-flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                    <input type="checkbox" name="save_client_to_book" value="1" class="rounded border-slate-300">
                    <span>Enregistrer ce nouveau client dans mon carnet clients</span>
                </label>
            </div>
        </div>
    </div>

    <!-- Lignes du document -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
            <h3 class="text-base font-semibold text-slate-900">Lignes de produits et prestations</h3>

            <div class="flex flex-wrap items-center gap-2">
                <?php if ($catalogItems !== []): ?>
                    <select id="catalog-picker" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-700 focus:border-brand-600 outline-none">
                        <option value="">Insérer depuis le catalogue...</option>
                        <?php foreach ($catalogItems as $ci): ?>
                            <option value="<?= e(json_encode([
                                'name' => $ci['name'],
                                'description' => $ci['description'] ?? '',
                                'unit' => $ci['unit'],
                                'unit_price' => (float) $ci['unit_price'],
                                'tax_rate' => (float) $ci['tax_rate'],
                            ], JSON_UNESCAPED_UNICODE)) ?>">
                                <?= e($ci['name']) ?> (<?= e(number_format((float) $ci['unit_price'], 0, ',', ' ')) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <button type="button" id="add-line-btn"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-900 hover:bg-brand-100 transition cursor-pointer">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Ajouter une ligne</span>
                </button>
            </div>
        </div>

        <div id="lines-container" class="space-y-3">
            <?php foreach ($items as $idx => $item): ?>
                <div class="doc-line rounded-lg border border-slate-200 bg-slate-50/50 p-3.5">
                    <div class="grid grid-cols-12 gap-2.5 items-start">
                        <div class="col-span-12 lg:col-span-4">
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Désignation *</label>
                            <input type="text" name="items[<?= (int) $idx ?>][name]" value="<?= e($item['name'] ?? '') ?>" required placeholder="ex. Développement site vitrine"
                                   class="line-name w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                            <input type="text" name="items[<?= (int) $idx ?>][description]" value="<?= e($item['description'] ?? '') ?>" placeholder="Description courte (optionnel)"
                                   class="line-desc mt-1.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs text-slate-600 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>
                        <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Qté</label>
                            <input type="number" step="0.01" min="0" name="items[<?= (int) $idx ?>][quantity]" value="<?= e((float) ($item['quantity'] ?? 1)) ?>"
                                   class="line-qty w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                        </div>
                        <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Unité</label>
                            <input type="text" name="items[<?= (int) $idx ?>][unit]" value="<?= e($item['unit'] ?? 'unité') ?>"
                                   class="line-unit w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                        </div>
                        <div class="col-span-4 sm:col-span-3 lg:col-span-2">
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Prix unitaire HT</label>
                            <input type="number" step="0.01" min="0" name="items[<?= (int) $idx ?>][unit_price]" value="<?= e((float) ($item['unit_price'] ?? 0)) ?>"
                                   class="line-price w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                        </div>
                        <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Rem. %</label>
                            <input type="number" step="0.01" min="0" max="100" name="items[<?= (int) $idx ?>][discount_rate]" value="<?= e((float) ($item['discount_rate'] ?? 0)) ?>"
                                   class="line-discount w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                        </div>
                        <div class="col-span-4 sm:col-span-2 lg:col-span-1">
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">TVA %</label>
                            <input type="number" step="0.01" min="0" max="100" name="items[<?= (int) $idx ?>][tax_rate]" value="<?= e((float) ($item['tax_rate'] ?? $defaultTaxRate)) ?>"
                                   class="line-tax w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-brand-600 outline-none">
                        </div>
                        <div class="col-span-4 sm:col-span-1 lg:col-span-2 flex flex-col items-end justify-between">
                            <span class="text-[11px] font-medium text-slate-500 mb-1">Total HT</span>
                            <div class="flex items-center gap-2">
                                <span class="line-total-display text-sm font-semibold text-slate-900">0</span>
                                <button type="button" class="remove-line-btn text-slate-400 hover:text-red-600 p-1 cursor-pointer" title="Supprimer la ligne" aria-label="Supprimer la ligne">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                        <path d="M10 11v6"/><path d="M14 11v6"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Récapitulatif totaux -->
        <div class="mt-6 flex justify-end">
            <div class="w-full sm:w-80 rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Sous-total HT</span>
                    <span id="summary-ht" class="font-medium text-slate-900">0</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Remises</span>
                    <span id="summary-discount" class="font-medium text-slate-900">0</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>TVA</span>
                    <span id="summary-tax" class="font-medium text-slate-900">0</span>
                </div>
                <div class="pt-2 border-t border-slate-200 flex justify-between text-base font-bold text-brand-900">
                    <span>Total TTC</span>
                    <span id="summary-ttc">0</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Notes et conditions -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="payment_terms" class="block text-sm font-medium text-slate-700 mb-1">Conditions de paiement</label>
                <textarea id="payment_terms" name="payment_terms" rows="3" placeholder="ex. Paiement à 30 jours, acompte de 40 % à la commande..."
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none"><?= e($payload['payment_terms'] ?? '') ?></textarea>
            </div>
            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Notes complémentaires</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Remerciements, informations de livraison ou précisions utiles..."
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none"><?= e($payload['notes'] ?? '') ?></textarea>
            </div>
        </div>
    </div>

    <!-- Actions -->
    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="/documents" class="rounded-xl bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:shadow transition">
            Annuler
        </a>
        <button type="submit" id="btn-save-draft"
                class="rounded-xl bg-white px-5 py-2.5 text-sm font-medium text-brand-900 shadow-sm hover:shadow-md transition cursor-pointer">
            Enregistrer en brouillon
        </button>
        <button type="submit" id="btn-finalize"
                class="rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
            Finaliser et numéroter
        </button>
    </div>
    </fieldset>
</form>

<?php if ($hasClients): ?>
<script src="<?= e(asset('js/commercial-editor.js')) ?>"></script>
<?php endif; ?>
