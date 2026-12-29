<?php
$isEdit = $item !== null;
$val = static fn (string $key, mixed $default = ''): string => e($item[$key] ?? $default);
?>
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-3xl sm:text-4xl text-slate-900"><?= $isEdit ? 'Modifier un article' : 'Nouvel article du catalogue' ?></h1>
        <p class="text-sm text-slate-500">Insérez cet article en un clic dans vos devis, factures et bons de commande.</p>
    </div>
    <a href="/catalog" class="text-xs font-medium text-slate-600 hover:text-slate-900">Retour au catalogue</a>
</div>

<form method="POST" action="<?= e($action) ?>" class="bg-white rounded-2xl p-6 shadow-xs space-y-5">
    <?= csrf_field() ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Nom du produit ou de la prestation *</label>
            <input type="text" id="name" name="name" value="<?= $val('name') ?>" required placeholder="ex. Création de site vitrine"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div class="sm:col-span-2">
            <label for="description" class="block text-sm font-medium text-slate-700 mb-1">Description (optionnel)</label>
            <textarea id="description" name="description" rows="2" placeholder="Détails de la prestation affichés sous le titre de la ligne"
                      class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= $val('description') ?></textarea>
        </div>
        <div>
            <label for="unit_price" class="block text-sm font-medium text-slate-700 mb-1">Prix unitaire HT *</label>
            <input type="number" id="unit_price" name="unit_price" step="0.01" min="0" value="<?= $val('unit_price', '0.00') ?>" required
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
        </div>
        <div>
            <label for="unit" class="block text-sm font-medium text-slate-700 mb-1">Unité</label>
            <select id="unit" name="unit"
                    class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                <?php $selectedUnit = $item['unit'] ?? 'unité'; ?>
                <?php foreach ($units as $u): ?>
                    <option value="<?= e($u) ?>" <?= $selectedUnit === $u ? 'selected' : '' ?>><?= e($u) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="tax_rate" class="block text-sm font-medium text-slate-700 mb-1">Taux de TVA (%)</label>
            <input type="number" id="tax_rate" name="tax_rate" step="0.01" min="0" max="100" value="<?= $val('tax_rate', '0.00') ?>"
                   class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
        </div>

        <?php if (count($profiles) > 1): ?>
            <div>
                <label for="business_profile_id" class="block text-sm font-medium text-slate-700 mb-1">Profil associé (optionnel)</label>
                <select id="business_profile_id" name="business_profile_id"
                        class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                    <option value="">Tous les profils</option>
                    <?php foreach ($profiles as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (string) ($item['business_profile_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>>
                            <?= e($p['profile_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="/catalog" class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-700 shadow-xs hover:bg-slate-200 transition">Annuler</a>
        <button type="submit" class="rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
            <?= $isEdit ? 'Enregistrer' : 'Ajouter au catalogue' ?>
        </button>
    </div>
</form>
