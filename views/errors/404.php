<section class="py-24">
    <div class="max-w-xl mx-auto px-4 text-center">
        <p class="text-5xl font-bold text-brand-900"><?= e($code ?? 404) ?></p>
        <h1 class="mt-3 text-2xl font-semibold text-slate-900"><?= e($title ?? 'Page introuvable') ?></h1>
        <p class="mt-2 text-sm text-slate-600"><?= e($message ?? 'La page demandée est introuvable.') ?></p>
        <div class="mt-6">
            <a href="/" class="inline-flex items-center rounded-lg bg-brand-900 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">
                Retour à l’accueil
            </a>
        </div>
    </div>
</section>
