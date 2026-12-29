<section class="py-12 sm:py-16">
    <div class="max-w-md mx-auto px-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
            <div class="mb-6">
                <h1 class="text-3xl text-slate-900">Connexion</h1>
                <p class="mt-1 text-sm text-slate-600">Connectez-vous pour retrouver vos profils et vos documents.</p>
            </div>

            <form method="POST" action="/login" class="space-y-4">
                <?= csrf_field() ?>
                <?= antibot_fields('login') ?>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Adresse email</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" required autocomplete="email"
                           placeholder="ex. prenom.nom@entreprise.com"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="password" class="block text-sm font-medium text-slate-700">Mot de passe</label>
                        <a href="/forgot-password" class="text-xs font-medium text-brand-700 hover:underline">Mot de passe oublié ?</a>
                    </div>
                    <div class="relative">
                        <input type="password" id="password" name="password" required autocomplete="current-password"
                               placeholder="Saisissez votre mot de passe"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                        <button type="button" data-toggle-password="password" aria-label="Afficher ou masquer le mot de passe"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-brand-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700 transition cursor-pointer">
                    <span>Se connecter</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Pas encore de compte ?
                <a href="/register" class="font-medium text-brand-700 hover:underline">Créer un compte</a>
            </p>
        </div>
    </div>
</section>

<script>
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });
</script>
