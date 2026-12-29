<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\PaymentRepository;
use App\Repositories\PlanRepository;
use App\Repositories\UserRepository;
use App\Services\Billing\FedaPayService;
use App\Services\Billing\PaddleService;
use App\Services\Commercial\CalculationService;
use App\Services\Mail\MailerService;
use Throwable;

final class BillingController
{
    public function __construct(
        private readonly FedaPayService $fedapay = new FedaPayService(),
        private readonly PaddleService $paddle = new PaddleService(),
        private readonly PlanRepository $plans = new PlanRepository(),
        private readonly PaymentRepository $payments = new PaymentRepository(),
        private readonly UserRepository $users = new UserRepository(),
        private readonly MailerService $mailer = new MailerService()
    ) {
    }

    public function checkout(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $user = Auth::user();
        $planCode = strtolower(trim((string) $request->input('plan_code', '')));
        $cycle = strtolower(trim((string) $request->input('billing_cycle', 'monthly')));
        if (!in_array($cycle, ['monthly', 'yearly'], true)) {
            $cycle = 'monthly';
        }

        $plan = $this->plans->findByCode($planCode);
        if ($plan === null || $plan['code'] === 'free') {
            Session::flash('error', 'Offre sélectionnée invalide.');
            return Response::redirect('/offres');
        }

        // Montant toujours lu côté serveur depuis MariaDB
        $amount = $cycle === 'yearly' ? (float) $plan['price_yearly'] : (float) $plan['price_monthly'];
        if ($amount <= 0) {
            Session::flash('error', 'Montant de l\'offre invalide.');
            return Response::redirect('/offres');
        }

        if (!$this->fedapay->isConfigured()) {
            Session::flash('warning', 'Le paiement FedaPay est prêt mais la clé API n\'est pas encore renseignée dans le serveur.');
            return Response::redirect('/offres');
        }

        $created = $this->payments->createPending((int) $user['id'], (int) $plan['id'], $cycle, $amount, 'XOF');
        $callbackUrl = url('/billing/callback?payment=' . urlencode($created['uuid']));

        try {
            $session = $this->fedapay->createCheckout(
                $user,
                $plan,
                $cycle,
                (int) round($amount),
                $callbackUrl,
                $created['uuid']
            );
            $this->payments->attachProviderTransaction($created['id'], $session['transaction_id'], $session['checkout_url']);
            return Response::redirect($session['checkout_url']);
        } catch (Throwable $e) {
            error_log('[BillingController::checkout] ' . $e->getMessage());
            $this->payments->markStatus($created['id'], 'canceled', (string) json_encode(['error' => $e->getMessage()]));
            Session::flash('error', 'Impossible d\'ouvrir la page de paiement FedaPay pour le moment. Réessayez.');
            return Response::redirect('/offres');
        }
    }

    public function callback(Request $request): Response
    {
        if ($redirect = Auth::requireAuth()) {
            return $redirect;
        }

        $userId = (int) Auth::id();
        $paymentUuid = trim((string) $request->query('payment', ''));
        $txIdFromQuery = trim((string) $request->query('id', ''));

        $payment = $paymentUuid !== '' ? $this->payments->findByUuid($paymentUuid) : null;
        if ($payment === null && $txIdFromQuery !== '') {
            $payment = $this->payments->findByProviderTransactionId($txIdFromQuery);
        }

        if ($payment === null || (int) $payment['user_id'] !== $userId) {
            Session::flash('warning', 'Transaction introuvable.');
            return Response::redirect('/offres');
        }

        $providerTxId = (string) ($payment['provider_transaction_id'] ?: $txIdFromQuery);
        if ($providerTxId !== '' && $this->fedapay->isConfigured()) {
            try {
                $tx = $this->fedapay->fetchTransaction($providerTxId);
                $status = strtolower((string) ($tx['status'] ?? 'pending'));
                $this->applyTransactionStatus($payment, $status, $tx);
                $payment['status'] = $status;
            } catch (Throwable $e) {
                error_log('[BillingController::callback] ' . $e->getMessage());
            }
        }

        Auth::clearCache();

        if ($payment['status'] === 'approved') {
            Session::flash('success', 'Paiement confirmé. Votre offre est maintenant active.');
            return Response::redirect('/settings');
        }

        if (in_array($payment['status'], ['declined', 'canceled'], true)) {
            Session::flash('error', 'Le paiement n\'a pas abouti ou a été annulé.');
            return Response::redirect('/offres');
        }

        Session::flash('info', 'Votre paiement est en cours de confirmation. Votre offre s\'activera automatiquement dès validation.');
        return Response::redirect('/settings');
    }

    public function webhook(Request $request): Response
    {
        $rawBody = (string) file_get_contents('php://input');
        $signature = $request->header('x-fedapay-signature');

        if (!$this->fedapay->verifyWebhookSignature($rawBody, $signature)) {
            return Response::json(['error' => 'Signature FedaPay invalide.'], 401);
        }

        $event = json_decode($rawBody, true);
        if (!is_array($event)) {
            return Response::json(['error' => 'Payload JSON invalide.'], 400);
        }

        $entity = $event['entity'] ?? $event['data']['object'] ?? [];
        $txId = (string) ($entity['id'] ?? '');
        if ($txId === '') {
            return Response::json(['ok' => true, 'ignored' => true], 200);
        }

        $payment = $this->payments->findByProviderTransactionId($txId);
        if ($payment === null && !empty($entity['custom_metadata']['payment_uuid'])) {
            $payment = $this->payments->findByUuid((string) $entity['custom_metadata']['payment_uuid']);
        }

        if ($payment === null) {
            return Response::json(['ok' => true, 'ignored' => 'unknown_payment'], 200);
        }

        // Double vérification systématique auprès de l'API FedaPay
        try {
            $verifiedTx = $this->fedapay->fetchTransaction($txId);
            $status = strtolower((string) ($verifiedTx['status'] ?? 'pending'));
            $this->applyTransactionStatus($payment, $status, $verifiedTx);
        } catch (Throwable $e) {
            error_log('[BillingController::webhook] ' . $e->getMessage());
            return Response::json(['error' => 'Erreur vérification API FedaPay.'], 500);
        }

        return Response::json(['ok' => true], 200);
    }

