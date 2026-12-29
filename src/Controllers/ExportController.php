<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Documents\DocumentRegistry;
use App\Repositories\BusinessProfileRepository;
use App\Repositories\ClientRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\UsageLogRepository;
use App\Services\Commercial\CalculationService;
use App\Services\Export\PdfExportService;
use App\Services\Export\WordExportService;

final class ExportController
{
    public function __construct(
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly BusinessProfileRepository $profiles = new BusinessProfileRepository(),
        private readonly ClientRepository $clients = new ClientRepository(),
        private readonly UsageLogRepository $usage = new UsageLogRepository(),
        private readonly PdfExportService $pdfService = new PdfExportService(),
        private readonly WordExportService $wordService = new WordExportService(),
        private readonly DocumentRegistry $registry = new DocumentRegistry()
    ) {
    }

    public function show(Request $request): Response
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

        $docType = $this->registry->get((string) $doc['doc_type']) ?? $this->registry->get('quote');
        [$issuer, $client] = $this->resolveParties($doc, $userId);

        $ref = $doc['reference'] ?: $doc['title'];
        $totalFormatted = CalculationService::formatMoney($doc['total_ttc'], (string) $doc['currency']);
        $waText = sprintf(
            "Bonjour%s,\nVeuillez trouver ci-joint votre %s (%s) d'un montant total de %s.\nCordialement,\n%s",
            !empty($client['name']) ? ' ' . $client['name'] : '',
            mb_strtolower($docType->shortLabel()),
            $ref,
            $totalFormatted,
            $issuer['company_name'] ?? 'DocExpress'
        );
        $whatsappUrl = 'https://wa.me/?text=' . rawurlencode($waText);

        $previewHtml = $this->pdfService->renderHtml($doc, $issuer, $client, $docType);

        return Response::html(View::render('documents/show', [
            'title' => ($doc['reference'] ?: $doc['title']) . ' | DocExpress',
            'pageTitle' => $docType->shortLabel() . ' : ' . ($doc['reference'] ?: 'Brouillon'),
            'authUser' => $user,
            'document' => $doc,
            'docType' => $docType,
            'whatsappUrl' => $whatsappUrl,
            'previewHtml' => $previewHtml,
        ], 'app'));
    }

    public function pdf(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $uuid = (string) ($request->param('uuid') ?? '');
        $doc = $this->documents->findByUuidAndUser($uuid, $userId);

        if ($doc === null) {
            return new Response('Document introuvable.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $docType = $this->registry->get((string) $doc['doc_type']) ?? $this->registry->get('quote');
        [$issuer, $client] = $this->resolveParties($doc, $userId);

        $bytes = $this->pdfService->generatePdfBytes($doc, $issuer, $client, $docType);
        $this->usage->log($userId, (int) $doc['id'], 'pdf_export');

        $slug = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($doc['reference'] ?: $docType->shortLabel() . '_' . $doc['id']));
        $disposition = $request->query('download') === '1' ? 'attachment' : 'inline';

        return new Response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition . '; filename="' . $slug . '.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function word(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        if ((int) ($user['allow_word_export'] ?? 0) !== 1) {
            Session::flash('warning', 'L\'export Word (.docx) est réservé aux offres Pro et Business.');
            return Response::redirect('/offres');
        }

        $userId = (int) $user['id'];
        $uuid = (string) ($request->param('uuid') ?? '');
        $doc = $this->documents->findByUuidAndUser($uuid, $userId);

        if ($doc === null) {
            return new Response('Document introuvable.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $docType = $this->registry->get((string) $doc['doc_type']) ?? $this->registry->get('quote');
        if (!$docType->supportsWord()) {
            Session::flash('info', 'L\'export Word est réservé aux documents rédactionnels (lettres, offres, PV, comptes rendus).');
            return Response::redirect('/documents/' . $uuid);
        }

        [$issuer, $client] = $this->resolveParties($doc, $userId);
        $bytes = $this->wordService->generateDocxBytes($doc, $issuer, $client, $docType);
        $this->usage->log($userId, (int) $doc['id'], 'word_export');

        $slug = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($doc['reference'] ?: $docType->shortLabel() . '_' . $doc['id']));

        return new Response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="' . $slug . '.docx"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param array<string, mixed> $doc
     * @return array{0: array<string, mixed>|null, 1: array<string, mixed>|null}
     */
    private function resolveParties(array $doc, int $userId): array
    {
        $payload = is_array($doc['payload'] ?? null) ? $doc['payload'] : [];

        // Si finalisé, utiliser le snapshot figé
        if ($doc['status'] === 'finalized' && !empty($payload['issuer_snapshot'])) {
            $issuer = is_array($payload['issuer_snapshot']) ? $payload['issuer_snapshot'] : null;
            $client = is_array($payload['client_snapshot'] ?? null) ? $payload['client_snapshot'] : null;
            return [$issuer, $client];
        }

        $issuer = !empty($doc['business_profile_id'])
            ? $this->profiles->findByIdAndUser((int) $doc['business_profile_id'], $userId)
            : null;

        $client = !empty($doc['client_id'])
            ? $this->clients->findByIdAndUser((int) $doc['client_id'], $userId)
            : (is_array($payload['client_manual'] ?? null) ? $payload['client_manual'] : null);

        return [$issuer, $client];
    }
}
