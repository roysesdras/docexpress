<?php
$isEdit = $document !== null && !empty($document['uuid']);
$payload = $document['payload'] ?? [];
$selectedProfileId = $document['business_profile_id'] ?? ($defaultProfile['id'] ?? null);
$isPv = $docType->type() === 'minutes_pv';
$isMeeting = in_array($docType->type(), ['minutes_pv', 'meeting_report'], true);

$activeProfile = $defaultProfile;
foreach ($profiles as $p) {
    if ((string) $p['id'] === (string) $selectedProfileId) {
        $activeProfile = $p;
        break;
    }
}

$defaultCityCountry = trim(
    ($activeProfile['city'] ?? '')
    . (!empty($activeProfile['city']) && !empty($activeProfile['country']) ? ', ' : '')
    . ($activeProfile['country'] ?? '')
);

$senderNameVal = array_key_exists('sender_name', $payload) && trim((string) $payload['sender_name']) !== ''
    ? (string) $payload['sender_name']
    : (string) ($activeProfile['company_name'] ?? '');
$senderPhoneVal = array_key_exists('sender_phone', $payload)
    ? (string) $payload['sender_phone']
    : (string) ($activeProfile['phone'] ?? '');
$senderEmailVal = array_key_exists('sender_email', $payload)
    ? (string) $payload['sender_email']
    : (string) ($activeProfile['email'] ?? '');
$senderAddressVal = array_key_exists('sender_address', $payload)
    ? (string) $payload['sender_address']
    : (string) ($activeProfile['address'] ?? '');
$senderCityVal = array_key_exists('sender_city', $payload)
    ? (string) $payload['sender_city']
    : $defaultCityCountry;
?>
<div class="mb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
    <div>
        <h1 class="text-4xl sm:text-5xl text-slate-900"><?= e($docType->label()) ?></h1>
        <p class="mt-1 text-sm text-slate-500">
            <?= $isPv
                ? 'Renseignez les mentions officielles de la séance, l\'ordre du jour et les décisions pour produire un procès-verbal structuré.'
                : 'Renseignez les éléments clés, générez ou ajustez le texte, puis exportez en PDF ou Word.' ?>
        </p>
    </div>
    <div class="flex items-center gap-3 text-sm">
        <?php if ($isEdit): ?>
            <a href="/documents/<?= e($document['uuid']) ?>" class="rounded-xl bg-white px-4 py-2 text-xs font-medium text-slate-700 shadow-sm hover:shadow transition">
                Aperçu
            </a>
        <?php endif; ?>
        <a href="/documents" class="text-xs font-medium text-slate-600 hover:text-slate-900">Retour aux documents</a>
    </div>
</div>

