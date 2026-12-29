<section class="py-12 sm:py-16">
    <div class="max-w-md mx-auto px-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
            <div class="mb-6">
                <h1 class="text-3xl text-slate-900">Mot de passe oublié</h1>
                <p class="mt-1 text-sm text-slate-600">Indiquez votre adresse email pour recevoir un lien de réinitialisation.</p>
            </div>

            <form method="POST" action="/forgot-password" class="space-y-4">
                <?= csrf_field() ?>
                <?= antibot_fields('forgot_password') ?>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Adresse email</label>
                    <input type="email" id="email" name="email" required autocomplete="email"
                           placeholder="ex. prenom.nom@entreprise.com"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 outline-none">
                </div>

                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-brand-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-700 transition cursor-pointer">
                    <span>Envoyer le lien</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                <a href="/login" class="font-medium text-brand-700 hover:underline">Retour à la connexion</a>
            </p>
        </div>
    </div>
</section>
