<?php
$isEdit = $profile !== null;
$val = static fn (string $key, mixed $default = ''): string => e($profile[$key] ?? $default);
$profileType = (string) ($profile['profile_type'] ?? 'professional');
if (!in_array($profileType, ['professional', 'personal'], true)) {
    $profileType = 'professional';
}
$isPersonal = $profileType === 'personal';
?>
<div class="mb-6 flex items-center justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900"><?= $isEdit ? 'Modifier le profil' : 'Nouveau profil émetteur' ?></h1>
        <p class="mt-1 text-sm text-slate-500">Choisissez le type de profil : le formulaire s'adapte automatiquement à vos besoins.</p>
    </div>
    <a href="/profiles" class="text-xs font-medium text-slate-600 hover:text-slate-900">Retour à la liste</a>
</div>

<form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?>

    <!-- Choix du type de profil -->
    <div class="bg-white rounded-2xl p-6 shadow-xs">
        <h3 class="text-base font-semibold text-slate-900 mb-3">Type de profil</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <label id="card-type-pro" class="relative flex items-start gap-3.5 rounded-xl p-4 cursor-pointer transition shadow-xs <?= !$isPersonal ? 'bg-brand-50/70 ring-2 ring-brand-700' : 'bg-slate-50 hover:bg-slate-100/80' ?>">
                <input type="radio" name="profile_type" value="professional" <?= !$isPersonal ? 'checked' : '' ?> class="mt-1 accent-brand-700">
                <div>
                    <div class="text-sm font-semibold text-slate-900">Profil professionnel</div>
                    <p class="text-xs text-slate-500 mt-0.5">Entreprise, indépendant ou association : raison sociale, logo, TVA, identifiant fiscal et mentions légales.</p>
                </div>
            </label>

            <label id="card-type-personal" class="relative flex items-start gap-3.5 rounded-xl p-4 cursor-pointer transition shadow-xs <?= $isPersonal ? 'bg-brand-50/70 ring-2 ring-brand-700' : 'bg-slate-50 hover:bg-slate-100/80' ?>">
                <input type="radio" name="profile_type" value="personal" <?= $isPersonal ? 'checked' : '' ?> class="mt-1 accent-brand-700">
                <div>
                    <div class="text-sm font-semibold text-slate-900">Profil personnel</div>
                    <p class="text-xs text-slate-500 mt-0.5">Étudiant, candidat ou particulier : nom complet, coordonnées et signature, idéal pour vos lettres et démarches.</p>
                </div>
            </label>
        </div>
    </div>

    <!-- Identité -->
    <div class="bg-white rounded-2xl p-6 shadow-xs">
        <h3 class="text-base font-semibold text-slate-900 mb-4">Identité de l'émetteur</h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="profile_name" class="block text-sm font-medium text-slate-700 mb-1">Nom interne du profil *</label>
                <input type="text" id="profile_name" name="profile_name" value="<?= $val('profile_name') ?>" required
                       placeholder="<?= $isPersonal ? 'ex. Mon profil personnel, Candidatures' : 'ex. Mon agence, Association X' ?>"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div>
                <label id="label-company-name" for="company_name" class="block text-sm font-medium text-slate-700 mb-1">
                    <?= $isPersonal ? 'Nom et prénom *' : 'Raison sociale affichée *' ?>
                </label>
                <input type="text" id="company_name" name="company_name" value="<?= $val('company_name') ?>" required
                       placeholder="<?= $isPersonal ? 'ex. Esdras Kouledji' : 'ex. DigiRoys SARL' ?>"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div class="sm:col-span-2">
                <label id="label-tagline" for="tagline" class="block text-sm font-medium text-slate-700 mb-1">
                    <?= $isPersonal ? 'Statut ou titre (optionnel)' : 'Slogan ou activité (optionnel)' ?>
                </label>
                <input type="text" id="tagline" name="tagline" value="<?= $val('tagline') ?>"
                       placeholder="<?= $isPersonal ? 'ex. Étudiant en informatique, Développeur web' : 'ex. Conseil en solutions numériques' ?>"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div class="pro-only <?= $isPersonal ? 'hidden' : '' ?>">
                <label for="tax_id" class="block text-sm font-medium text-slate-700 mb-1">Identifiant fiscal (IFU / RCCM / SIRET)</label>
                <input type="text" id="tax_id" name="tax_id" value="<?= $val('tax_id') ?>"
                       placeholder="ex. 0202412345678"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div class="pro-only <?= $isPersonal ? 'hidden' : '' ?>">
                <label for="primary_color" class="block text-sm font-medium text-slate-700 mb-1">Couleur principale</label>
                <div class="flex items-center gap-3">
                    <input type="color" id="primary_color" name="primary_color" value="<?= $val('primary_color', '#065F46') ?>"
                           class="h-10 w-14 rounded-lg border border-slate-200 bg-white p-1 cursor-pointer">
                    <span class="text-xs text-slate-500">Utilisée pour les en-têtes et accents de vos PDF.</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Coordonnées -->
    <div class="bg-white rounded-2xl p-6 shadow-xs">
        <h3 class="text-base font-semibold text-slate-900 mb-4">Coordonnées</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label id="label-email" for="email" class="block text-sm font-medium text-slate-700 mb-1">
                    <?= $isPersonal ? 'Email personnel' : 'Email professionnel' ?>
                </label>
                <input type="email" id="email" name="email" value="<?= $val('email') ?>"
                       placeholder="<?= $isPersonal ? 'ex. prenom.nom@email.com' : 'ex. contact@entreprise.com' ?>"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Téléphone</label>
                <input type="tel" id="phone" name="phone" value="<?= $val('phone') ?>"
                       inputmode="tel" pattern="^\+?[0-9\s\-]{8,20}$" maxlength="20"
                       placeholder="ex. +229 01 97 00 00 00"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div class="pro-only <?= $isPersonal ? 'hidden' : '' ?>">
                <label for="website" class="block text-sm font-medium text-slate-700 mb-1">Site web</label>
                <input type="text" id="website" name="website" value="<?= $val('website') ?>" placeholder="https://..."
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div class="sm:col-span-3">
                <label for="address" class="block text-sm font-medium text-slate-700 mb-1">Adresse postale</label>
                <input type="text" id="address" name="address" value="<?= $val('address') ?>"
                       placeholder="ex. Quartier Fidjrossè, Rue 123"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div>
                <label for="city" class="block text-sm font-medium text-slate-700 mb-1">Ville</label>
                <input type="text" id="city" name="city" value="<?= $val('city') ?>"
                       placeholder="ex. Cotonou"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
            <div>
                <label for="country" class="block text-sm font-medium text-slate-700 mb-1">Pays</label>
                <input type="text" id="country" name="country" value="<?= $val('country') ?>"
                       placeholder="ex. Bénin"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>
        </div>
    </div>

    <!-- Paramètres commerciaux & signature -->
    <div class="bg-white rounded-2xl p-6 shadow-xs">
        <h3 id="title-extra-section" class="text-base font-semibold text-slate-900 mb-4">
            <?= $isPersonal ? 'Signature et préférences' : 'Facturation, logo et mentions légales' ?>
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="pro-only <?= $isPersonal ? 'hidden' : '' ?>">
                <label for="default_currency" class="block text-sm font-medium text-slate-700 mb-1">Devise par défaut</label>
                <select id="default_currency" name="default_currency"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                    <?php $selectedCurrency = $profile['default_currency'] ?? config('app.default_currency', 'XOF'); ?>
                    <?php foreach ($currencies as $code): ?>
                        <option value="<?= e($code) ?>" <?= $selectedCurrency === $code ? 'selected' : '' ?>><?= e($code) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pro-only <?= $isPersonal ? 'hidden' : '' ?>">
                <label for="default_tax_rate" class="block text-sm font-medium text-slate-700 mb-1">Taux de TVA par défaut (%)</label>
                <input type="number" id="default_tax_rate" name="default_tax_rate" step="0.01" min="0" max="100"
                       value="<?= $val('default_tax_rate', '0.00') ?>"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
            </div>

            <div class="pro-only <?= $isPersonal ? 'hidden' : '' ?>">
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
                <label id="label-signature" for="signature" class="block text-sm font-medium text-slate-700 mb-1">
                    <?= $isPersonal ? 'Signature manuscrite (optionnel, max 2 Mo)' : 'Signature ou cachet (optionnel, max 2 Mo)' ?>
                </label>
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

            <div class="pro-only sm:col-span-2 <?= $isPersonal ? 'hidden' : '' ?>">
                <label for="legal_notice" class="block text-sm font-medium text-slate-700 mb-1">Mentions légales en pied de page</label>
                <textarea id="legal_notice" name="legal_notice" rows="3" placeholder="ex. Coordonnées bancaires, conditions de règlement, RCCM..."
                          class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= $val('legal_notice') ?></textarea>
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

