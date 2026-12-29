<div class="mb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900">Mes modèles</h1>
        <p class="mt-1 text-sm text-slate-500">Réutilisez vos devis, factures, lettres ou PV types en un seul clic.</p>
    </div>
    <a href="/documents" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:shadow-md hover:text-brand-900 transition">
        <span>Voir mes documents</span>
    </a>
</div>

<?php if (!$allowed): ?>
    <div class="bg-white rounded-2xl p-10 text-center shadow-xs">
        <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-900">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
        </span>
        <h3 class="mt-4 text-lg font-semibold text-slate-900">Fonctionnalité réservée aux offres Pro et Business</h3>
        <p class="mt-1 text-sm text-slate-500 max-w-md mx-auto">
            Enregistrez vos documents récurrents comme modèles personnels pour gagner du temps sur chaque nouveau client.
        </p>
        <a href="/offres" class="mt-5 inline-flex items-center rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            Découvrir les offres
        </a>
    </div>
<?php elseif ($templates === []): ?>
    <div class="bg-white rounded-2xl p-10 text-center shadow-xs">
        <svg class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
        </svg>
        <h3 class="mt-4 text-base font-semibold text-slate-900">Aucun modèle enregistré pour le moment</h3>
        <p class="mt-1 text-sm text-slate-500">Ouvrez n'importe lequel de vos documents et cliquez sur « Enregistrer comme modèle » pour le conserver ici.</p>
        <a href="/documents" class="mt-5 inline-flex items-center rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            Aller à mes documents
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($templates as $tpl): ?>
            <?php $typeObj = $registry->get((string) $tpl['doc_type']); ?>
            <div class="bg-white rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-4">
                <div>
                    <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-medium text-brand-900">
                        <?= e($typeObj ? $typeObj->shortLabel() : $tpl['doc_type']) ?>
                    </span>
                    <h3 class="mt-2.5 text-base font-semibold text-slate-900"><?= e($tpl['name']) ?></h3>
                    <p class="mt-1 text-xs text-slate-400">
                        Enregistré le <?= e(date('d/m/Y', strtotime((string) $tpl['created_at']) ?: time())) ?>
                    </p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                    <a href="/documents/create?type=<?= e($tpl['doc_type']) ?>&tpl=<?= (int) $tpl['id'] ?>"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-brand-900 px-3.5 py-2 font-medium text-white shadow-xs hover:bg-brand-700 transition">
                        <span>Utiliser ce modèle</span>
                    </a>

                    <form method="POST" action="/templates/<?= (int) $tpl['id'] ?>/delete" onsubmit="return confirm('Supprimer ce modèle ?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="px-2 py-1 font-medium text-red-600 hover:text-red-700 cursor-pointer">Supprimer</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
