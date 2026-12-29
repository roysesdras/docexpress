<section class="py-12 sm:py-16">
    <div class="max-w-md mx-auto px-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
            <div class="mb-6">
                <h1 class="text-3xl text-slate-900">Créer un compte</h1>
                <p class="mt-1 text-sm text-slate-600">Ouvrez votre espace personnel en moins d'une minute.</p>
            </div>

            <form method="POST" action="/register" class="space-y-4">
                <?= csrf_field() ?>
                <?= antibot_fields('register') ?>

                <div>
                    <label for="full_name" class="block text-sm font-medium text-slate-700 mb-1">Nom complet</label>
                    <input type="text" id="full_name" name="full_name" value="<?= old('full_name') ?>" required autocomplete="name"
                           placeholder="ex. Awa Koné"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Adresse email</label>
                    <input type="email" id="email" name="email" value="<?= old('email') ?>" required autocomplete="email"
                           placeholder="ex. awa.kone@entreprise.com"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Téléphone (optionnel)</label>
                    <input type="tel" id="phone" name="phone" value="<?= old('phone') ?>" autocomplete="tel"
                           inputmode="tel" pattern="^\+?[0-9\s\-]{8,20}$" maxlength="20" data-phone-input
                           placeholder="ex. +229 01 97 00 00 00"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                    <p class="mt-1 text-xs text-slate-500">Chiffres uniquement, avec indicatif pays optionnel (+).</p>
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Mot de passe</label>
                    <div class="relative">
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                               placeholder="8 caractères minimum avec lettres et chiffres"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                        <button type="button" data-toggle-password="password" aria-label="Afficher ou masquer le mot de passe"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">Au moins 8 caractères, incluant une lettre et un chiffre.</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirmer le mot de passe</label>
                    <div class="relative">
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                               placeholder="Saisissez de nouveau le mot de passe"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 pr-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                        <button type="button" data-toggle-password="password_confirmation" aria-label="Afficher ou masquer la confirmation"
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
                    <span>Créer mon espace</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Déjà inscrit ?
                <a href="/login" class="font-medium text-brand-700 hover:underline">Se connecter</a>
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

    document.querySelectorAll('[data-phone-input]').forEach((input) => {
        input.addEventListener('input', () => {
            let val = input.value.replace(/[^\d+\s-]/g, '');
            if (val.indexOf('+') > 0) {
                val = val.replace(/\+/g, '');
            } else if (val.startsWith('+')) {
                val = '+' + val.slice(1).replace(/\+/g, '');
            }
            input.value = val;
        });
    });
</script>
