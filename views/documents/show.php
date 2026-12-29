<?php
$isDraft = ($document['status'] ?? 'draft') === 'draft';
$convertibleLabel = $docType->conversionLabel();
?>
<div class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
    <div>
        <div class="flex items-center gap-2.5 flex-wrap">
            <h2 class="text-3xl text-slate-900"><?= e($document['reference'] ?: $document['title']) ?></h2>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium <?= $isDraft ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' ?>">
                <?= $isDraft ? 'Brouillon' : 'Finalisé' ?>
            </span>
        </div>
        <p class="text-sm text-slate-500"><?= e($docType->label()) ?> · <?= e($document['title']) ?></p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <?php if ($isDraft): ?>
            <a href="/documents/<?= e($document['uuid']) ?>/edit"
               class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-medium text-slate-700 shadow-sm hover:shadow-md transition">
                Modifier
            </a>
            <form method="POST" action="/documents/<?= e($document['uuid']) ?>/finalize">
                <?= csrf_field() ?>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-900 px-4 py-2 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
                    Finaliser et numéroter
                </button>
            </form>
        <?php endif; ?>

        <a href="/documents/<?= e($document['uuid']) ?>/pdf?download=1"
           class="inline-flex items-center gap-1.5 rounded-xl bg-brand-900 px-4 py-2 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            <span>Télécharger PDF</span>
        </a>

        <?php if ($docType->supportsWord()): ?>
            <a href="/documents/<?= e($document['uuid']) ?>/word"
               class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-medium text-slate-700 shadow-sm hover:shadow-md hover:text-brand-900 transition">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <polyline points="14 2 14 8 20 8"/>
                </svg>
                <span>Télécharger Word</span>
            </a>
        <?php endif; ?>

        <a href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer"
           class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-4 py-2 text-xs font-medium text-emerald-900 shadow-sm hover:bg-emerald-100 hover:shadow-md transition">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
            </svg>
            <span>WhatsApp</span>
        </a>

        <?php if ($convertibleLabel !== null): ?>
            <form method="POST" action="/documents/<?= e($document['uuid']) ?>/convert">
                <?= csrf_field() ?>
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-medium text-slate-700 shadow-sm hover:shadow-md hover:text-brand-900 transition cursor-pointer">
                    <?= e($convertibleLabel) ?>
                </button>
            </form>
        <?php endif; ?>

        <form method="POST" action="/documents/<?= e($document['uuid']) ?>/duplicate">
            <?= csrf_field() ?>
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-medium text-slate-700 shadow-sm hover:shadow-md transition cursor-pointer">
                Dupliquer
            </button>
        </form>
    </div>
</div>

<!-- Aperçu fidèle du rendu PDF -->
<div class="bg-white rounded-2xl shadow-xs overflow-hidden">
    <div class="px-5 py-3 bg-slate-50 flex items-center justify-between text-xs text-slate-500">
        <span>Aperçu du document</span>
        <a href="/documents/<?= e($document['uuid']) ?>/pdf" target="_blank" class="font-medium text-brand-700 hover:underline">Ouvrir le PDF dans un nouvel onglet</a>
    </div>
    <iframe
        title="Aperçu du document"
        srcdoc="<?= e($previewHtml) ?>"
        class="w-full h-[840px] bg-white border-0"
    ></iframe>
</div>
