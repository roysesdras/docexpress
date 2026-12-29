<div class="mb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900">Carnet clients</h1>
        <p class="mt-1 text-sm text-slate-500">Enregistrez vos clients pour remplir vos devis et factures en un clic.</p>
    </div>
    <a href="/clients/create" class="inline-flex items-center gap-2 rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        <span>Nouveau client</span>
    </a>
</div>

<form method="GET" action="/clients" class="mb-6 flex flex-wrap items-center gap-2.5">
    <input type="search" name="q" value="<?= e($search ?? '') ?>" placeholder="Rechercher par nom, email ou téléphone..."
           class="w-full max-w-md rounded-xl bg-white px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 shadow-xs focus:ring-2 focus:ring-brand-600/20 outline-none">
    <button type="submit" class="rounded-xl bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:shadow-md hover:text-brand-900 transition cursor-pointer">
        Rechercher
    </button>
    <?php if (!empty($search)): ?>
        <a href="/clients" class="px-2 text-xs font-medium text-slate-500 hover:text-slate-800">Effacer</a>
    <?php endif; ?>
</form>

<?php if ($clients === []): ?>
    <div class="bg-white rounded-2xl p-10 text-center shadow-xs">
        <svg class="mx-auto h-10 w-10 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        <h3 class="mt-4 text-base font-semibold text-slate-900">Aucun client enregistré</h3>
        <p class="mt-1 text-sm text-slate-500">Ajoutez votre premier client pour le réutiliser sur tous vos documents commerciaux.</p>
        <a href="/clients/create" class="mt-5 inline-flex items-center rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition">
            Ajouter un client
        </a>
    </div>
<?php else: ?>
    <div class="bg-white rounded-2xl shadow-xs overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50/80 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3.5 font-medium">Client</th>
                    <th class="px-4 py-3.5 font-medium">Contact</th>
                    <th class="px-4 py-3.5 font-medium">Immatriculation / IFU</th>
                    <th class="px-4 py-3.5 font-medium">Ville / Pays</th>
                    <th class="px-5 py-3.5 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($clients as $client): ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-slate-900"><?= e($client['name']) ?></p>
                            <?php if (!empty($client['contact_person'])): ?>
                                <p class="text-xs text-slate-500">Contact : <?= e($client['contact_person']) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600">
                            <?php if (!empty($client['email'])): ?>
                                <p><?= e($client['email']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($client['phone'])): ?>
                                <p><?= e($client['phone']) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600">
                            <?php if (!empty($client['registration_number'])): ?>
                                <p>RCCM/RC : <?= e($client['registration_number']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($client['tax_id'])): ?>
                                <p>Fiscal : <?= e($client['tax_id']) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-slate-600">
                            <?= e(trim(($client['city'] ?? '') . ($client['city'] && $client['country'] ? ', ' : '') . ($client['country'] ?? ''))) ?: 'Non renseigné' ?>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-2 text-xs">
                                <a href="/clients/<?= (int) $client['id'] ?>/edit" class="rounded-lg bg-brand-50 px-2.5 py-1 font-medium text-brand-900 hover:bg-brand-100 transition">Modifier</a>
                                <form method="POST" action="/clients/<?= (int) $client['id'] ?>/delete" onsubmit="return confirm('Supprimer ce client ?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-1.5 py-1 font-medium text-red-600 hover:text-red-700 cursor-pointer">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
