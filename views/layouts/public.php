<!DOCTYPE html>
<html lang="fr" class="h-full bg-white">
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
<body class="min-h-full flex flex-col text-slate-800 antialiased">
    <div id="navbar-wrap" class="sticky top-0 z-40 transition-all duration-300">
        <header id="navbar" class="w-full bg-white/95 backdrop-blur border-b border-slate-100 transition-all duration-300">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                <a href="/" class="flex items-center gap-2 font-semibold text-lg text-slate-900">
                    <svg class="h-7 w-7 shrink-0" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                        <path d="M8 3.5H21.5L29 11V30.5C29 31.8807 27.8807 33 26.5 33H8C6.61929 33 5.5 31.8807 5.5 30.5V6C5.5 4.61929 6.61929 3.5 8 3.5Z" stroke="#065F46" stroke-width="2.4" stroke-linejoin="round"/>
                        <path d="M21 3.5V10C21 10.8284 21.6716 11.5 22.5 11.5H29" stroke="#065F46" stroke-width="2.4" stroke-linejoin="round"/>
                        <path d="M11 17.5H23.5" stroke="#059669" stroke-width="2.4" stroke-linecap="round"/>
                        <path d="M11 22.5H23.5" stroke="#059669" stroke-width="2.4" stroke-linecap="round"/>
                        <path d="M11 27.5H18" stroke="#059669" stroke-width="2.4" stroke-linecap="round"/>
                    </svg>
                    <span>DocExpress</span>
                </a>
                <nav class="flex items-center gap-3 sm:gap-5 text-sm">
                    <?php if (\App\Core\Session::get('user_id')): ?>
                        <a href="/dashboard" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-900 px-4 py-2 font-medium text-white hover:bg-brand-700 transition">
                            <span>Mon espace</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"/>
                                <polyline points="12 5 19 12 12 19"/>
                            </svg>
                        </a>
                    <?php else: ?>
                        <a href="/login" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-900 px-4 py-2 font-medium text-white hover:bg-brand-700 transition">
                            <span>Connexion</span>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
    </div>

    <main class="flex-1">
        <?php require dirname(__DIR__) . '/partials/flash.php'; ?>
        <?= $content ?? '' ?>
    </main>

    <footer class="bg-brand-900 text-emerald-100 p-2 sm:py-5 sm:px-6 mt-auto">
        <div class="w-full max-w-6xl mx-auto flex flex-col md:flex-row md:items-center md:justify-between gap-2.5 text-xs">
            <div class="w-full md:w-auto flex items-center justify-between text-white/95">
                <p>&copy; <?= date('Y') ?> <?= e(config('app.name', 'DocExpress')) ?>. Tous droits réservés.</p>
                <a href="/health" class="md:hidden text-emerald-100/90 hover:text-white transition">Statut</a>
            </div>
            <nav class="w-full md:w-auto flex flex-wrap items-center justify-between md:justify-end gap-y-1.5 md:gap-6 text-emerald-100/90">
                <a href="/mentions-legales" class="hover:text-white transition">Mentions légales</a>
                <a href="/politique-de-confidentialite" class="hover:text-white transition">Confidentialité</a>
                <a href="/conditions-d-utilisation" class="hover:text-white transition">CGU</a>
                <a href="/politique-de-remboursement" class="hover:text-white transition">Remboursement</a>
                <a href="/health" class="hidden md:inline hover:text-white transition">Statut du service</a>
            </nav>
        </div>
    </footer>

    <script>
        (function () {
            const wrap = document.getElementById('navbar-wrap');
            const bar = document.getElementById('navbar');
            if (!wrap || !bar) return;

            const onScroll = () => {
                if (window.scrollY > 24) {
                    wrap.classList.add('px-3', 'sm:px-6', 'pt-3');
                    bar.classList.add('max-w-5xl', 'mx-auto', 'rounded-2xl', 'border', 'border-slate-200/80', 'shadow-lg', 'bg-white/95');
                    bar.classList.remove('border-b', 'border-slate-100');
                } else {
                    wrap.classList.remove('px-3', 'sm:px-6', 'pt-3');
                    bar.classList.remove('max-w-5xl', 'mx-auto', 'rounded-2xl', 'border', 'border-slate-200/80', 'shadow-lg');
                    bar.classList.add('border-b', 'border-slate-100');
                }
            };

            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        })();
    </script>
</body>
</html>
