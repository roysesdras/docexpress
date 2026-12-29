<?php
$currentCode = $authUser['plan_code'] ?? null;
$isPublic = $authUser === null;
?>
<div class="<?= $isPublic ? 'max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14' : '' ?>">
    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-5">
        <div>
            <h1 class="text-4xl sm:text-5xl text-slate-900">Offres et tarifs</h1>
            <p class="mt-2 text-sm sm:text-base text-slate-600 max-w-2xl">
                <?= !empty($paddleConfigured)
                    ? 'Paiement sécurisé par Mobile Money (MTN, Moov, Celtiis via FedaPay) ou carte bancaire internationale (Visa, Mastercard via Paddle).'
                    : 'Paiement sécurisé via FedaPay par Mobile Money (MTN, Moov, Celtiis).' ?>
            </p>
        </div>

        <!-- Sélecteur Mensuel / Annuel -->
        <div class="inline-flex items-center rounded-xl bg-white p-1 shadow-xs self-start md:self-auto" role="group" aria-label="Période de facturation">
            <button type="button" id="cycle-monthly" data-cycle="monthly"
                    class="cycle-btn rounded-lg px-4 py-2 text-xs font-semibold transition cursor-pointer bg-brand-900 text-white shadow-xs">
                Mensuel
            </button>
            <button type="button" id="cycle-yearly" data-cycle="yearly"
                    class="cycle-btn rounded-lg px-4 py-2 text-xs font-semibold transition cursor-pointer text-slate-600 hover:text-brand-900">
                Annuel (2 mois offerts)
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <?php foreach ($plans as $plan): ?>
            <?php
            $code = (string) $plan['code'];
            $isCurrent = $currentCode === $code;
            $isPro = $code === 'pro';
            $isFree = $code === 'free';
            $monthlyPrice = (float) $plan['price_monthly'];
            $yearlyPrice = (float) ($plan['price_yearly'] ?? ($monthlyPrice * 10));
            ?>
            <div class="rounded-2xl p-6 flex flex-col justify-between gap-6 transition <?= $isPro ? 'bg-brand-900 text-white shadow-lg' : 'bg-white text-slate-800 shadow-xs' ?>">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xl font-semibold <?= $isPro ? 'text-white' : 'text-slate-900' ?>"><?= e($plan['name']) ?></h3>
                        <?php if ($isCurrent): ?>
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium <?= $isPro ? 'bg-white/20 text-white' : 'bg-brand-100 text-brand-900' ?>">
                                Offre actuelle
                            </span>
                        <?php elseif ($isPro): ?>
                            <span class="rounded-full bg-emerald-400/20 px-2.5 py-0.5 text-[11px] font-medium text-emerald-100">
                                Recommandée
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="mt-4 flex items-baseline gap-1.5">
                        <span class="plan-price text-3xl font-bold <?= $isPro ? 'text-white' : 'text-slate-900' ?>"
                              data-monthly="<?= $monthlyPrice <= 0 ? '0' : e(number_format($monthlyPrice, 0, ',', ' ')) ?>"
                              data-yearly="<?= $yearlyPrice <= 0 ? '0' : e(number_format($yearlyPrice, 0, ',', ' ')) ?>">
                            <?= $monthlyPrice <= 0 ? '0' : e(number_format($monthlyPrice, 0, ',', ' ')) ?>
                        </span>
                        <span class="text-sm font-semibold <?= $isPro ? 'text-emerald-100' : 'text-slate-700' ?>">XOF</span>
                        <span class="plan-period text-xs <?= $isPro ? 'text-emerald-200' : 'text-slate-500' ?>"
                              data-monthly="/ mois" data-yearly="/ an">/ mois</span>
                    </div>

                    <ul class="mt-6 space-y-3 text-sm <?= $isPro ? 'text-emerald-50' : 'text-slate-600' ?>">
                        <li class="flex items-start gap-2.5">
                            <svg class="h-4 w-4 mt-0.5 shrink-0 <?= $isPro ? 'text-emerald-300' : 'text-brand-600' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>
                                <?= $plan['monthly_doc_limit'] !== null ? (int) $plan['monthly_doc_limit'] . ' documents par mois' : 'Documents illimités' ?>
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <svg class="h-4 w-4 mt-0.5 shrink-0 <?= $isPro ? 'text-emerald-300' : 'text-brand-600' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>
                                Jusqu'à <?= (int) $plan['max_profiles'] ?> <?= (int) $plan['max_profiles'] > 1 ? 'profils professionnels' : 'profil professionnel' ?>
                            </span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <svg class="h-4 w-4 mt-0.5 shrink-0 <?= $isPro ? 'text-emerald-300' : 'text-brand-600' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Documents commerciaux (Devis, Facture, Reçu, Bon de commande)</span>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <?php if ($isFree): ?>
                                <svg class="h-4 w-4 mt-0.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span class="text-slate-400">Administratif et pro (verrouillé)</span>
                            <?php else: ?>
                                <svg class="h-4 w-4 mt-0.5 shrink-0 <?= $isPro ? 'text-emerald-300' : 'text-brand-600' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Lettres (stage, emploi, administrative) et offre de services</span>
                            <?php endif; ?>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <?php if ($isFree): ?>
                                <svg class="h-4 w-4 mt-0.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span class="text-slate-400">Associatif et réunions : PV et compte rendu (verrouillé)</span>
                            <?php else: ?>
                                <svg class="h-4 w-4 mt-0.5 shrink-0 <?= $isPro ? 'text-emerald-300' : 'text-brand-600' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Procès-verbal (PV) et compte rendu de réunion</span>
                            <?php endif; ?>
                        </li>
                        <li class="flex items-start gap-2.5">
                            <?php if ((int) $plan['allow_word_export'] === 1): ?>
                                <svg class="h-4 w-4 mt-0.5 shrink-0 <?= $isPro ? 'text-emerald-300' : 'text-brand-600' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>Export PDF et Word (.docx) + rédaction assistée</span>
                            <?php else: ?>
                                <svg class="h-4 w-4 mt-0.5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                <span class="text-slate-400">Export PDF uniquement (Word réservé Pro)</span>
                            <?php endif; ?>
                        </li>
                    </ul>
                </div>

                <div>
                    <?php if ($isFree): ?>
                        <?php if ($isPublic): ?>
                            <a href="/register" class="block w-full text-center rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-800 shadow-xs hover:bg-slate-200 transition">
                                Commencer gratuitement
                            </a>
                        <?php else: ?>
                            <div class="w-full text-center rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-600">
                                <?= $isCurrent ? 'Votre offre active' : 'Inclus par défaut' ?>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($isPublic): ?>
                        <a href="/register" class="block w-full text-center rounded-xl px-4 py-2.5 text-sm font-medium shadow-sm hover:shadow-md transition <?= $isPro ? 'bg-white text-brand-900 hover:bg-emerald-50' : 'bg-brand-900 text-white hover:bg-brand-700' ?>">
                            Créer un compte pour activer
                        </a>
                    <?php else: ?>
                        <?php
                        $paddlePlanPrices = $paddlePrices[$code] ?? ['monthly' => '', 'yearly' => ''];
                        $hasPaddlePrice = !empty($paddleConfigured) && (!empty($paddlePlanPrices['monthly']) || !empty($paddlePlanPrices['yearly']));
                        ?>
                        <div class="space-y-2">
                            <form method="POST" action="/billing/checkout">
                                <?= csrf_field() ?>
                                <input type="hidden" name="plan_code" value="<?= e($code) ?>">
                                <input type="hidden" name="billing_cycle" value="monthly" class="billing-cycle-input">
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold shadow-sm hover:shadow-md transition cursor-pointer <?= $isPro ? 'bg-white text-brand-900 hover:bg-emerald-50' : 'bg-brand-900 text-white hover:bg-brand-700' ?>">
                                    <span><?= $isCurrent ? 'Prolonger (Mobile Money)' : 'Mobile Money (FedaPay)' ?></span>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                                    </svg>
                                </button>
                            </form>

                            <?php if ($hasPaddlePrice): ?>
                                <button type="button"
                                        data-paddle-plan="<?= e($code) ?>"
                                        data-price-monthly="<?= e($paddlePlanPrices['monthly'] ?? '') ?>"
                                        data-price-yearly="<?= e($paddlePlanPrices['yearly'] ?? '') ?>"
                                        class="paddle-checkout-btn w-full inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold shadow-sm hover:shadow-md transition cursor-pointer <?= $isPro ? 'bg-white/15 text-white hover:bg-white/25' : 'bg-slate-100 text-slate-800 hover:bg-slate-200' ?>">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
                                    </svg>
                                    <span>Carte bancaire (Visa / Mastercard)</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="mt-8 rounded-2xl bg-white p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-600">
        <div class="flex items-center gap-2.5">
            <svg class="h-5 w-5 text-brand-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            </svg>
            <span>
                <?php if (!empty($paddleConfigured)): ?>
                    Paiement sécurisé : <strong>Mobile Money</strong> (MTN, Moov, Celtiis via FedaPay) et <strong>cartes internationales</strong> (Visa, Mastercard, Apple Pay via Paddle). Activation immédiate.
                <?php else: ?>
                    Paiement sécurisé par <strong>Mobile Money</strong> (MTN, Moov, Celtiis via FedaPay). Activation immédiate.
                <?php endif; ?>
            </span>
        </div>
        <?php if (!empty($fedapayEnv) && $fedapayEnv === 'sandbox'): ?>
            <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-medium text-amber-800 shrink-0">Mode test (Sandbox)</span>
        <?php endif; ?>
    </div>
