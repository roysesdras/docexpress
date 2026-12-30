<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Documents\DocumentRegistry;
use App\Documents\DocumentTypeInterface;
use App\Repositories\BusinessProfileRepository;
use App\Repositories\CatalogItemRepository;
use App\Repositories\ClientRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\SavedTemplateRepository;
use App\Repositories\UsageLogRepository;
use App\Services\AI\DocumentWriterService;
use App\Services\Commercial\CalculationService;
use App\Services\Commercial\NumberingService;
use App\Services\Quota\QuotaService;

final class DocumentController
{
    public function __construct(
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly BusinessProfileRepository $profiles = new BusinessProfileRepository(),
        private readonly ClientRepository $clients = new ClientRepository(),
        private readonly CatalogItemRepository $catalog = new CatalogItemRepository(),
        private readonly UsageLogRepository $usage = new UsageLogRepository(),
        private readonly CalculationService $calculator = new CalculationService(),
        private readonly NumberingService $numbering = new NumberingService(),
        private readonly DocumentRegistry $registry = new DocumentRegistry(),
        private readonly DocumentWriterService $writer = new DocumentWriterService(),
        private readonly QuotaService $quota = new QuotaService(),
        private readonly SavedTemplateRepository $savedTemplates = new SavedTemplateRepository()
    ) {
    }

    public function index(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $list = $this->documents->findAllByUser(
            (int) $user['id'],
            $type !== '' ? $type : null,
            $status !== '' ? $status : null,
            $search
        );

        return Response::html(View::render('documents/index', [
            'title' => 'Mes documents | DocExpress',
            'pageTitle' => 'Mes documents',
            'authUser' => $user,
            'documents' => $list,
            'registry' => $this->registry,
            'filterType' => $type,
            'filterStatus' => $status,
            'search' => $search,
        ], 'app'));
    }

    public function create(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $typeSlug = (string) ($request->query('type') ?? 'quote');
        $docType = $this->registry->get($typeSlug) ?? $this->registry->get('quote');

        if (!$this->quota->canAccessDocumentType($user, $docType)) {
            Session::flash('warning', 'Le document « ' . $docType->label() . ' » est réservé aux offres Pro et Business. Découvrez nos offres pour le débloquer.');
            return Response::redirect('/offres');
        }

        $profiles = $this->profiles->findAllByUser($userId);
        if ($profiles === []) {
            Session::flash('warning', 'Créez d\'abord un profil professionnel (nom, coordonnées, devise) avant de générer un document.');
            return Response::redirect('/profiles/create');
        }

        $defaultProfile = $profiles[0];
        $viewName = $docType->hasItems() ? 'documents/editor' : 'documents/editorial-editor';

        // Pré-remplissage depuis un modèle personnel sauvegardé (?tpl=ID)
        $prefillDoc = null;
        $tplIdRaw = (string) $request->query('tpl', '');
        if (ctype_digit($tplIdRaw) && (int) $tplIdRaw > 0 && (int) ($user['allow_custom_templates'] ?? 0) === 1) {
            $tpl = $this->savedTemplates->findByIdAndUser((int) $tplIdRaw, $userId);
            if ($tpl !== null && $tpl['doc_type'] === $docType->type()) {
                $dp = $tpl['default_payload'];
                $prefillDoc = [
                    'uuid' => null,
                    'title' => $dp['title'] ?? $docType->label(),
                    'currency' => $dp['currency'] ?? ($defaultProfile['default_currency'] ?? 'XOF'),
                    'business_profile_id' => $dp['business_profile_id'] ?? $defaultProfile['id'],
                    'client_id' => null,
                    'issued_at' => date('Y-m-d'),
                    'due_at' => date('Y-m-d', strtotime('+30 days')),
                    'payload' => is_array($dp['payload'] ?? null) ? $dp['payload'] : [],
                    'items' => is_array($dp['items'] ?? null) ? $dp['items'] : [],
                    'ai_used' => 0,
                ];
            }
        }

        return Response::html(View::render($viewName, [
            'title' => 'Nouveau ' . mb_strtolower($docType->shortLabel()) . ' | DocExpress',
            'pageTitle' => 'Créer : ' . $docType->label(),
            'authUser' => $user,
            'docType' => $docType,
            'document' => $prefillDoc,
            'profiles' => $profiles,
            'defaultProfile' => $defaultProfile,
            'clients' => $this->clients->findAllByUser($userId),
            'catalogItems' => $this->catalog->findAllByUser($userId),
            'aiConfigured' => $this->writer->isConfigured(),
            'action' => '/documents',
        ], 'app'));
    }

