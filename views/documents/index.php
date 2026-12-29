<?php

use App\Services\Commercial\CalculationService;

$statusBadge = static function (string $status): array {
    return match ($status) {
        'finalized' => ['Finalisé', 'bg-emerald-50 text-emerald-700'],
        'archived' => ['Archivé', 'bg-slate-100 text-slate-600'],
        default => ['Brouillon', 'bg-amber-50 text-amber-700'],
    };
};

$grouped = $registry->groupedByCategory();
$categoryLabels = [
    'commercial' => 'Commerciaux',
    'administrative' => 'Administratifs et pro',
    'organizational' => 'Associatifs et réunions',
];
?>
<div class="mb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900">Mes documents</h1>
        <p class="mt-1 text-sm text-slate-500">Retrouvez, filtrez et créez tous vos documents professionnels en PDF ou Word.</p>
    </div>

    <!-- Menu Nouveau document listant les 10 types -->
    <div class="relative" id="new-doc-menu-wrap">
        <button type="button" id="new-doc-toggle"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Nouveau document</span>
            <svg class="h-4 w-4 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 12 15 18 9"/>
            </svg>
        </button>

        <div id="new-doc-dropdown" class="hidden absolute right-0 mt-2 w-72 rounded-2xl bg-white p-3 shadow-xl z-30 space-y-3">
            <?php $isFreePlan = ($authUser['plan_code'] ?? 'free') === 'free'; ?>
            <?php foreach ($categoryLabels as $catKey => $catLabel): ?>
                <div>
                    <p class="px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400"><?= e($catLabel) ?></p>
                    <div class="space-y-0.5">
                        <?php foreach ($grouped[$catKey] ?? [] as $docType): ?>
                            <?php $locked = $isFreePlan && $docType->category() !== 'commercial'; ?>
                            <a href="<?= $locked ? '/offres' : '/documents/create?type=' . e($docType->type()) ?>"
                               class="flex items-center justify-between rounded-lg px-2.5 py-2 text-sm transition <?= $locked ? 'text-slate-400 hover:bg-slate-50' : 'text-slate-700 hover:bg-brand-50 hover:text-brand-900' ?>">
                                <span><?= e($docType->label()) ?></span>
                                <?php if ($locked): ?>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">
                                        <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                        <span>Pro</span>
                                    </span>
                                <?php else: ?>
                                    <span class="text-[10px] font-medium text-slate-400"><?= $docType->supportsWord() ? 'PDF / Word' : 'PDF' ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Filtres avec les 10 documents répertoriés -->
<form method="GET" action="/documents" class="mb-6 flex flex-wrap items-center gap-2.5">
    <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Rechercher par titre, numéro ou client..."
           class="w-full sm:w-72 rounded-xl bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs focus:ring-2 focus:ring-brand-600/20 outline-none">

    <select name="type" class="rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-xs focus:ring-2 focus:ring-brand-600/20 outline-none">
        <option value="">Tous les documents (10 types)</option>
        <?php foreach ($categoryLabels as $catKey => $catLabel): ?>
            <optgroup label="<?= e($catLabel) ?>">
                <?php foreach ($grouped[$catKey] ?? [] as $t): ?>
                    <option value="<?= e($t->type()) ?>" <?= ($filterType ?? '') === $t->type() ? 'selected' : '' ?>>
                        <?= e($t->label()) ?>
                    </option>
                <?php endforeach; ?>
            </optgroup>
        <?php endforeach; ?>
    </select>

    <select name="status" class="rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-700 shadow-xs focus:ring-2 focus:ring-brand-600/20 outline-none">
        <option value="">Tous les statuts</option>
        <option value="draft" <?= ($filterStatus ?? '') === 'draft' ? 'selected' : '' ?>>Brouillon</option>
        <option value="finalized" <?= ($filterStatus ?? '') === 'finalized' ? 'selected' : '' ?>>Finalisé</option>
    </select>

    <button type="submit" class="rounded-xl bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:shadow-md hover:text-brand-900 transition cursor-pointer">
        Filtrer
    </button>
    <?php if (!empty($search) || !empty($filterType) || !empty($filterStatus)): ?>
        <a href="/documents" class="text-xs font-medium text-slate-500 hover:text-slate-800 px-2">Réinitialiser</a>
    <?php endif; ?>
