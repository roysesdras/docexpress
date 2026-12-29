<?php if (empty($authUser['email_verified_at'])): ?>
    <div class="mb-6 rounded-2xl bg-amber-50/90 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-start gap-3">
            <svg class="h-5 w-5 text-amber-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <div class="text-sm text-amber-900">
                <p class="font-medium">Votre adresse email n'est pas encore vérifiée.</p>
                <p class="text-amber-800/90 text-xs mt-0.5">Consultez votre boîte de réception pour confirmer votre compte.</p>
            </div>
        </div>
        <form method="POST" action="/settings/resend-verification" class="shrink-0">
            <?= csrf_field() ?>
            <button type="submit" class="rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-medium text-white shadow-sm hover:bg-amber-700 hover:shadow transition cursor-pointer">
                Renvoyer le lien
            </button>
        </form>
    </div>
<?php endif; ?>

<div class="mb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900">Bonjour, <?= e($authUser['full_name']) ?></h1>
        <p class="text-sm text-slate-500 mt-1">Créez un document ou accédez à vos derniers fichiers.</p>
    </div>
    <div class="flex flex-wrap gap-2.5">
        <a href="/documents/create?type=quote" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2.5 text-xs font-medium text-slate-700 shadow-sm hover:shadow-md hover:text-brand-900 transition">
            <span>Nouveau devis</span>
        </a>
        <a href="/documents/create?type=invoice" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-900 px-4 py-2.5 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Nouvelle facture</span>
        </a>
    </div>
</div>

<!-- Indicateurs clés sans bordures inutiles -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between text-slate-500 text-xs font-medium">
            <span>Profils professionnels</span>
            <svg class="h-4 w-4 text-brand-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>
            </svg>
        </div>
        <p class="mt-3 text-2xl font-bold text-slate-900">
            <?= (int) $stats['profiles'] ?>
            <span class="text-sm font-normal text-slate-400">/ <?= (int) $authUser['max_profiles'] ?></span>
        </p>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between text-slate-500 text-xs font-medium">
            <span>Documents ce mois</span>
            <svg class="h-4 w-4 text-brand-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <polyline points="14 2 14 8 20 8"/>
            </svg>
        </div>
        <p class="mt-3 text-2xl font-bold text-slate-900">
            <?= (int) $stats['monthly_docs'] ?>
            <span class="text-sm font-normal text-slate-400">
                / <?= $authUser['monthly_doc_limit'] !== null ? (int) $authUser['monthly_doc_limit'] : 'Illimité' ?>
            </span>
        </p>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between text-slate-500 text-xs font-medium">
            <span>Clients enregistrés</span>
            <svg class="h-4 w-4 text-brand-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>
        </div>
        <p class="mt-3 text-2xl font-bold text-slate-900"><?= (int) $stats['clients'] ?></p>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <div class="flex items-center justify-between text-slate-500 text-xs font-medium">
            <span>Offre actuelle</span>
            <svg class="h-4 w-4 text-brand-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
        </div>
        <p class="mt-3 text-2xl font-bold text-slate-900"><?= e($authUser['plan_name']) ?></p>
    </div>
</div>

