<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$navItems = [
    ['href' => '/dashboard', 'label' => 'Tableau de bord', 'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>'],
    ['href' => '/documents', 'label' => 'Mes documents', 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>'],
    ['href' => '/templates', 'label' => 'Mes modèles', 'icon' => '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>'],
    ['href' => '/clients', 'label' => 'Clients', 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
    ['href' => '/catalog', 'label' => 'Catalogue', 'icon' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>'],
    ['href' => '/profiles', 'label' => 'Profils professionnels', 'icon' => '<path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h1"/><path d="M9 13h1"/><path d="M9 17h1"/>'],
    ['href' => '/offres', 'label' => 'Offres et tarifs', 'icon' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>'],
    ['href' => '/settings', 'label' => 'Paramètres', 'icon' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>'],
];
if (\App\Core\Auth::isAdmin()) {
    $navItems[] = ['href' => '/admin', 'label' => 'Administration', 'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>'];
}
$mobilePrimary = [
    ['href' => '/dashboard', 'label' => 'Accueil', 'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>'],
    ['href' => '/documents', 'label' => 'Documents', 'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>'],
    ['href' => '/clients', 'label' => 'Clients', 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
    ['href' => '/profiles', 'label' => 'Profils', 'icon' => '<path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>'],
];
$mobileMoreActive = str_starts_with($currentPath, '/catalog')
    || str_starts_with($currentPath, '/offres')
    || str_starts_with($currentPath, '/settings');
?>
<!DOCTYPE html>
<html lang="fr" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? config('app.name', 'DocExpress')) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Satisfy&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="min-h-full flex bg-slate-50 text-slate-800 antialiased">
    <!-- Sidebar vert émeraude sticky sur ordinateur -->
    <aside class="hidden md:flex md:w-60 md:flex-col md:sticky md:top-0 md:h-screen md:overflow-y-auto bg-brand-900 text-emerald-50 shrink-0 shadow-md">
        <nav class="flex-1 px-3 py-6 space-y-1.5 text-sm">
            <?php foreach ($navItems as $item): ?>
                <?php $active = str_starts_with($currentPath, $item['href']); ?>
                <a href="<?= e($item['href']) ?>"
                   class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 transition <?= $active ? 'bg-white/15 text-white font-medium shadow-xs' : 'text-emerald-100/85 hover:bg-white/10 hover:text-white' ?>">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <?= $item['icon'] ?>
                    </svg>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (!empty($authUser)): ?>
            <div class="px-3 pb-2">
                <div class="rounded-xl bg-white/10 p-3.5 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-emerald-100/80">Votre offre</span>
                        <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px] font-semibold text-white">
                            <?= e($authUser['plan_name'] ?? 'Gratuit') ?>
                        </span>
                    </div>
                    <?php if (($authUser['plan_code'] ?? 'free') === 'free'): ?>
                        <p class="mt-2 text-[11px] text-emerald-100/80 leading-snug">
                            10 documents/mois · 1 profil pro.
                        </p>
                        <a href="/offres" class="mt-2.5 block w-full text-center rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-brand-900 shadow-xs hover:bg-emerald-50 transition">
                            Passer à Pro
                        </a>
                    <?php else: ?>
                        <a href="/offres" class="mt-2 block text-[11px] text-emerald-200 hover:text-white transition">
                            Voir les détails de l'offre
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="p-3">
            <form method="POST" action="/logout">
                <?= csrf_field() ?>
                <button type="submit" class="w-full flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-emerald-100/85 hover:bg-white/10 hover:text-white transition cursor-pointer">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Déconnexion</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Contenu principal (padding bas sur mobile pour la barre fixe) -->
    <div class="flex-1 flex flex-col min-w-0">
        <main class="flex-1 p-4 pb-24 sm:p-6 sm:pb-24 md:pb-8 lg:p-8 max-w-6xl w-full mx-auto">
            <?php require dirname(__DIR__) . '/partials/flash.php'; ?>

            <?php if (isset($authUser) && (int) ($authUser['profiles_count'] ?? 0) === 0 && !str_starts_with($currentPath, '/profiles/create')): ?>
                <div class="mb-6 rounded-2xl bg-brand-50 p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-900 text-white shrink-0">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/>
                            </svg>
                        </span>
                        <div class="text-sm text-slate-800">
                            <p class="font-semibold text-brand-900">Étape 1 recommandée : créez votre profil émetteur</p>
                            <p class="text-xs text-slate-600 mt-0.5">Ajoutez votre nom d'entreprise, votre logo et votre devise avant de générer votre premier document.</p>
                        </div>
                    </div>
                    <a href="/profiles/create" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-900 px-4 py-2.5 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition shrink-0">
                        <span>Créer mon profil émetteur</span>
                    </a>
                </div>
            <?php endif; ?>

            <?= $content ?? '' ?>
        </main>
    </div>

    <!-- Panneau tiroir mobile (Catalogue, Offres, Paramètres, Offre active, Déconnexion) -->
    <div id="mobile-sheet-backdrop" class="hidden md:hidden fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-xs"></div>
    <div id="mobile-sheet" class="hidden md:hidden fixed inset-x-0 bottom-16 z-50 px-3 pb-3">
        <div class="rounded-2xl bg-brand-900 text-emerald-50 p-4 shadow-2xl space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-emerald-200/90">Menu</span>
                <button type="button" id="mobile-sheet-close" aria-label="Fermer le menu" class="p-1 text-emerald-100/80 hover:text-white cursor-pointer">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>

            <div class="space-y-1 text-sm">
                <a href="/templates" class="flex items-center gap-3 rounded-xl px-3 py-2.5 <?= str_starts_with($currentPath, '/templates') ? 'bg-white/15 text-white font-medium' : 'text-emerald-100 hover:bg-white/10' ?>">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span>Mes modèles</span>
                </a>
                <a href="/catalog" class="flex items-center gap-3 rounded-xl px-3 py-2.5 <?= str_starts_with($currentPath, '/catalog') ? 'bg-white/15 text-white font-medium' : 'text-emerald-100 hover:bg-white/10' ?>">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>
                    </svg>
                    <span>Catalogue</span>
                </a>
                <a href="/offres" class="flex items-center gap-3 rounded-xl px-3 py-2.5 <?= str_starts_with($currentPath, '/offres') ? 'bg-white/15 text-white font-medium' : 'text-emerald-100 hover:bg-white/10' ?>">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                    <span>Offres et tarifs</span>
                </a>
                <a href="/settings" class="flex items-center gap-3 rounded-xl px-3 py-2.5 <?= str_starts_with($currentPath, '/settings') ? 'bg-white/15 text-white font-medium' : 'text-emerald-100 hover:bg-white/10' ?>">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                    </svg>
                    <span>Paramètres du compte</span>
                </a>
                <?php if (\App\Core\Auth::isAdmin()): ?>
                    <a href="/admin" class="flex items-center gap-3 rounded-xl px-3 py-2.5 <?= str_starts_with($currentPath, '/admin') ? 'bg-white/15 text-white font-medium' : 'text-emerald-100 hover:bg-white/10' ?>">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        <span>Administration</span>
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($authUser)): ?>
                <div class="rounded-xl bg-white/10 p-3 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <p class="text-emerald-100/80">Votre offre active</p>
                        <p class="font-semibold text-white"><?= e($authUser['plan_name'] ?? 'Gratuit') ?></p>
                    </div>
                    <?php if (($authUser['plan_code'] ?? 'free') === 'free'): ?>
                        <a href="/offres" class="rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-brand-900 shadow-xs">
                            Passer à Pro
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/logout">
                <?= csrf_field() ?>
                <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-xl bg-white/10 px-3 py-2.5 text-xs font-medium text-white hover:bg-white/20 transition cursor-pointer">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Déconnexion</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Barre de navigation fixe en bas d'écran sur mobile -->
    <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur shadow-[0_-4px_20px_rgba(15,23,42,0.08)]" aria-label="Navigation mobile">
        <div class="grid grid-cols-5 h-16">
            <?php foreach ($mobilePrimary as $item): ?>
                <?php $active = str_starts_with($currentPath, $item['href']); ?>
                <a href="<?= e($item['href']) ?>"
                   class="flex flex-col items-center justify-center gap-1 text-[11px] transition <?= $active ? 'text-brand-900 font-semibold' : 'text-slate-500 hover:text-slate-800' ?>">
                    <span class="inline-flex items-center justify-center rounded-full px-3 py-1 <?= $active ? 'bg-brand-50' : '' ?>">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <?= $item['icon'] ?>
                        </svg>
                    </span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>

            <button type="button" id="mobile-sheet-toggle" aria-expanded="false"
                    class="flex flex-col items-center justify-center gap-1 text-[11px] transition cursor-pointer <?= $mobileMoreActive ? 'text-brand-900 font-semibold' : 'text-slate-500 hover:text-slate-800' ?>">
                <span class="inline-flex items-center justify-center rounded-full px-3 py-1 <?= $mobileMoreActive ? 'bg-brand-50' : '' ?>">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="4" y1="7" x2="20" y2="7"/>
                        <line x1="4" y1="12" x2="20" y2="12"/>
                        <line x1="4" y1="17" x2="20" y2="17"/>
                    </svg>
                </span>
                <span>Menu</span>
            </button>
        </div>
    </nav>

    <script>
        (function () {
            const toggle = document.getElementById('mobile-sheet-toggle');
            const sheet = document.getElementById('mobile-sheet');
            const backdrop = document.getElementById('mobile-sheet-backdrop');
            const closeBtn = document.getElementById('mobile-sheet-close');
            if (!toggle || !sheet || !backdrop) return;

            const setOpen = (open) => {
                sheet.classList.toggle('hidden', !open);
                backdrop.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            };

            toggle.addEventListener('click', () => setOpen(sheet.classList.contains('hidden')));
            backdrop.addEventListener('click', () => setOpen(false));
            closeBtn?.addEventListener('click', () => setOpen(false));
        })();
    </script>
</body>
</html>
