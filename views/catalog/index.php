<div class="mb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900">Catalogue</h1>
        <p class="mt-1 text-sm text-slate-500">Enregistrez vos produits et prestations pour les insérer rapidement dans vos documents.</p>
    </div>
    <a href="/catalog/create" class="inline-flex items-center gap-2 rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        <span>Nouvel article</span>
    </a>
</div>

<form method="GET" action="/catalog" class="mb-6 flex flex-wrap items-center gap-2.5">
    <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Rechercher un produit ou une prestation..."
           class="w-full max-w-md rounded-xl bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs focus:ring-2 focus:ring-brand-600/20 outline-none">
    <button type="submit" class="rounded-xl bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:shadow-md hover:text-brand-900 transition cursor-pointer">
        Rechercher
    </button>
    <?php if (!empty($search)): ?>
        <a href="/catalog" class="px-2 text-xs font-medium text-slate-500 hover:text-slate-800">Effacer</a>
    <?php endif; ?>
</form>

<?php if ($items === []): ?>
    <div class="bg-white rounded-2xl p-10 text-center shadow-xs">
        <svg class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
            <line x1="7" y1="7" x2="7.01" y2="7"/>
        </svg>
        <h3 class="mt-4 text-base font-semibold text-slate-900">Votre catalogue est vide</h3>
        <p class="mt-1 text-sm text-slate-500">Créez vos services ou produits récurrents avec leur prix unitaire et leur taux de TVA.</p>
        <a href="/catalog/create" class="mt-5 inline-flex items-center rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            Ajouter un article
        </a>
    </div>
<?php else: ?>
    <div class="bg-white rounded-2xl shadow-xs overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50/80 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3.5 font-medium">Désignation</th>
                    <th class="px-4 py-3.5 font-medium">Unité</th>
                    <th class="px-4 py-3.5 font-medium text-right">Prix unitaire HT</th>
                    <th class="px-4 py-3.5 font-medium text-right">TVA</th>
                    <th class="px-5 py-3.5 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($items as $item): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-slate-900"><?= e($item['name']) ?></p>
                            <?php if (!empty($item['description'])): ?>
                                <p class="text-xs text-slate-500 line-clamp-1"><?= e($item['description']) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600"><?= e($item['unit']) ?></td>
                        <td class="px-4 py-3.5 text-right font-medium text-slate-900"><?= e(number_format((float) $item['unit_price'], 2, ',', ' ')) ?></td>
                        <td class="px-4 py-3.5 text-right text-xs text-slate-600"><?= e(number_format((float) $item['tax_rate'], 2, ',', ' ')) ?> %</td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2 text-xs">
                                <a href="/catalog/<?= (int) $item['id'] ?>/edit" class="rounded-lg bg-brand-50 px-2.5 py-1 font-medium text-brand-900 hover:bg-brand-100 transition">Modifier</a>
                                <form method="POST" action="/catalog/<?= (int) $item['id'] ?>/delete" onsubmit="return confirm('Supprimer cet article ?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-1.5 py-1 font-medium text-red-600 hover:text-red-700 cursor-pointer">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