<form id="editorial-doc-form" method="POST" action="<?= e($action) ?>" class="space-y-6">
    <?= csrf_field() ?>
    <input type="hidden" name="doc_type" value="<?= e($docType->type()) ?>">
    <input type="hidden" id="submit-action-input" name="submit_action" value="draft">
    <input type="hidden" id="ai-used-input" name="ai_used" value="<?= !empty($document['ai_used']) ? '1' : '0' ?>">

    <?php if ($isPv): ?>
        <?php
        $meetingTypes = [
            'Assemblée générale ordinaire',
            'Assemblée générale extraordinaire',
            'Réunion du bureau exécutif',
            'Conseil d\'administration',
            'Comité de direction',
            'Réunion d\'équipe',
            'Inspection / Constat',
            'Autre réunion officielle',
        ];
        $selectedMeetingType = (string) ($payload['meeting_type'] ?? 'Assemblée générale ordinaire');
        $isActivePersonal = (($activeProfile['profile_type'] ?? 'professional') === 'personal');
        $pvOrgName = trim((string) ($payload['recipient_name'] ?? ''));
        if ($pvOrgName === '' && !$isActivePersonal) {
            $pvOrgName = (string) ($activeProfile['company_name'] ?? '');
        }
        $pvPresident = (string) ($payload['president_name'] ?? ($payload['recipient_role'] ?? ''));
        $pvSecretary = (string) ($payload['secretary_name'] ?? ($payload['recipient_address'] ?? ''));
        ?>
        <!-- Section 1 PV : En-tête de la séance -->
        <div class="bg-white rounded-2xl p-6 shadow-xs space-y-4">
            <div>
                <h3 class="text-base font-semibold text-slate-900">1. En-tête de la séance</h3>
                <p class="text-xs text-slate-500 mt-0.5">Organisation, nature de la réunion, date, lieu et horaires officiels.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Objet / Intitulé de la séance *</label>
                    <input type="text" id="title" name="title" value="<?= e($document['title'] ?? '') ?>" required
                           placeholder="ex. Assemblée générale annuelle 2026"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="meeting_type" class="block text-sm font-medium text-slate-700 mb-1">Type de réunion *</label>
                    <select id="meeting_type" name="meeting_type" required
                            class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                        <?php foreach ($meetingTypes as $mt): ?>
                            <option value="<?= e($mt) ?>" <?= $selectedMeetingType === $mt ? 'selected' : '' ?>><?= e($mt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="business_profile_id" class="block text-sm font-medium text-slate-700 mb-1">Profil associé *</label>
                    <select id="business_profile_id" name="business_profile_id" required
                            class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                        <?php foreach ($profiles as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"
                                    data-type="<?= e($p['profile_type'] ?? 'professional') ?>"
                                    data-name="<?= e($p['company_name'] ?? '') ?>"
                                    data-city="<?= e($p['city'] ?? '') ?>"
                                    <?= (string) $selectedProfileId === (string) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['profile_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="recipient_name" class="block text-sm font-medium text-slate-700 mb-1">Nom de l'organisation ou instance *</label>
                    <input type="text" id="recipient_name" name="recipient_name" value="<?= e($pvOrgName) ?>" required
                           placeholder="ex. Association Jeunesse & Avenir ou Conseil d'administration"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="issued_at" class="block text-sm font-medium text-slate-700 mb-1">Date de la séance *</label>
                    <input type="date" id="issued_at" name="issued_at" value="<?= e($document['issued_at'] ?? date('Y-m-d')) ?>" required
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="location" class="block text-sm font-medium text-slate-700 mb-1">Lieu de la séance *</label>
                    <input type="text" id="location" name="location" value="<?= e($payload['location'] ?? ($activeProfile['city'] ?? '')) ?>" required
                           placeholder="ex. Siège social, Cotonou"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="start_time" class="block text-sm font-medium text-slate-700 mb-1">Heure d'ouverture *</label>
                    <input type="time" id="start_time" name="start_time" value="<?= e($payload['start_time'] ?? '09:00') ?>" required
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="end_time" class="block text-sm font-medium text-slate-700 mb-1">Heure de clôture</label>
                    <input type="time" id="end_time" name="end_time" value="<?= e($payload['end_time'] ?? '') ?>"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label for="quorum_info" class="block text-sm font-medium text-slate-700 mb-1">Constatation du quorum (optionnel)</label>
                    <input type="text" id="quorum_info" name="quorum_info" value="<?= e($payload['quorum_info'] ?? '') ?>"
                           placeholder="ex. 12 membres présents et 2 représentés sur 15 (quorum atteint)"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>
            </div>
        </div>

        <!-- Section 2 PV : Bureau de séance et participants -->
        <div class="bg-white rounded-2xl p-6 shadow-xs space-y-4">
            <div>
                <h3 class="text-base font-semibold text-slate-900">2. Bureau de séance et feuille de présence</h3>
                <p class="text-xs text-slate-500 mt-0.5">Le président et le secrétaire de séance apparaîtront dans les blocs de signature officiels en bas du PV.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="president_name" class="block text-sm font-medium text-slate-700 mb-1">Président de séance *</label>
                    <input type="text" id="president_name" name="president_name" value="<?= e($pvPresident) ?>" required
                           placeholder="ex. Awa Koné (Présidente)"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="secretary_name" class="block text-sm font-medium text-slate-700 mb-1">Secrétaire de séance *</label>
                    <input type="text" id="secretary_name" name="secretary_name" value="<?= e($pvSecretary) ?>" required
                           placeholder="ex. Marc Dossou (Secrétaire général)"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div class="sm:col-span-2">
                    <label for="participants" class="block text-sm font-medium text-slate-700 mb-1">Membres présents *</label>
                    <textarea id="participants" name="participants" rows="2" required
                              placeholder="ex. Awa Koné (Présidente), Marc Dossou (Secrétaire), Youssef B. (Trésorier), Nadia T., Paul K."
                              class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= e($payload['participants'] ?? '') ?></textarea>
                </div>

                <div>
                    <label for="absents" class="block text-sm font-medium text-slate-700 mb-1">Absents excusés / non excusés (optionnel)</label>
                    <textarea id="absents" name="absents" rows="2"
                              placeholder="ex. Excusés : Jean M., Claire A. / Non excusé : David S."
                              class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= e($payload['absents'] ?? '') ?></textarea>
                </div>

                <div>
                    <label for="proxies" class="block text-sm font-medium text-slate-700 mb-1">Procurations / Représentations (optionnel)</label>
                    <textarea id="proxies" name="proxies" rows="2"
                              placeholder="ex. Jean M. représenté par Awa Koné"
                              class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= e($payload['proxies'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- Informations générales (Lettres, Offres, Comptes rendus) -->
        <div class="bg-white rounded-2xl p-6 shadow-xs space-y-5">
            <div>
                <h3 class="text-base font-semibold text-slate-900">Informations générales</h3>
                <p class="text-xs text-slate-500 mt-0.5">Précisez l'objet, puis vérifiez les coordonnées de l'émetteur et du destinataire.</p>
            </div>

            <!-- Objet, Date, Lieu -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-sm font-medium text-slate-700 mb-1">Objet du document *</label>
                    <input type="text" id="title" name="title"
                           value="<?= e($document['title'] ?? '') ?>" required
                           placeholder="<?= $isMeeting ? 'ex. Réunion trimestrielle du bureau' : 'ex. Demande de stage en développement web' ?>"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="issued_at" class="block text-sm font-medium text-slate-700 mb-1">
                        <?= $isMeeting ? 'Date de la réunion' : 'Date' ?>
                    </label>
                    <input type="date" id="issued_at" name="issued_at" value="<?= e($document['issued_at'] ?? date('Y-m-d')) ?>"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 focus:bg-white focus:border-brand-600 outline-none">
                </div>

                <div>
                    <label for="location" class="block text-sm font-medium text-slate-700 mb-1">
                        <?= $isMeeting ? 'Lieu de la réunion' : 'Lieu / Ville' ?>
                    </label>
                    <input type="text" id="location" name="location" value="<?= e($payload['location'] ?? ($activeProfile['city'] ?? '')) ?>"
                           placeholder="<?= $isMeeting ? 'ex. Salle de conférence ou En ligne' : 'ex. Cotonou' ?>"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none">
                </div>
            </div>

            <!-- Deux rubriques : Émetteur & Destinataire -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 pt-1">
                <!-- Rubrique Émetteur -->
                <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-4 space-y-3.5">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200/70 pb-2">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-brand-900">Émetteur</h4>
                        <span class="text-[11px] text-slate-400">Prérempli depuis votre profil</span>
                    </div>

                    <div>
                        <label for="business_profile_id" class="block text-xs font-medium text-slate-700 mb-1">Profil associé *</label>
                        <select id="business_profile_id" name="business_profile_id" required
                                class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-600 outline-none">
                            <?php foreach ($profiles as $p):
                                $pCity = trim(($p['city'] ?? '') . (!empty($p['city']) && !empty($p['country']) ? ', ' : '') . ($p['country'] ?? ''));
                            ?>
                                <option value="<?= (int) $p['id'] ?>"
                                        data-name="<?= e($p['company_name'] ?? '') ?>"
                                        data-phone="<?= e($p['phone'] ?? '') ?>"
                                        data-email="<?= e($p['email'] ?? '') ?>"
                                        data-address="<?= e($p['address'] ?? '') ?>"
                                        data-city-country="<?= e($pCity) ?>"
                                        data-city="<?= e($p['city'] ?? '') ?>"
                                        <?= (string) $selectedProfileId === (string) $p['id'] ? 'selected' : '' ?>>
                                    <?= e($p['profile_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="sender_name" class="block text-xs font-medium text-slate-700 mb-1">Nom complet ou structure *</label>
                        <input type="text" id="sender_name" name="sender_name" value="<?= e($senderNameVal) ?>" required
                               placeholder="ex. Awa Koné ou DigiRoys SARL"
                               class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="sender_phone" class="block text-xs font-medium text-slate-700 mb-1">Téléphone</label>
                            <input type="text" id="sender_phone" name="sender_phone" value="<?= e($senderPhoneVal) ?>"
                                   placeholder="ex. +229 01 61 41 59 76"
                                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>
                        <div>
                            <label for="sender_email" class="block text-xs font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" id="sender_email" name="sender_email" value="<?= e($senderEmailVal) ?>"
                                   placeholder="ex. nom@exemple.com"
                                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="sender_address" class="block text-xs font-medium text-slate-700 mb-1">Adresse</label>
                            <input type="text" id="sender_address" name="sender_address" value="<?= e($senderAddressVal) ?>"
                                   placeholder="ex. Quartier Fidjrossè, Rue 123"
                                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>
                        <div>
                            <label for="sender_city" class="block text-xs font-medium text-slate-700 mb-1">Ville et pays</label>
                            <input type="text" id="sender_city" name="sender_city" value="<?= e($senderCityVal) ?>"
                                   placeholder="ex. Cotonou, Bénin"
                                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>
                    </div>
                </div>

                <!-- Rubrique Destinataire (ou Réunion pour Compte rendu) -->
                <div class="rounded-xl bg-slate-50/80 border border-slate-100 p-4 space-y-3.5">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-200/70 pb-2">
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-brand-900">
                            <?= $isMeeting ? 'Réunion et participants' : 'Destinataire' ?>
                        </h4>
                        <span class="text-[11px] text-slate-400">
                            <?= $isMeeting ? 'Organisation et intervenants' : 'Affiché en haut à droite' ?>
                        </span>
                    </div>

                    <?php if ($isMeeting): ?>
                        <div>
                            <label for="recipient_name" class="block text-xs font-medium text-slate-700 mb-1">Instance ou organisation *</label>
                            <input type="text" id="recipient_name" name="recipient_name" value="<?= e($payload['recipient_name'] ?? '') ?>" required
                                   placeholder="ex. Équipe projet / Bureau exécutif"
                                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="recipient_role" class="block text-xs font-medium text-slate-700 mb-1">Animateur</label>
                                <input type="text" id="recipient_role" name="recipient_role" value="<?= e($payload['recipient_role'] ?? '') ?>"
                                       placeholder="ex. Awa Koné"
                                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                            </div>

                            <div>
                                <label for="recipient_address" class="block text-xs font-medium text-slate-700 mb-1">Rapporteur</label>
                                <input type="text" id="recipient_address" name="recipient_address" value="<?= e($payload['recipient_address'] ?? '') ?>"
                                       placeholder="ex. Marc D."
                                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="participants" class="block text-xs font-medium text-slate-700 mb-1">Participants présents *</label>
                            <textarea id="participants" name="participants" rows="2" required
                                      placeholder="ex. Awa Koné, Marc D., Youssef B."
                                      class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none"><?= e($payload['participants'] ?? '') ?></textarea>
                        </div>
                    <?php else: ?>
                        <div>
                            <label for="recipient_name" class="block text-xs font-medium text-slate-700 mb-1">Nom du destinataire ou entreprise *</label>
                            <input type="text" id="recipient_name" name="recipient_name" value="<?= e($payload['recipient_name'] ?? '') ?>" required
                                   placeholder="ex. DigiRoys SARL ou M. le Directeur"
                                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>

                        <div>
                            <label for="recipient_role" class="block text-xs font-medium text-slate-700 mb-1">Service ou fonction (optionnel)</label>
                            <input type="text" id="recipient_role" name="recipient_role" value="<?= e($payload['recipient_role'] ?? '') ?>"
                                   placeholder="ex. Direction des ressources humaines"
                                   class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none">
                        </div>

                        <div>
                            <label for="recipient_address" class="block text-xs font-medium text-slate-700 mb-1">Adresse du destinataire (optionnel)</label>
                            <textarea id="recipient_address" name="recipient_address" rows="2"
                                      placeholder="ex. Rue 123, Quartier Haie Vive&#10;Cotonou, Bénin"
                                      class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 outline-none"><?= e($payload['recipient_address'] ?? '') ?></textarea>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Assistance rédactionnelle guidée -->
    <div class="bg-white rounded-2xl p-6 shadow-xs space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-semibold text-slate-900">
                    <?= $isPv ? '3. Ordre du jour, débats et décisions' : 'Points clés et rédaction' ?>
                </h3>
                <p class="text-xs text-slate-500">
                    <?= $isPv
                        ? 'Saisissez l\'ordre du jour et vos notes de séance (décisions, votes Pour / Contre / Abstentions), puis générez le procès-verbal.'
                        : 'Indiquez les informations principales, puis générez une première version éditable.' ?>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php
                $defaultTone = match ($docType->type()) {
                    'service_offer' => 'Commercial et convaincant',
                    'meeting_report' => 'Direct et concis',
                    'minutes_pv', 'admin_letter' => 'Institutionnel',
                    default => 'Formel et professionnel',
                };
                $tone = (string) ($payload['tone'] ?? $defaultTone);
                $toneOptions = [
                    'Formel et professionnel' => 'Formel et professionnel (lettres et demandes)',
                    'Direct et concis' => 'Direct et concis (comptes rendus)',
                    'Commercial et convaincant' => 'Commercial et convaincant (offres de services)',
                    'Institutionnel' => 'Institutionnel (PV et lettres administratives)',
                ];
                ?>
                <label for="tone" class="text-xs font-medium text-slate-600">Ton :</label>
                <select id="tone" name="tone" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700 outline-none focus:border-brand-600">
                    <?php foreach ($toneOptions as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= $tone === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" id="btn-ai-draft"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-brand-900 px-4 py-2 text-xs font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span><?= $isPv ? 'Générer le procès-verbal' : 'Générer le texte' ?></span>
                </button>
            </div>
        </div>

        <?php if ($isPv): ?>
            <div>
                <label for="agenda" class="block text-sm font-medium text-slate-700 mb-1">Ordre du jour *</label>
                <textarea id="agenda" name="agenda" rows="3" required
                          placeholder="1. Approbation du PV précédent&#10;2. Bilan financier de l'exercice&#10;3. Élection du nouveau trésorier&#10;4. Questions diverses"
                          class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= e($payload['agenda'] ?? '') ?></textarea>
            </div>
        <?php endif; ?>

        <?php $hasExistingBody = trim((string) ($payload['body'] ?? '')) !== ''; ?>
        <div>
            <label for="key_points" class="block text-sm font-medium text-slate-700 mb-1">
                <?= $isPv ? 'Notes de séance, décisions et résultats des votes *' : 'Points clés à inclure *' ?>
            </label>
            <textarea id="key_points" name="key_points" rows="4" required
                      placeholder="<?= $isPv ? 'Point 1 : PV adopté à l\'unanimité (14 pour, 0 contre, 0 abstention).&#10;Point 2 : Budget validé (12 pour, 1 contre, 1 abstention)...' : ($isMeeting ? 'Listez l\'ordre du jour, les décisions prises et les prochaines actions...' : 'Précisez votre contexte, vos objectifs, vos dates ou vos atouts...') ?>"
                      class="w-full rounded-lg border border-slate-200 bg-slate-50/50 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-brand-600 outline-none"><?= e($payload['key_points'] ?? '') ?></textarea>
        </div>

        <p id="ai-notice" class="hidden text-xs text-brand-700 bg-brand-50 rounded-lg px-3 py-2"></p>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="body" class="block text-sm font-medium text-slate-700">
                    <?= $isPv ? 'Contenu du procès-verbal' : 'Contenu du document' ?>
                </label>
                <span id="body-lock-hint" class="text-[11px] text-slate-400 <?= $hasExistingBody ? 'hidden' : '' ?>">
                    Déverrouillé automatiquement après génération
                </span>
            </div>
            <textarea id="body" name="body" rows="12" required <?= $hasExistingBody ? '' : 'readonly' ?>
                      placeholder="Renseignez vos éléments clés puis cliquez sur le bouton de génération. Vous pourrez ensuite relire et ajuster le texte librement ici."
                      class="w-full rounded-lg border border-slate-200 px-4 py-3 text-sm leading-relaxed placeholder:text-slate-400 outline-none transition <?= $hasExistingBody ? 'bg-white text-slate-900 focus:border-brand-600' : 'bg-slate-100 text-slate-500 cursor-not-allowed' ?>"><?= e($payload['body'] ?? '') ?></textarea>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="/documents" class="rounded-xl bg-white px-4 py-2.5 text-sm font-medium text-slate-700 shadow-sm hover:shadow transition">
            Annuler
        </a>
        <button type="submit" id="btn-save-draft"
                class="rounded-xl bg-white px-5 py-2.5 text-sm font-medium text-brand-900 shadow-sm hover:shadow-md transition cursor-pointer">
            Enregistrer en brouillon
        </button>
        <button type="submit" id="btn-finalize"
                class="rounded-xl bg-brand-900 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-brand-700 hover:shadow-md transition cursor-pointer">
            Finaliser et numéroter
        </button>
    </div>
</form>

<script>
    (function () {
        const form = document.getElementById('editorial-doc-form');
        const profileSelect = document.getElementById('business_profile_id');
        const senderNameEl = document.getElementById('sender_name');
        const senderPhoneEl = document.getElementById('sender_phone');
        const senderEmailEl = document.getElementById('sender_email');
        const senderAddrEl = document.getElementById('sender_address');
        const senderCityEl = document.getElementById('sender_city');
        const locationEl = document.getElementById('location');
        const isPv = <?= $isPv ? 'true' : 'false' ?>;
        const recipientNameEl = document.getElementById('recipient_name');

        const btnAi = document.getElementById('btn-ai-draft');
        const keyPointsEl = document.getElementById('key_points');
        const bodyEl = document.getElementById('body');
        const bodyLockHint = document.getElementById('body-lock-hint');
        const noticeEl = document.getElementById('ai-notice');
        const aiUsedEl = document.getElementById('ai-used-input');
        const submitAction = document.getElementById('submit-action-input');

        if (profileSelect) {
            profileSelect.addEventListener('change', () => {
                const opt = profileSelect.options[profileSelect.selectedIndex];
                if (!opt) return;
                if (isPv) {
                    if (recipientNameEl && opt.dataset.type !== 'personal' && opt.dataset.name) {
                        recipientNameEl.value = opt.dataset.name;
                    }
                    if (locationEl && opt.dataset.city) locationEl.value = opt.dataset.city;
                } else {
                    if (senderNameEl) senderNameEl.value = opt.dataset.name || '';
                    if (senderPhoneEl) senderPhoneEl.value = opt.dataset.phone || '';
                    if (senderEmailEl) senderEmailEl.value = opt.dataset.email || '';
                    if (senderAddrEl) senderAddrEl.value = opt.dataset.address || '';
                    if (senderCityEl) senderCityEl.value = opt.dataset.cityCountry || '';
                    if (locationEl && opt.dataset.city) locationEl.value = opt.dataset.city;
                }
            });
        }

        const unlockBody = () => {
            if (!bodyEl) return;
            bodyEl.readOnly = false;
            bodyEl.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            bodyEl.classList.add('bg-white', 'text-slate-900', 'focus:border-brand-600');
            bodyLockHint?.classList.add('hidden');
        };

        document.getElementById('btn-save-draft')?.addEventListener('click', () => {
            if (submitAction) submitAction.value = 'draft';
        });
        document.getElementById('btn-finalize')?.addEventListener('click', () => {
            if (submitAction) submitAction.value = 'finalize';
        });

        if (btnAi && form && bodyEl) {
            btnAi.addEventListener('click', async () => {
                if (keyPointsEl && keyPointsEl.value.trim().length < 5) {
                    if (noticeEl) {
                        noticeEl.textContent = 'Veuillez renseigner vos notes ou points clés avant de générer le texte.';
                        noticeEl.classList.remove('hidden');
                    }
                    keyPointsEl.focus();
                    return;
                }

                btnAi.disabled = true;
                btnAi.classList.add('opacity-60');
                const originalText = btnAi.innerHTML;
                btnAi.textContent = 'Rédaction en cours...';

                try {
                    const fd = new FormData(form);
                    const resp = await fetch('/documents/ai-draft', {
                        method: 'POST',
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                        body: fd,
                    });
                    const data = await resp.json();
                    if (resp.ok && data.ok) {
                        bodyEl.value = data.body || '';
                        unlockBody();
                        bodyEl.focus();
                        if (data.used_ai && aiUsedEl) aiUsedEl.value = '1';
                        if (noticeEl) {
                            noticeEl.textContent = data.notice || 'Texte généré. Vous pouvez maintenant le relire et le modifier librement avant export.';
                            noticeEl.classList.remove('hidden');
                        }
                    } else if (noticeEl) {
                        noticeEl.textContent = data.error || 'Impossible de générer le texte pour le moment.';
                        noticeEl.classList.remove('hidden');
                    }
                } catch (e) {
                    if (noticeEl) {
                        noticeEl.textContent = 'Erreur réseau lors de la génération.';
                        noticeEl.classList.remove('hidden');
                    }
                } finally {
                    btnAi.disabled = false;
                    btnAi.classList.remove('opacity-60');
                    btnAi.innerHTML = originalText;
                }
            });
        }
    })();
</script>