</form>

<?php if ($documents === []): ?>
    <div class="bg-white rounded-2xl p-10 text-center shadow-xs">
        <svg class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
        </svg>
        <h3 class="mt-4 text-base font-semibold text-slate-900">Aucun document trouvé</h3>
        <p class="mt-1 text-sm text-slate-500">Utilisez le bouton « Nouveau document » pour créer n'importe lequel des 10 modèles disponibles.</p>
    </div>
<?php else: ?>
    <div class="bg-white rounded-2xl shadow-xs overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50/80 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3.5 font-medium">Document</th>
                    <th class="px-4 py-3.5 font-medium">Destinataire</th>
                    <th class="px-4 py-3.5 font-medium">Statut</th>
                    <th class="px-4 py-3.5 font-medium text-right">Montant</th>
                    <th class="px-5 py-3.5 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($documents as $doc): ?>
                    <?php
                    $typeObj = $registry->get((string) $doc['doc_type']);
                    [$statusLabel, $statusClass] = $statusBadge((string) $doc['status']);
                    $payloadDecoded = json_decode((string) $doc['payload_json'], true);
                    $destName = $doc['client_name'] ?: ($payloadDecoded['recipient_name'] ?? 'Non précisé');
                    ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3.5">
                            <a href="/documents/<?= e($doc['uuid']) ?>" class="font-medium text-slate-900 hover:text-brand-700">
                                <?= e($doc['reference'] ?: $doc['title']) ?>
                            </a>
                            <p class="text-xs text-slate-500">
                                <?= e($typeObj ? $typeObj->label() : $doc['doc_type']) ?>
                                <?php if (!empty($doc['reference'])): ?>
                                    · <?= e($doc['title']) ?>
                                <?php endif; ?>
                            </p>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600"><?= e($destName) ?></td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium <?= $statusClass ?>">
                                <?= e($statusLabel) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right font-semibold text-slate-900 whitespace-nowrap text-xs">
                            <?= ($typeObj && $typeObj->hasItems()) ? e(CalculationService::formatMoney($doc['total_ttc'], (string) $doc['currency'])) : 'Rédactionnel' ?>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2 text-xs">
                                <a href="/documents/<?= e($doc['uuid']) ?>" class="rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-200 transition">Aperçu</a>
                                <?php if ($doc['status'] === 'draft'): ?>
                                    <a href="/documents/<?= e($doc['uuid']) ?>/edit" class="rounded-lg bg-brand-50 px-2.5 py-1 font-medium text-brand-900 hover:bg-brand-100 transition">Modifier</a>
                                <?php endif; ?>
                                <a href="/documents/<?= e($doc['uuid']) ?>/pdf" class="rounded-lg bg-brand-50 px-2.5 py-1 font-medium text-brand-900 hover:bg-brand-100 transition">PDF</a>
                                <?php if ($typeObj && $typeObj->supportsWord()): ?>
                                    <a href="/documents/<?= e($doc['uuid']) ?>/word" class="rounded-lg bg-slate-100 px-2.5 py-1 font-medium text-slate-700 hover:bg-slate-200 transition">Word</a>
                                <?php endif; ?>
                                <form method="POST" action="/documents/<?= e($doc['uuid']) ?>/delete" onsubmit="return confirm('Supprimer ce document ?');">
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

<script>
    (function () {
        const toggle = document.getElementById('new-doc-toggle');
        const menu = document.getElementById('new-doc-dropdown');
        const wrap = document.getElementById('new-doc-menu-wrap');
        if (!toggle || !menu || !wrap) return;

        toggle.addEventListener('click', () => menu.classList.toggle('hidden'));
        document.addEventListener('click', (e) => {
            if (!wrap.contains(e.target)) menu.classList.add('hidden');
        });
    })();
</script>