    public function paddleWebhook(Request $request): Response
    {
        $rawBody = (string) file_get_contents('php://input');
        $signature = $request->header('paddle-signature');

        if (!$this->paddle->verifyWebhookSignature($rawBody, $signature)) {
            return Response::json(['error' => 'Signature Paddle invalide.'], 401);
        }

        $event = json_decode($rawBody, true);
        if (!is_array($event)) {
            return Response::json(['error' => 'Payload JSON invalide.'], 400);
        }

        $eventType = (string) ($event['event_type'] ?? '');
        if (!in_array($eventType, ['transaction.completed', 'transaction.paid'], true)) {
            return Response::json(['ok' => true, 'ignored' => $eventType], 200);
        }

        $data = is_array($event['data'] ?? null) ? $event['data'] : [];
        $txId = (string) ($data['id'] ?? '');
        if ($txId === '') {
            return Response::json(['ok' => true, 'ignored' => 'missing_id'], 200);
        }

        $customData = is_array($data['custom_data'] ?? null) ? $data['custom_data'] : [];
        $userId = isset($customData['user_id']) && ctype_digit((string) $customData['user_id'])
            ? (int) $customData['user_id']
            : 0;

        $planCode = strtolower(trim((string) ($customData['plan_code'] ?? '')));
        $cycle = strtolower(trim((string) ($customData['billing_cycle'] ?? '')));

        // Fallback via le price_id du premier item Paddle
        $firstItem = $data['items'][0] ?? [];
        $priceId = (string) ($firstItem['price']['id'] ?? '');
        if (($planCode === '' || $cycle === '') && $priceId !== '') {
            $resolved = $this->paddle->resolvePlanFromPriceId($priceId);
            if ($resolved !== null) {
                $planCode = $planCode !== '' ? $planCode : $resolved['plan_code'];
                $cycle = $cycle !== '' ? $cycle : $resolved['billing_cycle'];
            }
        }

        if (!in_array($cycle, ['monthly', 'yearly'], true)) {
            $cycle = 'monthly';
        }

        $plan = $planCode !== '' ? $this->plans->findByCode($planCode) : null;
        if ($userId <= 0 || $plan === null) {
            error_log("[BillingController::paddleWebhook] Données incomplètes tx={$txId} user={$userId} plan={$planCode}");
            return Response::json(['ok' => true, 'ignored' => 'unresolved_user_or_plan'], 200);
        }

        // Paddle transmet les montants en plus petite unité (cents) dans details.totals.grand_total
        $totalCents = (int) ($data['details']['totals']['grand_total'] ?? $data['details']['totals']['total'] ?? 0);
        $currency = strtoupper((string) ($data['currency_code'] ?? 'USD'));
        $amount = $totalCents > 0 ? ($totalCents / 100.0) : (float) ($cycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly']);

        $isNewApproval = $this->payments->upsertApprovedFromWebhook(
            $userId,
            (int) $plan['id'],
            'paddle',
            $txId,
            $cycle,
            $amount,
            $currency,
            $rawBody
        );

        if ($isNewApproval) {
            $expiresAt = $this->users->activatePlan($userId, (int) $plan['id'], $cycle);
            $user = $this->users->findByIdWithPlan($userId);
            if ($user !== null) {
                $expiresFormatted = date('d/m/Y', strtotime($expiresAt) ?: time());
                $amountFormatted = CalculationService::formatMoney($amount, $currency);
                $this->mailer->sendPaymentConfirmation(
                    (string) $user['email'],
                    (string) $user['full_name'],
                    (string) $user['plan_name'],
                    $amountFormatted,
                    $expiresFormatted
                );
            }
        }

        return Response::json(['ok' => true], 200);
    }

    /**
     * @param array<string, mixed> $payment
     * @param array<string, mixed> $rawTx
     */
    private function applyTransactionStatus(array $payment, string $status, array $rawTx): void
    {
        $rawJson = (string) json_encode($rawTx, JSON_UNESCAPED_UNICODE);

        if ($status === 'approved') {
            $transitioned = $this->payments->markApprovedIdempotent((int) $payment['id'], $rawJson);
            if ($transitioned) {
                $expiresAt = $this->users->activatePlan(
                    (int) $payment['user_id'],
                    (int) $payment['plan_id'],
                    (string) $payment['billing_cycle']
                );
                $user = $this->users->findByIdWithPlan((int) $payment['user_id']);
                if ($user !== null) {
                    $expiresFormatted = date('d/m/Y', strtotime($expiresAt) ?: time());
                    $amountFormatted = CalculationService::formatMoney($payment['amount'], (string) $payment['currency']);
                    $this->mailer->sendPaymentConfirmation(
                        (string) $user['email'],
                        (string) $user['full_name'],
                        (string) $user['plan_name'],
                        $amountFormatted,
                        $expiresFormatted
                    );
                }
            }
            return;
        }

        if (in_array($status, ['declined', 'canceled', 'refunded'], true)) {
            $this->payments->markStatus((int) $payment['id'], $status, $rawJson);
        }
    }
}
