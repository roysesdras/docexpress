<section class="bg-white py-14 sm:py-16">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="/" class="inline-flex items-center gap-1.5 text-xs font-medium text-brand-700 hover:underline">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <line x1="19" y1="12" x2="5" y2="12"/>
                <polyline points="12 19 5 12 12 5"/>
            </svg>
            <span>Retour à l'accueil</span>
        </a>

        <h1 class="mt-4 text-3xl sm:text-4xl font-semibold text-slate-900"><?= e($heading ?? '') ?></h1>
        <p class="mt-2 text-xs text-slate-500">Dernière mise à jour : <?= e($updatedAt ?? '') ?></p>

        <div class="mt-8 space-y-8">
            <?php foreach ($sections ?? [] as $section): ?>
                <div>
                    <h2 class="text-lg font-semibold text-slate-900"><?= e($section['title']) ?></h2>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed"><?= e($section['body']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