    public function store(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];

        $limit = $user['monthly_doc_limit'];
        if ($limit !== null && $this->usage->countMonthly($userId, 'doc_created') >= (int) $limit) {
            if ($request->isAjax()) {
                return Response::json(['error' => 'Quota mensuel de documents atteint pour votre offre.'], 403);
            }
            Session::flash('error', 'Quota mensuel de documents atteint pour votre offre actuelle.');
            return Response::redirect('/documents');
        }

        $typeSlug = (string) $request->input('doc_type', 'quote');
        $docType = $this->registry->get($typeSlug);
        if ($docType === null) {
            return $request->isAjax()
                ? Response::json(['error' => 'Type de document invalide.'], 422)
                : Response::redirect('/documents');
        }

        if (!$this->quota->canAccessDocumentType($user, $docType)) {
            if ($request->isAjax()) {
                return Response::json(['error' => 'Ce document est réservé aux offres Pro et Business.'], 403);
            }
            Session::flash('warning', 'Ce document est réservé aux offres Pro et Business.');
            return Response::redirect('/offres');
        }

        if ($docType->hasItems() && $this->clients->findAllByUser($userId) === []) {
            if ($request->isAjax()) {
                return Response::json(['error' => 'Veuillez ajouter d\'abord un client avant de créer ce document.'], 422);
            }
            Session::flash('warning', 'Veuillez ajouter d\'abord un client avant de créer ce document.');
            return Response::redirect('/clients/create');
        }

        $built = $this->buildDocumentPayload($request, $userId, $docType);
        $created = $this->documents->createWithItems($userId, $built['doc'], $built['items']);
        $this->usage->log($userId, $created['id'], 'doc_created');

        if ($request->input('submit_action') === 'finalize') {
            $doc = $this->documents->findByUuidAndUser($created['uuid'], $userId);
            if ($doc !== null) {
                $this->performFinalization($doc, $userId, $docType);
            }
            Session::flash('success', $docType->shortLabel() . ' finalisé et numéroté avec succès.');
            return Response::redirect('/documents/' . $created['uuid']);
        }

        if ($request->isAjax()) {
            return Response::json([
                'ok' => true,
                'uuid' => $created['uuid'],
                'update_url' => '/documents/' . $created['uuid'],
                'saved_at' => date('H:i:s'),
                'totals' => [
                    'subtotal_ht' => $built['doc']['subtotal_ht'],
                    'discount_amount' => $built['doc']['discount_amount'],
                    'tax_amount' => $built['doc']['tax_amount'],
                    'total_ttc' => $built['doc']['total_ttc'],
                ],
            ]);
        }

