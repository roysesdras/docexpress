<section class="py-12 sm:py-16">
    <div class="max-w-md mx-auto px-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
            <div class="mb-6">
                <h1 class="text-3xl text-slate-900">Nouveau mot de passe</h1>
                <p class="mt-1 text-sm text-slate-600">Choisissez un nouveau mot de passe sécurisé pour votre compte.</p>
            </div>

            <form method="POST" action="/reset-password" class="space-y-4">
                <?= csrf_field() ?>
                <?= antibot_fields('reset_password') ?>
                <input type="hidden" name="token" value="<?= e($token ?? '') ?>">

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Nouveau mot de passe</label>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                           placeholder="8 caractères minimum avec lettres et chiffres"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirmer le mot de passe</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                           placeholder="Saisissez de nouveau le mot de passe"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-brand-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700 transition cursor-pointer">
                    <span>Mettre à jour le mot de passe</span>
                </button>
            </form>
        </div>
    </div>
</section>