</div>

<script>
    (function () {
        const btns = document.querySelectorAll('.cycle-btn');
        const prices = document.querySelectorAll('.plan-price');
        const periods = document.querySelectorAll('.plan-period');
        const inputs = document.querySelectorAll('.billing-cycle-input');

        btns.forEach((btn) => {
            btn.addEventListener('click', () => {
                const cycle = btn.getAttribute('data-cycle') || 'monthly';
                btns.forEach((b) => {
                    const active = b.getAttribute('data-cycle') === cycle;
                    b.classList.toggle('bg-brand-900', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('shadow-xs', active);
                    b.classList.toggle('text-slate-600', !active);
                });
                prices.forEach((el) => {
                    el.textContent = el.getAttribute('data-' + cycle) || el.textContent;
                });
                periods.forEach((el) => {
                    el.textContent = el.getAttribute('data-' + cycle) || el.textContent;
                });
                inputs.forEach((inp) => {
                    inp.value = cycle;
                });
                window.__docExpressBillingCycle = cycle;
            });
        });
        window.__docExpressBillingCycle = 'monthly';
    })();
</script>

<?php if (!empty($paddleConfigured) && !$isPublic): ?>
<script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
<script>
    (function () {
        if (typeof Paddle === 'undefined') return;
        <?php if (($paddleEnv ?? 'live') === 'sandbox'): ?>
        Paddle.Environment.set('sandbox');
        <?php endif; ?>
        Paddle.Initialize({
            token: <?= json_encode((string) ($paddleClientToken ?? '')) ?>
        });

        const userEmail = <?= json_encode((string) ($authUser['email'] ?? '')) ?>;
        const userId = <?= json_encode((string) ($authUser['id'] ?? '')) ?>;
        const successUrl = <?= json_encode(url('/settings?paddle=success')) ?>;

        document.querySelectorAll('.paddle-checkout-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const cycle = window.__docExpressBillingCycle || 'monthly';
                const planCode = btn.getAttribute('data-paddle-plan') || 'pro';
                const priceId = btn.getAttribute('data-price-' + cycle) || '';
                if (!priceId) return;

                Paddle.Checkout.open({
                    items: [{ priceId: priceId, quantity: 1 }],
                    customer: userEmail ? { email: userEmail } : undefined,
                    customData: {
                        user_id: userId,
                        plan_code: planCode,
                        billing_cycle: cycle
                    },
                    settings: {
                        displayMode: 'overlay',
                        theme: 'light',
                        locale: 'fr',
                        successUrl: successUrl
                    }
                });
            });
        });
    })();
</script>
<?php endif; ?>