        Session::flash('success', 'Brouillon enregistré.');
        return Response::redirect('/documents/' . $created['uuid'] . '/edit');
    }

    public function edit(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $uuid = (string) ($request->param('uuid') ?? '');
        $doc = $this->documents->findByUuidAndUser($uuid, $userId);

        if ($doc === null) {
            Session::flash('error', 'Document introuvable.');
            return Response::redirect('/documents');
        }

        if ($doc['status'] === 'finalized') {
            Session::flash('info', 'Un document finalisé est verrouillé. Vous pouvez le consulter, l\'exporter ou le dupliquer.');
            return Response::redirect('/documents/' . $uuid);
        }

        $docType = $this->registry->get((string) $doc['doc_type']) ?? $this->registry->get('quote');
        $profiles = $this->profiles->findAllByUser($userId);
        $viewName = $docType->hasItems() ? 'documents/editor' : 'documents/editorial-editor';

        return Response::html(View::render($viewName, [
            'title' => 'Modifier : ' . $doc['title'] . ' | DocExpress',
            'pageTitle' => 'Modifier : ' . $docType->label(),
            'authUser' => $user,
            'docType' => $docType,
            'document' => $doc,
            'profiles' => $profiles,
            'defaultProfile' => $profiles[0] ?? null,
            'clients' => $this->clients->findAllByUser($userId),
            'catalogItems' => $this->catalog->findAllByUser($userId),
            'aiConfigured' => $this->writer->isConfigured(),
            'action' => '/documents/' . $uuid,
        ], 'app'));
    }

    public function update(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $uuid = (string) ($request->param('uuid') ?? '');
        $existing = $this->documents->findByUuidAndUser($uuid, $userId);

        if ($existing === null) {
            return $request->isAjax()
                ? Response::json(['error' => 'Document introuvable.'], 404)
                : Response::redirect('/documents');
        }

        if ($existing['status'] === 'finalized') {
            return $request->isAjax()
                ? Response::json(['error' => 'Document déjà finalisé.'], 409)
                : Response::redirect('/documents/' . $uuid);
        }

        $docType = $this->registry->get((string) $existing['doc_type']) ?? $this->registry->get('quote');
        $built = $this->buildDocumentPayload($request, $userId, $docType);
        $this->documents->updateWithItems((int) $existing['id'], $userId, $built['doc'], $built['items']);

        if ($request->input('submit_action') === 'finalize') {
            $fresh = $this->documents->findByUuidAndUser($uuid, $userId);
            if ($fresh !== null) {
                $this->performFinalization($fresh, $userId, $docType);
            }
            Session::flash('success', $docType->shortLabel() . ' finalisé et numéroté avec succès.');
            return Response::redirect('/documents/' . $uuid);
        }

        if ($request->isAjax()) {
            return Response::json([
                'ok' => true,
                'uuid' => $uuid,
                'saved_at' => date('H:i:s'),
                'totals' => [
                    'subtotal_ht' => $built['doc']['subtotal_ht'],
                    'discount_amount' => $built['doc']['discount_amount'],
                    'tax_amount' => $built['doc']['tax_amount'],
                    'total_ttc' => $built['doc']['total_ttc'],
                ],
            ]);
        }

        Session::flash('success', 'Brouillon mis à jour.');
        return Response::redirect('/documents/' . $uuid . '/edit');
    }

    public function finalize(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $uuid = (string) ($request->param('uuid') ?? '');
        $doc = $this->documents->findByUuidAndUser($uuid, $userId);

        if ($doc === null) {
            Session::flash('error', 'Document introuvable.');
            return Response::redirect('/documents');
        }

        if ($doc['status'] === 'finalized') {
            return Response::redirect('/documents/' . $uuid);
        }

        $docType = $this->registry->get((string) $doc['doc_type']) ?? $this->registry->get('quote');
        $this->performFinalization($doc, $userId, $docType);

        Session::flash('success', $docType->shortLabel() . ' finalisé et numéroté avec succès.');
        return Response::redirect('/documents/' . $uuid);
    }

    public function duplicate(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $uuid = (string) ($request->param('uuid') ?? '');
        $source = $this->documents->findByUuidAndUser($uuid, $userId);

        if ($source === null) {
            Session::flash('error', 'Document introuvable.');
            return Response::redirect('/documents');
        }

        $payload = $source['payload'];
        unset($payload['issuer_snapshot'], $payload['client_snapshot']);

        $created = $this->documents->createWithItems($userId, [
            'business_profile_id' => $source['business_profile_id'],
            'client_id' => $source['client_id'],
            'parent_document_id' => (int) $source['id'],
            'doc_type' => $source['doc_type'],
            'doc_level' => $source['doc_level'],
            'reference' => null,
            'title' => $source['title'] . ' (copie)',
            'status' => 'draft',
            'template_slug' => $source['template_slug'],
            'currency' => $source['currency'],
            'subtotal_ht' => $source['subtotal_ht'],
            'discount_amount' => $source['discount_amount'],
            'tax_amount' => $source['tax_amount'],
            'total_ttc' => $source['total_ttc'],
            'payload_json' => (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
            'issued_at' => date('Y-m-d'),
            'due_at' => $source['due_at'],
        ], $source['items']);

        $this->usage->log($userId, $created['id'], 'doc_created');
        Session::flash('success', 'Document dupliqué en nouveau brouillon.');
        return Response::redirect('/documents/' . $created['uuid'] . '/edit');
    }

    public function convert(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $uuid = (string) ($request->param('uuid') ?? '');
        $source = $this->documents->findByUuidAndUser($uuid, $userId);

        if ($source === null) {
            Session::flash('error', 'Document introuvable.');
            return Response::redirect('/documents');
        }

        $sourceType = $this->registry->get((string) $source['doc_type']);
        $targetSlug = $sourceType?->convertibleTo();
        $targetType = $targetSlug !== null ? $this->registry->get($targetSlug) : null;

        if ($targetType === null) {
            Session::flash('error', 'Ce type de document ne peut pas être converti.');
            return Response::redirect('/documents/' . $uuid);
        }

        $payload = $source['payload'];
        unset($payload['issuer_snapshot'], $payload['client_snapshot']);
        if (!empty($source['reference'])) {
            $payload['source_reference'] = $source['reference'];
        }

        $title = $targetType->shortLabel() . ' (depuis ' . ($source['reference'] ?: $source['title']) . ')';

        $created = $this->documents->createWithItems($userId, [
            'business_profile_id' => $source['business_profile_id'],
            'client_id' => $source['client_id'],
            'parent_document_id' => (int) $source['id'],
            'doc_type' => $targetType->type(),
            'doc_level' => $targetType->level(),
            'reference' => null,
            'title' => mb_substr($title, 0, 200),
            'status' => 'draft',
            'template_slug' => $source['template_slug'],
            'currency' => $source['currency'],
            'subtotal_ht' => $source['subtotal_ht'],
            'discount_amount' => $source['discount_amount'],
            'tax_amount' => $source['tax_amount'],
            'total_ttc' => $source['total_ttc'],
            'payload_json' => (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
            'issued_at' => date('Y-m-d'),
            'due_at' => date('Y-m-d', strtotime('+30 days')),
        ], $source['items']);

        $this->usage->log($userId, $created['id'], 'doc_created');
        Session::flash('success', $targetType->shortLabel() . ' créé à partir du document source. Vérifiez et finalisez.');
        return Response::redirect('/documents/' . $created['uuid'] . '/edit');
    }

    public function aiDraft(Request $request): Response
    {
        if (!Auth::check()) {
            return Response::json(['error' => 'Authentification requise.'], 401);
        }

        $user = Auth::user();
        $userId = (int) $user['id'];

        $rateKey = 'ai_draft:' . $userId;
        if (RateLimiter::tooManyAttempts($rateKey, 15, 300)) {
            return Response::json(['error' => 'Trop de demandes de rédaction. Patientez quelques minutes.'], 429);
        }

        if (!$this->quota->canUseAi($user)) {
            return Response::json(['error' => 'Quota mensuel de rédactions assistées atteint pour votre offre.'], 403);
        }

        $typeSlug = (string) $request->input('doc_type', 'admin_letter');
        $docType = $this->registry->get($typeSlug);
        if ($docType === null) {
            return Response::json(['error' => 'Type de document invalide.'], 422);
        }

        $keyPoints = trim((string) $request->input('key_points', ''));
        if (mb_strlen($keyPoints) < 5) {
            return Response::json(['error' => 'Veuillez renseigner vos points clés (au moins quelques mots) avant de générer le texte.'], 422);
        }

        RateLimiter::hit($rateKey, 300);
        $result = $this->writer->draft($docType, [
            'title' => trim((string) $request->input('title', '')),
            'recipient_name' => trim((string) $request->input('recipient_name', '')),
            'meeting_type' => trim((string) $request->input('meeting_type', '')),
            'location' => trim((string) $request->input('location', '')),
            'start_time' => trim((string) $request->input('start_time', '')),
            'end_time' => trim((string) $request->input('end_time', '')),
            'president_name' => trim((string) $request->input('president_name', '')),
            'secretary_name' => trim((string) $request->input('secretary_name', '')),
            'quorum_info' => trim((string) $request->input('quorum_info', '')),
            'participants' => trim((string) $request->input('participants', '')),
            'absents' => trim((string) $request->input('absents', '')),
            'proxies' => trim((string) $request->input('proxies', '')),
            'agenda' => trim((string) $request->input('agenda', '')),
            'tone' => trim((string) $request->input('tone', 'Formel et professionnel')),
            'key_points' => $keyPoints,
            'existing_body' => trim((string) $request->input('body', '')),
        ]);

        if ($result['used_ai'] && $result['provider'] !== null && $result['model'] !== null) {
            $this->quota->logAiUsage(
                $userId,
                null,
                $result['provider'],
                $result['model'],
                $result['prompt_tokens'],
                $result['completion_tokens']
            );
        }

        return Response::json([
            'ok' => true,
            'body' => $result['body'],
            'used_ai' => $result['used_ai'],
            'notice' => $result['notice'],
        ]);
    }

    public function delete(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $uuid = (string) ($request->param('uuid') ?? '');
        $doc = $this->documents->findByUuidAndUser($uuid, $userId);
        if ($doc !== null) {
            $this->documents->delete((int) $doc['id'], $userId);
            Session::flash('success', 'Document supprimé.');
        }

        return Response::redirect('/documents');
    }

    /**
     * @return array{doc: array<string, mixed>, items: list<array<string, mixed>>}
     */
    private function buildDocumentPayload(Request $request, int $userId, DocumentTypeInterface $docType): array
    {
        $profileIdRaw = (string) $request->input('business_profile_id', '');
        $profile = ctype_digit($profileIdRaw) ? $this->profiles->findByIdAndUser((int) $profileIdRaw, $userId) : null;
        if ($profile === null) {
            $allProfiles = $this->profiles->findAllByUser($userId);
            $profile = $allProfiles[0] ?? null;
        }

        $clientIdRaw = (string) $request->input('client_id', '');
        $client = ctype_digit($clientIdRaw) ? $this->clients->findByIdAndUser((int) $clientIdRaw, $userId) : null;

        // Saisie rapide d'un client libre (avec option d'ajout au carnet)
        $customClient = [
            'name' => trim((string) $request->input('client_name', '')),
            'email' => trim((string) $request->input('client_email', '')),
            'phone' => trim((string) $request->input('client_phone', '')),
            'address' => trim((string) $request->input('client_address', '')),
            'city' => trim((string) $request->input('client_city', '')),
            'country' => trim((string) $request->input('client_country', '')),
        ];

        if ($client === null && $customClient['name'] !== '' && $request->input('save_client_to_book') === '1') {
            $newClientId = $this->clients->create($userId, [
                'business_profile_id' => $profile ? (int) $profile['id'] : null,
                'name' => $customClient['name'],
                'email' => $customClient['email'] ?: null,
                'phone' => $customClient['phone'] ?: null,
                'address' => $customClient['address'] ?: null,
                'city' => $customClient['city'] ?: null,
                'country' => $customClient['country'] ?: null,
            ]);
            $client = $this->clients->findByIdAndUser($newClientId, $userId);
        }

        if (!$docType->hasItems()) {
            $title = trim((string) $request->input('title', '')) ?: $docType->label();
            $issuedAt = trim((string) $request->input('issued_at', date('Y-m-d')));
            $payload = [
                'sender_name' => trim((string) $request->input('sender_name', '')),
                'sender_phone' => trim((string) $request->input('sender_phone', '')),
                'sender_email' => trim((string) $request->input('sender_email', '')),
                'sender_address' => trim((string) $request->input('sender_address', '')),
                'sender_city' => trim((string) $request->input('sender_city', '')),
                'recipient_name' => trim((string) $request->input('recipient_name', '')),
                'recipient_role' => trim((string) $request->input('recipient_role', '')),
                'recipient_address' => trim((string) $request->input('recipient_address', '')),
                'location' => trim((string) $request->input('location', $profile['city'] ?? '')),
                'meeting_type' => trim((string) $request->input('meeting_type', '')),
                'start_time' => trim((string) $request->input('start_time', '')),
                'end_time' => trim((string) $request->input('end_time', '')),
                'president_name' => trim((string) $request->input('president_name', '')),
                'secretary_name' => trim((string) $request->input('secretary_name', '')),
                'quorum_info' => trim((string) $request->input('quorum_info', '')),
                'participants' => trim((string) $request->input('participants', '')),
                'absents' => trim((string) $request->input('absents', '')),
                'proxies' => trim((string) $request->input('proxies', '')),
                'agenda' => trim((string) $request->input('agenda', '')),
                'tone' => trim((string) $request->input('tone', 'Formel et professionnel')),
                'key_points' => trim((string) $request->input('key_points', '')),
                'body' => trim((string) $request->input('body', '')),
            ];

            return [
                'doc' => [
                    'business_profile_id' => $profile ? (int) $profile['id'] : null,
                    'client_id' => $client ? (int) $client['id'] : null,
                    'doc_type' => $docType->type(),
                    'doc_level' => $docType->level(),
                    'title' => mb_substr($title, 0, 200),
                    'template_slug' => 'classic',
                    'currency' => $profile['default_currency'] ?? 'XOF',
                    'subtotal_ht' => '0.00',
                    'discount_amount' => '0.00',
                    'tax_amount' => '0.00',
                    'total_ttc' => '0.00',
                    'payload_json' => (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
                    'ai_used' => $request->input('ai_used') === '1' ? 1 : 0,
                    'issued_at' => $issuedAt ?: date('Y-m-d'),
                    'due_at' => null,
                ],
                'items' => [],
            ];
        }

        $rawItems = $request->input('items', []);
        if (!is_array($rawItems)) {
            $rawItems = [];
        }

        $globalDiscountRate = (float) $request->input('global_discount_rate', 0);
        $calc = $this->calculator->calculate($rawItems, $globalDiscountRate);

        $title = trim((string) $request->input('title', ''));
        if ($title === '') {
            $title = $docType->shortLabel() . ' du ' . date('d/m/Y');
        }

        $currency = strtoupper(trim((string) $request->input('currency', $profile['default_currency'] ?? 'XOF')));
        $issuedAt = trim((string) $request->input('issued_at', date('Y-m-d')));
        $dueAt = trim((string) $request->input('due_at', ''));

        $payload = [
            'global_discount_rate' => max(0.0, min(100.0, $globalDiscountRate)),
            'payment_method' => trim((string) $request->input('payment_method', '')),
            'payment_terms' => trim((string) $request->input('payment_terms', '')),
            'notes' => trim((string) $request->input('notes', '')),
            'client_manual' => $client === null ? $customClient : null,
        ];

        return [
            'doc' => [
                'business_profile_id' => $profile ? (int) $profile['id'] : null,
                'client_id' => $client ? (int) $client['id'] : null,
                'doc_type' => $docType->type(),
                'doc_level' => $docType->level(),
                'title' => mb_substr($title, 0, 200),
                'template_slug' => 'classic',
                'currency' => $currency ?: 'XOF',
                'subtotal_ht' => $calc['subtotal_ht'],
                'discount_amount' => $calc['discount_amount'],
                'tax_amount' => $calc['tax_amount'],
                'total_ttc' => $calc['total_ttc'],
                'payload_json' => (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
                'issued_at' => $issuedAt ?: date('Y-m-d'),
                'due_at' => $dueAt ?: null,
            ],
            'items' => $calc['items'],
        ];
    }

    /**
     * @param array<string, mixed> $doc
     */
    private function performFinalization(array $doc, int $userId, DocumentTypeInterface $docType): void
    {
        $profileId = (int) ($doc['business_profile_id'] ?? 0);
        $profile = $profileId > 0 ? $this->profiles->findByIdAndUser($profileId, $userId) : null;
        if ($profile === null) {
            $all = $this->profiles->findAllByUser($userId);
            $profile = $all[0] ?? null;
            $profileId = $profile ? (int) $profile['id'] : 0;
        }

        $client = !empty($doc['client_id'])
            ? $this->clients->findByIdAndUser((int) $doc['client_id'], $userId)
            : null;

        $year = !empty($doc['issued_at']) ? (int) substr((string) $doc['issued_at'], 0, 4) : (int) date('Y');
        $reference = $profileId > 0
            ? $this->numbering->nextReference($userId, $profileId, $docType->type(), $docType->prefix(), $year)
            : sprintf('%s-%d-0001', $docType->prefix(), $year);

        $payload = is_array($doc['payload'] ?? null) ? $doc['payload'] : [];
        $payload['issuer_snapshot'] = $profile;
        $payload['client_snapshot'] = $client ?? ($payload['client_manual'] ?? null);

        $this->documents->markFinalized(
            (int) $doc['id'],
            $userId,
            $reference,
            (string) json_encode($payload, JSON_UNESCAPED_UNICODE)
        );
    }
}