<script>
    (function () {
        const radios = document.querySelectorAll('input[name="profile_type"]');
        const proFields = document.querySelectorAll('.pro-only');
        const cardPro = document.getElementById('card-type-pro');
        const cardPersonal = document.getElementById('card-type-personal');

        const profileNameInput = document.getElementById('profile_name');
        const companyNameLabel = document.getElementById('label-company-name');
        const companyNameInput = document.getElementById('company_name');
        const taglineLabel = document.getElementById('label-tagline');
        const taglineInput = document.getElementById('tagline');
        const emailLabel = document.getElementById('label-email');
        const emailInput = document.getElementById('email');
        const extraTitle = document.getElementById('title-extra-section');
        const signatureLabel = document.getElementById('label-signature');

        const applyMode = (mode) => {
            const isPersonal = mode === 'personal';

            proFields.forEach((el) => el.classList.toggle('hidden', isPersonal));

            if (cardPro && cardPersonal) {
                cardPro.classList.toggle('bg-brand-50/70', !isPersonal);
                cardPro.classList.toggle('ring-2', !isPersonal);
                cardPro.classList.toggle('ring-brand-700', !isPersonal);
                cardPro.classList.toggle('bg-slate-50', isPersonal);

                cardPersonal.classList.toggle('bg-brand-50/70', isPersonal);
                cardPersonal.classList.toggle('ring-2', isPersonal);
                cardPersonal.classList.toggle('ring-brand-700', isPersonal);
                cardPersonal.classList.toggle('bg-slate-50', !isPersonal);
            }

            if (profileNameInput) {
                profileNameInput.placeholder = isPersonal ? 'ex. Mon profil personnel, Candidatures' : 'ex. Mon agence, Association X';
            }
            if (companyNameLabel) {
                companyNameLabel.textContent = isPersonal ? 'Nom et prénom *' : 'Raison sociale affichée *';
            }
            if (companyNameInput) {
                companyNameInput.placeholder = isPersonal ? 'ex. Esdras Kouledji' : 'ex. DigiRoys SARL';
            }
            if (taglineLabel) {
                taglineLabel.textContent = isPersonal ? 'Statut ou titre (optionnel)' : 'Slogan ou activité (optionnel)';
            }
            if (taglineInput) {
                taglineInput.placeholder = isPersonal ? 'ex. Étudiant en informatique, Développeur web' : 'ex. Conseil en solutions numériques';
            }
            if (emailLabel) {
                emailLabel.textContent = isPersonal ? 'Email personnel' : 'Email professionnel';
            }
            if (emailInput) {
                emailInput.placeholder = isPersonal ? 'ex. prenom.nom@email.com' : 'ex. contact@entreprise.com';
            }
            if (extraTitle) {
                extraTitle.textContent = isPersonal ? 'Signature et préférences' : 'Facturation, logo et mentions légales';
            }
            if (signatureLabel) {
                signatureLabel.textContent = isPersonal ? 'Signature manuscrite (optionnel, max 2 Mo)' : 'Signature ou cachet (optionnel, max 2 Mo)';
            }
        };

        radios.forEach((r) => {
            r.addEventListener('change', () => {
                if (r.checked) applyMode(r.value);
            });
        });
    })();
</script>
