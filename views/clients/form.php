<?php
$isEdit = $client !== null;
$val = static fn (string $key, mixed $default = ''): string => e($client[$key] ?? $default);
?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h2 class="text-3xl text-slate-900"><?= $isEdit ? 'Modifier le client' : 'Nouveau client' ?></h2>
        <p class="text-sm text-slate-500">Ces coordonnées seront pré-remplies automatiquement dans vos devis et factures.</p>
    </div>
    <a href="/clients" class="text-xs font-medium text-slate-600 hover:text-slate-900">Retour au carnet</a>
</div>

<form method="POST" action="<?= e($action) ?>" class="bg-white rounded-2xl p-6 shadow-xs space-y-5">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nom complet ou raison sociale *</label>
            <input type="text" id="name" name="name" value="<?= $val('name') ?>" required placeholder="ex. Société Horizon SARL"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="contact_person" class="block text-sm font-medium text-slate-700 mb-1">Personne de contact</label>
            <input type="text" id="contact_person" name="contact_person" value="<?= $val('contact_person') ?>" placeholder="ex. M. Kouassi Mensah"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= $val('email') ?>" placeholder="ex. contact@horizon.com"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Téléphone</label>
            <input type="tel" id="phone" name="phone" value="<?= $val('phone') ?>" inputmode="tel" pattern="^\+?[0-9\s\-]{8,20}$" maxlength="20"
                   placeholder="ex. +229 01 97 00 00 00"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div class="sm:col-span-2">
            <label for="address" class="block text-sm font-medium text-slate-700 mb-1">Adresse</label>
            <input type="text" id="address" name="address" value="<?= $val('address') ?>" placeholder="ex. Rue des Jardins, Quartier Haie Vive"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="city" class="block text-sm font-medium text-slate-700 mb-1">Ville</label>
            <input type="text" id="city" name="city" value="<?= $val('city') ?>" placeholder="ex. Cotonou"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="country" class="block text-sm font-medium text-slate-700 mb-1">Pays</label>
            <input type="text" id="country" name="country" value="<?= $val('country') ?>" placeholder="ex. Bénin"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="registration_number" class="block text-sm font-medium text-slate-700 mb-1">Numéro d'immatriculation (RCCM / RCS / RC)</label>
            <input type="text" id="registration_number" name="registration_number" value="<?= $val('registration_number') ?>" placeholder="ex. RB/COT/24 B 12345"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="tax_id" class="block text-sm font-medium text-slate-700 mb-1">Identifiant fiscal (IFU / NIF / TVA)</label>
            <input type="text" id="tax_id" name="tax_id" value="<?= $val('tax_id') ?>" placeholder="ex. 3202412345678"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>

        <?php if (count($profiles) > 1): ?>
            <div class="sm:col-span-2">
                <label for="business_profile_id" class="block text-sm font-medium text-slate-700 mb-1">Profil professionnel associé (optionnel)</label>
                <select id="business_profile_id" name="business_profile_id"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                    <option value="">Disponible pour tous mes profils</option>
                    <?php foreach ($profiles as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (string) ($client['business_profile_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['profile_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-xs text-slate-500">Utile si vous gérez plusieurs entreprises ou activités sur le même compte.</p>
            </div>
        <?php endif; ?>

        <div class="sm:col-span-2">
            <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Notes privées (non affichées sur les documents)</label>
            <textarea id="notes" name="notes" rows="2" placeholder="ex. Préfère payer par Mobile Money, remise fidélité 5 %, facturer en fin de mois..."
                      class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= $val('notes') ?></textarea>
        </div>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="/clients" class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-200 transition">Annuler</a>
        <button type="submit" class="rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
            <?= $isEdit ? 'Enregistrer' : 'Ajouter le client' ?>
        </button>
    </div>
</form>
