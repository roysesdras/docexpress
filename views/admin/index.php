<?php
use App\Services\Commercial\CalculationService;
?>
<div class="mb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900">Administration</h1>
        <p class="mt-1 text-sm text-slate-500">Suivi des utilisateurs, des paiements FedaPay / Paddle et de l'usage IA.</p>
    </div>
    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-900">
        Accès administrateur
    </span>
</div>

<!-- Indicateurs globaux -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Utilisateurs inscrits</p>
        <p class="mt-2 text-2xl font-bold text-slate-900">
            <?= (int) $stats['total_users'] ?>
            <span class="text-xs font-normal text-brand-700">(<?= (int) $stats['paid_users'] ?> payants)</span>
        </p>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Documents créés</p>
        <p class="mt-2 text-2xl font-bold text-slate-900"><?= (int) $stats['total_docs'] ?></p>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Rédactions IA</p>
        <p class="mt-2 text-2xl font-bold text-slate-900">
            <?= (int) $stats['total_ai_calls'] ?>
            <span class="text-xs font-normal text-slate-400">(<?= number_format((int) $stats['total_tokens'], 0, ',', ' ') ?> tok.)</span>
        </p>
    </div>
    <div class="bg-white rounded-2xl p-5 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Revenus XOF confirmés</p>
        <p class="mt-2 text-2xl font-bold text-brand-900">
            <?= e(CalculationService::formatMoney($stats['revenue_xof'], 'XOF')) ?>
        </p>
        <p class="text-[11px] text-slate-400 mt-0.5"><?= (int) $stats['approved_payments'] ?> paiement(s) validé(s)</p>
    </div>
</div>

<!-- Gestion des utilisateurs -->
<div class="bg-white rounded-2xl p-6 shadow-xs mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
        <div>
            <h3 class="text-base font-semibold text-slate-900">Utilisateurs</h3>
            <p class="text-xs text-slate-500">Changez l'offre d'un utilisateur en un clic (Gratuit, Pro ou Business).</p>
        </div>
        <form method="GET" action="/admin" class="flex items-center gap-2">
            <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Rechercher nom ou email..."
                   class="w-56 rounded-xl bg-slate-50 px-3.5 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-brand-600/20 outline-none">
            <button type="submit" class="rounded-xl bg-slate-100 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-200 transition cursor-pointer">
                Filtrer
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50/80 uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Utilisateur</th>
                    <th class="px-3 py-3 font-medium">Offre actuelle</th>
                    <th class="px-3 py-3 font-medium text-center">Profils / Docs</th>
                    <th class="px-3 py-3 font-medium">Modifier l'offre</th>
                    <th class="px-4 py-3 font-medium text-right">Statut</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900"><?= e($u['full_name']) ?></p>
                            <p class="text-slate-500"><?= e($u['email']) ?></p>
                        </td>
                        <td class="px-3 py-3">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 font-medium <?= $u['plan_code'] === 'free' ? 'bg-slate-100 text-slate-600' : 'bg-brand-50 text-brand-900' ?>">
                                <?= e($u['plan_name']) ?>
                            </span>
                            <?php if (!empty($u['plan_expires_at'])): ?>
                                <p class="text-[11px] text-slate-400 mt-0.5">Fin : <?= e(date('d/m/Y', strtotime((string) $u['plan_expires_at']) ?: time())) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-3 text-center text-slate-600">
                            <?= (int) $u['profiles_count'] ?> / <?= (int) $u['docs_count'] ?>
                        </td>
                        <td class="px-3 py-3">
                            <form method="POST" action="/admin/users/<?= (int) $u['id'] ?>/plan" class="flex flex-wrap items-center gap-1.5">
                                <?= csrf_field() ?>
                                <select name="plan_code" class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs text-slate-800 outline-none">
                                    <?php foreach ($plans as $p): ?>
                                        <option value="<?= e($p['code']) ?>" <?= $u['plan_code'] === $p['code'] ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="duration_days" class="rounded-lg bg-slate-100 px-2 py-1.5 text-xs text-slate-700 outline-none">
                                    <option value="30">30 jours</option>
                                    <option value="365">1 an</option>
                                    <option value="">Sans limite</option>
                                </select>
                                <button type="submit" class="rounded-lg bg-brand-900 px-3 py-1.5 font-medium text-white shadow-xs hover:bg-brand-700 transition cursor-pointer">
                                    Appliquer
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <?php if ((int) $u['id'] === (int) $authUser['id']): ?>
                                <span class="text-brand-700 font-medium">Admin</span>
                            <?php else: ?>
                                <form method="POST" action="/admin/users/<?= (int) $u['id'] ?>/toggle">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="rounded-lg px-2.5 py-1 font-medium cursor-pointer <?= (int) $u['is_active'] === 1 ? 'bg-emerald-50 text-emerald-700 hover:bg-red-50 hover:text-red-700' : 'bg-red-50 text-red-700 hover:bg-emerald-50 hover:text-emerald-700' ?>">
                                        <?= (int) $u['is_active'] === 1 ? 'Actif' : 'Suspendu' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Paiements récents -->
<div class="bg-white rounded-2xl p-6 shadow-xs">
    <h3 class="text-base font-semibold text-slate-900 mb-4">Derniers paiements (FedaPay et Paddle)</h3>
    <?php if (empty($payments)): ?>
        <p class="text-xs text-slate-500">Aucun paiement enregistré pour le moment.</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/80 uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Date</th>
                        <th class="px-3 py-3 font-medium">Utilisateur</th>
                        <th class="px-3 py-3 font-medium">Offre</th>
                        <th class="px-3 py-3 font-medium">Prestataire</th>
                        <th class="px-3 py-3 font-medium text-right">Montant</th>
                        <th class="px-4 py-3 font-medium text-right">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($payments as $pay): ?>
                        <tr>
                            <td class="px-4 py-3 text-slate-600"><?= e(date('d/m/Y H:i', strtotime((string) $pay['created_at']) ?: time())) ?></td>
                            <td class="px-3 py-3">
                                <p class="font-medium text-slate-900"><?= e($pay['user_name']) ?></p>
                                <p class="text-slate-500"><?= e($pay['user_email']) ?></p>
                            </td>
                            <td class="px-3 py-3 text-slate-700"><?= e($pay['plan_name']) ?> (<?= $pay['billing_cycle'] === 'yearly' ? 'an' : 'mois' ?>)</td>
                            <td class="px-3 py-3 uppercase text-slate-500"><?= e($pay['provider']) ?></td>
                            <td class="px-3 py-3 text-right font-semibold text-slate-900"><?= e(CalculationService::formatMoney($pay['amount'], (string) $pay['currency'])) ?></td>
                            <td class="px-4 py-3 text-right">
                                <span class="inline-flex rounded-full px-2 py-0.5 font-medium <?= $pay['status'] === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                                    <?= e($pay['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
