<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Documents\DocumentRegistry;
use App\Repositories\BusinessProfileRepository;
use App\Repositories\ClientRepository;
use App\Repositories\DocumentRepository;
use App\Repositories\UsageLogRepository;
use App\Services\Commercial\CalculationService;
use App\Services\Export\PdfExportService;
use App\Services\Export\WordExportService;
use App\Services\Mail\MailerService;

final class ExportController
{
    public function __construct(
        private readonly DocumentRepository $documents = new DocumentRepository(),
        private readonly BusinessProfileRepository $profiles = new BusinessProfileRepository(),
        private readonly ClientRepository $clients = new ClientRepository(),
        private readonly UsageLogRepository $usage = new UsageLogRepository(),
        private readonly PdfExportService $pdfService = new PdfExportService(),
        private readonly WordExportService $wordService = new WordExportService(),
        private readonly MailerService $mailer = new MailerService(),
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
        $defaultEmailSubject = sprintf('%s %s | %s', $docType->shortLabel(), $ref, $issuer['company_name'] ?? 'DocExpress');
        $defaultEmailMessage = $docType->hasItems()
            ? sprintf(
                "Bonjour%s,\n\nVeuillez trouver en pièce jointe votre %s (%s) d'un montant total de %s.\n\nJe reste à votre disposition pour toute question.\n\nCordialement,\n%s",
                !empty($client['name']) ? ' ' . $client['name'] : '',
                mb_strtolower($docType->shortLabel()),
                $ref,
                $totalFormatted,
                $issuer['company_name'] ?? $user['full_name']
            )
            : sprintf(
                "Bonjour,\n\nVeuillez trouver en pièce jointe le document « %s » (%s).\n\nCordialement,\n%s",
                $doc['title'],
                $ref,
                $issuer['company_name'] ?? $user['full_name']
            );

        $pdfFilename = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($doc['reference'] ?: $docType->shortLabel() . '_' . $doc['id'])) . '.pdf';

        return Response::html(View::render('documents/show', [
            'title' => ($doc['reference'] ?: $doc['title']) . ' | DocExpress',
            'pageTitle' => $docType->shortLabel() . ' : ' . ($doc['reference'] ?: 'Brouillon'),
            'authUser' => $user,
            'document' => $doc,
            'docType' => $docType,
            'whatsappUrl' => $whatsappUrl,
            'previewHtml' => $previewHtml,
            'recipientEmail' => (string) ($client['email'] ?? ''),
            'defaultEmailSubject' => $defaultEmailSubject,
            'defaultEmailMessage' => $defaultEmailMessage,
            'pdfFilename' => $pdfFilename,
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

    public function sendEmail(Request $request): Response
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

        $rateKey = 'send_doc_email:' . $userId;
        if (RateLimiter::tooManyAttempts($rateKey, 10, 300)) {
            Session::flash('error', 'Trop d\'envois d\'emails en peu de temps. Patientez quelques minutes.');
            return Response::redirect('/documents/' . $uuid);
        }

        $toEmail = mb_strtolower(trim((string) $request->input('to_email', '')));
        $subject = trim((string) $request->input('subject', ''));
        $message = trim((string) $request->input('message', ''));

        $validator = new Validator();
        $valid = $validator->validate([
            'to_email' => $toEmail,
            'subject' => $subject,
            'message' => $message,
        ], [
            'to_email' => 'required|email|max:190',
            'subject' => 'required|min:2|max:180',
            'message' => 'required|min:5|max:4000',
        ]);

        if (!$valid) {
            Session::flash('error', (string) $validator->firstError());
            return Response::redirect('/documents/' . $uuid);
        }

        $docType = $this->registry->get((string) $doc['doc_type']) ?? $this->registry->get('quote');
        [$issuer, $client] = $this->resolveParties($doc, $userId);

        $pdfBytes = $this->pdfService->generatePdfBytes($doc, $issuer, $client, $docType);
        $slug = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($doc['reference'] ?: $docType->shortLabel() . '_' . $doc['id']));
        $filename = $slug . '.pdf';

        $replyToEmail = !empty($issuer['email']) ? (string) $issuer['email'] : (string) $user['email'];
        $replyToName = !empty($issuer['company_name']) ? (string) $issuer['company_name'] : (string) $user['full_name'];
        $toName = !empty($client['name']) ? (string) $client['name'] : $toEmail;

        RateLimiter::hit($rateKey, 300);
        $sent = $this->mailer->sendDocumentPdf(
            $toEmail,
            $toName,
            $subject,
            $message,
            $pdfBytes,
            $filename,
            $replyToEmail,
            $replyToName
        );

        if ($sent) {
            $this->usage->log($userId, (int) $doc['id'], 'pdf_export');
            Session::flash('success', "Document envoyé en pièce jointe PDF à {$toEmail}.");
        } else {
            Session::flash('error', 'Impossible d\'envoyer l\'email pour le moment. Vérifiez la configuration SMTP.');
        }

        return Response::redirect('/documents/' . $uuid);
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