<!-- Tous les 10 documents actifs répartis par rubrique (100 % aligné avec la vitrine) -->
<?php
$grouped = $registry->groupedByCategory();
$sections = [
    'commercial' => ['label' => 'Commerciaux', 'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>'],
    'administrative' => ['label' => 'Administratifs et pro', 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>'],
    'organizational' => ['label' => 'Associatifs et réunions', 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'],
];
?>
<div class="bg-white rounded-2xl p-6 shadow-xs mb-6 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Créer un document</h3>
            <p class="text-xs text-slate-500">Les 10 modèles disponibles, prêts à être générés en PDF ou Word.</p>
        </div>
        <a href="/documents" class="text-xs font-medium text-brand-700 hover:underline">Voir mes documents</a>
    </div>

    <?php $isFreePlan = ($authUser['plan_code'] ?? 'free') === 'free'; ?>
    <?php foreach ($sections as $catKey => $meta): ?>
        <div>
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400"><?= e($meta['label']) ?></p>
                <?php if ($isFreePlan && $catKey !== 'commercial'): ?>
                    <a href="/offres" class="inline-flex items-center gap-1 text-[11px] font-medium text-brand-700 hover:underline">
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Débloquer avec Pro</span>
                    </a>
                <?php endif; ?>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <?php foreach ($grouped[$catKey] ?? [] as $type): ?>
                    <?php $locked = $isFreePlan && $type->category() !== 'commercial'; ?>
                    <a href="<?= $locked ? '/offres' : '/documents/create?type=' . e($type->type()) ?>"
                       class="rounded-xl p-4 shadow-xs transition flex flex-col justify-between gap-2.5 <?= $locked ? 'bg-slate-50/50 opacity-75 hover:opacity-100' : 'bg-slate-50/80 hover:bg-brand-50/60 hover:shadow-sm' ?>">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg <?= $locked ? 'bg-slate-200/80 text-slate-500' : 'bg-brand-100/80 text-brand-900' ?>">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <?= $meta['icon'] ?>
                                </svg>
                            </span>
                            <?php if ($locked): ?>
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-200/80 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                                    <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    <span>Pro</span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <p class="text-sm font-semibold <?= $locked ? 'text-slate-600' : 'text-slate-900' ?>"><?= e($type->shortLabel()) ?></p>
                            <p class="text-[11px] text-slate-500"><?= e($type->prefix()) ?> · <?= $type->supportsWord() ? 'PDF et Word' : 'PDF' ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (!empty($recentDocuments)): ?>
<div class="bg-white rounded-2xl p-6 shadow-xs mb-6">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-semibold text-slate-900">Documents récents</h3>
        <a href="/documents" class="text-xs font-medium text-brand-700 hover:underline">Tout afficher</a>
    </div>
    <div class="divide-y divide-slate-100">
        <?php foreach ($recentDocuments as $doc): ?>
            <div class="py-3 flex items-center justify-between gap-4 text-sm">
                <div class="min-w-0">
                    <a href="/documents/<?= e($doc['uuid']) ?>" class="font-medium text-slate-900 hover:text-brand-700 truncate block">
                        <?= e($doc['reference'] ?: $doc['title']) ?>
                    </a>
                    <p class="text-xs text-slate-500 truncate"><?= e($doc['client_name'] ?: 'Client non lié') ?></p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <span class="font-semibold text-slate-900 text-xs">
                        <?= e(\App\Services\Commercial\CalculationService::formatMoney($doc['total_ttc'], (string) $doc['currency'])) ?>
                    </span>
                    <a href="/documents/<?= e($doc['uuid']) ?>/pdf" class="rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-medium text-brand-900 shadow-xs hover:bg-brand-100 transition">PDF</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Profils configurés -->
<div class="bg-white rounded-2xl p-6 shadow-xs">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Vos profils professionnels</h3>
            <p class="text-xs text-slate-500">Utilisés comme émetteurs sur vos devis, factures et lettres.</p>
        </div>
        <a href="/profiles" class="text-xs font-medium text-brand-700 hover:underline">Gérer tous les profils</a>
    </div>

    <?php if ($profiles === []): ?>
        <div class="rounded-xl bg-slate-50 p-8 text-center">
            <svg class="mx-auto h-8 w-8 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>
            </svg>
            <p class="mt-3 text-sm font-medium text-slate-900">Aucun profil professionnel pour le moment</p>
            <p class="mt-1 text-xs text-slate-500">Ajoutez votre entreprise, activité indépendante ou association avec son logo et sa devise.</p>
            <a href="/profiles/create" class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-900 px-4 py-2.5 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
                <span>Créer mon premier profil</span>
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?php foreach ($profiles as $profile): ?>
                <div class="rounded-xl bg-slate-50/80 p-4 flex items-center justify-between gap-4 shadow-xs">
                    <div class="flex items-center gap-3 min-w-0">
                        <?php if (!empty($profile['logo_path'])): ?>
                            <img src="/files/logos/<?= e($profile['logo_path']) ?>" alt="Logo <?= e($profile['company_name']) ?>" class="h-11 w-11 rounded-lg object-contain bg-white p-1 shadow-xs shrink-0">
                        <?php else: ?>
                            <span class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-white text-sm font-bold shrink-0 shadow-xs" style="background-color: <?= e($profile['primary_color']) ?>;">
                                <?= e(mb_strtoupper(mb_substr((string) $profile['company_name'], 0, 2))) ?>
                            </span>
                        <?php endif; ?>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900 truncate"><?= e($profile['profile_name']) ?></p>
                                <?php if ((int) $profile['is_default'] === 1): ?>
                                    <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[10px] font-medium text-brand-900">Par défaut</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-xs text-slate-500 truncate"><?= e($profile['company_name']) ?> · <?= e($profile['default_currency']) ?></p>
                        </div>
                    </div>
                    <a href="/profiles/<?= (int) $profile['id'] ?>/edit" class="rounded-lg bg-white px-3 py-1.5 text-xs font-medium text-brand-700 shadow-xs hover:shadow transition shrink-0">Modifier</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
