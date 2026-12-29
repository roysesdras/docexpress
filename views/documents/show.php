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

        <button type="button" id="open-email-modal"
                class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-medium text-brand-900 shadow-sm hover:shadow-md transition cursor-pointer">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                <polyline points="22,6 12,13 2,6"/>
            </svg>
            <span>Envoyer par email</span>
        </button>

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

        <?php if ((int) ($authUser['allow_custom_templates'] ?? 0) === 1): ?>
            <form method="POST" action="/documents/<?= e($document['uuid']) ?>/save-template"
                  onsubmit="const n = prompt('Nom du modèle personnel :', <?= e(json_encode((string) $document['title'])) ?>); if (!n) return false; this.querySelector('[name=template_name]').value = n; return true;">
                <?= csrf_field() ?>
                <input type="hidden" name="template_name" value="">
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-4 py-2 text-xs font-medium text-brand-900 shadow-sm hover:shadow-md transition cursor-pointer">
                    Enregistrer comme modèle
                </button>
            </form>
        <?php endif; ?>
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

<!-- Modale d'envoi par email avec PDF en pièce jointe -->
<div id="email-modal-backdrop" class="hidden fixed inset-0 z-40 bg-slate-900/45 backdrop-blur-xs"></div>
<div id="email-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">Envoyer le document par email</h3>
                <p class="text-xs text-slate-500">Pièce jointe automatique : <strong><?= e($pdfFilename ?? 'document.pdf') ?></strong></p>
            </div>
            <button type="button" id="close-email-modal" aria-label="Fermer" class="p-1 text-slate-400 hover:text-slate-700 cursor-pointer">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="/documents/<?= e($document['uuid']) ?>/email" class="space-y-4">
            <?= csrf_field() ?>

            <div>
                <label for="to_email" class="block text-sm font-medium text-slate-700 mb-1">Email du destinataire *</label>
                <input type="email" id="to_email" name="to_email" value="<?= e($recipientEmail ?? '') ?>" required
                       placeholder="ex. client@entreprise.com"
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
            </div>

            <div>
                <label for="email_subject" class="block text-sm font-medium text-slate-700 mb-1">Objet *</label>
                <input type="text" id="email_subject" name="subject" value="<?= e($defaultEmailSubject ?? '') ?>" required
                       class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
            </div>

            <div>
                <label for="email_message" class="block text-sm font-medium text-slate-700 mb-1">Message *</label>
                <textarea id="email_message" name="message" rows="5" required
                          class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none"><?= e($defaultEmailMessage ?? '') ?></textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" id="cancel-email-modal" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                    Annuler
                </button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-brand-900 px-5 py-2 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
                    <span>Envoyer le PDF</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const openBtn = document.getElementById('open-email-modal');
        const closeBtn = document.getElementById('close-email-modal');
        const cancelBtn = document.getElementById('cancel-email-modal');
        const modal = document.getElementById('email-modal');
        const backdrop = document.getElementById('email-modal-backdrop');
        if (!openBtn || !modal || !backdrop) return;

        const setOpen = (open) => {
            modal.classList.toggle('hidden', !open);
            backdrop.classList.toggle('hidden', !open);
        };

        openBtn.addEventListener('click', () => setOpen(true));
        closeBtn?.addEventListener('click', () => setOpen(false));
        cancelBtn?.addEventListener('click', () => setOpen(false));
        backdrop.addEventListener('click', () => setOpen(false));
    })();
</script>
