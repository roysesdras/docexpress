<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Documents\DocumentRegistry;
use App\Repositories\DocumentRepository;
use App\Repositories\SavedTemplateRepository;

final class TemplateController
{
    public function __construct(
        private readonly SavedTemplateRepository $templates = new SavedTemplateRepository(),
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly DocumentRegistry $registry = new DocumentRegistry()
    ) {
    }

    public function index(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $allowed = (int) ($user['allow_custom_templates'] ?? 0) === 1;
        $list = $allowed ? $this->templates->findAllByUser((int) $user['id']) : [];

        return Response::html(View::render('templates/index', [
            'title' => 'Mes modèles | DocExpress',
            'pageTitle' => 'Mes modèles sauvegardés',
            'authUser' => $user,
            'templates' => $list,
            'allowed' => $allowed,
            'registry' => $this->registry,
        ], 'app'));
    }

    public function saveFromDocument(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $userId = (int) $user['id'];
        $uuid = (string) ($request->param('uuid') ?? '');

        if ((int) ($user['allow_custom_templates'] ?? 0) !== 1) {
            Session::flash('warning', 'La sauvegarde de modèles personnels est réservée aux offres Pro et Business.');
            return Response::redirect('/offres');
        }

        $doc = $this->documents->findByUuidAndUser($uuid, $userId);
        if ($doc === null) {
            Session::flash('error', 'Document introuvable.');
            return Response::redirect('/documents');
        }

        $name = trim((string) $request->input('template_name', ''));
        if ($name === '') {
            $name = 'Modèle : ' . $doc['title'];
        }

        $payload = is_array($doc['payload'] ?? null) ? $doc['payload'] : [];
        unset($payload['issuer_snapshot'], $payload['client_snapshot'], $payload['source_reference']);

        $defaultPayload = [
            'title' => $doc['title'],
            'currency' => $doc['currency'],
            'business_profile_id' => $doc['business_profile_id'],
            'payload' => $payload,
            'items' => array_map(static fn (array $it): array => [
                'name' => $it['name'],
                'description' => $it['description'] ?? '',
                'quantity' => $it['quantity'],
                'unit' => $it['unit'],
                'unit_price' => $it['unit_price'],
                'discount_rate' => $it['discount_rate'],
                'tax_rate' => $it['tax_rate'],
            ], $doc['items'] ?? []),
        ];

        $this->templates->create($userId, (string) $doc['doc_type'], $name, $defaultPayload);
        Session::flash('success', "Modèle « {$name} » enregistré. Retrouvez-le dans Mes modèles.");
        return Response::redirect('/templates');
    }

    public function delete(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $id = (int) ($request->param('id') ?? 0);
        $this->templates->delete($id, (int) Auth::id());
        Session::flash('success', 'Modèle supprimé.');
        return Response::redirect('/templates');
    }
}
