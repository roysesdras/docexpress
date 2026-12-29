<?php
$isEdit = $profile !== null;
$val = static fn (string $key, mixed $default = ''): string => e($profile[$key] ?? $default);
?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-3xl sm:text-4xl text-slate-900"><?= $isEdit ? 'Modifier le profil professionnel' : 'Nouveau profil professionnel' ?></h1>
        <p class="text-sm text-slate-500">Ces informations apparaîtront automatiquement sur vos documents générés.</p>
    </div>
    <a href="/profiles" class="text-xs font-medium text-slate-600 hover:text-slate-900">Retour à la liste</a>
</div>

<form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?>

    <!-- Identité -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="text-base font-semibold text-slate-900 mb-4">Identité de l'émetteur</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="profile_name" class="block text-sm font-medium text-slate-700 mb-1">Nom interne du profil *</label>
                <input type="text" id="profile_name" name="profile_name" value="<?= $val('profile_name') ?>" required placeholder="Ex. Mon agence, Association X"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div>
                <label for="company_name" class="block text-sm font-medium text-slate-700 mb-1">Raison sociale affichée *</label>
                <input type="text" id="company_name" name="company_name" value="<?= $val('company_name') ?>" required placeholder="Ex. DigiRoys SARL"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div class="sm:col-span-2">
                <label for="tagline" class="block text-sm font-medium text-slate-700 mb-1">Slogan ou activité (optionnel)</label>
                <input type="text" id="tagline" name="tagline" value="<?= $val('tagline') ?>" placeholder="Ex. Conseil en solutions numériques"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div>
                <label for="tax_id" class="block text-sm font-medium text-slate-700 mb-1">Identifiant fiscal (IFU / RCCM / SIRET)</label>
                <input type="text" id="tax_id" name="tax_id" value="<?= $val('tax_id') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div>
                <label for="primary_color" class="block text-sm font-medium text-slate-700 mb-1">Couleur principale</label>
                <div class="flex items-center gap-3">
                    <input type="color" id="primary_color" name="primary_color" value="<?= $val('primary_color', '#065F46') ?>"
                           class="h-10 w-14 rounded border border-slate-300 bg-white p-1 cursor-pointer">
                    <span class="text-xs text-slate-500">Utilisée pour les en-têtes et accents de vos PDF.</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Coordonnées -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="text-base font-semibold text-slate-900 mb-4">Coordonnées</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email professionnel</label>
                <input type="email" id="email" name="email" value="<?= $val('email') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Téléphone</label>
                <input type="tel" id="phone" name="phone" value="<?= $val('phone') ?>"
                       inputmode="tel" pattern="^\+?[0-9\s\-]{8,20}$" maxlength="20"
                       placeholder="ex. +229 01 97 00 00 00"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div>
                <label for="website" class="block text-sm font-medium text-slate-700 mb-1">Site web</label>
                <input type="text" id="website" name="website" value="<?= $val('website') ?>" placeholder="https://..."
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div class="sm:col-span-3">
                <label for="address" class="block text-sm font-medium text-slate-700 mb-1">Adresse postale</label>
                <input type="text" id="address" name="address" value="<?= $val('address') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div>
                <label for="city" class="block text-sm font-medium text-slate-700 mb-1">Ville</label>
                <input type="text" id="city" name="city" value="<?= $val('city') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
            <div>
                <label for="country" class="block text-sm font-medium text-slate-700 mb-1">Pays</label>
                <input type="text" id="country" name="country" value="<?= $val('country') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>
        </div>
    </div>

    <!-- Paramètres commerciaux & visuels -->
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h3 class="text-base font-semibold text-slate-900 mb-4">Facturation, logo et mentions légales</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="default_currency" class="block text-sm font-medium text-slate-700 mb-1">Devise par défaut</label>
                <select id="default_currency" name="default_currency"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                    <?php $selectedCurrency = $profile['default_currency'] ?? config('app.default_currency', 'XOF'); ?>
                    <?php foreach ($currencies as $code): ?>
                        <option value="<?= e($code) ?>" <?= $selectedCurrency === $code ? 'selected' : '' ?>><?= e($code) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="default_tax_rate" class="block text-sm font-medium text-slate-700 mb-1">Taux de TVA par défaut (%)</label>
                <input type="number" id="default_tax_rate" name="default_tax_rate" step="0.01" min="0" max="100"
                       value="<?= $val('default_tax_rate', '0.00') ?>"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
            </div>

            <div>
                <label for="logo" class="block text-sm font-medium text-slate-700 mb-1">Logo (PNG, JPG ou WebP, max 2 Mo)</label>
                <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/webp"
                       class="w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                <?php if (!empty($profile['logo_path'])): ?>
                    <div class="mt-3 flex items-center gap-3">
                        <img src="/files/logos/<?= e($profile['logo_path']) ?>" alt="Logo actuel" class="h-12 w-12 rounded border border-slate-200 object-contain bg-white p-1">
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300">
                            <span>Supprimer le logo actuel</span>
                        </label>
                    </div>
                <?php endif; ?>
            </div>

            <div>
                <label for="signature" class="block text-sm font-medium text-slate-700 mb-1">Signature ou cachet (optionnel, max 2 Mo)</label>
                <input type="file" id="signature" name="signature" accept="image/png,image/jpeg,image/webp"
                       class="w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200">
                <?php if (!empty($profile['signature_path'])): ?>
                    <div class="mt-3 flex items-center gap-3">
                        <img src="/files/logos/<?= e($profile['signature_path']) ?>" alt="Signature actuelle" class="h-12 w-24 rounded border border-slate-200 object-contain bg-white p-1">
                        <label class="inline-flex items-center gap-1.5 text-xs text-red-600 cursor-pointer">
                            <input type="checkbox" name="remove_signature" value="1" class="rounded border-slate-300">
                            <span>Supprimer la signature</span>
                        </label>
                    </div>
                <?php endif; ?>
            </div>

            <div class="sm:col-span-2">
                <label for="legal_notice" class="block text-sm font-medium text-slate-700 mb-1">Mentions légales en pied de page</label>
                <textarea id="legal_notice" name="legal_notice" rows="3" placeholder="Ex. Coordonnées bancaires, conditions de règlement, RCCM..."
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none"><?= $val('legal_notice') ?></textarea>
            </div>

            <div class="sm:col-span-2">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_default" value="1" <?= !empty($profile['is_default']) ? 'checked' : '' ?> class="rounded border-slate-300">
                    <span>Utiliser ce profil par défaut lors de la création d'un document</span>
                </label>
            </div>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="/profiles" class="rounded-xl bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:shadow transition">
            Annuler
        </a>
        <button type="submit" class="rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
            <?= $isEdit ? 'Enregistrer les modifications' : 'Créer le profil' ?>
        </button>
    </div>
</form>
