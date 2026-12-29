<div class="mb-7">
    <h1 class="text-4xl sm:text-5xl text-slate-900">Paramètres du compte</h1>
    <p class="mt-1 text-sm text-slate-500">Gérez vos informations personnelles, votre mot de passe et vos quotas mensuels.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <!-- Informations du compte -->
        <div class="bg-white rounded-2xl p-6 shadow-xs">
            <h3 class="text-base font-semibold text-slate-900">Informations personnelles</h3>
            <p class="mt-1 text-xs text-slate-500">Mettez à jour votre nom et votre numéro de téléphone.</p>

            <form method="POST" action="/settings/account" class="mt-5 space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="full_name" class="block text-sm font-medium text-slate-700 mb-1">Nom complet</label>
                    <input type="text" id="full_name" name="full_name" value="<?= e($authUser['full_name']) ?>" required
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Adresse email</label>
                    <div class="flex items-center gap-2">
                        <input type="email" value="<?= e($authUser['email']) ?>" disabled
                               class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm text-slate-500">
                        <?php if (!empty($authUser['email_verified_at'])): ?>
                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 shrink-0">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Vérifiée</span>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700 shrink-0">En attente</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Téléphone</label>
                    <input type="tel" id="phone" name="phone" value="<?= e($authUser['phone'] ?? '') ?>"
                           inputmode="tel" pattern="^\+?[0-9\s\-]{8,20}$" maxlength="20"
                           placeholder="ex. +229 01 97 00 00 00"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <button type="submit" class="inline-flex items-center rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
                    Enregistrer les modifications
                </button>
            </form>
        </div>

        <!-- Sécurité / mot de passe -->
        <div class="bg-white rounded-2xl p-6 shadow-xs">
            <h3 class="text-base font-semibold text-slate-900">Mot de passe</h3>
            <p class="mt-1 text-xs text-slate-500">Utilisez un mot de passe d'au moins 8 caractères avec lettres et chiffres.</p>

            <form method="POST" action="/settings/password" class="mt-5 space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">Mot de passe actuel</label>
                    <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                           placeholder="Saisissez votre mot de passe actuel"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Nouveau mot de passe</label>
                        <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                               placeholder="8 caractères minimum"
                               class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirmation</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                               placeholder="Répétez le mot de passe"
                               class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                    </div>
                </div>

                <button type="submit" class="inline-flex items-center rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-slate-800 hover:shadow-md transition cursor-pointer">
                    Mettre à jour le mot de passe
                </button>
            </form>
        </div>
    </div>

    <!-- Colonne abonnement & quotas -->
    <div class="space-y-6">
        <div class="bg-white rounded-2xl p-6 shadow-xs">
            <h3 class="text-base font-semibold text-slate-900">Abonnement et quotas</h3>
            <p class="mt-2 inline-flex items-center rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-900">
                Offre <?= e($authUser['plan_name']) ?>
            </p>

            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-slate-500">Profils pro</dt>
                    <dd class="font-medium text-slate-900"><?= (int) $stats['profiles'] ?> / <?= (int) $authUser['max_profiles'] ?></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Documents (mois)</dt>
                    <dd class="font-medium text-slate-900"><?= (int) $stats['monthly_docs'] ?> / <?= $authUser['monthly_doc_limit'] !== null ? (int) $authUser['monthly_doc_limit'] : 'Illimité' ?></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Rédactions IA (mois)</dt>
                    <dd class="font-medium text-slate-900"><?= (int) $stats['monthly_ai'] ?> / <?= $authUser['monthly_ai_limit'] !== null ? (int) $authUser['monthly_ai_limit'] : 'Illimité' ?></dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-slate-500">Export Word</dt>
                    <dd class="font-medium text-slate-900"><?= (int) $authUser['allow_word_export'] === 1 ? 'Inclus' : 'Offre Pro' ?></dd>
                </div>
                <?php if (!empty($authUser['plan_expires_at'])): ?>
                    <div class="flex justify-between pt-2 border-t border-slate-100">
                        <dt class="text-slate-500">Valable jusqu'au</dt>
                        <dd class="font-semibold text-brand-900"><?= e(date('d/m/Y', strtotime((string) $authUser['plan_expires_at']) ?: time())) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <a href="/offres" class="mt-5 block w-full text-center rounded-xl bg-brand-900 px-4 py-2.5 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
                <?= ($authUser['plan_code'] ?? 'free') === 'free' ? 'Passer à Pro' : 'Prolonger ou changer d\'offre' ?>
            </a>
        </div>

        <!-- Historique des paiements FedaPay -->
        <div class="bg-white rounded-2xl p-6 shadow-xs">
            <h3 class="text-base font-semibold text-slate-900">Historique des paiements</h3>
            <?php if (empty($payments)): ?>
                <p class="mt-2 text-xs text-slate-500">Aucun paiement enregistré pour le moment.</p>
            <?php else: ?>
                <div class="mt-4 divide-y divide-slate-100 text-xs">
                    <?php foreach ($payments as $pay): ?>
                        <?php
                        [$pLabel, $pClass] = match ((string) $pay['status']) {
                            'approved' => ['Confirmé', 'bg-emerald-50 text-emerald-700'],
                            'declined', 'canceled' => ['Refusé', 'bg-red-50 text-red-700'],
                            default => ['En attente', 'bg-amber-50 text-amber-700'],
                        };
                        ?>
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <p class="font-medium text-slate-900">Offre <?= e($pay['plan_name']) ?> (<?= $pay['billing_cycle'] === 'yearly' ? 'annuel' : 'mensuel' ?>)</p>
                                <p class="text-slate-500"><?= e(date('d/m/Y', strtotime((string) $pay['created_at']) ?: time())) ?></p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-slate-900"><?= e(\App\Services\Commercial\CalculationService::formatMoney($pay['amount'], (string) $pay['currency'])) ?></p>
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium <?= $pClass ?>"><?= e($pLabel) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
