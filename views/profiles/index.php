<div class="mb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900">Profils émetteurs</h1>
        <p class="mt-1 text-sm text-slate-500">
            Configurez vos profils professionnels (entreprise, logo, TVA) ou personnels (nom, coordonnées, signature).
            Utilisation : <?= count($profiles) ?> / <?= (int) $authUser['max_profiles'] ?> profils.
        </p>
    </div>

    <?php if ($canCreate): ?>
        <a href="/profiles/create" class="inline-flex items-center gap-2 rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="12" y1="5" x2="12" y2="19"/>
                <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            <span>Ajouter un profil</span>
        </a>
    <?php else: ?>
        <a href="/offres" class="inline-flex items-center gap-2 rounded-xl bg-brand-50 px-4 py-2.5 text-xs font-semibold text-brand-900 shadow-sm hover:bg-brand-100 hover:shadow-md transition">
            <span>Limite atteinte (<?= e($authUser['plan_name']) ?>) · Passer à Pro</span>
        </a>
    <?php endif; ?>
</div>

<?php if ($profiles === []): ?>
    <div class="bg-white rounded-2xl p-10 text-center shadow-xs">
        <svg class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>
        </svg>
        <h3 class="mt-4 text-base font-semibold text-slate-900">Aucun profil professionnel enregistré</h3>
        <p class="mt-1 text-sm text-slate-500">Créez votre premier profil pour personnaliser l'en-tête et le pied de page de vos documents.</p>
        <a href="/profiles/create" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            <span>Créer mon profil émetteur</span>
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($profiles as $profile): ?>
            <div class="bg-white rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-5">
                <div class="flex items-start gap-4">
                    <?php if (!empty($profile['logo_path'])): ?>
                        <img src="/files/logos/<?= e($profile['logo_path']) ?>" alt="Logo <?= e($profile['company_name']) ?>"
                             class="h-14 w-14 rounded-xl object-contain bg-slate-50 p-1.5 shadow-xs shrink-0">
                    <?php else: ?>
                        <span class="inline-flex h-14 w-14 items-center justify-center rounded-xl text-white text-base font-bold shadow-xs shrink-0"
                              style="background-color: <?= e($profile['primary_color']) ?>;">
                            <?= e(mb_strtoupper(mb_substr((string) $profile['company_name'], 0, 2))) ?>
                        </span>
                    <?php endif; ?>

                    <div class="min-w-0 flex-1">
                        <?php $isPersonalProfile = (($profile['profile_type'] ?? 'professional') === 'personal'); ?>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base font-semibold text-slate-900 truncate"><?= e($profile['profile_name']) ?></h3>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium <?= $isPersonalProfile ? 'bg-slate-100 text-slate-700' : 'bg-emerald-50 text-emerald-800' ?>">
                                <?= $isPersonalProfile ? 'Personnel' : 'Professionnel' ?>
                            </span>
                            <?php if ((int) $profile['is_default'] === 1): ?>
                                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-medium text-brand-900">Par défaut</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-slate-700 truncate"><?= e($profile['company_name']) ?></p>
                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                            <?php if ($isPersonalProfile): ?>
                                <?php if (!empty($profile['email'])): ?>
                                    <span><?= e($profile['email']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($profile['phone'])): ?>
                                    <span><?= e($profile['phone']) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span>Devise : <strong class="text-slate-700"><?= e($profile['default_currency']) ?></strong></span>
                                <span>TVA par défaut : <strong class="text-slate-700"><?= e(number_format((float) $profile['default_tax_rate'], 2, ',', ' ')) ?> %</strong></span>
                            <?php endif; ?>
                            <?php if (!empty($profile['city'])): ?>
                                <span><?= e($profile['city']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <a href="/profiles/<?= (int) $profile['id'] ?>/edit" class="rounded-lg bg-brand-50 px-3 py-1.5 font-medium text-brand-900 hover:bg-brand-100 transition">Modifier</a>
                        <?php if ((int) $profile['is_default'] !== 1): ?>
                            <form method="POST" action="/profiles/<?= (int) $profile['id'] ?>/default">
                                <?= csrf_field() ?>
                                <button type="submit" class="rounded-lg bg-slate-100 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-200 transition cursor-pointer">Définir par défaut</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="/profiles/<?= (int) $profile['id'] ?>/delete" onsubmit="return confirm('Supprimer ce profil professionnel ?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="px-2 py-1 font-medium text-red-600 hover:text-red-700 cursor-pointer">Supprimer</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
